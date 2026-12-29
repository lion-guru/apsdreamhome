import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';
import '../../../core/utils/parse_helpers.dart';

final _demandLettersProvider = FutureProvider<List<dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  // Errors propagate to the page error branch (no fake empty list).
  return await api.getDemandLetters();
});

class DemandLettersPage extends ConsumerStatefulWidget {
  const DemandLettersPage({super.key});

  @override
  ConsumerState<DemandLettersPage> createState() => _DemandLettersPageState();
}

class _DemandLettersPageState extends ConsumerState<DemandLettersPage> {
  String? _downloadingId;

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(_demandLettersProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).demandLettersTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: async.when(
        data: (items) {
          if (items.isEmpty) return _empty();
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(_demandLettersProvider),
            color: AppTheme.primaryColor,
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: items.length,
              separatorBuilder: (_, _) => const SizedBox(height: 12),
              itemBuilder: (context, i) => _card(context, items[i] as Map<String, dynamic>),
            ),
          );
        },
        loading: () => const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => _error(e.toString()),
      ),
    );
  }

  Widget _card(BuildContext context, Map<String, dynamic> d) {
    final l10n = AppLocalizations.of(context);
    final id = d['id']?.toString() ?? '';
    final letter = d['letter_number']?.toString() ?? 'DL-$id';
    final booking = d['booking_number']?.toString() ?? '';
    final colony = d['colony_name']?.toString() ?? '';
    final amount = parseDouble(d['amount']);
    final status = d['status']?.toString() ?? 'drafted';
    final due = d['due_date']?.toString() ?? '';
    final overdue = parseInt(d['overdue_days_calc']);
    final map = {'paid': Colors.green, 'sent': Colors.blue, 'overdue': Colors.red, 'drafted': Colors.grey, 'viewed': Colors.teal};
    final color = map[status] ?? Colors.grey;
    final dueDt = DateTime.tryParse(due);
    final nowD = DateTime.now();
    final isDueToday = dueDt != null &&
        dueDt.year == nowD.year &&
        dueDt.month == nowD.month &&
        dueDt.day == nowD.day;
    final overdueLabel = status != 'paid'
        ? (overdue > 0
            ? l10n.overdueDays('$overdue')
            : (isDueToday ? l10n.dueToday : ''))
        : '';
    return GestureDetector(
      onTap: () => _showDetail(context, id, letter),
      child: GlassCard(
      opacity: 0.08,
      blur: 8,
      padding: const EdgeInsets.all(16),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Container(width: 44, height: 44, decoration: BoxDecoration(color: AppTheme.primaryColor.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(12)), child: const Icon(Icons.request_page_rounded, color: AppTheme.primaryColor)),
          const SizedBox(width: 12),
          Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(letter, style: const TextStyle(fontWeight: FontWeight.w700)),
            Text('$booking${colony.isNotEmpty ? ' • $colony' : ''}', style: TextStyle(fontSize: 12, color: Colors.grey.shade600), maxLines: 1, overflow: TextOverflow.ellipsis),
          ])),
          Container(padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4), decoration: BoxDecoration(color: color.withValues(alpha: 0.15), borderRadius: BorderRadius.circular(20)), child: Text(statusLabel(AppLocalizations.of(context), status), style: TextStyle(color: color, fontWeight: FontWeight.w700, fontSize: 11))),
        ]),
        const SizedBox(height: 10),
        Row(children: [
          Text('₹${NumberFormat('#,##,###').format(amount)}', style: const TextStyle(fontWeight: FontWeight.w700, color: AppTheme.primaryColor)),
          const Spacer(),
          if (overdueLabel.isNotEmpty) Container(padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4), decoration: BoxDecoration(color: Colors.red.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(8)), child: Text(overdueLabel, style: const TextStyle(fontSize: 11, color: Colors.red, fontWeight: FontWeight.w600))),
        ]),
        if (due.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 6), child: Text(l10n.dueWithDate(due), style: TextStyle(fontSize: 12, color: Colors.grey.shade600))),
        const SizedBox(height: 10),
        SizedBox(width: double.infinity, child: OutlinedButton.icon(
          onPressed: (_downloadingId != null || id.isEmpty) ? null : () => _downloadPdf(context, id, letter),
          icon: _downloadingId == id
              ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2))
              : const Icon(Icons.picture_as_pdf, size: 18),
          label: Text(_downloadingId == id ? l10n.downloadingShort : l10n.viewPdf),
        )),
      ]),
      ),
    );
  }

  /// Letter detail sheet (endpoint existed; the card previously offered
  /// only the PDF button with no way to read the letter first).
  void _showDetail(BuildContext context, String id, String letterLabel) {
    if (id.isEmpty) return;
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => FutureBuilder<Map<String, dynamic>>(
        future: ApiService().getDemandLetterDetail(id),
        builder: (ctx, snap) {
          if (snap.connectionState == ConnectionState.waiting) {
            return const Padding(
              padding: EdgeInsets.all(48),
              child: Center(child: CircularProgressIndicator()),
            );
          }
          if (snap.hasError || snap.data == null) {
            return Padding(
              padding: const EdgeInsets.all(24),
              child: Text(AppLocalizations.of(ctx).letterDetailsLoadFailed),
            );
          }
          final d = snap.data!;
          final l10n = AppLocalizations.of(ctx);
          String row(String label, dynamic v) {
            final s = v?.toString() ?? '';
            if (s.isEmpty) return '';
            return '$label: $s\n';
          }

          final amount = parseDouble(d['amount']);
          return Padding(
            padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  (d['letter_number'] ?? letterLabel).toString(),
                  style: const TextStyle(
                      fontSize: 18, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 12),
                Text(
                  '${row(l10n.labelBooking, d['booking_number'])}'
                  '${row(l10n.colonyLabel, d['colony_name'])}'
                  '${row(l10n.amountLabel, amount > 0 ? '₹${amount.toStringAsFixed(0)}' : '')}'
                  '${row(l10n.dueDateLabel, d['due_date'])}'
                  '${row(l10n.statusLabel, d['status'])}'
                  '${row(l10n.overdueShort, (parseInt(d['overdue_days_calc']) > 0) ? l10n.daysCount('${parseInt(d['overdue_days_calc'])}') : '')}',
                  style: TextStyle(
                      fontSize: 14, color: Colors.grey.shade700, height: 1.6),
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    onPressed: () {
                      Navigator.of(ctx).pop();
                      _downloadPdf(context, id, letterLabel);
                    },
                    icon: const Icon(Icons.picture_as_pdf, size: 18),
                    label: Text(l10n.viewPdf),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _empty() => Center(child: Padding(padding: const EdgeInsets.all(24), child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [Icon(Icons.mail_outline, size: 56, color: Colors.grey.shade400), const SizedBox(height: 12), Text(AppLocalizations.of(context).noDemandLetters), const SizedBox(height: 12), ElevatedButton(onPressed: () => ref.invalidate(_demandLettersProvider), child: Text(AppLocalizations.of(context).refresh))])));
  Widget _error(String e) => Center(child: Padding(padding: const EdgeInsets.all(24), child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [Text(e, textAlign: TextAlign.center), const SizedBox(height: 12), ElevatedButton(onPressed: () => ref.invalidate(_demandLettersProvider), child: Text(AppLocalizations.of(context).retry))])));

  /// Download the letter PDF with the Bearer token (browser launch could
  /// never authenticate), then share/save via the system sheet — same
  /// pattern as the payslip download.
  Future<void> _downloadPdf(BuildContext context, String id, String letter) async {
    final l10n = AppLocalizations.of(context);
    setState(() => _downloadingId = id);
    try {
      final result = await ApiService().downloadDemandLetterPdf(id);
      final bytes = result['bytes'];
      if (bytes is! List<int>) throw Exception(l10n.invalidPdfFile);
      final dir = await getTemporaryDirectory();
      final safe = letter.replaceAll(RegExp(r'[^A-Za-z0-9._-]'), '_');
      final file = File('${dir.path}/$safe.pdf');
      await file.writeAsBytes(bytes);
      if (!context.mounted) return;
      await SharePlus.instance.share(
        ShareParams(files: [XFile(file.path)], subject: letter, text: l10n.demandLetterShareText(letter)),
      );
    } catch (_) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.pdfDownloadFailed), backgroundColor: AppTheme.errorColor));
    } finally {
      if (mounted) setState(() => _downloadingId = null);
    }
  }
}

