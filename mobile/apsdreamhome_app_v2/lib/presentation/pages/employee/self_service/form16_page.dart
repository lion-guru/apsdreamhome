import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Form 16 records: list, generate and get the download link.
/// APIs: GET /self-service/form16, POST /self-service/form16/generate,
/// GET /self-service/form16/download/{financialYear}.
///
/// The mobile API returns a JSON download URL (not PDF bytes), so the app
/// opens or copies that link instead of pretending to stream a file.
class EmployeeForm16Page extends StatefulWidget {
  const EmployeeForm16Page({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeForm16Page> createState() => _EmployeeForm16PageState();
}

class _EmployeeForm16PageState extends State<EmployeeForm16Page> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _items = [];
  int _year = DateTime.now().year;
  bool _busy = false;
  final Set<int> _downloading = {};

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
      final res = await _api.get(AppConstants.form16Endpoint);
      if (!mounted) return;
      setState(() {
        _items = asMapList(res['data'] ?? res);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load Form 16 records. Please retry.';
        _loading = false;
      });
    }
  }

  Future<void> _generate() async {
    final ok = await confirmSelfServiceAction(
      context,
      title: AppLocalizations.of(context).generateForm16Title,
      message: AppLocalizations.of(context).generateForm16Message('$_year'),
      confirmLabel: AppLocalizations.of(context).generateLabel,
    );
    if (!ok || !mounted) return;
    setState(() => _busy = true);
    try {
      final res = await _api.post(
        AppConstants.form16GenerateEndpoint,
        data: {'financial_year': _year},
      );
      if (!mounted) return;
      if (res['success'] == true) {
        showSelfServiceSnack(context, 'Form 16 generated for $_year');
        await _load();
      } else {
        showSelfServiceSnack(
          context,
          '${res['message'] ?? res['error'] ?? 'Could not generate Form 16.'}',
          success: false,
        );
      }
    } catch (e) {
      if (!mounted) return;
      showSelfServiceSnack(context, 'Could not generate Form 16. $e',
          success: false);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _download(int financialYear) async {
    if (_downloading.contains(financialYear)) return;
    setState(() => _downloading.add(financialYear));
    try {
      final res = await _api.get(
        '${AppConstants.form16DownloadEndpoint}$financialYear',
      );
      final url = '${res['download_url'] ?? ''}'.trim();
      if (!mounted) return;
      if (url.isEmpty) {
        showSelfServiceSnack(
          context,
          '${res['message'] ?? res['error'] ?? AppLocalizations.current.downloadLinkNotAvailable}',
          success: false,
        );
        return;
      }
      await _showLinkSheet(financialYear, url);
    } catch (e) {
      if (!mounted) return;
      showSelfServiceSnack(context, AppLocalizations.current.couldNotGetDownloadLink('$e'),
          success: false);
    } finally {
      if (mounted) setState(() => _downloading.remove(financialYear));
    }
  }

  Future<void> _showLinkSheet(int financialYear, String url) {
    return showSelfServiceSheet(
      context,
      title: AppLocalizations.current.form16Title('$financialYear'),
      builder: (ctx) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            AppLocalizations.current.form16DownloadLinkLabel,
            style: const TextStyle(fontSize: 12, color: AppTheme.textSecondaryLight),
          ),
          const SizedBox(height: 6),
          SelectableText(
            url,
            style: const TextStyle(fontSize: 12),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () async {
                    await Clipboard.setData(ClipboardData(text: url));
                    if (!ctx.mounted) return;
                    ScaffoldMessenger.of(ctx).showSnackBar(
                      SnackBar(content: Text(AppLocalizations.current.linkCopied)),
                    );
                  },
                  icon: const Icon(Icons.copy, size: 16),
                  label: Text(AppLocalizations.current.copyLink),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: ElevatedButton.icon(
                  onPressed: () async {
                    final opened = await launchUrl(
                      Uri.parse(url),
                      mode: LaunchMode.externalApplication,
                    );
                    if (!ctx.mounted) return;
                    if (!opened) {
                      ScaffoldMessenger.of(ctx).showSnackBar(
                        SnackBar(
                          content: Text(AppLocalizations.current.couldNotOpenTheLink),
                        ),
                      );
                    }
                  },
                  icon: const Icon(Icons.open_in_new, size: 16),
                  label: Text(AppLocalizations.current.openLabel),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primaryColor,
                    foregroundColor: Colors.white,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            AppLocalizations.current.form16LinkPortalNote,
            style: const TextStyle(fontSize: 10.5, color: AppTheme.textSecondaryLight),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return SelfServiceErrorView(message: _error!, onRetry: _load);
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          SelfServiceCard(
            child: Row(
              children: [
                Expanded(
                  child: DropdownButton<int>(
                    isExpanded: true,
                    value: _year,
                    items: [
                      for (var y = DateTime.now().year;
                          y >= DateTime.now().year - 4;
                          y--)
                        DropdownMenuItem(value: y, child: Text(AppLocalizations.current.yearValue('$y'))),
                    ],
                    onChanged: (v) {
                      if (v != null) setState(() => _year = v);
                    },
                  ),
                ),
                const SizedBox(width: 10),
                ElevatedButton(
                  onPressed: _busy ? null : _generate,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primaryColor,
                    foregroundColor: Colors.white,
                  ),
                  child: _busy
                      ? const SizedBox(
                          height: 16,
                          width: 16,
                          child: CircularProgressIndicator(
                              strokeWidth: 2, color: Colors.white),
                        )
                      : Text(AppLocalizations.current.generateLabel),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          const Text(
            'My Form 16 Records',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 8),
          if (_items.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 12),
              child: Text(
                'No Form 16 records yet. Generate one above after payroll closes the year.',
                style: TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ..._items.map((f) {
              final year = int.tryParse('${f['financial_year'] ?? ''}') ?? 0;
              final available = isTruthy(f['available']);
              final busy = _downloading.contains(year);
              return SelfServiceCard(
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: AppTheme.infoColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.description_outlined,
                          color: AppTheme.infoColor, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Form 16 · $year',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryLight,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Generated ${formatDay(f['generated_at'])}',
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondaryLight,
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (!available)
                      const StatusChip(status: 'pending')
                    else if (busy)
                      const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    else
                      IconButton(
                        tooltip: AppLocalizations.of(context).downloadAction,
                        onPressed: () => _download(year),
                        icon: const Icon(Icons.download_rounded,
                            color: AppTheme.primaryColor),
                      ),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }
}
