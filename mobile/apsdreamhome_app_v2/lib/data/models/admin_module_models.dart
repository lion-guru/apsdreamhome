import 'package:flutter/material.dart';

/// Client-side mirror of the Admin Module Engine descriptors served by
/// `GET /api/v2/mobile/admin/module/{slug}` (see config/admin_modules.php).

class AdminModuleSummary {
  final String slug;
  final String label;
  final String section;
  final String webUrl;
  final int actionCount;
  final bool searchable;
  final String? readOnlyReason;

  const AdminModuleSummary({
    required this.slug,
    required this.label,
    required this.section,
    required this.webUrl,
    required this.actionCount,
    this.searchable = false,
    this.readOnlyReason,
  });

  factory AdminModuleSummary.fromJson(Map<String, dynamic> json) =>
      AdminModuleSummary(
        slug: (json['slug'] ?? '').toString(),
        label: (json['label'] ?? '').toString(),
        section: (json['section'] ?? 'main').toString(),
        webUrl: (json['web_url'] ?? '').toString(),
        actionCount: (json['action_count'] as num?)?.toInt() ?? 0,
        searchable: json['searchable'] == true,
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

  /// Optional native route for this module's Create action, e.g.
  /// `/admin/users/create`. When the generic module form is unavailable, the
  /// list screen shows a Create FAB that pushes this route. Null when the API
  /// sends nothing usable.
  final String? createRoute;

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
    this.createRoute,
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
      createRoute: _adminRouteOrNull(json['create_route']),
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

/// One field descriptor from `GET /admin/module/{slug}/form`.
///
/// Types the API sends: text, textarea, email, int, select, date. A field of
/// type select carries [options] (value -> label); everything else ignores it.
class AdminModuleFormField {
  final String name;
  final String label;
  final String type;
  final bool required;
  final int? max;
  final int? min;
  final Map<String, String> options;

  /// JSON `default` (a scalar) stringified - null when the API sends none.
  final String? defaultValue;
  final String? help;

  const AdminModuleFormField({
    required this.name,
    required this.label,
    this.type = 'text',
    this.required = false,
    this.max,
    this.min,
    this.options = const {},
    this.defaultValue,
    this.help,
  });

  bool get isSelect => type == 'select';

  factory AdminModuleFormField.fromJson(Map<String, dynamic> json) {
    final rawOptions = json['options'];
    final options = <String, String>{};
    if (rawOptions is Map) {
      rawOptions.forEach((k, v) => options[k.toString()] = v.toString());
    }
    return AdminModuleFormField(
      name: (json['name'] ?? '').toString(),
      label: (json['label'] ?? json['name'] ?? '').toString(),
      type: (json['type'] ?? 'text').toString(),
      required: json['required'] == true,
      max: _adminIntOrNull(json['max']),
      min: _adminIntOrNull(json['min']),
      options: options,
      defaultValue: json['default']?.toString(),
      help: json['help']?.toString(),
    );
  }
}

/// Create/edit form descriptor: which fields exist, which of them may be
/// edited, and what the current role is allowed to do.
class AdminModuleForm {
  final String slug;
  final String label;
  final bool canCreate;
  final bool canEdit;
  final List<AdminModuleFormField> fields;
  final List<String> editFields;

  const AdminModuleForm({
    required this.slug,
    required this.label,
    this.canCreate = false,
    this.canEdit = false,
    this.fields = const [],
    this.editFields = const [],
  });

  factory AdminModuleForm.fromJson(Map<String, dynamic> json) {
    final rawFields = json['fields'];
    final fields = (rawFields is List ? rawFields : const [])
        .whereType<Map<String, dynamic>>()
        .map(AdminModuleFormField.fromJson)
        .where((f) => f.name.isNotEmpty)
        .toList();
    final rawEdit = json['edit_fields'];
    // Missing edit_fields means "everything editable"; an explicit empty
    // list means the server allows no edits and must be respected.
    final editFields = rawEdit is List
        ? rawEdit.map((e) => e.toString()).toList()
        : fields.map((f) => f.name).toList();
    return AdminModuleForm(
      slug: (json['slug'] ?? '').toString(),
      label: (json['label'] ?? '').toString(),
      canCreate: json['can_create'] == true,
      canEdit: json['can_edit'] == true,
      fields: fields,
      editFields: editFields,
    );
  }

  AdminModuleFormField? fieldByName(String name) {
    for (final field in fields) {
      if (field.name == name) return field;
    }
    return null;
  }

  /// Edit-mode fields in schema order (only the server's edit_fields).
  List<AdminModuleFormField> get editableFields {
    final allowed = editFields.toSet();
    return fields.where((f) => allowed.contains(f.name)).toList();
  }
}

int? _adminIntOrNull(dynamic raw) {
  if (raw == null) return null;
  if (raw is num) return raw.toInt();
  return int.tryParse(raw.toString());
}

/// A route path is only usable when it is a non-empty absolute path. Anything
/// else (null, empty, relative, non-string) degrades to null so the UI hides
/// the entry point instead of pushing a broken route.
String? _adminRouteOrNull(dynamic raw) {
  if (raw is! String) return null;
  final route = raw.trim();
  if (route.isEmpty || !route.startsWith('/')) return null;
  return route;
}

/// One role choice for the admin Create User screen
/// (`GET /admin/users/roles` -> `data.roles[]`).
class AdminUserRole {
  final String value;
  final String label;

  const AdminUserRole({required this.value, required this.label});

  factory AdminUserRole.fromJson(Map<String, dynamic> json) {
    final value = (json['value'] ?? '').toString().trim();
    final label = (json['label'] ?? '').toString().trim();
    return AdminUserRole(value: value, label: label.isEmpty ? value : label);
  }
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
