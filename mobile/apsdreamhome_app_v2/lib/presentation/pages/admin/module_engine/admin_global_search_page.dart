import 'dart:async';

import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/localization/app_localizations.dart';
import '../../../../data/models/admin_module_models.dart';
import '../../../../data/services/admin_module_service.dart';
import 'admin_module_widgets.dart';

/// Search records across the admin modules the caller can open.
///
/// Fan-out is deliberately bounded: at most [maxModules] modules are queried
/// in parallel, 3 rows each, and every failure degrades to "no results" for
/// that module instead of failing the whole search. Read-only.
class AdminGlobalSearchPage extends StatefulWidget {
  static const int maxModules = 12;

  final AdminModuleService? service;
  const AdminGlobalSearchPage({super.key, this.service});

  @override
  State<AdminGlobalSearchPage> createState() => _AdminGlobalSearchPageState();
}

class _AdminGlobalSearchPageState extends State<AdminGlobalSearchPage> {
  final _controller = TextEditingController();
  Timer? _debounce;
  int _requestSeq = 0;

  bool _loading = false;
  bool _catalogFailed = false;
  String _query = '';
  int _searchedModules = 0;
  List<(AdminModuleSummary, List<Map<String, dynamic>>)> _groups = const [];

  AdminModuleService get _service =>
      widget.service ?? AdminModuleService.instance;

  @override
  void dispose() {
    _debounce?.cancel();
    _controller.dispose();
    super.dispose();
  }

  void _onChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 500), () {
      _search(value.trim());
    });
  }

  Future<void> _search(String query) async {
    final seq = ++_requestSeq;
    if (query.length < 2) {
      if (!mounted) return;
      setState(() {
        _query = query;
        _groups = const [];
        _searchedModules = 0;
        _loading = false;
      });
      return;
    }
    setState(() {
      _query = query;
      _loading = true;
      _catalogFailed = false;
    });
    final catalog = await _service.fetchCatalog();
    if (!mounted || seq != _requestSeq) return;
    if (catalog == null) {
      // Offline / unauthorized: never pretend "0 results" is a real answer.
      setState(() {
        _loading = false;
        _groups = const [];
        _searchedModules = 0;
        _catalogFailed = true;
      });
      return;
    }
    final searchable = catalog
        .where((m) => m.searchable)
        .take(AdminGlobalSearchPage.maxModules)
        .toList();

    final settled = await Future.wait(
      searchable.map((module) async {
        try {
          final result = await _service.fetchList(module.slug,
              search: query, limit: 3);
          return (module, result.rows);
        } catch (_) {
          return (module, const <Map<String, dynamic>>[]);
        }
      }),
    );
    if (!mounted || seq != _requestSeq) return;
    setState(() {
      _groups = settled.where((g) => g.$2.isNotEmpty).toList();
      _searchedModules = searchable.length;
      _loading = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    final total = _groups.fold<int>(0, (sum, g) => sum + g.$2.length);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AdminModuleHeader(
          title: AppLocalizations.of(context).globalSearchLabel,
          subtitle: _query.length < 2
              ? AppLocalizations.of(context).typeAtLeastTwoChars
              : _loading
                  ? AppLocalizations.of(context).searchingModulesCount('$_searchedModules')
                  : AppLocalizations.of(context).modulesSearchedResultsCount('$_searchedModules', '$total'),
          onBack: () => context.pop(),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
          child: TextField(
            controller: _controller,
            autofocus: true,
            onChanged: _onChanged,
            textInputAction: TextInputAction.search,
            onSubmitted: (v) => _search(v.trim()),
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context).globalSearchHint,
              prefixIcon: const Icon(Icons.search, size: 20),
              suffixIcon: _controller.text.isEmpty
                  ? null
                  : IconButton(
                      icon: const Icon(Icons.clear, size: 18),
                      onPressed: () {
                        _controller.clear();
                        _search('');
                      },
                    ),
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
        Expanded(child: _body(total)),
      ],
    );
  }

  Widget _body(int total) {
    if (_loading && _groups.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_query.length < 2) {
      return AdminModuleEmptyState(
        title: AppLocalizations.of(context).searchEverythingTitle,
        message: AppLocalizations.of(context).searchEverythingMessage,
        icon: Icons.manage_search,
      );
    }
    if (_catalogFailed) {
      return AdminModuleErrorState(
        error: AppLocalizations.of(context).catalogLoadFailedMessage,
        onRetry: () => _search(_query),
      );
    }
    if (_groups.isEmpty) {
      return AdminModuleEmptyState(
        title: AppLocalizations.of(context).nothingFoundTitle,
        message: AppLocalizations.of(context).nothingFoundInModulesMessage(_query, '$_searchedModules'),
        icon: Icons.search_off,
      );
    }
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
      children: [
        for (final group in _groups) ...[
          Padding(
            padding: const EdgeInsets.only(top: 10, bottom: 6),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    group.$1.label.toUpperCase(),
                    style: TextStyle(
                      fontSize: 10,
                      letterSpacing: 1.1,
                      fontWeight: FontWeight.bold,
                      color: Colors.grey.shade600,
                    ),
                  ),
                ),
                Text('${group.$2.length}',
                    style: const TextStyle(fontSize: 10, color: Colors.black45)),
              ],
            ),
          ),
          for (final row in group.$2) _resultCard(group.$1, row),
        ],
      ],
    );
  }

  Widget _resultCard(AdminModuleSummary module, Map<String, dynamic> row) {
    final id = int.tryParse('${row['id'] ?? ''}') ?? 0;
    final secondary = row.entries
        .where((e) => e.key != 'id')
        .map((e) => e.value?.toString() ?? '')
        .where((v) => v.isNotEmpty && v != 'null')
        .take(3)
        .join(' · ');
    return Padding(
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
          title: Text(adminRowTitle(row),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style:
                  const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
          subtitle: Text(secondary,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 10)),
          trailing: const Icon(Icons.chevron_right, size: 18),
          onTap: id <= 0
              ? null
              : () => context.push('/admin/modules/${module.slug}/$id'),
        ),
      ),
    );
  }
}
