import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

final associateComplaintsProvider =
    FutureProvider<List<Map<String, dynamic>>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/api/v2/mobile/associate/complaints');
  if (res['success'] == true && res['data'] is Map) {
    final tickets = (res['data'] as Map)['tickets'];
    if (tickets is List) {
      return tickets
          .whereType<Map<dynamic, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    }
  }
  throw Exception(res['error']?.toString() ??
      AppLocalizations.current.assocCompLoadFailed);
});

/// Support tickets assigned to this associate (web parity:
/// /associate/complaints, read-only v1 — replies stay on the admin
/// ticket desk, exactly like the web portal).
class AssociateComplaintsPage extends ConsumerWidget {
  const AssociateComplaintsPage({super.key});

  Color _priorityColor(String p) {
    switch (p.toLowerCase()) {
      case 'urgent':
      case 'critical':
      case 'high':
        return Colors.red.shade600;
      case 'medium':
        return Colors.orange.shade700;
      default:
        return Colors.grey.shade600;
    }
  }

  Chip _chip(String label, Color color) => Chip(
        label: Text(label, style: const TextStyle(fontSize: 10)),
        backgroundColor: color.withValues(alpha: 0.12),
        side: BorderSide.none,
        visualDensity: VisualDensity.compact,
      );

  void _showDetail(BuildContext context, Map<String, dynamic> t) {
    final l10n = AppLocalizations.of(context);
    final phone = t['customer_phone']?.toString() ?? '';
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(t['subject']?.toString() ?? l10n.assocCompTicketFallback,
                    style: const TextStyle(
                        fontSize: 17, fontWeight: FontWeight.w700)),
                const SizedBox(height: 6),
                Text(
                    '${t['ticket_number']?.toString() ?? ''} · ${t['customer_name']?.toString() ?? ''}',
                    style:
                        TextStyle(color: Colors.grey.shade600, fontSize: 13)),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 8,
                  children: [
                    _chip(t['priority']?.toString() ?? '—',
                        _priorityColor(t['priority']?.toString() ?? '')),
                    _chip(
                        t['status']?.toString() ?? '—',
                        (t['status']?.toString().toLowerCase() ?? '') == 'open'
                            ? Colors.blue
                            : Colors.green),
                    if ((t['category']?.toString() ?? '').isNotEmpty)
                      _chip(t['category']!.toString(), Colors.grey),
                  ],
                ),
                const SizedBox(height: 16),
                Text(t['message']?.toString() ?? '',
                    style: const TextStyle(fontSize: 14, height: 1.5)),
                const SizedBox(height: 16),
                if ((t['booking_id']?.toString() ?? '').isNotEmpty)
                  Text(l10n.assocCompBookingId('${t['booking_id']}'),
                      style: TextStyle(color: Colors.grey.shade700)),
                if ((t['sla_deadline']?.toString() ?? '').isNotEmpty)
                  Text(
                      '${l10n.assocCompSlaDeadline('${t['sla_deadline']}')}'
                      '${(t['sla_breached']?.toString() == '1' || t['sla_breached'] == true) ? ' ${l10n.assocCompSlaBreached}' : ''}',
                      style: TextStyle(color: Colors.grey.shade700)),
                const SizedBox(height: 20),
                if (phone.isNotEmpty)
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      icon: const Icon(Icons.call, size: 18),
                      label: Text(l10n.assocCompCallCustomer(phone)),
                      onPressed: () => launchUrl(Uri.parse('tel:$phone')),
                    ),
                  ),
                const SizedBox(height: 10),
                Text(
                  l10n.assocCompReadOnlyNote,
                  style: const TextStyle(color: Colors.grey, fontSize: 12),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final ticketsAsync = ref.watch(associateComplaintsProvider);
    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(l10n.assocCompTitle,
            style: const TextStyle(
                fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            tooltip: l10n.refresh,
            onPressed: () => ref.invalidate(associateComplaintsProvider),
          ),
        ],
      ),
      body: ticketsAsync.when(
        loading: () => const Center(
            child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(l10n.errorWith('$e'), textAlign: TextAlign.center),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: () => ref.refresh(associateComplaintsProvider),
                  child: Text(l10n.retry),
                ),
              ],
            ),
          ),
        ),
        data: (tickets) {
          if (tickets.isEmpty) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.flag_outlined,
                        size: 72, color: Colors.grey.shade400),
                    const SizedBox(height: 16),
                    Text(l10n.assocCompEmptyTitle,
                        style: const TextStyle(
                            fontSize: 16, fontWeight: FontWeight.w600)),
                    const SizedBox(height: 8),
                    Text(
                      l10n.assocCompEmptyHint,
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Colors.grey.shade600),
                    ),
                  ],
                ),
              ),
            );
          }
          return RefreshIndicator(
            color: AppTheme.primaryColor,
            onRefresh: () async =>
                ref.invalidate(associateComplaintsProvider),
            child: ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: tickets.length,
              itemBuilder: (context, index) {
                final t = tickets[index];
                return Card(
                  margin: const EdgeInsets.only(bottom: 10),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12)),
                  child: ListTile(
                    leading: Icon(Icons.flag_outlined,
                        color: _priorityColor(
                            t['priority']?.toString() ?? '')),
                    title:
                        Text(t['subject']?.toString() ?? l10n.assocCompTicketFallback),
                    subtitle: Text(
                        '${t['ticket_number']?.toString() ?? ''} · ${t['customer_name']?.toString() ?? ''} · ${t['created_at']?.toString() ?? ''}'),
                    trailing: _chip(
                        t['status']?.toString() ?? '—',
                        (t['status']?.toString().toLowerCase() ?? '') == 'open'
                            ? Colors.blue
                            : Colors.green),
                    onTap: () => _showDetail(context, t),
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}
