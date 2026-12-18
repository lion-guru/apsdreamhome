import 'package:flutter/material.dart';

/// Client-side mirror of the Admin Module Engine descriptors served by
/// `GET /api/v2/mobile/admin/module/{slug}` (see config/admin_modules.php).

class AdminModuleSummary {
  final String slug;
  final String label;
  final String section;
  final String webUrl;
  final int actionCount;
  final String? readOnlyReason;

  const AdminModuleSummary({
    required this.slug,
    required this.label,
    required this.section,
    required this.webUrl,
    required this.actionCount,
    this.readOnlyReason,
  });

  factory AdminModuleSummary.fromJson(Map<String, dynamic> json) =>
      AdminModuleSummary(
        slug: (json['slug'] ?? '').toString(),
        label: (json['label'] ?? '').toString(),
        section: (json['section'] ?? 'main').toString(),
        webUrl: (json['web_url'] ?? '').toString(),
        actionCount: (json['action_count'] as num?)?.toInt() ?? 0,
        readOnlyReason: json['read_only_reason']?.toString(),
      );
}

/// Index built from the catalog: resolves a web sidebar URL to a native
/// module slug (exact URL first, then the longest registered prefix).
class AdminModuleIndex {
  final Map<String, String> byExactUrl;
  final List<(String, String)> byPrefix;

  const AdminModuleIndex({
    this.byExactUrl = const {},
    this.byPrefix = const [],
  });

  static const empty = AdminModuleIndex();

  factory AdminModuleIndex.fromSummaries(List<AdminModuleSummary> modules) {
    final exact = <String, String>{};
    final prefixes = <(String, String)>[];
    for (final m in modules) {
      if (m.webUrl.isEmpty || m.slug.isEmpty) continue;
      exact[m.webUrl] = m.slug;
      prefixes.add((m.webUrl, m.slug));
    }
    prefixes.sort((a, b) => b.$1.length.compareTo(a.$1.length));
    return AdminModuleIndex(byExactUrl: exact, byPrefix: prefixes);
  }

  String? slugForUrl(String url) {
    final exact = byExactUrl[url];
    if (exact != null) return exact;
    for (final rule in byPrefix) {
      if (url == rule.$1 || url.startsWith('${rule.$1}/')) return rule.$2;
    }
    return null;
  }
}

class AdminModuleAction {
  final String key;
  final String label;
  final Map<String, String> options;
  final bool confirm;

  /// 'update' (value picker) or 'service' (registry callable, no value).
  final String kind;

  const AdminModuleAction({
    required this.key,
    required this.label,
    required this.options,
    required this.confirm,
    this.kind = 'update',
  });

  bool get isService => kind == 'service';

  factory AdminModuleAction.fromJson(Map<String, dynamic> json) {
    final rawOptions = json['options'];
    final options = <String, String>{};
    if (rawOptions is Map) {
      rawOptions.forEach((k, v) => options[k.toString()] = v.toString());
    }
    return AdminModuleAction(
      key: (json['key'] ?? '').toString(),
      label: (json['label'] ?? '').toString(),
      options: options,
      confirm: json['confirm'] == true,
      kind: (json['type'] ?? 'update').toString(),
    );
  }
}

class AdminModuleSchema {
  final String slug;
  final String label;
  final String section;
  final String webUrl;
  final String? readOnlyReason;
  final List<String> listColumns;
  final List<String> detailColumns;
  final List<String> searchable;
  final Map<String, Map<String, String>> filters;
  final List<AdminModuleAction> actions;

  const AdminModuleSchema({
    required this.slug,
    required this.label,
    required this.section,
    required this.webUrl,
    required this.listColumns,
    required this.detailColumns,
    required this.searchable,
    required this.filters,
    required this.actions,
    this.readOnlyReason,
  });

  factory AdminModuleSchema.fromJson(Map<String, dynamic> json) {
    final rawFilters = json['filters'];
    final filters = <String, Map<String, String>>{};
    if (rawFilters is Map) {
      rawFilters.forEach((key, value) {
        final options = <String, String>{};
        if (value is Map) {
          value.forEach((k, v) => options[k.toString()] = v.toString());
        }
        filters[key.toString()] = options;
      });
    }
    return AdminModuleSchema(
      slug: (json['slug'] ?? '').toString(),
      label: (json['label'] ?? '').toString(),
      section: (json['section'] ?? 'main').toString(),
      webUrl: (json['web_url'] ?? '').toString(),
      readOnlyReason: json['read_only_reason']?.toString(),
      listColumns: _stringList(json['list_columns']),
      detailColumns: _stringList(json['detail_columns']),
      searchable: _stringList(json['searchable']),
      filters: filters,
      actions: ((json['actions'] as List?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(AdminModuleAction.fromJson)
          .toList(),
    );
  }

  bool get hasSearch => searchable.isNotEmpty;

  static List<String> _stringList(dynamic raw) =>
      ((raw as List?) ?? const []).map((e) => e.toString()).toList();
}

class AdminModuleListResult {
  final AdminModuleSchema schema;
  final List<Map<String, dynamic>> rows;
  final int page;
  final int pages;
  final int total;

  const AdminModuleListResult({
    required this.schema,
    required this.rows,
    required this.page,
    required this.pages,
    required this.total,
  });
}

class AdminModuleDetailResult {
  final AdminModuleSchema schema;
  final Map<String, dynamic> row;

  const AdminModuleDetailResult({required this.schema, required this.row});
}

/// Turns a snake_case API key into a readable label ("approval_status" ->
/// "Approval status").
String humanizeAdminKey(String key) {
  final clean = key.replaceAll('_', ' ').trim();
  if (clean.isEmpty) return key;
  return clean[0].toUpperCase() + clean.substring(1);
}

/// A short display value for a list row: prefers a name-ish column, falls back
/// to the first non-id value.
String adminRowTitle(Map<String, dynamic> row) {
  for (final key in const [
    'name',
    'title',
    'subject',
    'deal_name',
    'invoice_number',
    'booking_number',
    'ticket_number',
    'order_number',
    'asset_name',
    'plot_number',
    'question',
    'legal_name',
    'visitor_name',
    'client_name',
    'lead_number',
    'journal_number',
    'customer_name',
  ]) {
    final v = row[key]?.toString().trim() ?? '';
    if (v.isNotEmpty && v != 'null') return v;
  }
  for (final entry in row.entries) {
    if (entry.key == 'id') continue;
    final v = entry.value?.toString().trim() ?? '';
    if (v.isNotEmpty && v != 'null') return v;
  }
  return '#${row['id'] ?? ''}';
}

/// Status chip colors shared by list and detail (matches the rest of the
/// admin desks: green good, amber waiting, red bad, blue neutral).
(Color, Color) adminStatusColors(String? status) {
  final s = (status ?? '').toLowerCase();
  if (const [
    'active',
    'approved',
    'paid',
    'completed',
    'confirmed',
    'published',
    'resolved',
    'won',
    'closed',
    'received',
  ].contains(s)) {
    return (const Color(0xFFDCFCE7), const Color(0xFF166534));
  }
  if (const [
    'rejected',
    'cancelled',
    'lost',
    'overdue',
    'suspended',
    'breached',
    'failed',
  ].contains(s)) {
    return (const Color(0xFFFEE2E2), const Color(0xFF991B1B));
  }
  if (const [
    'pending',
    'draft',
    'waiting_customer',
    'hold',
    'in_progress',
    'processing',
    'new',
  ].contains(s)) {
    return (const Color(0xFFFEF3C7), const Color(0xFF92400E));
  }
  return (const Color(0xFFE0F2FE), const Color(0xFF075985));
}
