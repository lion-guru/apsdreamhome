import 'dart:async';
import 'dart:convert';
import 'dart:math';
import '../../../core/localization/app_localizations.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import 'package:image_picker/image_picker.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../../core/utils/parse_helpers.dart';

class CheckInPage extends ConsumerStatefulWidget {
  const CheckInPage({super.key});

  @override
  ConsumerState<CheckInPage> createState() => _CheckInPageState();
}

class _CheckInPageState extends ConsumerState<CheckInPage> {
  bool _isLoading = false;
  bool _zonesLoading = true;
  bool _isPunchedIn = false;
  Map<String, dynamic>? _todayRecord;
  List<Map<String, dynamic>> _zones = [];
  String? _error;
  String? _status;
  String? _distanceFromNearest;
  String? _nearestZoneName;
  String? _selfieBase64;
  bool _selfieRequired = false;
  Timer? _pingTimer;
  bool _pingInFlight = false;

  @override
  void initState() {
    super.initState();
    _refresh();
  }

  Future<void> _refresh() async {
    setState(() {
      _isLoading = true;
      _zonesLoading = true;
      _error = null;
    });
    try {
      final api = ref.read(apiServiceProvider);
      // Load assigned zones (server-driven — admin can edit office/site locations)
      final z = await api.get('/geo-attendance/zones');
      if (z['success'] == true && z['data'] is List) {
        _zones = List<Map<String, dynamic>>.from(z['data'] as List);
      }

      // Today's attendance record
      try {
        final r = await api.get('/geo-attendance/me/today');
        if (r['success'] == true && r['data'] is Map<String, dynamic>) {
          final chk = (r['data'] as Map<String, dynamic>)['checkin'] as Map<String, dynamic>?;
          _isPunchedIn = chk != null && chk['check_out_at'] == null;
          _todayRecord = chk;
          _status = chk?['status']?.toString();
          if (_isPunchedIn) {
            _startPingLoop();
          } else {
            _stopPingLoop();
          }
        }
      } catch (_) {
        // Today-query failure must not block the page
      }

      // Position for distance display — last-known only. A fresh
      // getCurrentPosition here ANR'd the page on emulator (platform-thread
      // wait >5s even with timeLimit); the punch-in tap still fetches a
      // fresh fix before submitting.
      try {
        final pos = await Geolocator.getLastKnownPosition();
        if (pos != null) {
          _refreshNearestZoneInfo(pos);
        }
      } catch (_) {
        // GPS is optional for status display
      }
    } catch (e) {
      _error = 'Load failed: $e';
    } finally {
      setState(() {
        _isLoading = false;
        _zonesLoading = false;
      });
    }
  }

  // Foreground-only field trail: while punched in, send the current GPS
  // fix to POST /geo-attendance/ping every 5 minutes (plus one immediately
  // on start). The server only accepts pings for an active check-in, so
  // the loop is gated on _isPunchedIn and stopped on punch-out/dispose.
  // Silent by design: GPS/network hiccups skip a tick, never interrupt work.
  void _startPingLoop() {
    _pingTimer?.cancel();
    _sendPing();
    _pingTimer = Timer.periodic(const Duration(minutes: 5), (_) => _sendPing());
  }

  void _stopPingLoop() {
    _pingTimer?.cancel();
    _pingTimer = null;
  }

  Future<void> _sendPing() async {
    if (!mounted || _pingInFlight || !_isPunchedIn) return;
    _pingInFlight = true;
    try {
      final pos = await _getCurrentPosition(silent: true);
      if (pos == null || !mounted || !_isPunchedIn) return;
      final api = ref.read(apiServiceProvider);
      await api.post('/geo-attendance/ping', data: {
        'latitude': pos.latitude,
        'longitude': pos.longitude,
        'accuracy_m': pos.accuracy,
        'speed_kmh': (pos.speed * 3.6).abs(),
        'is_mock_gps': pos.isMocked,
        'source': 'field',
      });
    } catch (_) {
      // Next tick retries; ping failures must never surface over punch flow.
    } finally {
      _pingInFlight = false;
    }
  }

  double? _distanceToMeters({required double lat, required double lng}) {
    if (_zones.isEmpty) return null;
    double? best;
    for (final z in _zones) {
      final d = _haversineDistance(
        lat,
        lng,
        parseDouble(z['latitude']),
        parseDouble(z['longitude']),
      );
      if (best == null || d < best) best = d;
    }
    return best;
  }

  void _refreshNearestZoneInfo(Position pos) {
    if (_zones.isEmpty) return;
    Map<String, dynamic>? nearest;
    double? best;
    for (final z in _zones) {
      final d = _haversineDistance(
        pos.latitude,
        pos.longitude,
        parseDouble(z['latitude']),
        parseDouble(z['longitude']),
      );
      if (best == null || d < best) {
        best = d;
        nearest = z;
      }
    }
    _distanceFromNearest = best?.round().toString();
    _nearestZoneName = nearest?['name']?.toString();
    _selfieRequired = _isSelfieRequiredFor(pos);
  }

  bool _zoneSelfieRequired(Map<String, dynamic> z) {
    final v = z['selfie_required'];
    return v == true || v == 1 || v == '1' || v == 'true';
  }

  double _zoneRadius(Map<String, dynamic> z) {
    final v = z['radius_m'];
    if (v is num) return v.toDouble();
    return double.tryParse('$v') ?? 150;
  }

  // Mirrors the backend rule: any selfie-required zone within radius + 25m.
  bool _isSelfieRequiredFor(Position pos) {
    return _zones.any(
      (z) =>
          _zoneSelfieRequired(z) &&
          _haversineDistance(
                pos.latitude,
                pos.longitude,
                parseDouble(z['latitude']),
                parseDouble(z['longitude']),
              ) <=
              _zoneRadius(z) + 25,
    );
  }

  Future<Position?> _getCurrentPosition({bool silent = false}) async {
    final serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      if (!silent) setState(() => _error = AppLocalizations.current.locationServicesDisabled);
      return null;
    }

    LocationPermission permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
      if (permission == LocationPermission.denied) {
        if (!silent) setState(() => _error = AppLocalizations.current.locationPermissionDenied);
        return null;
      }
    }
    if (permission == LocationPermission.deniedForever) {
      if (!silent) setState(() => _error = AppLocalizations.current.locationPermissionPermanentlyDenied);
      return null;
    }

    try {
      return await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          // Bounded wait: without a timeout, a weak/no GPS signal hangs the
          // page (and can ANR) instead of ever falling back to an error.
          timeLimit: Duration(seconds: 10),
        ),
      );
    } catch (e) {
      if (!silent) setState(() => _error = AppLocalizations.current.couldNotGetCurrentLocation);
      return null;
    }
  }

  double _haversineDistance(double lat1, double lng1, double lat2, double lng2) {
    const earthRadius = 6371000.0;
    final dLat = _deg2rad(lat2 - lat1);
    final dLng = _deg2rad(lng2 - lng1);
    final a = sin(dLat / 2) * sin(dLat / 2) +
        cos(_deg2rad(lat1)) *
            cos(_deg2rad(lat2)) *
            sin(dLng / 2) *
            sin(dLng / 2);
    final c = 2 * atan2(sqrt(a), sqrt(1 - a));
    return earthRadius * c;
  }

  double _deg2rad(double deg) => deg * (pi / 180.0);

  Future<void> _captureSelfie() async {
    try {
      final picked = await ImagePicker().pickImage(
        source: ImageSource.camera,
        maxWidth: 800,
        maxHeight: 800,
        imageQuality: 70,
      );
      if (picked == null) return; // user cancelled — keep any previous capture
      final bytes = await picked.readAsBytes();
      if (!mounted) return;
      setState(() {
        _selfieBase64 = base64Encode(bytes);
        _error = null;
      });
    } catch (_) {
      if (mounted) {
        setState(() => _error = AppLocalizations.current.couldNotOpenCameraTryAgain);
      }
    }
  }

  Future<void> _punchIn() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final position = await _getCurrentPosition();
      if (position == null) return;

      final distance = _distanceToMeters(lat: position.latitude, lng: position.longitude);
      setState(() {
        _distanceFromNearest = distance?.round().toString();
        // find nearest zone name
        if (_zones.isNotEmpty && distance != null) {
          Map<String, dynamic>? nearest;
          double best = double.infinity;
          for (final z in _zones) {
            final d = _haversineDistance(
              position.latitude,
              position.longitude,
              parseDouble(z['latitude']),
              parseDouble(z['longitude']),
            );
            if (d < best) {
              best = d;
              nearest = z;
            }
          }
          _nearestZoneName = nearest?['name']?.toString();
        }
      });

      final selfieNeeded = _isSelfieRequiredFor(position);
      setState(() => _selfieRequired = selfieNeeded);
      if (selfieNeeded && _selfieBase64 == null) {
        await _captureSelfie();
      }
      if (selfieNeeded && _selfieBase64 == null) {
        setState(
          () => _error = AppLocalizations.current.selfieRequiredTakeToPunchIn,
        );
        return;
      }

      final api = ref.read(apiServiceProvider);
      final payload = <String, dynamic>{
        'latitude': position.latitude,
        'longitude': position.longitude,
        'accuracy_m': position.accuracy,
        'speed_kmh': (position.speed * 3.6).abs(),
        'altitude_m': position.altitude,
        'is_mock_gps': position.isMocked,
      };
      if (_selfieBase64 != null) {
        payload['selfie_base64'] = _selfieBase64;
      }
      final response = await api.post('/geo-attendance/check-in', data: payload);

      if (response['success'] == true) {
        await _refresh();
        if (mounted) {
          setState(() => _selfieBase64 = null);
          final status = (response['data'] ?? const {})['status'] as String?;
          final msg = (response['data'] ?? const {})['message'] as String?;
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(msg ?? AppLocalizations.of(context).punchInRecorded),
              backgroundColor: status == 'valid'
                  ? AppTheme.successColor
                  : AppTheme.warningColor,
            ),
          );
        }
      } else {
        setState(() =>
            _error = (response['error'] ?? response['message'] ?? AppLocalizations.current.failedToPunchIn).toString());
      }
    } catch (e) {
      setState(() => _error = AppLocalizations.current.genericErrorWithDetails('$e'));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _punchOut() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final position = await _getCurrentPosition(silent: true);
      final api = ref.read(apiServiceProvider);
      final response = await api.post('/geo-attendance/check-out', data: {
        // Null (not 0,0 "Null Island") when GPS unavailable — backend
        // distinguishes missing location from a real Gulf-of-Guinea fix.
        'latitude': position?.latitude,
        'longitude': position?.longitude,
        'work_log': '',
      });

      if (response['success'] == true) {
        if (!mounted) return;
        await _refresh();
      } else {
        setState(() =>
            _error = (response['error'] ?? response['message'] ?? AppLocalizations.current.failedToPunchOut).toString());
      }
    } catch (e) {
      setState(() => _error = AppLocalizations.current.genericErrorWithDetails('$e'));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  void dispose() {
    _stopPingLoop();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final office = _zones.firstWhere(
      (z) => (z['zone_type'] ?? z['type'])?.toString() == 'office',
      orElse: () => const <String, dynamic>{},
    );
    final officeName = office['name']?.toString() ?? AppLocalizations.of(context).officeFallbackLabel;
    final officeRadius = office['radius_m']?.toString() ?? '150';
    final officeSelfie = _zoneSelfieRequired(office);

    if (_zonesLoading) {
      return const Center(child: CircularProgressIndicator());
    }

    return SingleChildScrollView(
      padding: const EdgeInsets.all(20),
      child: Column(
        children: [
          // Status card
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: _isPunchedIn
                    ? [AppTheme.successColor, AppTheme.successColor.withValues(alpha: 0.7)]
                    : [AppTheme.primaryColor, AppTheme.primaryColor.withValues(alpha: 0.7)],
              ),
              borderRadius: BorderRadius.circular(16),
              boxShadow: [
                BoxShadow(
                  color: (_isPunchedIn ? AppTheme.successColor : AppTheme.primaryColor)
                      .withValues(alpha: 0.3),
                  blurRadius: 12,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Column(
              children: [
                Icon(
                  _isPunchedIn ? Icons.check_circle : Icons.access_time,
                  size: 64,
                  color: Colors.white,
                ),
                const SizedBox(height: 12),
                Text(
                  _isPunchedIn ? AppLocalizations.of(context).checkedInLabel : AppLocalizations.of(context).notCheckedInLabel,
                  style: const TextStyle(
                    fontFamily: 'Inter',
                    fontSize: 24,
                    fontWeight: FontWeight.w700,
                    color: Colors.white,
                  ),
                ),
                if (_todayRecord != null) ...[
                  const SizedBox(height: 8),
                  Text(
                    AppLocalizations.of(context).punchInTimeLabel((_todayRecord!['check_in_at'] ?? 'N/A').toString()),
                    style: const TextStyle(fontFamily: 'Inter', color: Colors.white70),
                  ),
                  if (_status != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      AppLocalizations.of(context).statusWithValue(_status ?? ''),
                      style: const TextStyle(fontFamily: 'Inter', color: Colors.white70, fontSize: 12),
                    ),
                  ],
                  if (_isPunchedIn) ...[
                    const SizedBox(height: 4),
                    Text(
                      AppLocalizations.of(context).fieldPositionAutoSendsNote,
                      style: const TextStyle(fontFamily: 'Inter', color: Colors.white70, fontSize: 12),
                    ),
                  ],
                ],
              ],
            ),
          ),
          const SizedBox(height: 24),

          // Error message
          if (_error != null)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppTheme.errorColor.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: AppTheme.errorColor.withValues(alpha: 0.3)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _error!,
                    style: const TextStyle(fontFamily: 'Inter', color: AppTheme.errorColor, fontSize: 13),
                  ),
                  if (_error!.startsWith('Load failed'))
                    Align(
                      alignment: Alignment.centerLeft,
                      child: TextButton.icon(
                        onPressed: _refresh,
                        icon: const Icon(Icons.refresh, size: 16),
                        label: Text(AppLocalizations.of(context).retry),
                      ),
                    ),
                ],
              ),
            ),

          if (_distanceFromNearest != null) ...[
            const SizedBox(height: 8),
            Text(
              AppLocalizations.of(context).distanceFromZone(_nearestZoneName ?? 'zone', _distanceFromNearest ?? ''),
              style: TextStyle(fontFamily: 'Inter', color: Colors.grey.shade700),
            ),
          ],

          // Selfie capture — only when the current zone requires one
          if (_selfieRequired && !_isPunchedIn) ...[
            const SizedBox(height: 16),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: AppTheme.primaryColor.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: AppTheme.primaryColor.withValues(alpha: 0.3),
                ),
              ),
              child: Column(
                children: [
                  Row(
                    children: [
                      const Icon(
                        Icons.camera_alt,
                        color: AppTheme.primaryColor,
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          _selfieBase64 == null
                              ? AppLocalizations.of(context).selfieRequiredForThisZone
                              : AppLocalizations.of(context).selfieCapturedLabel,
                          style: const TextStyle(
                            fontFamily: 'Inter',
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      if (_selfieBase64 != null)
                        ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: Image.memory(
                            base64Decode(_selfieBase64!),
                            width: 56,
                            height: 56,
                            fit: BoxFit.cover,
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  TextButton.icon(
                    onPressed: _isLoading ? null : _captureSelfie,
                    icon: const Icon(Icons.camera_alt),
                    label: Text(
                      _selfieBase64 == null ? AppLocalizations.of(context).takeSelfieLabel : AppLocalizations.of(context).retakeSelfieLabel,
                    ),
                  ),
                ],
              ),
            ),
          ],

          const SizedBox(height: 24),

          // Action button
          SizedBox(
            width: double.infinity,
            height: 56,
            child: ElevatedButton(
              onPressed: _isLoading ? null : (_isPunchedIn ? _punchOut : _punchIn),
              style: ElevatedButton.styleFrom(
                backgroundColor: _isPunchedIn ? AppTheme.errorColor : AppTheme.primaryColor,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                elevation: 2,
              ),
              child: _isLoading
                  ? const CircularProgressIndicator(color: Colors.white)
                  : Text(
                      _isPunchedIn ? AppLocalizations.of(context).punchOutAction : AppLocalizations.of(context).punchInAction,
                      style: const TextStyle(
                        fontFamily: 'Inter',
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 1.2,
                      ),
                    ),
            ),
          ),

          const SizedBox(height: 24),

          // Office info — data now comes from server
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.grey.shade100,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  AppLocalizations.of(context).officeLocationLabel,
                  style: const TextStyle(fontFamily: 'Inter', fontWeight: FontWeight.w600),
                ),
                const SizedBox(height: 4),
                Text(
                  officeName,
                  style: TextStyle(fontFamily: 'Inter', color: Colors.grey.shade700),
                ),
                Text(
                  officeSelfie
                      ? AppLocalizations.of(context).radiusMetersSelfieRequired(officeRadius)
                      : AppLocalizations.of(context).radiusMeters(officeRadius),
                  style: TextStyle(
                    fontFamily: 'Inter',
                    color: Colors.grey.shade600,
                    fontSize: 12,
                  ),
                ),
                const SizedBox(height: 12),
                if (_zones.length > 1) ...[
                  const Divider(),
                  const SizedBox(height: 8),
                  Text(
                    AppLocalizations.of(context).fieldSitesLabel,
                    style: const TextStyle(fontFamily: 'Inter', fontWeight: FontWeight.w600, fontSize: 12),
                  ),
                  const SizedBox(height: 4),
                  for (final z in _zones.where(
                    (z) => (z['zone_type'] ?? z['type'])?.toString() != 'office',
                  ))
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 2),
                      child: Row(
                        children: [
                          const Icon(Icons.location_on, size: 14, color: AppTheme.successColor),
                          const SizedBox(width: 6),
                          Expanded(
                            child: Text(
                              _zoneSelfieRequired(z)
                                  ? AppLocalizations.of(context).zoneRadiusSelfieLabel('${z['name']}', '${z['radius_m']}')
                                  : AppLocalizations.of(context).zoneRadiusLabel('${z['name']}', '${z['radius_m']}'),
                              style: TextStyle(
                                fontFamily: 'Inter',
                                fontSize: 11,
                                color: Colors.grey.shade700,
                              ),
                            ),
                            ),
                        ],
                      ),
                    ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}
