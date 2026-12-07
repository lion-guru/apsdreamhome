import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../core/services/api_service.dart';
import '../../core/utils/logger.dart';

class EmployeeService {
  final ApiService _api = ApiService();

  Future<Map<String, dynamic>> getDashboard() async {
    try {
      final res = await _api.get('/employee/dashboard');
      return (res['data'] is Map<String, dynamic>) ? res['data'] as Map<String, dynamic> : {};
    } catch (e, st) {
      // Propagate: the dashboard page has its own error+Retry UI. Swallowing
      // to {} silently rendered a zeroed screen with no failure signal.
      AppLogger.error('Employee dashboard error', e, st);
      rethrow;
    }
  }

  Future<List<Map<String, dynamic>>> getTasks({String? status}) async {
    try {
      final params = <String, dynamic>{};
      if (status != null) params['status'] = status;
      final res = await _api.get('/employee/tasks', queryParameters: params);
      // Backend wraps as {tasks: [...]}; older builds returned a bare list.
      // Handle both — indexing a List with 'tasks' threw and hid all tasks.
      final data = res['data'];
      final List<dynamic> raw;
      if (data is List) {
        raw = data;
      } else if (data is Map<String, dynamic>) {
        raw = (data['tasks'] as List?) ?? const [];
      } else {
        raw = const [];
      }
      return List<Map<String, dynamic>>.from(raw);
    } catch (e, st) {
      AppLogger.error('Employee tasks error', e, st);
      return [];
    }
  }

  Future<Map<String, dynamic>> getAttendance({int days = 30}) async {
    try {
      final res = await _api.get('/employee/attendance', queryParameters: {'days': days});
      final data = res['data'];
      if (data is Map<String, dynamic>) return data;
      if (data is List) return {'records': data, 'total': data.length};
      return {};
    } catch (e, st) {
      AppLogger.error('Employee attendance error', e, st);
      return {};
    }
  }
}

final employeeServiceProvider = Provider<EmployeeService>((ref) => EmployeeService());

final employeeDashboardProvider = FutureProvider<Map<String, dynamic>>((ref) async {
  return ref.watch(employeeServiceProvider).getDashboard();
});

final employeeTasksProvider = FutureProvider.family<List<Map<String, dynamic>>, String?>((ref, status) async {
  return ref.watch(employeeServiceProvider).getTasks(status: status);
});

final employeeAttendanceProvider = FutureProvider.family<Map<String, dynamic>, int>((ref, days) async {
  return ref.watch(employeeServiceProvider).getAttendance(days: days);
});
