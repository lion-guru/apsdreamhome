import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import 'package:go_router/go_router.dart';

import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/database_helper.dart';
import '../../../core/services/offline_queue_service.dart';
import '../../../core/utils/logger.dart';
import '../../../core/utils/parse_helpers.dart';

class MySiteVisitsPage extends ConsumerStatefulWidget {
  const MySiteVisitsPage({super.key});

  @override
  ConsumerState<MySiteVisitsPage> createState() => _MySiteVisitsPageState();
}

class _MySiteVisitsPageState extends ConsumerState<MySiteVisitsPage> {
  List<Map<String, dynamic>> _visits = [];
  bool _isLoading = true;
  String _selectedFilter = 'all';

  /// Visits checked in from this screen (live location sharing while the
  /// page stays open). Deliberately memory-only: nothing is claimed after
  /// the customer leaves the page.
  final Set<int> _checkedInVisits = {};
  /// Visit actions saved to the offline queue (no network at the site).
  /// Rebuilt from the queue on every refresh - never invented.
  final Set<int> _pendingSyncVisits = {};
  int? _busyVisitId;
  Timer? _locationTimer;

  @override
  void dispose() {
    _locationTimer?.cancel();
    super.dispose();
  }

  @override
  void initState() {
    super.initState();
    _fetchVisits();
  }

  Future<void> _fetchVisits() async {
    setState(() => _isLoading = true);
    try {
      final api = ApiService();
      final params = <String, dynamic>{};
      if (_selectedFilter != 'all') {
        params['status'] = _selectedFilter;
      }
      final response = await api.get('/api/v2/mobile/site-visit/my-visits', queryParameters: params);
      final resData = response;
      if (resData['success'] == true) {
        final data = resData['data'] as List? ?? [];
        final pendingIds = await _loadPendingVisitIds();
        if (!mounted) return;
        setState(() {
          _visits = data.cast<Map<String, dynamic>>();
          _pendingSyncVisits
            ..clear()
            ..addAll(pendingIds);
          _isLoading = false;
        });
      } else {
        setState(() => _isLoading = false);
      }
    } catch (e) {
      AppLogger.error('Error fetching site visits', e);
      setState(() => _isLoading = false);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).failedToLoadVisitsWithError('$e')),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  Future<void> _cancelVisit(int visitId) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(AppLocalizations.of(context).cancelVisitTitle),
        content: Text(AppLocalizations.of(context).cancelVisitConfirmMessage),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text(AppLocalizations.of(context).noLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            child: Text(AppLocalizations.of(context).yesCancelLabel),
          ),
        ],
      ),
    );
    if (confirm != true) return;

    try {
      final api = ApiService();
      final response = await api.post('/api/v2/mobile/site-visit/cancel', data: {'visit_id': visitId, 'reason': 'Cancelled by user'});
      final resData = response;
      if (resData['success'] == true) {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Row(
              children: [
                const Icon(Icons.check_circle, color: Colors.white),
                const SizedBox(width: 8),
                Text(AppLocalizations.of(context).visitCancelledSuccess),
              ],
            ),
            backgroundColor: Colors.green,
          ),
        );
        _fetchVisits();
      } else {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
                (resData['error'] ?? resData['message'] ?? AppLocalizations.of(context).cancelFailedLabel)
                    .toString()),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context).cancelFailedWithError('$e')),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  /// Current GPS position, asking for permission once. Null (with a
  /// user-facing reason) when location is unavailable.
  Future<Position?> _currentPosition() async {
    if (!await Geolocator.isLocationServiceEnabled()) {
      _showSnack('Location services are off. Enable GPS to check in.', Colors.red);
      return null;
    }
    LocationPermission permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }
    if (permission == LocationPermission.denied ||
        permission == LocationPermission.deniedForever) {
      _showSnack(
        'Location permission denied. Grant it in phone settings.',
        Colors.red,
      );
      return null;
    }
    return Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(accuracy: LocationAccuracy.high),
    );
  }

  void _showSnack(String message, Color color) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message), backgroundColor: color),
    );
  }

  /// Visit ids that still have queued (unsynced) actions.
  Future<Set<int>> _loadPendingVisitIds() async {
    try {
      final rows = await DatabaseHelper().getSyncQueue(status: 'pending');
      return rows
          .where((row) => '${row['entity_type']}'.startsWith('site_visit'))
          .map((row) => int.tryParse('${row['entity_id']}') ?? 0)
          .where((id) => id > 0)
          .toSet();
    } catch (e) {
      AppLogger.error('Could not read the offline queue', e);
      return <int>{};
    }
  }

  /// Saves a visit action to the offline queue after a transport failure.
  /// Server validation errors are shown directly and never queued.
  Future<void> _queueVisitAction(
    int visitId,
    String entityType,
    Map<String, dynamic> data,
  ) async {
    try {
      await DatabaseHelper().addToSyncQueue(
        entityType: entityType,
        entityId: visitId.toString(),
        action: 'update',
        data: data,
      );
      if (!mounted) return;
      setState(() => _pendingSyncVisits.add(visitId));
      _showSnack(
        'No network - saved offline. It will sync automatically.',
        Colors.orange,
      );
    } catch (e) {
      _showSnack('Could not save offline: $e', Colors.red);
    }
  }

  /// Shares the customer's GPS position with the visit team (sets the
  /// visit's check-in coordinates on the server).
  Future<void> _checkIn(int visitId) async {
    final position = await _currentPosition();
    if (position == null) return;
    setState(() => _busyVisitId = visitId);
    try {
      final res = await ApiService().post(
        '/api/v2/mobile/site-visit/update',
        data: {
          'visit_id': visitId,
          'lat': position.latitude,
          'lng': position.longitude,
        },
      );
      if (res['success'] == true) {
        setState(() => _checkedInVisits.add(visitId));
        _startLocationSharing(visitId);
        _showSnack(
          'Checked in. Live location shared while this page is open.',
          Colors.green,
        );
      } else {
        _showSnack(res['error']?.toString() ?? 'Check-in failed', Colors.red);
      }
    } catch (e) {
      await _queueVisitAction(visitId, 'site_visit_update', {
        'visit_id': visitId,
        'lat': position.latitude,
        'lng': position.longitude,
      });
    } finally {
      if (mounted) setState(() => _busyVisitId = null);
    }
  }

  /// One location ping per minute while the page stays open. No background
  /// tracking and nothing is sent after the customer leaves the page.
  void _startLocationSharing(int visitId) {
    _locationTimer?.cancel();
    _locationTimer = Timer.periodic(const Duration(minutes: 1), (_) async {
      try {
        final position = await Geolocator.getCurrentPosition(
          locationSettings:
              const LocationSettings(accuracy: LocationAccuracy.high),
        );
        await ApiService().post(
          '/api/v2/mobile/site-visit/update',
          data: {
            'visit_id': visitId,
            'lat': position.latitude,
            'lng': position.longitude,
          },
        );
      } catch (e) {
        AppLogger.error('Site visit location ping failed', e);
      }
    });
  }

  Future<void> _completeVisit(int visitId) async {
    _locationTimer?.cancel();
    setState(() => _busyVisitId = visitId);
    try {
      final res = await ApiService().post(
        '/api/v2/mobile/site-visit/complete',
        data: {
          'visit_id': visitId,
          'outcome': 'completed',
          'notes': 'Completed from customer app',
        },
      );
      if (res['success'] == true) {
        setState(() => _checkedInVisits.remove(visitId));
        _showSnack('Visit completed. Thanks for visiting!', Colors.green);
        _fetchVisits();
      } else {
        _showSnack(
          res['error']?.toString() ?? 'Could not complete visit',
          Colors.red,
        );
      }
    } catch (e) {
      await _queueVisitAction(visitId, 'site_visit_complete', {
        'visit_id': visitId,
        'outcome': 'completed',
        'notes': 'Completed from customer app',
      });
    } finally {
      if (mounted) setState(() => _busyVisitId = null);
    }
  }

  Future<void> _rescheduleVisit(Map<String, dynamic> visit) async {
    final visitId = parseInt(visit['id']);
    DateTime selectedDate =
        DateTime.tryParse('${visit['visit_date'] ?? ''}') ?? DateTime.now().add(const Duration(days: 1));
    String? selectedSlot;
    List<Map<String, dynamic>> slots = [];
    bool loadingSlots = true;
    String? slotError;

    Future<void> loadSlots(StateSetter setSheet) async {
      setSheet(() {
        loadingSlots = true;
        slotError = null;
      });
      try {
        final api = ApiService();
        final dateStr =
            '${selectedDate.year}-${selectedDate.month.toString().padLeft(2, '0')}-${selectedDate.day.toString().padLeft(2, '0')}';
        final res = await api.get(
          '/api/v2/mobile/site-visit/slots',
          queryParameters: {'date': dateStr},
        );
        final data = res['data'];
        final list = (data is Map
            ? ((data['slots'] as List?) ?? const [])
            : (data as List? ?? const []));
        slots = list
            .whereType<Map<dynamic, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        if (slots.isNotEmpty && selectedSlot == null) {
          final firstAvail = slots.firstWhere(
            (s) => s['available'] == true,
            orElse: () => slots.first,
          );
          selectedSlot = firstAvail['time']?.toString();
        }
      } catch (e) {
        slotError = AppLocalizations.current.couldNotLoadSlots;
      }
      setSheet(() => loadingSlots = false);
    }

    final done = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) {
          if (loadingSlots && slots.isEmpty && slotError == null) {
            // Kick off the first slot load for the preselected date.
            WidgetsBinding.instance.addPostFrameCallback((_) {
              if (slots.isEmpty) loadSlots(setSheet);
            });
          }
          return Padding(
            padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(AppLocalizations.of(context).rescheduleVisitTitle,
                    style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
                const SizedBox(height: 14),
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: const Icon(Icons.calendar_today_outlined),
                  title: Text(
                      '${selectedDate.day}/${selectedDate.month}/${selectedDate.year}'),
                  subtitle: Text(AppLocalizations.of(context).tapToChangeDate),
                  onTap: () async {
                    final picked = await showDatePicker(
                      context: ctx,
                      initialDate: selectedDate,
                      firstDate: DateTime.now(),
                      lastDate: DateTime.now().add(const Duration(days: 60)),
                    );
                    if (picked != null) {
                      setSheet(() {
                        selectedDate = picked;
                        selectedSlot = null;
                        slots = [];
                      });
                      loadSlots(setSheet);
                    }
                  },
                ),
                const SizedBox(height: 8),
                if (loadingSlots)
                  const Center(child: CircularProgressIndicator())
                else if (slotError != null)
                  Text(slotError!, style: const TextStyle(color: Colors.red))
                else if (slots.isEmpty)
                  Text(AppLocalizations.of(context).noSlotsAvailableTryAnotherDate)
                else
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: slots.map((s) {
                      final t = s['time']?.toString() ?? '';
                      final avail = s['available'] == true;
                      return ChoiceChip(
                        label: Text(t),
                        selected: selectedSlot == t,
                        onSelected: avail
                            ? (v) => setSheet(() => selectedSlot = t)
                            : null,
                      );
                    }).toList(),
                  ),
                const SizedBox(height: 20),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: (selectedSlot == null || loadingSlots)
                        ? null
                        : () => Navigator.pop(ctx, true),
                    child: Text(AppLocalizations.of(context).confirmRescheduleLabel),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
    if (done != true || !mounted) return;
    try {
      final api = ApiService();
      final dateStr =
          '${selectedDate.year}-${selectedDate.month.toString().padLeft(2, '0')}-${selectedDate.day.toString().padLeft(2, '0')}';
      final res = await api.post('/api/v2/mobile/site-visit/reschedule', data: {
        'visit_id': visitId,
        'date': dateStr,
        'slot': selectedSlot,
      });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(AppLocalizations.of(context).visitRescheduledSuccess),
          backgroundColor: Colors.green,
        ));
        _fetchVisits();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
                res['error']?.toString() ?? res['message']?.toString() ?? AppLocalizations.of(context).couldNotReschedule),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).couldNotRescheduleWithError('$e')), backgroundColor: Colors.red),
        );
      }
    }
  }

  Future<void> _feedbackVisit(Map<String, dynamic> visit) async {
    final visitId = parseInt(visit['id']);
    int rating = 0;
    final feedbackCtrl = TextEditingController();
    final done = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialog) => AlertDialog(
          title: Text(AppLocalizations.of(context).rateYourSiteVisitTitle),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(5, (i) {
                  return IconButton(
                    tooltip: AppLocalizations.of(context).rateStarsTooltip('${i + 1}'),
                    icon: Icon(
                      i < rating ? Icons.star_rounded : Icons.star_border_rounded,
                      color: Colors.amber,
                      size: 34,
                    ),
                    onPressed: () => setDialog(() => rating = i + 1),
                  );
                }),
              ),
              TextField(
                controller: feedbackCtrl,
                maxLines: 3,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).yourFeedbackOptionalLabel,
                  hintText: AppLocalizations.of(context).howWasTheVisitHint,
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
                onPressed: () => Navigator.pop(ctx, false),
                child: Text(AppLocalizations.of(context).cancelLabel)),
            ElevatedButton(
              onPressed: rating == 0 ? null : () => Navigator.pop(ctx, true),
              child: Text(AppLocalizations.of(context).submitLabel),
            ),
          ],
        ),
      ),
    );
    if (done != true || !mounted) return;
    try {
      final api = ApiService();
      final res = await api.post(
        '/api/v2/mobile/site-visit/$visitId/feedback',
        data: {'rating': rating, 'feedback': feedbackCtrl.text.trim()},
      );
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(AppLocalizations.of(context).thanksFeedbackSaved),
          backgroundColor: Colors.green,
        ));
        _fetchVisits();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? AppLocalizations.of(context).couldNotSaveFeedback),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      final queued = await OfflineQueueService().enqueueIfOffline(
        entityType: 'site_visit_feedback',
        entityId: visitId.toString(),
        data: {
          'visit_id': visitId,
          'rating': rating,
          'feedback': feedbackCtrl.text.trim(),
        },
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            queued
                ? 'Offline - feedback saved and will be sent automatically.'
                : 'Could not save feedback: $e',
          ),
          backgroundColor: queued ? Colors.orange : Colors.red,
        ),
      );
    }
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'scheduled':
        return Colors.blue;
      case 'confirmed':
        return Colors.green;
      case 'completed':
        return Colors.teal;
      case 'cancelled':
        return Colors.red;
      case 'rescheduled':
        return Colors.orange;
      case 'no_show':
        return Colors.grey;
      default:
        return Colors.grey;
    }
  }

  IconData _statusIcon(String status) {
    switch (status) {
      case 'scheduled':
        return Icons.schedule;
      case 'confirmed':
        return Icons.check_circle;
      case 'completed':
        return Icons.thumb_up;
      case 'cancelled':
        return Icons.cancel;
      case 'rescheduled':
        return Icons.update;
      case 'no_show':
        return Icons.person_off;
      default:
        return Icons.help;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).mySiteVisits),
        backgroundColor: Colors.blue.shade700,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            tooltip: AppLocalizations.of(context).refreshLabel,
            icon: const Icon(Icons.refresh),
            onPressed: _fetchVisits,
          ),
        ],
      ),
      body: Column(
        children: [
          // Filter chips
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _buildFilterChip(AppLocalizations.of(context).filterAll, 'all'),
                  const SizedBox(width: 8),
                  _buildFilterChip(AppLocalizations.of(context).statusScheduled, 'scheduled'),
                  const SizedBox(width: 8),
                  _buildFilterChip(AppLocalizations.of(context).statusConfirmed, 'confirmed'),
                  const SizedBox(width: 8),
                  _buildFilterChip(AppLocalizations.of(context).statusCompleted, 'completed'),
                  const SizedBox(width: 8),
                  _buildFilterChip(AppLocalizations.of(context).statusCancelled, 'cancelled'),
                ],
              ),
            ),
          ),
          // Visits list
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _visits.isEmpty
                ? Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.calendar_today,
                          size: 64,
                          color: Colors.grey.shade300,
                        ),
                        const SizedBox(height: 16),
                        Text(
                          AppLocalizations.of(context).noSiteVisits,
                          style: TextStyle(
                            color: Colors.grey.shade600,
                            fontSize: 16,
                          ),
                        ),
                        const SizedBox(height: 8),
                        TextButton.icon(
                          onPressed: () => context.pushReplacement('/book-site-visit'),
                          icon: const Icon(Icons.add),
                          label: Text(AppLocalizations.of(context).bookSiteVisit),
                        ),
                      ],
                    ),
                  )
                : RefreshIndicator(
                    onRefresh: _fetchVisits,
                    child: ListView.builder(
                      padding: const EdgeInsets.all(16),
                      itemCount: _visits.length,
                      itemBuilder: (context, index) {
                        final visit = _visits[index];
                        final String status =
                            (visit['status'] as String?) ?? 'unknown';
                        final String colonyName =
                            (visit['colony_name'] as String?) ?? 'N/A';
                        final String displayDate =
                            (visit['display_date'] as String?) ??
                            (visit['visit_date'] as String?) ??
                            '';
                        final String visitTime =
                            (visit['visit_time'] as String?) ?? '';
                        final String? agentName =
                            visit['agent_name'] as String?;
                        final int visitId = (visit['id'] is int)
                            ? parseInt(visit['id'])
                            : int.tryParse('${visit['id']}') ?? 0;
                        final bool isUpcoming = (visit['is_upcoming'] is bool)
                            ? visit['is_upcoming'] as bool
                            : false;

                        return Card(
                          margin: const EdgeInsets.only(bottom: 12),
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.all(12),
                                      decoration: BoxDecoration(
                                        color: _statusColor(
                                          status,
                                        ).withValues(alpha: 0.1),
                                        borderRadius: BorderRadius.circular(12),
                                      ),
                                      child: Icon(
                                        _statusIcon(status),
                                        color: _statusColor(status),
                                        size: 28,
                                      ),
                                    ),
                                    const SizedBox(width: 16),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Row(
                                            children: [
                                              Expanded(
                                                child: Text(
                                                  colonyName,
                                                  style: const TextStyle(
                                                    fontWeight: FontWeight.bold,
                                                    fontSize: 16,
                                                  ),
                                                ),
                                              ),
                                              Container(
                                                padding:
                                                    const EdgeInsets.symmetric(
                                                      horizontal: 10,
                                                      vertical: 4,
                                                    ),
                                                decoration: BoxDecoration(
                                                  color: _statusColor(
                                                    status,
                                                  ).withValues(alpha: 0.1),
                                                  borderRadius:
                                                      BorderRadius.circular(20),
                                                ),
                                                child: Text(
                                                  status[0].toUpperCase() +
                                                      status.substring(1),
                                                  style: TextStyle(
                                                    color: _statusColor(status),
                                                    fontSize: 12,
                                                    fontWeight: FontWeight.bold,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(height: 8),
                                          Row(
                                            children: [
                                              Icon(
                                                Icons.calendar_today,
                                                size: 14,
                                                color: Colors.grey.shade600,
                                              ),
                                              const SizedBox(width: 4),
                                              Text(
                                                displayDate,
                                                style: TextStyle(
                                                  color: Colors.grey.shade600,
                                                  fontSize: 13,
                                                ),
                                              ),
                                              const SizedBox(width: 16),
                                              Icon(
                                                Icons.access_time,
                                                size: 14,
                                                color: Colors.grey.shade600,
                                              ),
                                              const SizedBox(width: 4),
                                              Text(
                                                visitTime,
                                                style: TextStyle(
                                                  color: Colors.grey.shade600,
                                                  fontSize: 13,
                                                ),
                                              ),
                                            ],
                                          ),
                                          if (agentName != null) ...[
                                            const SizedBox(height: 6),
                                            Row(
                                              children: [
                                                Icon(
                                                  Icons.person,
                                                  size: 14,
                                                  color: Colors.grey.shade600,
                                                ),
                                                const SizedBox(width: 4),
                                                Text(
                                                  'Agent: $agentName',
                                                  style: TextStyle(
                                                    color: Colors.grey.shade600,
                                                    fontSize: 13,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ],
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                                if (isUpcoming &&
                                    (status == 'scheduled' ||
                                        status == 'confirmed' ||
                                        status == 'rescheduled')) ...[
                                  const Divider(height: 24),
                                  Wrap(
                                    alignment: WrapAlignment.end,
                                    spacing: 4,
                                    children: [
                                      if (_pendingSyncVisits.contains(visitId))
                                        Padding(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 8,
                                          ),
                                          child: Row(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              Icon(
                                                Icons.cloud_upload_outlined,
                                                size: 16,
                                                color: Colors.orange.shade800,
                                              ),
                                              const SizedBox(width: 4),
                                              Text(
                                                AppLocalizations.of(context).pendingSyncLabel,
                                                style: TextStyle(
                                                  fontSize: 12,
                                                  fontWeight: FontWeight.w600,
                                                  color: Colors.orange.shade800,
                                                ),
                                              ),
                                            ],
                                          ),
                                        )
                                      else
                                        TextButton.icon(
                                        onPressed: _busyVisitId == visitId
                                            ? null
                                            : (_checkedInVisits
                                                    .contains(visitId)
                                                ? () => _completeVisit(
                                                      visitId,
                                                    )
                                                : () => _checkIn(visitId)),
                                        icon: Icon(
                                          _checkedInVisits.contains(visitId)
                                              ? Icons.check_circle
                                              : Icons.my_location,
                                          size: 18,
                                        ),
                                        label: Text(
                                          _checkedInVisits.contains(visitId)
                                              ? AppLocalizations.of(context).completeVisit
                                              : AppLocalizations.of(context).checkIn,
                                        ),
                                        style: TextButton.styleFrom(
                                          foregroundColor:
                                              Colors.green.shade700,
                                        ),
                                      ),
                                      TextButton.icon(
                                        onPressed: () => _rescheduleVisit(visit),
                                        icon: const Icon(
                                          Icons.event_repeat_rounded,
                                          size: 18,
                                        ),
                                        label: Text(AppLocalizations.of(context).reschedule),
                                      ),
                                      TextButton.icon(
                                        onPressed: () => _cancelVisit(visitId),
                                        icon: const Icon(
                                          Icons.cancel,
                                          size: 18,
                                        ),
                                        label: Text(AppLocalizations.of(context).cancel),
                                        style: TextButton.styleFrom(
                                          foregroundColor: Colors.red,
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                                if (status == 'completed') ...[
                                  const Divider(height: 24),
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.end,
                                    children: [
                                      TextButton.icon(
                                        onPressed: () => _feedbackVisit(visit),
                                        icon: const Icon(
                                          Icons.star_border_rounded,
                                          size: 18,
                                        ),
                                        label: Text(AppLocalizations.of(context).rateVisit),
                                        style: TextButton.styleFrom(
                                          foregroundColor: Colors.amber.shade800,
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterChip(String label, String value) {
    final isSelected = _selectedFilter == value;
    return ChoiceChip(
      label: Text(label),
      selected: isSelected,
      onSelected: (selected) {
        if (selected) {
          setState(() => _selectedFilter = value);
          _fetchVisits();
        }
      },
      selectedColor: Colors.blue.shade100,
      backgroundColor: Colors.grey.shade100,
      labelStyle: TextStyle(
        color: isSelected ? Colors.blue.shade700 : Colors.black,
        fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
      ),
    );
  }
}
