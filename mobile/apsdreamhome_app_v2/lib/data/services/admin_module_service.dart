import '../../core/constants/app_constants.dart';
import '../../core/errors/failures.dart';
import '../../core/services/api_service.dart';
import '../models/admin_module_models.dart';

/// Client for the Admin Module Engine
/// (`/api/v2/mobile/admin/module*`, registry: config/admin_modules.php).
///
/// Every admin sidebar entry that has no bespoke Flutter page resolves to a
/// module here, so the drawer never needs an external browser as its primary
/// destination.
class AdminModuleService {
  AdminModuleService();
  static final AdminModuleService instance = AdminModuleService();

  List<AdminModuleSummary>? _catalog;

  /// Catalog for this role. Null on ANY failure (offline, 401, 403) so the
  /// shell can fall back to section hubs without crashing.
  Future<List<AdminModuleSummary>?> fetchCatalog({
    bool forceRefresh = false,
  }) async {
    if (!forceRefresh && _catalog != null) return _catalog;
    try {
      AppConstants.initBaseUrl();
      final res = await ApiService().get('/admin/module-catalog');
      if (res['success'] != true) return null;
      final modules = ((res['modules'] as List?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(AdminModuleSummary.fromJson)
          .where((m) => m.slug.isNotEmpty)
          .toList();
      _catalog = modules;
      return modules;
    } catch (_) {
      return null;
    }
  }

  Future<AdminModuleListResult> fetchList(
    String slug, {
    int page = 1,
    int limit = 25,
    String search = '',
    Map<String, String> filters = const {},
  }) async {
    AppConstants.initBaseUrl();
    final query = <String, dynamic>{
      'page': page,
      'limit': limit,
      if (search.trim().isNotEmpty) 'search': search.trim(),
      ...filters,
    };
    final res = await ApiService().get(
      '/admin/module/$slug',
      queryParameters: query,
    );
    if (res['success'] != true) {
      throw Exception(res['error']?.toString() ?? 'Module list load nahi hui');
    }
    final pagination = (res['pagination'] as Map?) ?? const {};
    return AdminModuleListResult(
      schema: AdminModuleSchema.fromJson(
        Map<String, dynamic>.from((res['schema'] as Map?) ?? const {}),
      ),
      rows: ((res['data'] as List?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList(),
      page: (pagination['page'] as num?)?.toInt() ?? page,
      // A zero-row module reports pages=0; the UI always shows at least 1.
      pages: ((pagination['pages'] as num?)?.toInt() ?? 1) < 1
          ? 1
          : (pagination['pages'] as num).toInt(),
      total: (pagination['total'] as num?)?.toInt() ?? 0,
    );
  }

  Future<AdminModuleDetailResult> fetchDetail(String slug, int id) async {
    AppConstants.initBaseUrl();
    final res = await ApiService().get('/admin/module/$slug/$id');
    if (res['success'] != true) {
      throw Exception(
        res['error']?.toString() ?? 'Module record load nahi hua',
      );
    }
    return AdminModuleDetailResult(
      schema: AdminModuleSchema.fromJson(
        Map<String, dynamic>.from((res['schema'] as Map?) ?? const {}),
      ),
      row: Map<String, dynamic>.from((res['data'] as Map?) ?? const {}),
    );
  }

  Future<Map<String, dynamic>> runAction(
    String slug,
    int id,
    String actionKey,
    String value,
  ) async {
    AppConstants.initBaseUrl();
    final res = await ApiService().post(
      '/admin/module/$slug/$id/action/$actionKey',
      data: {'value': value},
    );
    if (res['success'] != true) {
      throw Exception(res['error']?.toString() ?? 'Action save nahi hua');
    }
    return res;
  }

  /// CSV bytes for the current list filters (server caps at 5000 rows and
  /// only exports the module's allow-listed list columns). [truncated] is the
  /// server's honest X-Export-Truncated flag.
  Future<({List<int> bytes, bool truncated})> exportCsv(
    String slug, {
    String search = '',
    Map<String, String> filters = const {},
  }) async {
    AppConstants.initBaseUrl();
    final res = await ApiService().getBytesWithHeaders(
      '/admin/module/$slug/export',
      queryParameters: {
        if (search.trim().isNotEmpty) 'search': search.trim(),
        ...filters,
      },
    );
    return (bytes: res.bytes, truncated: res.headers['x-export-truncated'] == '1');
  }

  /// Create/edit field descriptors for [slug]
  /// (`GET /admin/module/{slug}/form`).
  Future<AdminModuleForm> fetchForm(String slug) async {
    AppConstants.initBaseUrl();
    final res = await ApiService().get('/admin/module/$slug/form');
    if (res['success'] != true) {
      throw Exception(res['error']?.toString() ?? 'Module form load nahi hui');
    }
    return AdminModuleForm.fromJson(
      Map<String, dynamic>.from((res['data'] as Map?) ?? const {}),
    );
  }

  /// Creates one record (`POST /admin/module/{slug}`, body `{fields: {...}}`).
  Future<Map<String, dynamic>> createRecord(
    String slug,
    Map<String, dynamic> fields,
  ) =>
      _submit('/admin/module/$slug', fields, 'Record create nahi hua');

  /// Updates one record (`POST /admin/module/{slug}/{id}`).
  Future<Map<String, dynamic>> updateRecord(
    String slug,
    int id,
    Map<String, dynamic> fields,
  ) =>
      _submit('/admin/module/$slug/$id', fields, 'Record update nahi hua');

  Future<Map<String, dynamic>> _submit(
    String path,
    Map<String, dynamic> fields,
    String fallback,
  ) async {
    AppConstants.initBaseUrl();
    try {
      final res = await ApiService().post(path, data: {'fields': fields});
      if (res['success'] != true) {
        throw AdminModuleFormException(
          res['error']?.toString() ?? res['message']?.toString() ?? fallback,
          fieldErrors: _parseFieldErrors(res['field_errors']),
        );
      }
      return res;
    } on AdminModuleFormException {
      rethrow;
    } on ValidationFailure catch (f) {
      // Inline server field errors survive the ApiService -> form boundary.
      throw AdminModuleFormException(f.message, fieldErrors: f.fieldErrors);
    } on Failure catch (f) {
      throw AdminModuleFormException(f.message);
    }
  }

  /// Role options for the admin Create User screen
  /// (`GET /admin/users/roles`).
  Future<List<AdminUserRole>> fetchUserRoles() async {
    AppConstants.initBaseUrl();
    final res = await ApiService().get('/admin/users/roles');
    if (res['success'] != true) {
      throw Exception(res['error']?.toString() ?? 'Roles load nahi hue');
    }
    final data = res['data'];
    final rawRoles = data is Map ? data['roles'] : data;
    return (rawRoles is List ? rawRoles : const [])
        .whereType<Map<String, dynamic>>()
        .map(AdminUserRole.fromJson)
        .where((role) => role.value.isNotEmpty)
        .toList();
  }

  /// Creates one admin-panel user (`POST /admin/users`).
  ///
  /// The API answers 400 with `{success:false, error}` and 403 when the
  /// current role is not permitted; both surface as
  /// [AdminModuleFormException] so the page can show the server message.
  Future<Map<String, dynamic>> createAdminUser(
    Map<String, dynamic> payload,
  ) async {
    AppConstants.initBaseUrl();
    try {
      final res = await ApiService().post('/admin/users', data: payload);
      if (res['success'] != true) {
        throw AdminModuleFormException(
          res['error']?.toString() ??
              res['message']?.toString() ??
              'User create nahi hua',
        );
      }
      return res;
    } on AdminModuleFormException {
      rethrow;
    } on ValidationFailure catch (f) {
      throw AdminModuleFormException(f.message, fieldErrors: f.fieldErrors);
    } on Failure catch (f) {
      throw AdminModuleFormException(f.message);
    }
  }

  static Map<String, String> _parseFieldErrors(dynamic raw) {
    if (raw is! Map) return const {};
    final out = <String, String>{};
    raw.forEach((key, value) {
      if (value == null) return;
      if (value is List) {
        final parts =
            value.where((e) => e != null).map((e) => e.toString()).toList();
        if (parts.isNotEmpty) out[key.toString()] = parts.join(' ');
      } else {
        out[key.toString()] = value.toString();
      }
    });
    return out;
  }

  /// Test hook: inject a canned catalog without hitting the network.
  void setCatalogForTest(List<AdminModuleSummary>? modules) =>
      _catalog = modules;

  /// Clears the cached catalog. Call on logout so the next session refetches
  /// with its own role's modules.
  void reset() => _catalog = null;
}

/// Error from a module form submit (`POST /admin/module/{slug}[/{id}]`).
///
/// [fieldErrors] is populated when the response body carries
/// `field_errors` (field name -> message) - the form renders each one inline
/// under its field. Otherwise only [message] is known and the UI shows it in
/// a snackbar.
class AdminModuleFormException implements Exception {
  final String message;
  final Map<String, String> fieldErrors;

  const AdminModuleFormException(this.message, {this.fieldErrors = const {}});

  @override
  String toString() => message;
}
