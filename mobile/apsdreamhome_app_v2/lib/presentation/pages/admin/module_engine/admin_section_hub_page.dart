import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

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
  const AdminSectionHubPage({super.key, required this.section});

  @override
  State<AdminSectionHubPage> createState() => _AdminSectionHubPageState();
}

class _AdminSectionHubPageState extends State<AdminSectionHubPage> {
  List<AdminMenuEntry>? _entries;
  AdminModuleIndex _index = AdminModuleIndex.empty;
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
      final menu = await AdminMenuService.instance.fetchMenu(
        forceRefresh: true,
      );
      final catalog = await AdminModuleService.instance.fetchCatalog();
      if (!mounted) return;
      setState(() {
        _entries = (menu ?? const [])
            .where((e) => e.section == widget.section)
            .toList();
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
              const Text(
                'Is screen ka native data view abhi register nahi hua hai. '
                'Poora workflow website desk par available hai.',
                style: TextStyle(fontSize: 12, color: Colors.black87),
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
                label: const Text('Website par kholein'),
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
          subtitle: _loading ? 'Loading...' : '${entries.length} entries',
          onBack: () => context.pop(),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
          child: TextField(
            onChanged: (v) => setState(() => _query = v.trim().toLowerCase()),
            decoration: InputDecoration(
              hintText: 'Search section...',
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
    if (entries.isEmpty) {
      return const AdminModuleEmptyState(
        title: 'Is section me kuch nahi',
        message:
            'Aapke role ke paas is section ki koi menu permission nahi hai.',
        icon: Icons.lock_outline,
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
            trailing: Icon(
              native ? Icons.chevron_right : Icons.open_in_new,
              size: 18,
              color: native ? Colors.black54 : Colors.black26,
            ),
            onTap: () => _openEntry(entry),
          );
        },
      ),
    );
  }
}
