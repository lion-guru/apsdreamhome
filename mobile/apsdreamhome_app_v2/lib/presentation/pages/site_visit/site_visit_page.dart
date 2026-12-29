import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import 'package:geolocator/geolocator.dart';
import 'package:image_picker/image_picker.dart';
import '../../../core/services/api_service.dart';

/// GPS Site Visit Tracking Page
/// This page activates when an agent starts a site visit.
/// It logs the agent's GPS location periodically to the backend.
class SiteVisitPage extends StatefulWidget {
  final int? visitId;
  final String? propertyName;
  final double? destLat;
  final double? destLng;

  const SiteVisitPage({
    super.key,
    this.visitId,
    this.propertyName,
    this.destLat,
    this.destLng,
  });

  @override
  _SiteVisitPageState createState() => _SiteVisitPageState(); // ignore: library_private_types_in_public_api
}

class _SiteVisitPageState extends State<SiteVisitPage> {
  Position? _currentPosition;
  bool _trackingActive = false;
  bool _serverSession = false;
  bool _isLoading = false;
  int? _visitId;
  Timer? _locationTimer;
  String _statusMessage = 'Ready to start site visit';
  int _locationUpdates = 0;
  double? _distanceToSite;

  @override
  void initState() {
    super.initState();
    _visitId = widget.visitId;
    if (_visitId != null) {
      _startTracking();
    }
  }

  @override
  void dispose() {
    _locationTimer?.cancel();
    super.dispose();
  }

  Future<void> _startTracking() async {
    setState(() {
      _isLoading = true;
      _statusMessage = 'Requesting GPS permission...';
    });

    final bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      setState(() {
        _statusMessage = '⚠️ Location services are disabled. Please enable them.';
        _isLoading = false;
      });
      return;
    }

    LocationPermission permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
      if (permission == LocationPermission.denied) {
        setState(() {
          _statusMessage = '⚠️ Location permission denied.';
          _isLoading = false;
        });
        return;
      }
    }

    if (permission == LocationPermission.deniedForever) {
      setState(() {
        _statusMessage = '⚠️ Location permanently denied. Grant in phone settings.';
        _isLoading = false;
      });
      return;
    }

    // Get initial position
    final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(accuracy: LocationAccuracy.high));

    int? activeVisitId = _visitId;
    if (activeVisitId == null) {
      try {
        final apiService = ApiService();
        final response = await apiService.startSiteVisit(
          userId: '', // Server extracts agent from bearer auth token
          leadId: '', // General site visit (not bound to specific lead)
          propertyId: '', // General site visit (not bound to specific property)
          destLat: widget.destLat ?? 0.0,
          destLng: widget.destLng ?? 0.0,
        );
        if (response['success'] == true) {
          activeVisitId = int.tryParse(response['visit_id']?.toString() ?? '');
        }
      } catch (e) {
        debugPrint('Failed to start site visit on server: $e');
      }
    }

    setState(() {
      _visitId = activeVisitId;
      _serverSession = activeVisitId != null;
      _currentPosition = position;
      _trackingActive = true;
      _isLoading = false;
      // Honest labelling: a standalone start without a lead/property
      // is rejected by the server (400), so GPS may be local-only.
      // Never claim live server tracking in that case.
      _statusMessage = _serverSession
          ? '✅ Live tracking active'
          : '⚠️ GPS on — visit not registered on server. Open this from a scheduled visit to sync updates.';
    });

    // Poll location every 30 seconds
    _locationTimer = Timer.periodic(const Duration(seconds: 30), (_) async {
      await _updateLocation();
    });
  }

  Future<void> _updateLocation() async {
    final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(accuracy: LocationAccuracy.high));

    if (!mounted) return;
    setState(() {
      _currentPosition = position;
    });

    if (widget.destLat != null && widget.destLng != null) {
      final dist = Geolocator.distanceBetween(position.latitude, position.longitude,
          widget.destLat!, widget.destLng!);
      if (!mounted) return;
      setState(() {
        _distanceToSite = dist;
      });
    }

    if (_visitId != null && _serverSession) {
      try {
        final res = await ApiService().updateSiteVisitLocation(
          visitId: _visitId!,
          lat: position.latitude,
          lng: position.longitude,
        );
        // Counter means "updates sent" — only count server-acked ones.
        if (res['success'] == true && mounted) {
          setState(() => _locationUpdates++);
        }
      } catch (e) {
        debugPrint('Failed to send GPS update to server: $e');
      }
    }
  }

  Future<void> _stopTracking() async {
    _locationTimer?.cancel();

    if (_visitId != null) {
      try {
        await ApiService().completeSiteVisit(visitId: _visitId!);
      } catch (e) {
        debugPrint('Failed to complete site visit on server: $e');
      }
    }

    setState(() {
      _trackingActive = false;
      _statusMessage = _serverSession
          ? '🏁 Visit completed'
          : '🏁 Visit ended (local only — no server record)';
    });

    if (mounted) {
      Navigator.pop(context, true);
    }
  }

  // AI visit confirmation: capture photos + optional feedback, backend
  // analyzes photos via Gemini Vision, stores evidence, advances lead.
  Future<void> _confirmWithPhotos() async {
    if (_visitId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).noActiveVisitToConfirm)),
      );
      return;
    }

    final picker = ImagePicker();
    final images = await picker.pickMultiImage(
      maxWidth: 1024,
      maxHeight: 1024,
      imageQuality: 80,
    );
    if (images.isEmpty) return;
    if (!mounted) return;

    setState(() => _isLoading = true);
    final feedbackController = TextEditingController();
    try {
      final photos = <Map<String, dynamic>>[];
      for (final img in images.take(5)) {
        final bytes = await File(img.path).readAsBytes();
        photos.add({
          'image_base64': base64Encode(bytes),
          'mime_type': 'image/jpeg',
        });
      }

      if (mounted) {
        final confirmed = await showDialog<bool>(
          context: context,
          builder: (dialogContext) => AlertDialog(
            title: Text(AppLocalizations.of(context).confirmVisitTitle),
            content: TextField(
              controller: feedbackController,
              maxLines: 3,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).feedbackLabel,
                hintText: AppLocalizations.of(context).observationsFromVisitHint,
                border: const OutlineInputBorder(),
              ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(dialogContext, false),
                child: Text(AppLocalizations.of(context).cancel),
              ),
              ElevatedButton(
                onPressed: () => Navigator.pop(dialogContext, true),
                child: Text(AppLocalizations.of(context).submitWithPhotos),
              ),
            ],
          ),
        );
        if (confirmed != true) {
          feedbackController.dispose();
          setState(() => _isLoading = false);
          return;
        }
      }

      final api = ApiService();
      final response = await api.post('/ai/visit-confirm', data: {
        'visit_id': _visitId,
        'photos': photos,
        'feedback': feedbackController.text.trim(),
      });
      feedbackController.dispose();

      if (!mounted) return;
      if (response['success'] == true) {
        final data = response['data'] ?? {};
        final count = (data['photos_uploaded'] ?? 0).toString();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).visitConfirmedWithPhotosCount(count)),
            backgroundColor: Colors.green,
          ),
        );
        _locationTimer?.cancel();
        setState(() {
          _trackingActive = false;
          _statusMessage = '🏁 Visit completed with photos';
        });
      } else {
        final err = response['error'] as String?;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(err ?? AppLocalizations.of(context).visitConfirmationFailed),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).errorWithValue('$e')), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF0A1628),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1628),
        title: Text(AppLocalizations.of(context).gpsSiteTracking, style: const TextStyle(color: Colors.white)),
        iconTheme: const IconThemeData(color: Colors.white),
        actions: [
          if (_trackingActive)
            Container(
              margin: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
              padding: const EdgeInsets.symmetric(horizontal: 10),
              decoration: BoxDecoration(
                color: Colors.green.withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.green),
              ),
              child: Row(
                children: [
                  const Icon(Icons.circle, color: Colors.green, size: 8),
                  const SizedBox(width: 4),
                  Text(AppLocalizations.of(context).liveLabel, style: const TextStyle(color: Colors.green, fontSize: 12, fontWeight: FontWeight.bold)),
                ],
              ),
            ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            // Status Card
            _buildStatusCard(),
            const SizedBox(height: 16),

            // Location Info Card
            if (_currentPosition != null) _buildLocationCard(),
            const SizedBox(height: 16),

            // Distance Card (if destination set)
            if (_distanceToSite != null) _buildDistanceCard(),
            const SizedBox(height: 16),

            // Property Info
            if (widget.propertyName != null)
              _buildInfoCard('🏡 Property', widget.propertyName!),
            const SizedBox(height: 32),

            // Action Buttons
            if (!_trackingActive && !_isLoading)
              SizedBox(
                width: double.infinity,
                height: 52,
                child: ElevatedButton.icon(
                  onPressed: _startTracking,
                  icon: const Icon(Icons.play_arrow),
                  label: Text(AppLocalizations.of(context).startTracking),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.green,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
              ),
            if (_isLoading)
              const CircularProgressIndicator(color: Colors.green),
            if (_trackingActive) ...[
              SizedBox(
                width: double.infinity,
                height: 52,
                child: ElevatedButton.icon(
                  onPressed: _stopTracking,
                  icon: const Icon(Icons.stop),
                  label: Text(AppLocalizations.of(context).completeVisit),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.red,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                height: 52,
                child: OutlinedButton.icon(
                  onPressed: _isLoading ? null : _confirmWithPhotos,
                  icon: const Icon(Icons.camera_alt, color: Colors.purple),
                  label: Text(
                    AppLocalizations.of(context).confirmWithAiPhotos,
                    style: const TextStyle(color: Colors.purple),
                  ),
                  style: OutlinedButton.styleFrom(
                    side: const BorderSide(color: Colors.purple),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildStatusCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: _trackingActive
              ? [Colors.green.shade900, Colors.green.shade700]
              : [const Color(0xFF1A237E), const Color(0xFF283593)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        children: [
          Icon(
            _trackingActive ? Icons.location_on : Icons.location_off,
            color: Colors.white,
            size: 48,
          ),
          const SizedBox(height: 12),
          Text(
            _statusMessage,
            style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w600),
            textAlign: TextAlign.center,
          ),
          if (_locationUpdates > 0) ...[
            const SizedBox(height: 8),
            Text(
              '$_locationUpdates location updates sent',
              style: TextStyle(color: Colors.white.withValues(alpha: 0.7), fontSize: 13),
            ),
          ]
        ],
      ),
    );
  }

  Widget _buildLocationCard() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFF1C2840),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.blue.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(AppLocalizations.of(context).currentLocation,
              style: const TextStyle(color: Colors.blueAccent, fontWeight: FontWeight.bold)),
          const SizedBox(height: 8),
          Text('${AppLocalizations.of(context).latitudeShortLabel}: ${_currentPosition!.latitude.toStringAsFixed(6)}',
              style: const TextStyle(color: Colors.white70, fontFamily: 'monospace')),
          Text('${AppLocalizations.of(context).longitudeShortLabel}: ${_currentPosition!.longitude.toStringAsFixed(6)}',
              style: const TextStyle(color: Colors.white70, fontFamily: 'monospace')),
          Text('${AppLocalizations.of(context).accuracyLabel}: ${_currentPosition!.accuracy.toStringAsFixed(1)}m',
              style: const TextStyle(color: Colors.white54, fontSize: 12)),
        ],
      ),
    );
  }

  Widget _buildDistanceCard() {
    final km = _distanceToSite! / 1000;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFF1C2840),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.orange.withValues(alpha: 0.4)),
      ),
      child: Row(
        children: [
          const Icon(Icons.directions, color: Colors.orange, size: 32),
          const SizedBox(width: 16),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(AppLocalizations.of(context).distanceToSite, style: const TextStyle(color: Colors.orange, fontSize: 13)),
              Text(
                km < 1 ? '${_distanceToSite!.toStringAsFixed(0)} m' : '${km.toStringAsFixed(2)} km',
                style: const TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.bold),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildInfoCard(String label, String value) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFF1C2840),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(color: Colors.white54, fontSize: 13)),
          const SizedBox(height: 4),
          Text(value, style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }
}
