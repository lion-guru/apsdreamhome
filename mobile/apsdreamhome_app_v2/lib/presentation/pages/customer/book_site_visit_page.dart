import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/services/offline_queue_service.dart';
import '../../../core/utils/parse_helpers.dart';

class BookSiteVisitPage extends StatefulWidget {
  final int? initialColonyId;
  const BookSiteVisitPage({super.key, this.initialColonyId});

  @override
  State<BookSiteVisitPage> createState() => _BookSiteVisitPageState();
}

class _BookSiteVisitPageState extends State<BookSiteVisitPage> {
  final _nameController = TextEditingController();
  final _phoneController = TextEditingController();
  final _pickupAddressController = TextEditingController();
  final _notesController = TextEditingController();

  int _selectedColonyId = 0;
  DateTime _selectedDate = DateTime.now().add(const Duration(days: 1));
  String _selectedSlot = '10:00 AM';
  bool _pickupRequired = false;
  String _selectedPickupPoint = 'Gorakhpur Railway Station';
  bool _isSubmitting = false;

  // Colonies come from the API (real DB ids/names). The previous
  // hardcoded list (ids 1-7, invented names) sent mismatched
  // colony_id values on every booking from this page.
  List<Map<String, dynamic>> _colonies = [];
  bool _coloniesLoading = true;
  String? _coloniesError;

  final List<String> _timeSlots = ['10:00 AM', '12:00 PM', '02:30 PM', '04:30 PM'];
  final List<String> _pickupPoints = [
    'Gorakhpur Railway Station',
    'Gorakhpur Airport (GOP)',
    'Mohaddipur Chauraha',
    'Asuran Chowk',
    'Karamha / Bargadwa',
    'Custom Address',
  ];

  @override
  void initState() {
    super.initState();
    _loadColonies();
  }

  Future<void> _loadColonies() async {
    if (mounted) {
      setState(() {
        _coloniesLoading = true;
        _coloniesError = null;
      });
    }
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.get('/colonies');
      final raw = res['data'] ?? res['colonies'];
      final list = raw is List
          ? raw
              .whereType<Map<dynamic, dynamic>>()
              .map((e) => Map<String, dynamic>.from(e))
              .where((c) =>
                  parseInt(c['id']) > 0 &&
                  (c['name']?.toString().trim().isNotEmpty ?? false))
              .toList()
          : <Map<String, dynamic>>[];
      if (!mounted) return;
      if (list.isEmpty) {
        setState(() {
          _coloniesLoading = false;
          _coloniesError = 'Abhi koi colony available nahi hai.';
        });
        return;
      }
      final wanted = widget.initialColonyId;
      final hasWanted =
          wanted != null && list.any((c) => parseInt(c['id']) == wanted);
      setState(() {
        _colonies = list;
        _coloniesLoading = false;
        _selectedColonyId = hasWanted ? wanted : parseInt(list.first['id']);
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _coloniesLoading = false;
        _coloniesError =
            'Colonies load nahi hui. Internet check karke retry karein.';
      });
    }
  }

  @override
  void dispose() {
    _nameController.dispose();
    _phoneController.dispose();
    _pickupAddressController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _submitBooking() async {
    final name = _nameController.text.trim();
    final phone = _phoneController.text.trim();

    if (name.isEmpty || phone.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).namePhoneRequired)),
      );
      return;
    }

    if (_selectedColonyId <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
            content: Text(_coloniesError ??
                'Pehle colony select karein (colonies load hone ka wait karein)')),
      );
      return;
    }

    setState(() => _isSubmitting = true);
    final api = ApiService();
    AppConstants.initBaseUrl();

    final pickupLocation = _selectedPickupPoint == 'Custom Address'
        ? _pickupAddressController.text.trim()
        : _selectedPickupPoint;

    final dateStr = DateFormat('yyyy-MM-dd').format(_selectedDate);
    final bookingPayload = {
      'colony_id': _selectedColonyId,
      'visitor_name': name,
      'visitor_phone': phone,
      'visit_date': dateStr,
      'visit_time': _selectedSlot,
      'pickup_required': _pickupRequired ? 1 : 0,
      'pickup_location': _pickupRequired ? pickupLocation : '',
      'notes': _notesController.text.trim(),
    };
    try {
      final res = await api.post(
        '/api/v2/mobile/site-visits/book',
        data: bookingPayload,
      );

      if (mounted) {
        showDialog(
          context: context,
          builder: (ctx) => AlertDialog(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
            title: Row(
              children: [
                const Icon(Icons.check_circle, color: Color(0xFF10B981), size: 28),
                const SizedBox(width: 10),
                Text(AppLocalizations.of(context).visitScheduled, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
              ],
            ),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  (res['message'] as String?) ?? 'Your free site visit has been scheduled.',
                  style: const TextStyle(fontSize: 14),
                ),
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFAF7F0),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: const Color(0xFFE8DFD0)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(AppLocalizations.of(context).visitDateLine(dateStr, _selectedSlot), style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                      if (_pickupRequired) ...[
                        const SizedBox(height: 4),
                        Text(AppLocalizations.of(context).pickupLine(pickupLocation), style: const TextStyle(fontSize: 13, color: Color(0xFF0B194C))),
                      ],
                    ],
                  ),
                ),
              ],
            ),
            actions: [
              TextButton(
                onPressed: () {
                  Navigator.pop(ctx);
                  Navigator.pop(context);
                },
                child: Text(AppLocalizations.of(context).ok, style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
              ),
            ],
          ),
        );
      }
    } catch (e) {
      final queued = await OfflineQueueService().enqueueIfOffline(
        entityType: 'site_visit_book',
        entityId: DateTime.now().millisecondsSinceEpoch.toString(),
        data: bookingPayload,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            queued
                ? 'Offline - visit request saved. It will be sent automatically.'
                : 'Booking error: $e',
          ),
          backgroundColor: queued ? Colors.orange : null,
        ),
      );
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).bookVisitTitle, style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            icon: const Icon(Icons.history),
            tooltip: AppLocalizations.of(context).myVisits,
            onPressed: () => context.push('/site-visits'),
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Trust Banner
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFF0B194C), Color(0xFF1E3A8A)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(16),
                boxShadow: [
                  BoxShadow(color: const Color(0xFF0B194C).withValues(alpha: 0.2), blurRadius: 10, offset: const Offset(0, 4)),
                ],
              ),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFD4AF37).withValues(alpha: 0.2),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.handshake_outlined, color: Color(0xFFD4AF37), size: 28),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          AppLocalizations.of(context).freeGuidedVisit,
                          style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 16),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          AppLocalizations.of(context).freeGuidedVisitHint,
                          style: const TextStyle(color: Colors.white70, fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),

            // Select Township
            _buildSectionHeader(AppLocalizations.of(context).sectionSelectTownship),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFE8DFD0)),
              ),
              child: _coloniesLoading
                  ? Padding(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      child: Row(
                        children: [
                          const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2)),
                          const SizedBox(width: 10),
                          Flexible(
                            child: Text(AppLocalizations.of(context).coloniesLoading,
                                style: const TextStyle(
                                    fontSize: 14, color: Color(0xFF0B194C))),
                          ),
                        ],
                      ),
                    )
                  : _coloniesError != null
                      ? Row(
                          children: [
                            Expanded(
                              child: Text(_coloniesError!,
                                  style: const TextStyle(
                                      fontSize: 13, color: Colors.red)),
                            ),
                            TextButton(
                              onPressed: _loadColonies,
                              child: Text(AppLocalizations.of(context).retry),
                            ),
                          ],
                        )
                      : DropdownButtonHideUnderline(
                          child: DropdownButton<int>(
                            isExpanded: true,
                            value: _selectedColonyId,
                            items: _colonies.map((c) {
                              return DropdownMenuItem<int>(
                                value: parseInt(c['id']),
                                child: Text(c['name'] as String,
                                    style: const TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w600,
                                        color: Color(0xFF0B194C))),
                              );
                            }).toList(),
                            onChanged: (val) {
                              if (val != null) {
                                setState(() => _selectedColonyId = val);
                              }
                            },
                          ),
                        ),
            ),
            const SizedBox(height: 20),

            // Date & Time
            _buildSectionHeader(AppLocalizations.of(context).sectionDateTime),
            Row(
              children: [
                Expanded(
                  child: MergeSemantics(
                    child: InkWell(
                      onTap: () async {
                        final picked = await showDatePicker(
                          context: context,
                          initialDate: _selectedDate,
                          firstDate: DateTime.now(),
                          lastDate: DateTime.now().add(const Duration(days: 60)),
                        );
                        if (picked != null) setState(() => _selectedDate = picked);
                      },
                      child: Container(
                        constraints: const BoxConstraints(minHeight: 48),
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: const Color(0xFFE8DFD0)),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(DateFormat('dd MMM yyyy').format(_selectedDate), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                            const Icon(Icons.calendar_today, size: 18, color: Color(0xFF0B194C)),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Wrap(
              spacing: 8,
              children: _timeSlots.map((slot) {
                final isSel = _selectedSlot == slot;
                return ChoiceChip(
                  label: Text(slot),
                  selected: isSel,
                  onSelected: (val) {
                    if (val) setState(() => _selectedSlot = slot);
                  },
                  selectedColor: const Color(0xFF0B194C),
                  backgroundColor: Colors.white,
                  labelStyle: TextStyle(
                    color: isSel ? const Color(0xFFD4AF37) : const Color(0xFF1E293B),
                    fontWeight: FontWeight.w700,
                    fontSize: 12,
                  ),
                  side: BorderSide(color: isSel ? const Color(0xFF0B194C) : const Color(0xFFE8DFD0)),
                );
              }).toList(),
            ),
            const SizedBox(height: 20),

            // Pickup Option
            _buildSectionHeader(AppLocalizations.of(context).sectionPickup),
            Container(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFE8DFD0)),
              ),
              child: Material(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                child: SwitchListTile(
                  title: Text(AppLocalizations.of(context).pickupQuestion, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Color(0xFF0B194C))),
                  subtitle: Text(AppLocalizations.of(context).pickupHint, style: const TextStyle(fontSize: 11, color: Colors.grey)),
                  value: _pickupRequired,
                  activeThumbColor: const Color(0xFF0B194C),
                  onChanged: (val) => setState(() => _pickupRequired = val),
                ),
              ),
            ),
            if (_pickupRequired) ...[
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE8DFD0)),
                ),
                child: DropdownButtonHideUnderline(
                  child: DropdownButton<String>(
                    isExpanded: true,
                    value: _selectedPickupPoint,
                    items: _pickupPoints.map((pt) {
                      return DropdownMenuItem<String>(
                        value: pt,
                        child: Text(pt, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w500)),
                      );
                    }).toList(),
                    onChanged: (val) {
                      if (val != null) setState(() => _selectedPickupPoint = val);
                    },
                  ),
                ),
              ),
              if (_selectedPickupPoint == 'Custom Address') ...[
                const SizedBox(height: 10),
                TextField(
                  controller: _pickupAddressController,
                  decoration: InputDecoration(
                    hintText: AppLocalizations.of(context).pickupAddressHint,
                    filled: true,
                    fillColor: Colors.white,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFE8DFD0))),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                  ),
                ),
              ],
            ],
            const SizedBox(height: 20),

            // Visitor Information
            _buildSectionHeader(AppLocalizations.of(context).sectionVisitorDetails),
            TextField(
              controller: _nameController,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).fullNameLabel,
                filled: true,
                fillColor: Colors.white,
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFE8DFD0))),
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _phoneController,
              keyboardType: TextInputType.phone,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).mobileWhatsappLabel,
                filled: true,
                fillColor: Colors.white,
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFE8DFD0))),
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              ),
            ),
            const SizedBox(height: 24),

            // Submit Button
            SizedBox(
              width: double.infinity,
              height: 52,
              child: ElevatedButton.icon(
                onPressed: _isSubmitting ? null : _submitBooking,
                icon: const Icon(Icons.directions_car_filled),
                label: _isSubmitting
                    ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Color(0xFFD4AF37), strokeWidth: 2))
                    : Text(AppLocalizations.of(context).confirmFreeVisit, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0B194C),
                  foregroundColor: const Color(0xFFD4AF37),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  elevation: 2,
                ),
              ),
            ),
            const SizedBox(height: 16),

            // Instant WhatsApp Hotline Callout
            Center(
              child: InkWell(
                onTap: () async {
                  final uri = Uri.parse('https://wa.me/919277121112?text=Hello%20APS%20Dream%20Home,%20I%20want%20to%20book%20a%20site%20visit.');
                  if (await canLaunchUrl(uri)) await launchUrl(uri, mode: LaunchMode.externalApplication);
                },
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.chat, color: Color(0xFF25D366), size: 18),
                    SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        'Need urgent booking? WhatsApp +91 9277121112',
                        style: TextStyle(color: Color(0xFF0B194C), fontWeight: FontWeight.w600, fontSize: 13),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }

  Widget _buildSectionHeader(String title) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Text(
        title,
        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Color(0xFF0B194C)),
      ),
    );
  }
}
