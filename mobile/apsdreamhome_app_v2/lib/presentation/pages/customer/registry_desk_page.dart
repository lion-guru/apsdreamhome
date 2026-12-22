import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';

final registryDeskProvider = FutureProvider.autoDispose<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  final res = await api.get('/api/v2/mobile/registry/desk');
  return res;
});

class RegistryDeskPage extends ConsumerStatefulWidget {
  const RegistryDeskPage({super.key});

  @override
  ConsumerState<RegistryDeskPage> createState() => _RegistryDeskPageState();
}

class _RegistryDeskPageState extends ConsumerState<RegistryDeskPage> {
  final _w1NameCtrl = TextEditingController();
  final _w1PhoneCtrl = TextEditingController();
  final _w2NameCtrl = TextEditingController();
  final _w2PhoneCtrl = TextEditingController();
  final _notesCtrl = TextEditingController();

  String _selectedSro = 'SRO Sadar Gorakhpur (Near Collectorate)';
  bool _submitting = false;

  @override
  void dispose() {
    _w1NameCtrl.dispose();
    _w1PhoneCtrl.dispose();
    _w2NameCtrl.dispose();
    _w2PhoneCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  void _showBookingSheet(BuildContext context, List<dynamic> bookings, List<dynamic> sroList) {
    final l10n = AppLocalizations.of(context);
    if (sroList.isNotEmpty) {
      _selectedSro = sroList.first?.toString() ?? _selectedSro;
    }

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (modalCtx) {
        return StatefulBuilder(
          builder: (ctx, setModalState) {
            return Container(
              padding: EdgeInsets.only(
                top: 24,
                left: 20,
                right: 20,
                bottom: MediaQuery.of(modalCtx).viewInsets.bottom + 24,
              ),
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
              ),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Center(
                      child: Container(
                        width: 48,
                        height: 4,
                        decoration: BoxDecoration(
                          color: Colors.grey.shade300,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      l10n.bookSroSlot,
                      style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF0B194C)),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      l10n.bookSroSlotHint,
                      style: TextStyle(fontSize: 13, color: Colors.grey.shade600),
                    ),
                    const SizedBox(height: 16),
                    Text(l10n.subRegistrarOffice, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                    const SizedBox(height: 6),
                    DropdownButtonFormField<String>(
                      initialValue: _selectedSro,
                      isExpanded: true,
                      decoration: InputDecoration(
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                      ),
                      items: sroList.map((s) {
                        final str = s?.toString() ?? '';
                        return DropdownMenuItem(value: str, child: Text(str, style: const TextStyle(fontSize: 13)));
                      }).toList(),
                      onChanged: (val) {
                        if (val != null) setModalState(() => _selectedSro = val);
                      },
                    ),
                    const SizedBox(height: 14),
                    Text(l10n.witness1Details, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _w1NameCtrl,
                            decoration: InputDecoration(
                              hintText: l10n.fieldFullName,
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                              contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: TextField(
                            controller: _w1PhoneCtrl,
                            keyboardType: TextInputType.phone,
                            decoration: InputDecoration(
                              hintText: l10n.mobileNoHint,
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                              contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Text(l10n.witness2Details, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _w2NameCtrl,
                            decoration: InputDecoration(
                              hintText: l10n.fieldFullName,
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                              contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: TextField(
                            controller: _w2PhoneCtrl,
                            keyboardType: TextInputType.phone,
                            decoration: InputDecoration(
                              hintText: l10n.mobileNoHint,
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                              contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF0B194C),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        onPressed: _submitting
                            ? null
                            : () async {
                                if (_w1NameCtrl.text.trim().isEmpty || _w1PhoneCtrl.text.trim().isEmpty) {
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    SnackBar(content: Text(l10n.witness1Required)),
                                  );
                                  return;
                                }
                                Navigator.pop(modalCtx);
                                setState(() => _submitting = true);
                                try {
                                  final api = ApiService();
                                  final res = await api.post('/api/v2/mobile/registry/book', data: {
                                    'sro_office': _selectedSro,
                                    'witness_1_name': _w1NameCtrl.text.trim(),
                                    'witness_1_phone': _w1PhoneCtrl.text.trim(),
                                    'witness_2_name': _w2NameCtrl.text.trim(),
                                    'witness_2_phone': _w2PhoneCtrl.text.trim(),
                                    'notes': _notesCtrl.text.trim(),
                                  });
                                  if (!context.mounted) return;
                                  final msg = ((res as Map<String, dynamic>?)?['message'] ?? l10n.slotRequested).toString();
                                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                                  ref.invalidate(registryDeskProvider);
                                } catch (e) {
                                  if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.errorWith('$e'))));
                                } finally {
                                  if (mounted) setState(() => _submitting = false);
                                }
                              },
                        child: Text(l10n.confirmSroSlot, style: const TextStyle(fontWeight: FontWeight.w700, color: Colors.white)),
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final deskAsync = ref.watch(registryDeskProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(l10n.registryDeskTitle, style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            tooltip: l10n.refresh,
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(registryDeskProvider),
          ),
        ],
      ),
      body: deskAsync.when(
        loading: () => const Center(child: CircularProgressIndicator(color: Color(0xFFD4AF37))),
        error: (err, _) => Center(child: Text(l10n.errorWith('$err'))),
        data: (data) {
          final appointments = (data['appointments'] as List<dynamic>?) ?? [];
          final eligible = (data['eligible_bookings'] as List<dynamic>?) ?? [];
          final sroOffices = (data['sro_offices'] as List<dynamic>?) ?? [];
          final guidelines = (data['guidelines'] as List<dynamic>?) ?? [];

          return RefreshIndicator(
            color: const Color(0xFFD4AF37),
            onRefresh: () async => ref.invalidate(registryDeskProvider),
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                // Champagne Banner
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [Color(0xFF0B194C), Color(0xFF1E3A8A)],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: const Color(0xFFD4AF37).withValues(alpha: 0.2),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: const Icon(Icons.verified_user, color: Color(0xFFD4AF37), size: 24),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(l10n.officialSroRegistryDesk, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 16)),
                                Text(l10n.upRegisteredSaleDeed, style: const TextStyle(color: Colors.white70, fontSize: 12)),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const Divider(color: Colors.white24, height: 24),
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(l10n.stampDutyRate, style: const TextStyle(color: Colors.white60, fontSize: 11)),
                                Text(
                                  data['stamp_duty_rate']?.toString() ?? l10n.stampDutyFallback,
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(color: Color(0xFFD4AF37), fontWeight: FontWeight.w700, fontSize: 12),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          ElevatedButton.icon(
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFFD4AF37),
                              foregroundColor: const Color(0xFF0B194C),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                            ),
                            icon: const Icon(Icons.calendar_month, size: 16),
                            label: Text(l10n.bookSlot, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                            onPressed: () => _showBookingSheet(context, eligible, sroOffices),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 20),

                // Active Appointments
                Text(l10n.myRegistryAppointments, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16, color: Color(0xFF0B194C))),
                const SizedBox(height: 10),
                if (appointments.isEmpty)
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: Colors.grey.shade200),
                    ),
                    child: Row(
                      children: [
                        Icon(Icons.info_outline, color: Colors.grey.shade400, size: 28),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            l10n.noPendingSroAppointment,
                            style: const TextStyle(fontSize: 13, color: Colors.grey),
                          ),
                        ),
                      ],
                    ),
                  )
                else
                  ...appointments.map((a) {
                    final item = a as Map<String, dynamic>;
                    return Card(
                      margin: const EdgeInsets.only(bottom: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  item['appointment_token']?.toString() ?? 'REG-TOKEN',
                                  style: const TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF0B194C)),
                                ),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                  decoration: BoxDecoration(
                                    color: Colors.green.shade50,
                                    borderRadius: BorderRadius.circular(8),
                                    border: Border.all(color: Colors.green.shade300),
                                  ),
                                  child: Text(
                                    (item['status']?.toString() ?? 'requested').toUpperCase(),
                                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Colors.green.shade800),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            Text(l10n.officeLine(item['sro_office']?.toString() ?? 'SRO Sadar'), style: const TextStyle(fontSize: 13)),
                            Text(l10n.preferredDateLine(item['preferred_date_1']?.toString() ?? 'TBD'), style: const TextStyle(fontSize: 12, color: Colors.grey)),
                          ],
                        ),
                      ),
                    );
                  }),
                const SizedBox(height: 20),

                // Guidelines
                Text(l10n.requiredDocsGuidelines, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16, color: Color(0xFF0B194C))),
                const SizedBox(height: 10),
                ...guidelines.map((g) {
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(Icons.check_circle, color: Color(0xFFD4AF37), size: 18),
                        const SizedBox(width: 8),
                        Expanded(child: Text(g?.toString() ?? '', style: const TextStyle(fontSize: 13, height: 1.4))),
                      ],
                    ),
                  );
                }),
              ],
            ),
          );
        },
      ),
    );
  }
}
