import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/localization/app_localizations.dart';
import '../../../../core/services/admin_menu_service.dart';
import '../../../../data/models/admin_module_models.dart';
import '../../../../data/services/admin_module_service.dart';
import 'admin_module_widgets.dart';

/// Native fallback for any sidebar entry that has neither a bespoke page nor
/// a registered module: lists the real section entries (from the same DB menu
/// the website uses) and routes each one to its native screen when it exists.
/// Nothing is dropped and nothing silently opens a browser.
class AdminSectionHubPage extends StatefulWidget {
  final String section;

  /// Test hooks: inject fakes. Production uses the singletons.
  final AdminMenuService? menuService;
  final AdminModuleService? moduleService;

  const AdminSectionHubPage({
    super.key,
    required this.section,
    this.menuService,
    this.moduleService,
  });

  @override
  State<AdminSectionHubPage> createState() => _AdminSectionHubPageState();
}

class _AdminSectionHubPageState extends State<AdminSectionHubPage> {
  List<AdminMenuEntry>? _entries;
  AdminModuleIndex _index = AdminModuleIndex.empty;
  Object? _error;
  bool _loading = true;
  String _query = '';

  AdminMenuService get _menuService =>
      widget.menuService ?? AdminMenuService.instance;
  AdminModuleService get _moduleService =>
      widget.moduleService ?? AdminModuleService.instance;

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
      final menu = await _menuService.fetchMenu(
        forceRefresh: true,
      );
      final catalog = await _moduleService.fetchCatalog();
      if (!mounted) return;
      setState(() {
        // Null stays null: a failed fetch is not "no permission" and must not
        // be rendered as an empty section (the body shows a retry state).
        _entries =
            menu?.where((e) => e.section == widget.section).toList();
        _index = catalog == null
            ? AdminModuleIndex.empty
            : AdminModuleIndex.fromSummaries(catalog);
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

  /// True when the entry opens a real native data screen (bespoke page or
  /// registered module) instead of a menu-only fallback.
  bool _isNative(AdminMenuEntry entry) =>
      aliasForEntry(entry) != null || _index.slugForUrl(entry.url) != null;

  Future<void> _openEntry(AdminMenuEntry entry) async {
    final alias = aliasForEntry(entry);
    if (alias != null) {
      context.push(alias.route);
      return;
    }
    final slug = _index.slugForUrl(entry.url);
    if (slug != null) {
      context.push('/admin/modules/$slug');
      return;
    }
    // No native data screen yet: show the entry honestly and offer the real
    // web page instead of pretending or dead-ending.
    await showModalBottomSheet<void>(
      context: context,
      builder: (sheetContext) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                entry.name,
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                entry.url,
                style: const TextStyle(fontSize: 12, color: Colors.black54),
              ),
              const SizedBox(height: 10),
              Text(
                AppLocalizations.of(context).nativeScreenNotRegisteredMessage,
                style: const TextStyle(fontSize: 12, color: Colors.black87),
              ),
              const SizedBox(height: 14),
              FilledButton.icon(
                onPressed: () async {
                  final uri = Uri.parse(webUrlForEntry(entry));
                  if (await canLaunchUrl(uri)) {
                    await launchUrl(uri, mode: LaunchMode.externalApplication);
                  }
                },
                icon: const Icon(Icons.open_in_new, size: 18),
                label: Text(AppLocalizations.of(context).openOnWebsiteLabel),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final entries = (_entries ?? const <AdminMenuEntry>[])
        .where(
          (e) =>
              _query.isEmpty ||
              e.name.toLowerCase().contains(_query) ||
              e.url.toLowerCase().contains(_query),
        )
        .toList();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AdminModuleHeader(
          title: adminSectionLabel(widget.section),
          subtitle: _loading
              ? 'Loading...'
              : _entries == null
                  ? 'Load failed'
                  : () {
                      final nativeCount =
                          _entries!.where(_isNative).length;
                      final menuOnly = _entries!.length - nativeCount;
                      return '${entries.length} shown · $nativeCount native · $menuOnly menu-only';
                    }(),
          onBack: () => context.pop(),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
          child: TextField(
            onChanged: (v) => setState(() => _query = v.trim().toLowerCase()),
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context).searchSectionHint,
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
        Expanded(child: _body(entries)),
      ],
    );
  }

  Widget _body(List<AdminMenuEntry> entries) {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return AdminModuleErrorState(error: _error!, onRetry: _load);
    }
    if (_entries == null) {
      return AdminModuleErrorState(
        error: AppLocalizations.of(context).menuLoadFailedMessage,
        onRetry: _load,
      );
    }
    if (entries.isEmpty) {
      return _query.isEmpty
          ? AdminModuleEmptyState(
              title: AppLocalizations.of(context).sectionEmptyTitle,
              message: AppLocalizations.of(context).sectionNoPermissionMessage,
              icon: Icons.lock_outline,
            )
          : AdminModuleEmptyState(
              title: AppLocalizations.of(context).noModuleFoundTitle,
              message: AppLocalizations.of(context).clearSearchAndTryAgain,
              icon: Icons.search_off,
            );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
        itemCount: entries.length,
        separatorBuilder: (_, _) => const Divider(height: 1),
        itemBuilder: (context, i) {
          final entry = entries[i];
          final alias = aliasForEntry(entry);
          final slug = alias == null ? _index.slugForUrl(entry.url) : null;
          final native = alias != null || slug != null;
          return ListTile(
            dense: true,
            contentPadding: EdgeInsets.zero,
            title: Text(
              entry.name,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
            ),
            subtitle: Text(
              entry.url,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 10),
            ),
            trailing: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                    color: native
                        ? const Color(0xFFDCFCE7)
                        : const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    native
                        ? AppLocalizations.of(context).nativeBadgeLabel
                        : AppLocalizations.of(context).menuBadgeLabel,
                    style: TextStyle(
                      fontSize: 8,
                      fontWeight: FontWeight.w700,
                      color: native
                          ? const Color(0xFF166534)
                          : const Color(0xFF64748B),
                    ),
                  ),
                ),
                const SizedBox(width: 6),
                Icon(
                  native ? Icons.chevron_right : Icons.open_in_new,
                  size: 18,
                  color: native ? Colors.black54 : Colors.black26,
                ),
              ],
            ),
            onTap: () => _openEntry(entry),
          );
        },
      ),
    );
  }
}
