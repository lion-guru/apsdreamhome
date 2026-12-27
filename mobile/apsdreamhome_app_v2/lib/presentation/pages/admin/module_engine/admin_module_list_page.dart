import 'dart:async';
import '../../../../core/localization/app_localizations.dart';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/theme/app_theme.dart';
import '../../../../data/models/admin_module_models.dart';
import '../../../../data/services/admin_module_service.dart';
import 'admin_module_widgets.dart';

/// Native list screen for one Admin Module Engine module. Backs every admin
/// sidebar entry that has no bespoke Flutter page, so navigation stays in-app.
class AdminModuleListPage extends StatefulWidget {
  final String slug;

  /// Test hook: inject a fake client. Production uses the singleton.
  final AdminModuleService? service;

  const AdminModuleListPage({super.key, required this.slug, this.service});

  @override
  State<AdminModuleListPage> createState() => _AdminModuleListPageState();
}

class _AdminModuleListPageState extends State<AdminModuleListPage> {
  final _searchController = TextEditingController();
  Timer? _debounce;

  AdminModuleService get _service => widget.service ?? AdminModuleService.instance;

  AdminModuleListResult? _result;
  Object? _error;
  bool _loading = true;
  bool _exporting = false;
  String _search = '';
  final Map<String, String> _filters = {};
  int _page = 1;

  /// Create/edit descriptor for this module. Fetched once per screen (after
  /// the first list load): it decides whether the Create FAB exists at all.
  AdminModuleForm? _form;

  /// True once the form fetch succeeded or failed - before that we cannot
  /// tell whether a `create_route` FAB should show (avoids a FAB flash).
  bool _formResolved = false;
  bool _formRequested = false;

  /// Monotonic request id: only the latest in-flight load may apply its
  /// result or error (search debounce + pager taps can overlap).
  int _requestSeq = 0;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final seq = ++_requestSeq;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await _service.fetchList(
        widget.slug,
        page: _page,
        search: _search,
        filters: _filters,
      );
      if (!mounted || seq != _requestSeq) return;
      setState(() {
        _result = result;
        _loading = false;
      });
      if (!_formRequested) {
        _formRequested = true;
        _loadForm();
      }
      // Records can shrink between pages: an empty page > 1 is out of range,
      // so jump back to page 1 once. The _page > 1 guard makes this terminate
      // even if the server keeps echoing a bad page number.
      if (result.rows.isEmpty && result.page > 1 && _page > 1) {
        _page = 1;
        await _load();
      }
    } catch (e) {
      if (!mounted || seq != _requestSeq) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  void _onSearchChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 450), () {
      if (!mounted) return;
      setState(() {
        _search = value.trim();
        _page = 1;
      });
      _load();
    });
  }

  /// Fetch the form descriptor once. Failure just hides the generic Create -
  /// the list itself must never break because the form endpoint is
  /// unavailable (a schema `create_route` can still offer Create).
  Future<void> _loadForm() async {
    try {
      final form = await _service.fetchForm(widget.slug);
      if (!mounted) return;
      setState(() {
        _form = form;
        _formResolved = true;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _formResolved = true);
    }
  }

  String get _createRoute => (_result?.schema.createRoute ?? '').trim();

  /// The generic module form wins when it allows create; otherwise a schema
  /// `create_route` (a bespoke native screen) is the create entry point.
  bool get _showCreateFab =>
      _form?.canCreate == true ||
      (_formResolved && _form == null && _createRoute.isNotEmpty);

  Future<void> _openCreate() async {
    final route = _form?.canCreate == true
        ? '/admin/modules/${widget.slug}/create'
        : _createRoute;
    if (route.isEmpty) return;
    final created = await context.push<bool>(route);
    if (created == true && mounted) await _load();
  }

  Future<void> _openWebDesk() async {
    final url = adminAbsoluteWebUrl(_result?.schema.webUrl ?? '');
    if (url.isEmpty) return;
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  /// CSV export of the current filters, then the system share sheet.
  Future<void> _export() async {
    setState(() => _exporting = true);
    ({List<int> bytes, bool truncated})? exported;
    try {
      exported = await _service.exportCsv(
        widget.slug,
        search: _search,
        filters: _filters,
      );
    } catch (e) {
      if (mounted) _showExportError(e);
    } finally {
      // Clear the spinner BEFORE any dialog: an animating indicator would
      // block pumping and the user's next tap.
      if (mounted) setState(() => _exporting = false);
    }
    if (exported == null || !mounted) return;

    if (exported.truncated) {
      // Never share a silently partial file.
      final proceed = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: Text(AppLocalizations.of(context).exportPartialTitle),
          content: Text(AppLocalizations.of(context).exportPartialBody),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogContext).pop(false),
              child: Text(AppLocalizations.of(context).cancelLabel),
            ),
            ElevatedButton(
              onPressed: () => Navigator.of(dialogContext).pop(true),
              child: Text(AppLocalizations.of(context).sharePartialLabel),
            ),
          ],
        ),
      );
      if (proceed != true || !mounted) return;
    }

    try {
      final dir = await getTemporaryDirectory();
      final file = File(
        '${dir.path}/${widget.slug}-${DateTime.now().millisecondsSinceEpoch}.csv',
      );
      await file.writeAsBytes(exported.bytes);
      if (!mounted) return;
      final result = await SharePlus.instance.share(
        ShareParams(
          files: [XFile(file.path, mimeType: 'text/csv')],
          subject: '${widget.slug} export',
        ),
      );
      if (mounted && result.status == ShareResultStatus.unavailable) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).shareAppNotFoundCsvSaved(file.path)),
          ),
        );
      }
    } catch (e) {
      if (mounted) _showExportError(e);
    }
  }

  void _showExportError(Object e) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(AppLocalizations.of(context).exportFailedWithError('$e')),
        backgroundColor: Colors.red,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final schema = _result?.schema;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AdminModuleHeader(
          title: schema?.label ?? widget.slug.replaceAll('-', ' '),
          subtitle: _result == null
              ? null
              : AppLocalizations.of(context).recordPageSummary('${_result!.total}', '${_result!.page}', '${_result!.pages}'),
          webUrl: schema?.webUrl,
          onBack: () => context.pop(),
          trailing: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (_result != null)
                IconButton(
                  tooltip: AppLocalizations.of(context).exportCsvTooltip,
                  onPressed: _exporting ? null : _export,
                  icon: _exporting
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.download_outlined, size: 20),
                ),
              if ((schema?.webUrl ?? '').isNotEmpty)
                IconButton(
                  tooltip: AppLocalizations.of(context).openFullWorkflowOnWebsite,
                  onPressed: _openWebDesk,
                  icon: const Icon(Icons.open_in_new, size: 20),
                ),
            ],
          ),
        ),
        if ((schema?.readOnlyReason ?? '').isNotEmpty)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFFFFFBEB),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFFDE68A)),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.info_outline,
                    size: 16,
                    color: Color(0xFF92400E),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      schema!.readOnlyReason!,
                      style: const TextStyle(
                        fontSize: 11,
                        color: Color(0xFF92400E),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        if (schema?.hasSearch ?? true)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: TextField(
              controller: _searchController,
              onChanged: _onSearchChanged,
              decoration: InputDecoration(
                hintText: AppLocalizations.of(context).searchEllipsis,
                prefixIcon: const Icon(Icons.search, size: 20),
                isDense: true,
                filled: true,
                fillColor: Colors.grey.shade100,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                  borderSide: BorderSide.none,
                ),
              ),
            ),
          ),
        if (schema != null && schema.filters.isNotEmpty)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: Wrap(
              spacing: 8,
              runSpacing: 6,
              children: [
                for (final filter in schema.filters.entries)
                  PopupMenuButton<String>(
                    tooltip: AppLocalizations.of(context).filterTooltip,
                    onSelected: (value) {
                      setState(() {
                        if (value == '__all__') {
                          _filters.remove(filter.key);
                        } else {
                          _filters[filter.key] = value;
                        }
                        _page = 1;
                      });
                      _load();
                    },
                    itemBuilder: (context) => [
                      PopupMenuItem(
                          value: '__all__',
                          child: Text(AppLocalizations.of(context).allFilterLabel(humanizeAdminKey(filter.key)))),
                      for (final option in filter.value.entries)
                        PopupMenuItem(
                            value: option.key, child: Text(option.value)),
                    ],
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 12, vertical: 7),
                      decoration: BoxDecoration(
                        color: _filters.containsKey(filter.key)
                            ? AppTheme.primaryColor.withValues(alpha: 0.12)
                            : Colors.grey.shade100,
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: _filters.containsKey(filter.key)
                              ? AppTheme.primaryColor
                              : Colors.grey.shade300,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            '${humanizeAdminKey(filter.key)}: '
                            '${_filters.containsKey(filter.key) ? (filter.value[_filters[filter.key]] ?? _filters[filter.key]) : 'All'}',
                            style: const TextStyle(
                                fontSize: 11, fontWeight: FontWeight.w600),
                          ),
                          const SizedBox(width: 2),
                          const Icon(Icons.arrow_drop_down, size: 16),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ),
        Expanded(
          child: Stack(
            children: [
              _body(),
              if (_showCreateFab)
                Positioned(
                  right: 16,
                  bottom: 16,
                  child: FloatingActionButton.extended(
                    onPressed: _openCreate,
                    icon: const Icon(Icons.add),
                    label: Text(AppLocalizations.of(context).createLabel),
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _body() {
    if (_loading && _result == null) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null && _result == null) {
      return AdminModuleErrorState(error: _error!, onRetry: _load);
    }
    final result = _result;
    if (result == null) {
      return RefreshIndicator(
        onRefresh: _load,
        child: const AdminModuleEmptyState(),
      );
    }
    final Widget content;
    if (result.rows.isEmpty) {
      content = RefreshIndicator(
        onRefresh: _load,
        child: AdminModuleEmptyState(
          message: _search.isEmpty && _filters.isEmpty
              ? 'Is module me abhi koi record nahi hai. Records banane ka workflow web desk par hai.'
              : 'Is search/filter me kuch nahi mila.',
        ),
      );
    } else {
      content = RefreshIndicator(
        onRefresh: _load,
        child: ListView.builder(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: EdgeInsets.fromLTRB(
            16,
            4,
            16,
            // Leave room for the Create FAB so it never covers the last row.
            _showCreateFab ? 88 : 10,
          ),
          itemCount: result.rows.length + (result.pages > 1 ? 1 : 0),
          itemBuilder: (context, index) {
            if (index == result.rows.length) return _pager(result);
            return _card(result.schema, result.rows[index]);
          },
        ),
      );
    }
    // A failed refresh keeps the previous rows on screen; without this
    // banner that stale data would look current.
    if (_error == null) return content;
    return Column(
      children: [
        _refreshErrorBanner(),
        Expanded(child: content),
      ],
    );
  }

  Widget _refreshErrorBanner() {
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 0, 16, 8),
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: const Color(0xFFFEE2E2),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFFCA5A5)),
      ),
      child: Row(
        children: [
          const Icon(Icons.error_outline, size: 16, color: Color(0xFF991B1B)),
          const SizedBox(width: 6),
          Expanded(
            child: Text(
              AppLocalizations.of(context).refreshFailedWithError('$_error'),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 11, color: Color(0xFF991B1B)),
            ),
          ),
          TextButton(
            onPressed: _loading ? null : _load,
            child: Text(AppLocalizations.of(context).retryLabel, style: const TextStyle(fontSize: 11)),
          ),
        ],
      ),
    );
  }

  Widget _card(AdminModuleSchema schema, Map<String, dynamic> row) {
    final id = int.tryParse('${row['id'] ?? ''}') ?? 0;
    final title = adminRowTitle(row);
    final status = row['status']?.toString();
    final secondary = <String>[];
    for (final col in schema.listColumns) {
      if (secondary.length >= 3) break;
      if (const ['id', 'status', 'created_at', 'updated_at'].contains(col)) {
        continue;
      }
      final value = row[col]?.toString() ?? '';
      if (value.isEmpty || value == 'null' || value == title) continue;
      secondary.add(value);
    }
    final created =
        (row['created_at'] ?? row['invoice_date'] ?? row['order_date'] ?? '')
            .toString();
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: id <= 0
            ? null
            : () => context.push('/admin/modules/${widget.slug}/$id'),
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Text(
                      title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  AdminStatusChip(status),
                ],
              ),
              if (secondary.isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 3),
                  child: Text(
                    secondary.join(' · '),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 11, color: Colors.black54),
                  ),
                ),
              if (created.isNotEmpty && created != 'null')
                Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text(
                    created.length >= 10 ? created.substring(0, 10) : created,
                    style: const TextStyle(fontSize: 10, color: Colors.black38),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _pager(AdminModuleListResult result) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Wrap(
        alignment: WrapAlignment.center,
        crossAxisAlignment: WrapCrossAlignment.center,
        children: [
          OutlinedButton(
            onPressed: !_loading && result.page > 1
                ? () {
                    setState(() => _page = result.page - 1);
                    _load();
                  }
                : null,
            child: Text(AppLocalizations.of(context).previousLabel),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14),
            child: Text(
              '${result.page} / ${result.pages}',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
            ),
          ),
          OutlinedButton(
            onPressed: !_loading && result.page < result.pages
                ? () {
                    setState(() => _page = result.page + 1);
                    _load();
                  }
                : null,
            child: Text(AppLocalizations.of(context).nextLabel),
          ),
        ],
      ),
    );
  }
}
