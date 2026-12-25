import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_riverpod/legacy.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../../core/errors/failures.dart';
import '../../core/services/api_service.dart';
import '../../core/services/database_helper.dart';
import '../../core/services/notification_service.dart';
import '../../core/utils/logger.dart';
import '../../core/constants/app_constants.dart';
import '../models/user_model.dart';

/// Auth Repository - Handles authentication & user data
class AuthRepository {
  final ApiService _apiService;
  final DatabaseHelper _dbHelper;
  final FlutterSecureStorage _secureStorage;

  AuthRepository(this._apiService, this._dbHelper, this._secureStorage);

  /// Login with email/password
  Future<UserModel> login(String email, String password) async {
    try {
      AppLogger.info('[AuthRepo] Calling API login...');
      final response = await _apiService.login(email, password);

      AppLogger.info('[AuthRepo] Response success: ${response['success']}');
      if (response['success'] != true) {
        throw Exception(response['message']?.toString() ??
            response['error']?.toString() ??
            'Login failed. Please try again.');
      }

      final userData = response['data']['user'] as Map<String, dynamic>;
      final token = response['data']['token'] as String;
      AppLogger.info(
        '[AuthRepo] Got userId=${userData['userId']}, rank=${userData['rank']}, tokenPresent=${token.isNotEmpty}',
      );

      // Save token
      AppLogger.info('[AuthRepo] Saving token...');
      await _apiService.saveToken(token);
      await _secureStorage.write(key: 'auth_token', value: token);
      AppLogger.info('[AuthRepo] Token saved');

      // Create user model
      AppLogger.info('[AuthRepo] Creating UserModel fromJson...');
      final user = UserModel.fromJson(userData);
      AppLogger.info(
        '[AuthRepo] UserModel created: userId=${user.userId}, rank=${user.rank}, isAssociate=${user.isAssociate}',
      );

      // Save user to local DB
      AppLogger.info('[AuthRepo] Saving user to DB...');
      try {
        await _dbHelper.saveUser(user.toJson());
        AppLogger.info('[AuthRepo] User saved to DB');
      } catch (dbErr) {
        AppLogger.warning('[AuthRepo] DB save failed (non-fatal): $dbErr');
      }
      await _secureStorage.write(
        key: 'current_user',
        value: user.toJson().toString(),
      );
      AppLogger.info('[AuthRepo] Returning user...');

      return user;
    } catch (e, stackTrace) {
      AppLogger.error('[AuthRepo] LOGIN FAILED', e, stackTrace);
      // Surface the server's message cleanly — previously this wrapped
      // every failure as 'Login failed: Login failed' (raw exception
      // text in the snackbar, no hint whether it was credentials,
      // lockout, or network).
      if (e is Failure) {
        final msg = e.message.trim();
        throw Exception(msg.isEmpty ? 'Login failed. Please try again.' : msg);
      }
      if (e is Exception) {
        var msg = e.toString().replaceFirst('Exception: ', '').trim();
        if (msg.startsWith('Login failed:')) {
          msg = msg.substring('Login failed:'.length).trim();
        }
        throw Exception(msg.isEmpty ? 'Login failed. Please try again.' : msg);
      }
      rethrow;
    }
  }

  /// Login with Firebase (Phone OTP)
  Future<UserModel> loginWithFirebase(String firebaseUid, String phone) async {
    try {
      final response = await _apiService.post(
        '/auth/firebase-login',
        data: {'firebase_uid': firebaseUid, 'phone': phone},
      );

      if (response['success'] != true) {
        throw Exception(response['message'] ?? 'Firebase login failed');
      }

      final userData = response['data']['user'] as Map<String, dynamic>;
      final token = response['data']['token'] as String;

      await _apiService.saveToken(token);

      final user = UserModel.fromJson(userData);
      await _dbHelper.saveUser(user.toJson());

      return user;
    } catch (e) {
      throw Exception('Firebase login failed: $e');
    }
  }

  /// Login with Air Login (OTP without password)
  Future<void> requestAirLoginOtp(String identifier) async {
    final response = await _apiService.post(
      AppConstants.airLoginEndpoint,
      data: {'identifier': identifier},
    );
    if (response['success'] != true) {
      throw Exception(response['message'] ?? 'Failed to send OTP');
    }
  }

  Future<String?> verifyAirLoginOtp(String otp) async {
    final response = await _apiService.post(
      AppConstants.airLoginVerifyEndpoint,
      data: {'otp': otp},
    );
    if (response['success'] != true) {
      throw Exception(response['message'] ?? 'OTP verification failed');
    }
    final token = response['data']['token'] as String;
    await _apiService.saveToken(token);
    await _secureStorage.write(key: 'auth_token', value: token);

    final userData = response['data']['user'] as Map<String, dynamic>;
    final user = UserModel.fromJson(userData);
    await _dbHelper.saveUser(user.toJson());
    await _secureStorage.write(
      key: 'current_user',
      value: user.toJson().toString(),
    );
    return token;
  }

  /// Register new user. Null return = pending-approval account created
  /// (MLM role without a sponsor): no session/token exists yet.
  Future<UserModel?> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    String? role,
    String? parentReferralCode,
  }) async {
    try {
      final data = <String, dynamic>{
        'name': name,
        'email': email,
        'phone': phone,
        'password': password,
        'role': role ?? 'customer',
      };
      if (parentReferralCode != null && parentReferralCode.isNotEmpty) {
        data['parent_referral_code'] = parentReferralCode;
        data['referral_code'] = parentReferralCode;
      }
      final response = await _apiService.post('/auth/register', data: data);

      if (response['success'] != true) {
        throw Exception(response['message'] ?? 'Registration failed');
      }

      final respData = response['data'];
      if (respData is Map && respData['pending'] == true) {
        return null;
      }

      // Auto login after registration
      return await login(email, password);
    } catch (e) {
      // ApiService Failures already carry user-friendly messages (incl.
      // server validation text); don't bury them under a generic prefix.
      if (e is Failure) rethrow;
      throw Exception('Registration failed: $e');
    }
  }

  /// Logout user
  Future<void> logout() async {
    try {
      // Call API logout (if online)
      if (await _apiService.isConnected()) {
        await _apiService.post('/auth/logout');
      }
    } catch (e) {
      // Ignore API errors on logout
    } finally {
      // Clear local data
      await _apiService.logout();
      await _secureStorage.deleteAll();
      await _dbHelper.clearUserData();
      // The push inbox is device-scoped; never let the next account see
      // the previous user's notification history.
      await NotificationService().clearAll();
    }
  }

  /// Get current user
  Future<UserModel?> getCurrentUser() async {
    final localUser = await _dbHelper.getCurrentUser();

    // Check for token — skip API if no token
    final token = await _apiService.getToken();
    if (token == null || token.isEmpty) {
      return localUser != null ? UserModel.fromJson(localUser) : null;
    }

    // If online, fetch fresh from API first (the SQLite snapshot is from
    // login time and goes stale — e.g. a referral code activated later
    // never appeared on the dashboard banner). Local cache is only the
    // offline/failure fallback.
    if (await _apiService.isConnected()) {
      try {
        final response = await _apiService.getProfile();
        final user = UserModel.fromJson(
          response['data'] as Map<String, dynamic>,
        );
        await _dbHelper.saveUser(user.toJson());
        return user;
      } catch (e) {
        if (localUser != null) return UserModel.fromJson(localUser);
        return null;
      }
    }

    return localUser != null ? UserModel.fromJson(localUser) : null;
  }

  /// Update user profile
  Future<UserModel> updateProfile({
    String? name,
    String? email,
    String? phone,
    String? profileImage,
  }) async {
    final data = <String, dynamic>{};
    if (name != null) data['name'] = name;
    if (email != null) data['email'] = email;
    if (phone != null) data['phone'] = phone;
    if (profileImage != null) data['profile_image'] = profileImage;

    try {
      final response = await _apiService.put('/user/profile', data: data);

      final user = UserModel.fromJson(response['data'] as Map<String, dynamic>);
      await _dbHelper.saveUser(user.toJson());

      return user;
    } catch (e) {
      // Queue for sync if offline
      if (!(await _apiService.isConnected())) {
        await _dbHelper.addToSyncQueue(
          entityType: 'user_profile',
          entityId: 'current',
          action: 'update',
          data: data,
        );
      }
      throw Exception('Update failed: $e');
    }
  }

  /// Check if user is logged in
  Future<bool> isLoggedIn() async {
    final token = await _apiService.getToken();
    return token != null && token.isNotEmpty;
  }

  /// Refresh token
  Future<String?> refreshToken() async {
    try {
      final response = await _apiService.post('/auth/refresh');
      final newToken = response['data']['token'] as String;
      await _apiService.saveToken(newToken);
      return newToken;
    } catch (e) {
      return null;
    }
  }

  /// Change password
  Future<void> changePassword(
    String currentPassword,
    String newPassword,
  ) async {
    await _apiService.post(
      '/auth/change-password',
      data: {'current_password': currentPassword, 'new_password': newPassword},
    );
  }

  /// Forgot password
  Future<void> forgotPassword(String email) async {
    await _apiService.post('/auth/forgot-password', data: {'email': email});
  }

  /// Verify OTP
  Future<bool> verifyOtp(String phone, String otp) async {
    final response = await _apiService.post(
      '/auth/verify-otp',
      data: {'phone': phone, 'otp': otp},
    );
    return response['success'] == true;
  }

  /// Resend OTP
  Future<void> resendOtp(String phone) async {
    await _apiService.post('/auth/resend-otp', data: {'phone': phone});
  }

  /// Get user role
  Future<String?> getUserRole() async {
    final user = await getCurrentUser();
    return user?.role;
  }

  /// Check if user has role
  Future<bool> hasRole(String role) async {
    final userRole = await getUserRole();
    return userRole == role;
  }
}

/// Provider for AuthRepository
final authRepositoryProvider = Provider<AuthRepository>((ref) {
  final apiService = ApiService();
  final dbHelper = DatabaseHelper();
  const secureStorage = FlutterSecureStorage();
  return AuthRepository(apiService, dbHelper, secureStorage);
});

/// Provider for current user
final currentUserProvider = FutureProvider.autoDispose<UserModel?>((ref) async {
  final repository = ref.watch(authRepositoryProvider);
  return await repository.getCurrentUser();
});

/// Provider for auth state
final authStateProvider = StateNotifierProvider<AuthStateNotifier, AuthState>(
  (ref) => AuthStateNotifier(ref.watch(authRepositoryProvider)),
);

/// Auth State
class AuthState {
  final UserModel? user;
  final bool isLoading;
  final String? error;

  const AuthState({this.user, this.isLoading = false, this.error});

  bool get isAuthenticated => user != null;
}

/// Auth State Notifier
class AuthStateNotifier extends StateNotifier<AuthState> {
  final AuthRepository _repository;

  AuthStateNotifier(this._repository) : super(const AuthState()) {
    _init();
  }

  Future<void> _init() async {
    state = const AuthState(isLoading: true);
    try {
      final user = await _repository.getCurrentUser();
      state = AuthState(user: user);
    } catch (e) {
      state = AuthState(error: e.toString());
    }
  }

  Future<void> login(String email, String password) async {
    state = const AuthState(isLoading: true);
    try {
      final user = await _repository.login(email, password);
      state = AuthState(user: user);
    } catch (e) {
      state = AuthState(error: e.toString());
    }
  }

  Future<void> logout() async {
    state = const AuthState(isLoading: true);
    await _repository.logout();
    state = const AuthState();
  }

  Future<void> updateProfile({
    String? name,
    String? email,
    String? phone,
  }) async {
    if (state.user == null) return;

    state = AuthState(user: state.user, isLoading: true);
    try {
      final user = await _repository.updateProfile(
        name: name,
        email: email,
        phone: phone,
      );
      state = AuthState(user: user);
    } catch (e) {
      state = AuthState(user: state.user, error: e.toString());
    }
  }
}
