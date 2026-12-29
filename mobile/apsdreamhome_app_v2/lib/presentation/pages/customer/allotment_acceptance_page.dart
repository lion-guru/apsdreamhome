import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:path_provider/path_provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/parse_helpers.dart';

final allotmentListProvider = FutureProvider.autoDispose<Map<String, dynamic>>((
  ref,
) async {
  final api = ApiService();
  final res = await api.get('/api/v2/mobile/allotments');
  return res;
});

class AllotmentAcceptancePage extends ConsumerStatefulWidget {
  const AllotmentAcceptancePage({super.key});

  @override
  ConsumerState<AllotmentAcceptancePage> createState() =>
      _AllotmentAcceptancePageState();
}

class _AllotmentAcceptancePageState
    extends ConsumerState<AllotmentAcceptancePage> {
  final _otpCtrl = TextEditingController();
  bool _submitting = false;
  int? _downloadingId;

  Future<void> _downloadLetter(int allotmentId) async {
    if (allotmentId <= 0 || _downloadingId != null) return;
    setState(() => _downloadingId = allotmentId);
    try {
      final result = await ApiService().downloadAllotmentLetter(allotmentId);
      final bytes = result['bytes'];
      if (bytes is! List<int> || bytes.isEmpty) {
        throw Exception('Empty letter file');
      }
      final dir = await getTemporaryDirectory();
      final file = File('${dir.path}/Allotment-Letter-$allotmentId.pdf');
      await file.writeAsBytes(bytes);
      if (!mounted) return;
      final launched = await launchUrl(
        Uri.file(file.path),
        mode: LaunchMode.externalApplication,
      );
      if (!launched && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).noAppToOpenFile)),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              AppLocalizations.of(context).allotmentDownloadError,
            ),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _downloadingId = null);
    }
  }

  @override
  void dispose() {
    _otpCtrl.dispose();
    super.dispose();
  }

  void _showAcceptanceDialog(
    BuildContext context,
    int allotmentId,
    String plotNumber,
  ) {
    _otpCtrl.clear();
    showDialog(
      context: context,
      builder: (dialogCtx) {
        return StatefulBuilder(
          builder: (ctx, setDialogState) {
            return AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(20),
              ),
              title: Text(
                'Accept Allotment: $plotNumber',
                style: const TextStyle(
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF0B194C),
                ),
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    AppLocalizations.of(context).otpDialogHint,
                    style: const TextStyle(fontSize: 13, color: Colors.grey),
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    controller: _otpCtrl,
                    keyboardType: TextInputType.number,
                    maxLength: 6,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context).sixDigitOtpLabel,
                      hintText: '123456',
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                  ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(dialogCtx),
                  child: const Text(
                    'Cancel',
                    style: TextStyle(color: Colors.grey),
                  ),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0B194C),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  onPressed: _submitting
                      ? null
                      : () async {
                          if (_otpCtrl.text.trim().length < 4) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(AppLocalizations.of(context).invalidOtp),
                              ),
                            );
                            return;
                          }
                          Navigator.pop(dialogCtx);
                          setState(() => _submitting = true);
                          try {
                            final api = ApiService();
                            final res = await api.post(
                              '/api/v2/mobile/allotments/accept',
                              data: {
                                'allotment_id': allotmentId,
                                'otp': _otpCtrl.text.trim(),
                              },
                            );
                            if (!context.mounted) return;
                            final msg =
                                ((res as Map<String, dynamic>?)?['message'] ??
                                        AppLocalizations.of(context).allotmentAccepted)
                                    .toString();
                            ScaffoldMessenger.of(
                              context,
                            ).showSnackBar(SnackBar(content: Text(msg)));
                            ref.invalidate(allotmentListProvider);
                          } catch (e) {
                            if (context.mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
                              );
                            }
                          } finally {
                            if (mounted) setState(() => _submitting = false);
                          }
                        },
                  child: Text(
                    AppLocalizations.of(context).authenticateSign,
                    style: const TextStyle(
                      fontWeight: FontWeight.w700,
                      color: Colors.white,
                    ),
                  ),
                ),
              ],
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final listAsync = ref.watch(allotmentListProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(
          AppLocalizations.of(context).digitalAllotmentDesk,
          style: const TextStyle(
            fontWeight: FontWeight.w700,
            color: Color(0xFF0B194C),
          ),
        ),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            tooltip: AppLocalizations.of(context).refreshLabel,
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(allotmentListProvider),
          ),
        ],
      ),
      body: listAsync.when(
        loading: () => const Center(
          child: CircularProgressIndicator(color: Color(0xFFD4AF37)),
        ),
        error: (err, _) => Center(child: Text(AppLocalizations.current.genericErrorWithDetails('$err'))),
        data: (data) {
          final allotments = (data['allotments'] as List<dynamic>?) ?? [];

          return RefreshIndicator(
            color: const Color(0xFFD4AF37),
            onRefresh: () async => ref.invalidate(allotmentListProvider),
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                // Info Banner
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                      color: const Color(0xFFD4AF37).withValues(alpha: 0.3),
                    ),
                  ),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: const Color(
                            0xFFD4AF37,
                          ).withValues(alpha: 0.15),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.description,
                          color: Color(0xFF0B194C),
                          size: 24,
                        ),
                      ),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              AppLocalizations.of(context).officialAllotmentLetter,
                              style: const TextStyle(
                                fontWeight: FontWeight.w800,
                                fontSize: 15,
                                color: Color(0xFF0B194C),
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              AppLocalizations.of(context).allotmentLetterHint,
                              style: const TextStyle(
                                fontSize: 12,
                                color: Colors.grey,
                                height: 1.3,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 20),

                Text(
                  AppLocalizations.of(context).myAllotmentCertificates,
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: 16,
                    color: Color(0xFF0B194C),
                  ),
                ),
                const SizedBox(height: 12),

                ...allotments.map((a) {
                  final item = a as Map<String, dynamic>;
                  final allotmentId = parseInt(item['id']);
                  final status = item['status']?.toString() ?? 'pending';
                  final isAllotted = status == 'allotted';

                  return Card(
                    margin: const EdgeInsets.only(bottom: 16),
                    elevation: 1,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Plot ${item['plot_number']?.toString() ?? 'Plot'}',
                                style: const TextStyle(
                                  fontWeight: FontWeight.w800,
                                  fontSize: 18,
                                  color: Color(0xFF0B194C),
                                ),
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: isAllotted
                                      ? Colors.green.shade50
                                      : const Color(
                                          0xFFD4AF37,
                                        ).withValues(alpha: 0.15),
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(
                                    color: isAllotted
                                        ? Colors.green.shade300
                                        : const Color(0xFFD4AF37),
                                  ),
                                ),
                                child: Text(
                                  isAllotted
                                      ? AppLocalizations.of(context).allottedSigned
                                      : AppLocalizations.of(context).pendingAcceptance,
                                  style: TextStyle(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                    color: isAllotted
                                        ? Colors.green.shade800
                                        : const Color(0xFF0B194C),
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            item['colony_name']?.toString() ?? 'Colony',
                            style: const TextStyle(
                              fontSize: 13,
                              color: Colors.grey,
                            ),
                          ),
                          const Divider(height: 24),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    AppLocalizations.of(context).plotArea,
                                    style: const TextStyle(
                                      fontSize: 11,
                                      color: Colors.grey,
                                    ),
                                  ),
                                  Text(
                                    '${item['area_sqft']?.toString() ?? '1500'} Sq.Ft',
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w700,
                                      fontSize: 13,
                                    ),
                                  ),
                                ],
                              ),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: [
                                  Text(
                                    AppLocalizations.of(context).totalValue,
                                    style: const TextStyle(
                                      fontSize: 11,
                                      color: Colors.grey,
                                    ),
                                  ),
                                  Text(
                                    '₹${item['total_plot_value']?.toString() ?? '0'}',
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w800,
                                      fontSize: 14,
                                      color: Color(0xFF0B194C),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                          const SizedBox(height: 14),
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: const Color(0xFFFAF7F0),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              item['allotment_terms']?.toString() ??
                                  'Allotment is subject to society bylaws.',
                              style: const TextStyle(
                                fontSize: 11,
                                color: Colors.black87,
                                fontStyle: FontStyle.italic,
                              ),
                            ),
                          ),
                          const SizedBox(height: 16),
                          SizedBox(
                            width: double.infinity,
                            child: isAllotted
                                ? OutlinedButton.icon(
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: const Color(0xFF0B194C),
                                      side: const BorderSide(
                                        color: Color(0xFF0B194C),
                                      ),
                                      shape: RoundedRectangleBorder(
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                    ),
                                    icon: _downloadingId == allotmentId
                                        ? const SizedBox(
                                            width: 16,
                                            height: 16,
                                            child: CircularProgressIndicator(
                                              strokeWidth: 2,
                                            ),
                                          )
                                        : const Icon(Icons.download, size: 16),
                                    label: Text(
                                      _downloadingId == allotmentId
                                          ? AppLocalizations.of(context).downloading
                                          : AppLocalizations.of(context).downloadSignedLetter,
                                      style: const TextStyle(
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                    onPressed: _downloadingId == null
                                        ? () => _downloadLetter(allotmentId)
                                        : null,
                                  )
                                : ElevatedButton.icon(
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: const Color(0xFF0B194C),
                                      foregroundColor: Colors.white,
                                      shape: RoundedRectangleBorder(
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                      padding: const EdgeInsets.symmetric(
                                        vertical: 12,
                                      ),
                                    ),
                                    icon: const Icon(
                                      Icons.fingerprint,
                                      size: 18,
                                    ),
                                    label: Text(
                                      AppLocalizations.of(context).authenticateAcceptAllotment,
                                      style: const TextStyle(
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                    onPressed: allotmentId > 0
                                        ? () => _showAcceptanceDialog(
                                            context,
                                            allotmentId,
                                            item['plot_number']?.toString() ??
                                                '',
                                          )
                                        : null,
                                  ),
                          ),
                        ],
                      ),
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
