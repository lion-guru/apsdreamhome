import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

/// Payslips — real salary slips from GET /self-service/payslips.
/// Tap a slip to download its PDF (authenticated) and share/save it.
class EmployeePayslipsPage extends ConsumerStatefulWidget {
  const EmployeePayslipsPage({super.key});

  @override
  ConsumerState<EmployeePayslipsPage> createState() =>
      _EmployeePayslipsPageState();
}

class _EmployeePayslipsPageState extends ConsumerState<EmployeePayslipsPage> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _slips = [];
  int? _downloadingId;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/self-service/payslips');
      final data = res['data'];
      final List<dynamic> raw;
      if (data is List) {
        raw = data;
      } else if (data is Map<String, dynamic>) {
        raw = (data['payslips'] as List?) ?? const [];
      } else {
        raw = const [];
      }
      if (!mounted) return;
      setState(() {
        _slips = raw
            .whereType<Map<dynamic, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        _loading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = AppLocalizations.current.empPayslipLoadError;
          _loading = false;
        });
      }
    }
  }

  String _money(dynamic v) {
    final n = double.tryParse('${v ?? ''}') ?? 0;
    return '₹${NumberFormat.decimalPattern('en_IN').format(n)}';
  }

  String _monthLabel(Map<String, dynamic> s) {
    final m = int.tryParse('${s['period_month'] ?? ''}') ?? 0;
    final y = int.tryParse('${s['period_year'] ?? ''}') ?? 0;
    if (m >= 1 && m <= 12 && y > 0) {
      return DateFormat('MMMM yyyy').format(DateTime(y, m));
    }
    return AppLocalizations.current.empPayslipFallback;
  }

  Future<void> _download(Map<String, dynamic> slip) async {
    final id = int.tryParse('${slip['id'] ?? ''}');
    if (id == null) return;
    setState(() => _downloadingId = id);
    try {
      final api = ref.read(apiServiceProvider);
      final result = await api.downloadPayslip(id);
      final bytes = result['bytes'];
      if (bytes is! List<int>) {
        throw Exception('Invalid payslip file');
      }
      final dir = await getTemporaryDirectory();
      final m = int.tryParse('${slip['period_month'] ?? ''}') ?? 0;
      final y = int.tryParse('${slip['period_year'] ?? ''}') ?? 0;
      final file = File('${dir.path}/Payslip_${y}_${m.toString().padLeft(2, '0')}.pdf');
      await file.writeAsBytes(bytes);
      if (!mounted) return;
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile(file.path)],
          subject:
              AppLocalizations.current.empPayslipShareSubject(
                  _monthLabel(slip)),
          text: AppLocalizations.current.empPayslipShareText(
              _monthLabel(slip)),
        ),
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
                AppLocalizations.current.empPayslipDownloadFailed),
            backgroundColor: AppTheme.errorColor,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _downloadingId = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.error_outline,
                size: 48, color: AppTheme.errorColor),
            const SizedBox(height: 12),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24),
              child: Text(_error!, textAlign: TextAlign.center),
            ),
            const SizedBox(height: 12),
            ElevatedButton(onPressed: _load, child: Text(l.retry)),
          ],
        ),
      );
    }
    if (_slips.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              const Icon(Icons.receipt_long_outlined,
                  size: 56, color: Color(0xFFBDBDBD)),
              const SizedBox(height: 12),
              Text(
                l.empPayslipEmptyTitle,
                style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimaryLight),
              ),
              const SizedBox(height: 6),
              Text(
                l.empPayslipEmptyHint,
                textAlign: TextAlign.center,
                style: const TextStyle(
                    fontSize: 13, color: AppTheme.textSecondaryLight),
              ),
            ],
          ),
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: _slips.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final s = _slips[index];
          final status = (s['status'] ?? '').toString();
          final isPaid = status.toLowerCase() == 'paid';
          final id = int.tryParse('${s['id'] ?? ''}');
          final busy = _downloadingId != null && _downloadingId == id;
          return Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFE8DFD0)),
            ),
            child: Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: AppTheme.primaryColor.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(Icons.receipt_long_outlined,
                      color: AppTheme.primaryColor, size: 22),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        _monthLabel(s),
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${l.empPayslipNet(_money(s['net_salary']))}'
                        '${s['paid_date'] != null ? ' · ${l.empPayslipPaid('${s['paid_date']}')}' : ''}',
                        style: const TextStyle(
                            fontSize: 12,
                            color: AppTheme.textSecondaryLight),
                      ),
                      if (status.isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Text(
                            statusLabel(AppLocalizations.of(context), status),
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w700,
                              color: isPaid
                                  ? AppTheme.successColor
                                  : const Color(0xFFB45309),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                // Payroll-run slips (source=payroll_items) have no PDF on
                // file yet — hide the download affordance entirely
                // rather than showing a permanently disabled button.
                if ((s['source'] ?? '').toString() == 'payroll_items')
                  const SizedBox.shrink()
                else
                IconButton(
                  onPressed: busy ? null : () => _download(s),
                  icon: busy
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: AppTheme.primaryColor),
                        )
                      : const Icon(Icons.download_rounded,
                          color: AppTheme.primaryColor),
                  tooltip: l.empPayslipDownloadPdf,
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

