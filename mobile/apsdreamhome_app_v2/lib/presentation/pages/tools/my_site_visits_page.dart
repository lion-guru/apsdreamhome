import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/services/api_service.dart';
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
        setState(() {
          _visits = data.cast<Map<String, dynamic>>();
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
            content: Text('Failed to load visits: $e'),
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
        title: const Text('Cancel Visit'),
        content: const Text('Are you sure you want to cancel this site visit?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('No'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            child: const Text('Yes, Cancel'),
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
          const SnackBar(
            content: Row(
              children: [
                Icon(Icons.check_circle, color: Colors.white),
                SizedBox(width: 8),
                Text('Visit cancelled successfully'),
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
                (resData['error'] ?? resData['message'] ?? 'Cancel failed')
                    .toString()),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Cancel failed: $e'),
          backgroundColor: Colors.red,
        ),
      );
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
        slotError = 'Could not load slots';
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
                const Text('Reschedule Visit',
                    style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
                const SizedBox(height: 14),
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: const Icon(Icons.calendar_today_outlined),
                  title: Text(
                      '${selectedDate.day}/${selectedDate.month}/${selectedDate.year}'),
                  subtitle: const Text('Tap to change date'),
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
                  const Text('No slots available for this date. Try another date.')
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
                    child: const Text('Confirm Reschedule'),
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
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Visit rescheduled. The team has been notified.'),
          backgroundColor: Colors.green,
        ));
        _fetchVisits();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
                res['error']?.toString() ?? res['message']?.toString() ?? 'Could not reschedule'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Could not reschedule: $e'), backgroundColor: Colors.red),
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
          title: const Text('Rate your site visit'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(5, (i) {
                  return IconButton(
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
                decoration: const InputDecoration(
                  labelText: 'Your feedback (optional)',
                  hintText: 'How was the visit?',
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
                onPressed: () => Navigator.pop(ctx, false),
                child: const Text('Cancel')),
            ElevatedButton(
              onPressed: rating == 0 ? null : () => Navigator.pop(ctx, true),
              child: const Text('Submit'),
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
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Thanks! Your feedback was saved.'),
          backgroundColor: Colors.green,
        ));
        _fetchVisits();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Could not save feedback'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Could not save feedback: $e'), backgroundColor: Colors.red),
        );
      }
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
        title: const Text('My Site Visits'),
        backgroundColor: Colors.blue.shade700,
        foregroundColor: Colors.white,
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _fetchVisits),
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
                  _buildFilterChip('All', 'all'),
                  const SizedBox(width: 8),
                  _buildFilterChip('Scheduled', 'scheduled'),
                  const SizedBox(width: 8),
                  _buildFilterChip('Confirmed', 'confirmed'),
                  const SizedBox(width: 8),
                  _buildFilterChip('Completed', 'completed'),
                  const SizedBox(width: 8),
                  _buildFilterChip('Cancelled', 'cancelled'),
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
                          'No ${_selectedFilter == 'all' ? '' : '$_selectedFilter '}site visits',
                          style: TextStyle(
                            color: Colors.grey.shade600,
                            fontSize: 16,
                          ),
                        ),
                        const SizedBox(height: 8),
                        TextButton.icon(
                          onPressed: () => Navigator.pushReplacementNamed(
                            context,
                            '/book-site-visit',
                          ),
                          icon: const Icon(Icons.add),
                          label: const Text('Book a Site Visit'),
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
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.end,
                                    children: [
                                      TextButton.icon(
                                        onPressed: () => _rescheduleVisit(visit),
                                        icon: const Icon(
                                          Icons.event_repeat_rounded,
                                          size: 18,
                                        ),
                                        label: const Text('Reschedule'),
                                      ),
                                      TextButton.icon(
                                        onPressed: () => _cancelVisit(visitId),
                                        icon: const Icon(
                                          Icons.cancel,
                                          size: 18,
                                        ),
                                        label: const Text('Cancel'),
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
                                        label: const Text('Rate Visit'),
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
