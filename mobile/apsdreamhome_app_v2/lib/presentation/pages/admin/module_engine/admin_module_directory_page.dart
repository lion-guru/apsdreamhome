import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/localization/app_localizations.dart';
import '../../../../core/services/admin_menu_service.dart';
import '../../../../data/models/admin_module_models.dart';
import '../../../../data/services/admin_module_service.dart';
import 'admin_module_widgets.dart';

/// Searchable directory of every native admin module and section hub.
/// The drawer mirrors the full web sidebar (400+ entries); this screen is the
/// fast path: type a name, open the module.
class AdminModuleDirectoryPage extends StatefulWidget {
  final AdminModuleService? service;
  const AdminModuleDirectoryPage({super.key, this.service});

  @override
  State<AdminModuleDirectoryPage> createState() =>
      _AdminModuleDirectoryPageState();
}

class _AdminModuleDirectoryPageState extends State<AdminModuleDirectoryPage> {
  AdminModuleService get _service => widget.service ?? AdminModuleService.instance;

  List<AdminModuleSummary>? _modules;
  Object? _error;
  bool _loading = true;
  String _query = '';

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
      final modules = await _service.fetchCatalog();
      if (!mounted) return;
      setState(() {
        // Null means the fetch failed (offline/401/403), which is not the
        // same as an empty catalog - the body shows an honest error state.
        _modules = modules;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final q = _query.toLowerCase();
    final modules = (_modules ?? const <AdminModuleSummary>[])
        .where((m) =>
            q.isEmpty ||
            m.label.toLowerCase().contains(q) ||
            m.slug.contains(q) ||
            m.section.toLowerCase().contains(q))
        .toList();
    final sections = <String>{for (final m in modules) m.section}.toList()..sort();
    final grouped = <String, List<AdminModuleSummary>>{};
    for (final m in modules) {
      grouped.putIfAbsent(m.section, () => []).add(m);
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AdminModuleHeader(
          title: AppLocalizations.of(context).moduleDirectoryLabel,
          subtitle: _loading
              ? AppLocalizations.of(context).loadingLabel
              : _modules == null
                  ? AppLocalizations.of(context).loadFailedLabel
                  : AppLocalizations.of(context).moduleDirectorySummary('${modules.length}', '${sections.length}'),
          onBack: () => context.pop(),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
          child: TextField(
            autofocus: false,
            onChanged: (v) => setState(() => _query = v.trim()),
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context).searchModulesHint,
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
        if (!_loading && sections.isNotEmpty)
          SizedBox(
            height: 38,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: [
                for (final section in sections)
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ActionChip(
                      label: Text(adminSectionLabel(section),
                          style: const TextStyle(fontSize: 10)),
                      onPressed: () => context.push('/admin/sections/$section'),
                      backgroundColor: Colors.grey.shade100,
                    ),
                  ),
              ],
            ),
          ),
        Expanded(child: _body(grouped)),
      ],
    );
  }

  Widget _body(Map<String, List<AdminModuleSummary>> grouped) {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return AdminModuleErrorState(error: _error!, onRetry: _load);
    }
    if (_modules == null) {
      return AdminModuleErrorState(
        error: AppLocalizations.of(context).moduleCatalogLoadFailed,
        onRetry: _load,
      );
    }
    if (grouped.isEmpty) {
      return AdminModuleEmptyState(
        title: AppLocalizations.of(context).noModuleFoundTitle,
        message: AppLocalizations.of(context).clearSearchAndTryAgain,
        icon: Icons.search_off,
      );
    }
    final sections = grouped.keys.toList()..sort();
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
        children: [
          for (final section in sections) ...[
            Padding(
              padding: const EdgeInsets.only(top: 10, bottom: 6),
              child: Text(
                adminSectionLabel(section),
                style: TextStyle(
                  fontSize: 10,
                  letterSpacing: 1.1,
                  fontWeight: FontWeight.bold,
                  color: Colors.grey.shade600,
                ),
              ),
            ),
            for (final module in grouped[section]!)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Material(
                  color: Theme.of(context).cardColor,
                  clipBehavior: Clip.antiAlias,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                    side: BorderSide(color: Theme.of(context).dividerColor),
                  ),
                  child: ListTile(
                    dense: true,
                    leading: const Icon(Icons.widgets_outlined, size: 20),
                    title: Text(module.label,
                        style: const TextStyle(
                            fontSize: 13, fontWeight: FontWeight.w600)),
                    subtitle: Text(
                      module.readOnlyReason ?? AppLocalizations.of(context).nativeDataScreen,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 10),
                    ),
                    trailing: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        if (module.actionCount > 0)
                          Container(
                            margin: const EdgeInsets.only(right: 6),
                            padding: const EdgeInsets.symmetric(
                                horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                              color: const Color(0xFFDCFCE7),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text(AppLocalizations.of(context).actionsCountLabel('${module.actionCount}'),
                                style: const TextStyle(
                                    fontSize: 9,
                                    color: Color(0xFF166534),
                                    fontWeight: FontWeight.w700)),
                          ),
                        const Icon(Icons.chevron_right, size: 18),
                      ],
                    ),
                    onTap: () => context.push('/admin/modules/${module.slug}'),
                  ),
                ),
              ),
          ],
        ],
      ),
    );
  }
}
