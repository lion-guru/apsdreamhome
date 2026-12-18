import '../../core/constants/app_constants.dart';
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
      pages: (pagination['pages'] as num?)?.toInt() ?? 1,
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
  /// only exports the module's allow-listed list columns).
  Future<List<int>> exportCsv(
    String slug, {
    String search = '',
    Map<String, String> filters = const {},
  }) async {
    AppConstants.initBaseUrl();
    return ApiService().getBytes(
      '/admin/module/$slug/export',
      queryParameters: {
        if (search.trim().isNotEmpty) 'search': search.trim(),
        ...filters,
      },
    );
  }

  /// Test hook: inject a canned catalog without hitting the network.
  void setCatalogForTest(List<AdminModuleSummary>? modules) =>
      _catalog = modules;
}
