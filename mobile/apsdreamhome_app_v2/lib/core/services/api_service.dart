import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart' show kDebugMode;
import 'dart:developer' show log;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:connectivity_plus/connectivity_plus.dart';
import '../constants/app_constants.dart';
import '../errors/failures.dart';
import 'home_widget_service.dart';
import 'storage_service.dart';

class ApiService {
  static final ApiService _instance = ApiService._internal();
  factory ApiService() => _instance;
  ApiService._internal();

  late Dio _dio;
  late Dio _webDio;
  final FlutterSecureStorage _secureStorage = const FlutterSecureStorage();

  /// Dio pointed at web API base (e.g. /api/ai/*) — separate from /api/v2/mobile/
  Dio get webDio => _webDio;

  Future<void> initialize() async {
    _dio = Dio(
      BaseOptions(
        baseUrl:
            '${AppConstants.baseUrl.endsWith('/') ? AppConstants.baseUrl : '${AppConstants.baseUrl}/'}${AppConstants.apiVersion}/',
        connectTimeout: const Duration(seconds: 30),
        receiveTimeout: const Duration(seconds: 30),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          // ngrok's free tier serves an HTML warning interstitial to requests
          // without this header (HTTP 200!), which silently breaks JSON decoding.
          if (kDebugMode) 'ngrok-skip-browser-warning': 'true',
        },
      ),
    );

    // Web AI Dio: /api/* paths (chat, search, routing, valuation, document-ai...)
    _webDio = Dio(
      BaseOptions(
        baseUrl:
            '${AppConstants.baseUrl.endsWith('/') ? AppConstants.baseUrl : '${AppConstants.baseUrl}/'}api/',
        connectTimeout: const Duration(seconds: 30),
        receiveTimeout: const Duration(seconds: 30),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          if (kDebugMode) 'ngrok-skip-browser-warning': 'true',
        },
      ),
    );
    _webDio.interceptors.add(AuthInterceptor(this));

    // Add auth interceptor
    _dio.interceptors.add(AuthInterceptor(this));

    // Debug-only request logging, without bodies/headers: payloads can
    // contain passwords and Bearer tokens (security audit 2026-12-06 —
    // this interceptor previously logged bodies in every build mode).
    if (kDebugMode) {
      _dio.interceptors.add(
        LogInterceptor(
          requestHeader: false,
          responseHeader: false,
          requestBody: false,
          responseBody: false,
          logPrint: (object) => log(object.toString()),
        ),
      );
    }
  }

  // Check network connectivity
  Future<bool> isConnected() async {
    final result = await Connectivity().checkConnectivity();
    return result.isNotEmpty && !result.contains(ConnectivityResult.none);
  }

  // Generic API request method
  Future<Map<String, dynamic>> request({
    required String method,
    required String endpoint,
    dynamic data,
    Map<String, dynamic>? queryParameters,
    Options? options,
  }) async {
    try {
      if (!await isConnected()) {
        throw const NetworkFailure('No internet connection');
      }

      String cleanEndpoint = endpoint;
      bool useWebApi = false;
      if (cleanEndpoint.startsWith('/')) {
        cleanEndpoint = cleanEndpoint.substring(1);
      }
      if (cleanEndpoint.startsWith('api/v2/mobile/')) {
        cleanEndpoint = cleanEndpoint.substring('api/v2/mobile/'.length);
      }
      // Web API paths (/api/ai/*, /api/document-ai/*, /api/voice-agent/*) must
      // hit the web base, not the /api/v2/mobile/ base — else 404 (double prefix).
      if (cleanEndpoint.startsWith('api/')) {
        useWebApi = true;
        cleanEndpoint = cleanEndpoint.substring('api/'.length);
      }

      final requestOptions =
          options?.copyWith(method: method) ?? Options(method: method);

      final response = await (useWebApi ? _webDio : _dio).request(
        cleanEndpoint,
        data: data,
        queryParameters: queryParameters,
        options: requestOptions,
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        if (response.data is Map<String, dynamic>) {
          return response.data as Map<String, dynamic>;
        }
        // A proxy/tunnel (e.g. ngrok) can return an HTML interstitial with
        // HTTP 200. Never leak a cast error into a user-facing snackbar.
        if (kDebugMode) {
          log('Unexpected non-JSON response from $endpoint');
        }
        throw const ServerFailure('Unexpected response from server. Please try again.');
      } else {
        throw ServerFailure(_statusMessage(response.statusCode));
      }
    } on DioException catch (e) {
      final serverMsg = _friendlyMessage(_serverErrorText(e.response?.data));

      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout) {
        throw const NetworkFailure('Connection timeout. Please check your internet connection.');
      } else if (e.type == DioExceptionType.connectionError) {
        throw const NetworkFailure('No internet connection or server unreachable.');
      } else if (e.response?.statusCode == 401) {
        throw AuthenticationFailure(serverMsg ?? 'Invalid email or password');
      } else if (e.response?.statusCode == 403) {
        throw PermissionFailure(serverMsg ?? 'Access forbidden for this account');
      } else if (e.response?.statusCode == 409) {
        throw ValidationFailure(serverMsg ?? 'An account with these details already exists');
      } else if (e.response?.statusCode == 422) {
        throw ValidationFailure(
          serverMsg ?? 'Please check the highlighted details and try again.',
          fieldErrors: _fieldErrorsFromResponse(e.response?.data),
        );
      } else if (e.response?.statusCode == 400) {
        throw ValidationFailure(
          serverMsg ?? 'Invalid request. Please check your details.',
          fieldErrors: _fieldErrorsFromResponse(e.response?.data),
        );
      } else if (e.response?.statusCode != null) {
        throw ServerFailure(serverMsg ?? _statusMessage(e.response?.statusCode));
      } else {
        throw const NetworkFailure('Network issue. Please check your connection and try again.');
      }
    } on Failure {
      rethrow;
    } catch (e) {
      if (kDebugMode) {
        log('API request failed ($method $endpoint): $e');
      }
      throw const UnknownFailure('Something went wrong. Please try again in a moment.');
    }
  }

  static String _statusMessage(int? status) {
    switch (status) {
      case 404:
        return 'The requested information is not available right now.';
      case 429:
        return 'Too many requests. Please wait a minute and try again.';
      case 500:
      case 502:
      case 503:
      case 504:
        return 'Our server is temporarily unavailable. Please try again shortly.';
      default:
        return 'Could not complete the request (code ${status ?? 'unknown'}). Please try again.';
    }
  }

  static String? _serverErrorText(dynamic body) {
    if (body is! Map) return null;
    final raw = body['message'] ?? body['error'] ?? body['error_message'];
    return raw?.toString();
  }

  /// Never surface raw PHP/PDO/Exception text or the string "Unknown error occurred".
  static String? _friendlyMessage(String? raw) {
    if (raw == null || raw.trim().isEmpty) return null;
    final text = raw.trim();
    final lower = text.toLowerCase();
    const leakMarkers = [
      'exception:',
      'pdoexception',
      'sqlstate',
      'stack trace',
      'syntax error',
      'unknown error occurred',
      'undefined array key',
      'fatal error',
      'typeerror',
      'sql',
    ];
    for (final marker in leakMarkers) {
      if (lower.contains(marker)) return null;
    }
    return text.length > 180 ? '${text.substring(0, 177)}...' : text;
  }

  // HTTP methods
  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, dynamic>? queryParameters,
  }) async {
    return request(
      method: 'GET',
      endpoint: endpoint,
      queryParameters: queryParameters,
    );
  }

  Future<Map<String, dynamic>> post(String endpoint, {dynamic data}) async {
    return request(method: 'POST', endpoint: endpoint, data: data);
  }

  Future<Map<String, dynamic>> put(
    String endpoint, {
    Map<String, dynamic>? data,
  }) async {
    return request(method: 'PUT', endpoint: endpoint, data: data);
  }

  Future<Map<String, dynamic>> delete(String endpoint) async {
    return request(method: 'DELETE', endpoint: endpoint);
  }

  // Auth methods
  Future<Map<String, dynamic>> login(String email, String password) async {
    return post(
      AppConstants.loginEndpoint,
      data: {'email': email, 'password': password},
    );
  }

  // Air Login (OTP-based login without password)
  Future<Map<String, dynamic>> requestAirLoginOtp(String identifier) async {
    return post(
      AppConstants.airLoginEndpoint,
      data: {'identifier': identifier},
    );
  }

  Future<Map<String, dynamic>> verifyAirLoginOtp(String otp) async {
    return post(
      AppConstants.airLoginVerifyEndpoint,
      data: {'otp': otp},
    );
  }

  Future<void> logout() async {
    await _secureStorage.delete(key: AppConstants.tokenKey);
    await _secureStorage.delete(key: AppConstants.userIdKey);
    await _secureStorage.delete(key: AppConstants.userProfileKey);
  }

  Future<String?> getToken() async {
    return await _secureStorage.read(key: AppConstants.tokenKey);
  }

  Future<void> saveToken(String token) async {
    await _secureStorage.write(key: AppConstants.tokenKey, value: token);
  }

  // Sync methods
  Future<Map<String, dynamic>> syncData(Map<String, dynamic> syncData) async {
    return post(AppConstants.syncEndpoint, data: syncData);
  }

  // Offline-aware EMI fetch for Associate EMI Tracker
  Future<OfflineEmiResult> getAssociateEmiTrackerOffline() async {
    final storage = StorageService();
    
    // Try to get cached data first
    final cachedData = storage.getCachedEmiData();
    
    if (cachedData != null && cachedData.isNotEmpty) {
      // Keep the home-screen widget in step with the cached EMI list.
      await HomeWidgetService().syncFromEmiCache();
      // Return cached data immediately
      return OfflineEmiResult(
        emis: cachedData,
        fromCache: true,
        cacheTimestamp: storage.getCacheTimestamp(),
      );
    }

    // No cache, try network
    try {
      final response = await get(
        '${AppConstants.apiVersion}${AppConstants.associateEmiTrackerEndpoint}',
      );
      if (response['success'] == true && response['data'] != null) {
        final data = response['data'];
        final emis = data is List ? data : [];
        final emisList = List<Map<String, dynamic>>.from(emis);
        
        // Cache the fresh data
        await storage.cacheEmiData(emisList);
        // Keep the home-screen "Next EMI" widget in step with the cache.
        await HomeWidgetService().syncFromEmiCache();
        
        return OfflineEmiResult(
          emis: emisList,
          fromCache: false,
          cacheTimestamp: DateTime.now(),
        );
      }
    } catch (e) {
      // If network fails but we have stale cache, return it
      if (cachedData != null && cachedData.isNotEmpty) {
        return OfflineEmiResult(
          emis: cachedData,
          fromCache: true,
          cacheTimestamp: storage.getCacheTimestamp(),
          isStale: true,
        );
      }
      rethrow;
    }

    return OfflineEmiResult(emis: [], fromCache: false);
  }

  // Force refresh EMI data (bypass cache)
  Future<List<Map<String, dynamic>>> refreshAssociateEmiTracker() async {
    final storage = StorageService();
    final response = await get(
      '${AppConstants.apiVersion}${AppConstants.associateEmiTrackerEndpoint}',
    );
    if (response['success'] == true && response['data'] != null) {
      final data = response['data'];
      final emis = data is List ? data : [];
      final emisList = List<Map<String, dynamic>>.from(emis);
      await storage.cacheEmiData(emisList);
      await HomeWidgetService().syncFromEmiCache();
      return emisList;
    }
    return [];
  }

  Future<List<Map<String, dynamic>>> getProperties({
    Map<String, dynamic>? filters,
  }) async {
    final response = await get(
      AppConstants.propertiesEndpoint,
      queryParameters: filters,
    );
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<List<Map<String, dynamic>>> getLeads({
    Map<String, dynamic>? filters,
  }) async {
    final response = await get(
      AppConstants.leadsEndpoint,
      queryParameters: filters,
    );
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<List<Map<String, dynamic>>> getCommissions({
    Map<String, dynamic>? filters,
  }) async {
    final response = await get(
      AppConstants.commissionsEndpoint,
      queryParameters: filters,
    );
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<List<Map<String, dynamic>>> getIncentives() async {
    final response = await get(AppConstants.incentivesEndpoint);
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<List<Map<String, dynamic>>> getDocuments() async {
    final response = await get('/mlm/documents');
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<Map<String, dynamic>> getUpdates(
    String lastSync,
    String userId,
  ) async {
    final response = await get(
      AppConstants.updatesEndpoint,
      queryParameters: {'last_sync': lastSync, 'user_id': userId},
    );
    return (response['data'] ?? {}) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> uploadDocument(
    String filePath,
    String documentType,
  ) async {
    final fileName = filePath.split('/').last;
    final formData = FormData.fromMap({
      'document_type': documentType,
      'document': await MultipartFile.fromFile(filePath, filename: fileName),
    });

    final response = await post(
      AppConstants.uploadDocumentEndpoint,
      data: formData,
    );
    return response;
  }

  /// Agent document upload — lands in the same `documents` table the
  /// Agent Documents page lists (`/agent/documents`), unlike
  /// [uploadDocument] which records into the customer locker.
  Future<Map<String, dynamic>> uploadAgentDocument(
    String filePath,
    String documentType,
  ) async {
    final fileName = filePath.split('/').last;
    final formData = FormData.fromMap({
      'document_type': documentType,
      'document': await MultipartFile.fromFile(filePath, filename: fileName),
    });
    final response = await post(
      '${AppConstants.apiVersion}/agent/documents/upload',
      data: formData,
    );
    return response;
  }

  /// Generic authenticated GET returning raw bytes (CSV/PDF exports).
  /// Same path normalization as [request].
  Future<List<int>> getBytes(
    String endpoint, {
    Map<String, dynamic>? queryParameters,
    String accept = 'text/csv',
  }) async {
    final res = await getBytesWithHeaders(
      endpoint,
      queryParameters: queryParameters,
      accept: accept,
    );
    return res.bytes;
  }

  /// Like [getBytes] but also returns the (lower-cased) response headers, so
  /// callers can honour flags such as `X-Export-Truncated`.
  Future<({List<int> bytes, Map<String, String> headers})> getBytesWithHeaders(
    String endpoint, {
    Map<String, dynamic>? queryParameters,
    String accept = 'text/csv',
  }) async {
    var path = endpoint;
    if (path.startsWith('/')) path = path.substring(1);
    if (path.startsWith('api/v2/mobile/')) {
      path = path.substring('api/v2/mobile/'.length);
    }
    final response = await _dio.get(
      path,
      queryParameters: queryParameters,
      options: Options(
        responseType: ResponseType.bytes,
        headers: {'Accept': accept},
      ),
    );
    final headers = <String, String>{};
    response.headers.forEach((name, values) {
      if (values.isNotEmpty) headers[name.toLowerCase()] = values.first;
    });
    final data = response.data;
    final bytes = data is List<int> ? data : List<int>.from(data as List);
    return (bytes: bytes, headers: headers);
  }

  /// Extracts `field_errors` from a 400/422 JSON body (map or list values).
  static Map<String, String> _fieldErrorsFromResponse(dynamic data) {
    if (data is! Map) return const {};
    final raw = data['field_errors'];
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

  /// Authenticated agent-document download (owner+tenant scoped
  /// server-side). Returns bytes + filename; throws on HTTP errors.
  Future<Map<String, dynamic>> downloadAgentDocument(int id) async {
    var path = '${AppConstants.apiVersion}/agent/documents/$id/download';
    if (path.startsWith('/')) path = path.substring(1);
    if (path.startsWith('api/v2/mobile/')) {
      path = path.substring('api/v2/mobile/'.length);
    }
    final response = await _dio.get(
      path,
      options: Options(responseType: ResponseType.bytes),
    );
    return {'success': true, 'bytes': response.data, 'filename': 'document_$id'};
  }

  /// Authenticated download of a self-uploaded user document
  /// (owner+tenant scoped server-side).
  Future<Map<String, dynamic>> downloadUserDocument(int id) async {
    var path = '${AppConstants.apiVersion}/user/documents/$id/download';
    if (path.startsWith('/')) path = path.substring(1);
    if (path.startsWith('api/v2/mobile/')) {
      path = path.substring('api/v2/mobile/'.length);
    }
    final response = await _dio.get(
      path,
      options: Options(responseType: ResponseType.bytes),
    );
    return {'success': true, 'bytes': response.data, 'filename': 'document_$id'};
  }

  /// Authenticated download of a customer's locker document that the
  /// calling associate is allowed to see (customers who booked through
  /// them; scoped server-side). Returns bytes + filename; throws on
  /// HTTP errors.
  Future<Map<String, dynamic>> downloadAssociateCustomerDocument(int id) async {
    var path = '${AppConstants.apiVersion}/associate/customer-documents/$id/download';
    if (path.startsWith('/')) path = path.substring(1);
    if (path.startsWith('api/v2/mobile/')) {
      path = path.substring('api/v2/mobile/'.length);
    }
    final response = await _dio.get(
      path,
      options: Options(responseType: ResponseType.bytes),
    );
    return {'success': true, 'bytes': response.data, 'filename': 'document_$id'};
  }

  /// Authenticated download of the signed allotment letter PDF
  /// (owner-scoped server-side). Returns bytes + filename.
  Future<Map<String, dynamic>> downloadAllotmentLetter(int allotmentId) async {
    var path = '${AppConstants.apiVersion}/allotments/$allotmentId/download';
    if (path.startsWith('/')) path = path.substring(1);
    if (path.startsWith('api/v2/mobile/')) {
      path = path.substring('api/v2/mobile/'.length);
    }
    final response = await _dio.get(
      path,
      options: Options(responseType: ResponseType.bytes),
    );
    return {
      'success': true,
      'bytes': response.data,
      'filename': 'Allotment-Letter-$allotmentId.pdf',
    };
  }

  Future<Map<String, dynamic>> getProfile() async {
    return get(AppConstants.profileEndpoint);
  }

  Future<Map<String, dynamic>> parseLead(String text) async {
    final response = await post(
      AppConstants.parseLeadEndpoint,
      data: {'text': text},
    );
    return (response['data'] ?? {}) as Map<String, dynamic>;
  }

  // Campaign Templates
  Future<List<Map<String, dynamic>>> getCampaignTemplates({
    Map<String, dynamic>? queryParameters,
  }) async {
    final response = await get(
      AppConstants.campaignTemplatesEndpoint,
      queryParameters: queryParameters,
    );
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<Map<String, dynamic>> getCampaignTemplate(String id) async {
    final response = await get('${AppConstants.campaignTemplateDetailEndpoint}$id');
    return (response['data'] ?? {}) as Map<String, dynamic>;
  }

  // Voice Uploads
  Future<List<Map<String, dynamic>>> getVoiceUploads({
    Map<String, dynamic>? queryParameters,
  }) async {
    final response = await get(
      AppConstants.voiceUploadsEndpoint,
      queryParameters: queryParameters,
    );
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<Map<String, dynamic>> getVoiceUpload(String id) async {
    final response = await get('${AppConstants.voiceUploadDetailEndpoint}$id');
    return (response['data'] ?? {}) as Map<String, dynamic>;
  }

  // App Feedback
  Future<List<Map<String, dynamic>>> getAppFeedback({
    Map<String, dynamic>? queryParameters,
  }) async {
    final response = await get(
      AppConstants.appFeedbackEndpoint,
      queryParameters: queryParameters,
    );
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<Map<String, dynamic>> submitAppFeedback(Map<String, dynamic> data) async {
    final response = await post(AppConstants.appFeedbackEndpoint, data: data);
    return response;
  }

  Future<Map<String, dynamic>> getAppFeedbackDetail(String id) async {
    final response = await get('${AppConstants.appFeedbackDetailEndpoint}$id');
    return (response['data'] ?? {}) as Map<String, dynamic>;
  }

  // Search History
  Future<List<Map<String, dynamic>>> getSearchHistory({
    Map<String, dynamic>? queryParameters,
  }) async {
    final response = await get(
      AppConstants.searchHistoryEndpoint,
      queryParameters: queryParameters,
    );
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  // Registry Timeline (customer)
  Future<Map<String, dynamic>> getRegistryTimeline(String bookingId) async {
    final response = await get('${AppConstants.registryTimelineEndpoint}$bookingId');
    return (response['data'] ?? {}) as Map<String, dynamic>;
  }

  /// Download URL for the branded possession-certificate PDF (Bearer header required).
  String possessionCertificateUrl(String bookingId) {
    return '${AppConstants.baseUrl}${AppConstants.possessionCertificateEndpoint}$bookingId';
  }

  // Payout Batches (staff)
  Future<List<Map<String, dynamic>>> getPayoutBatches({
    Map<String, dynamic>? queryParameters,
  }) async {
    final response = await get(
      AppConstants.payoutBatchesEndpoint,
      queryParameters: queryParameters,
    );
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<Map<String, dynamic>> getPayoutBatchDetail(String id) async {
    final response = await get('${AppConstants.payoutBatchDetailEndpoint}$id');
    return (response['data'] ?? {}) as Map<String, dynamic>;
  }

  /// Download URL for the bank bulk-upload CSV (Bearer header required).
  String payoutBatchExportUrl(String id, {String format = 'generic'}) {
    return '${AppConstants.baseUrl}${AppConstants.payoutBatchDetailEndpoint}$id${AppConstants.payoutBatchExportSuffix}?format=$format';
  }

  // Site Visit Dispatch (staff)
  Future<Map<String, dynamic>> assignSiteVisitExecutive({
    required String visitId,
    required String executiveId,
    String? cabAssigned,
    String? pickupTime,
  }) async {
    final response = await post(
      '${AppConstants.siteVisitDispatchEndpoint}$visitId${AppConstants.siteVisitAssignSuffix}',
      data: {
        'executive_id': executiveId,
        'cab_assigned': ?cabAssigned,
        'pickup_time': ?pickupTime,
      },
    );
    return response;
  }

  Future<Map<String, dynamic>> markSiteVisitOutcome({
    required String visitId,
    required String outcome,
    String? plotPreference,
    String? budgetFeedback,
    String? outcomeNotes,
    String? followupDate,
  }) async {
    final response = await post(
      '${AppConstants.siteVisitDispatchEndpoint}$visitId${AppConstants.siteVisitOutcomeSuffix}',
      data: {
        'outcome': outcome,
        'plot_preference': ?plotPreference,
        'budget_feedback': ?budgetFeedback,
        'outcome_notes': ?outcomeNotes,
        'followup_date': ?followupDate,
      },
    );
    return response;
  }

  Future<Map<String, dynamic>> sendSiteVisitPin(String visitId) async {
    final response = await post(
      '${AppConstants.siteVisitDispatchEndpoint}$visitId${AppConstants.siteVisitSendPinSuffix}',
    );
    return response;
  }

  // Demand Letters (Phase 6)
  Future<List<dynamic>> getDemandLetters({Map<String, dynamic>? queryParameters}) async {
    final response = await get(AppConstants.demandLettersEndpoint, queryParameters: queryParameters);
    // API returns {success, data: {letters, total, page}} or direct list
    final data = response['data'];
    if (data is Map && data['letters'] is List) return data['letters'] as List<dynamic>;
    if (data is List) return data;
    return [];
  }

  Future<Map<String, dynamic>> getDemandLetterDetail(String id) async {
    final response = await get('${AppConstants.demandLettersEndpoint}${AppConstants.demandLetterDetailSuffix}$id');
    return (response['data'] ?? {}) as Map<String, dynamic>;
  }

  // Construction Progress & Material Inventory (Phase 6)
  Future<List<dynamic>> getConstructionColonies() async {
    final response = await get(AppConstants.constructionColoniesEndpoint);
    final data = response['data'];
    if (data is Map && data['colonies'] is List) return data['colonies'] as List<dynamic>;
    if (data is List) return data;
    return [];
  }

  Future<List<dynamic>> getColonyMilestones(String colonyId) async {
    final response = await get('${AppConstants.constructionColoniesEndpoint}/$colonyId${AppConstants.constructionMilestonesSuffix}');
    final data = response['data'];
    if (data is Map && data['milestones'] is List) return data['milestones'] as List<dynamic>;
    if (data is List) return data;
    return [];
  }

  Future<Map<String, dynamic>> getConstructionMaterials({Map<String, dynamic>? queryParameters}) async {
    final response = await get(AppConstants.constructionMaterialsEndpoint, queryParameters: queryParameters);
    return (response['data'] ?? response) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> logMaterialUsage(Map<String, dynamic> data) async {
    final response = await post(AppConstants.constructionMaterialUsageEndpoint, data: data);
    return response;
  }

  Future<Map<String, dynamic>> startSiteVisit({
    required String userId,
    required String leadId,
    required String propertyId,
    required double destLat,
    required double destLng,
  }) async {
    return post(
      '/site-visit/start',
      data: {
        'user_id': userId,
        'lead_id': leadId,
        'property_id': propertyId,
        'dest_lat': destLat,
        'dest_lng': destLng,
      },
    );
  }

  Future<Map<String, dynamic>> updateSiteVisitLocation({
    required int visitId,
    required double lat,
    required double lng,
  }) async {
    return post(
      '/site-visit/update',
      data: {'visit_id': visitId, 'lat': lat, 'lng': lng},
    );
  }

  Future<Map<String, dynamic>> completeSiteVisit({required int visitId}) async {
    return post('/site-visit/complete', data: {'visit_id': visitId});
  }

  // Legal Kit (download legal kit ZIP)
  Future<Map<String, dynamic>> downloadLegalKit(int bookingId, {String type = 'auto'}) async {
    return get('${AppConstants.legalKitEndpoint}$bookingId', queryParameters: {'type': type});
  }

  /// Download URL for the legal kit ZIP (Bearer header required).
  String legalKitDownloadUrl(int bookingId, {String type = 'auto'}) {
    return '${AppConstants.baseUrl}${AppConstants.legalKitEndpoint}$bookingId?type=$type';
  }

  // Commission Recalculation (staff)
  Future<List<Map<String, dynamic>>> getCommissionRecalculations({
    Map<String, dynamic>? queryParameters,
  }) async {
    final response = await get(
      AppConstants.commissionRecalculationsEndpoint,
      queryParameters: queryParameters,
    );
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<Map<String, dynamic>> getCommissionRecalculationDetail(String id) async {
    final response = await get('${AppConstants.commissionRecalculationDetailEndpoint}$id');
    return (response['data'] ?? {}) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> requestCommissionRecalculation({
    required int ledgerId,
    required String reason,
  }) async {
    return post(
      AppConstants.commissionRecalculationRequestEndpoint,
      data: {'ledger_id': ledgerId, 'reason': reason},
    );
  }

  Future<Map<String, dynamic>> bulkRequestCommissionRecalculation({
    required String type,
    required String from,
    required String to,
    required String reason,
  }) async {
    return post(
      AppConstants.commissionRecalculationBulkRequestEndpoint,
      data: {'type': type, 'from': from, 'to': to, 'reason': reason},
    );
  }

  // ============================================================
  // EMPLOYEE SELF-SERVICE PORTAL
  // ============================================================

  Future<Map<String, dynamic>> getTaxRegime() async {
    return await request(method: 'GET', endpoint: AppConstants.taxRegimeEndpoint);
  }

  Future<Map<String, dynamic>> setTaxRegime({required String regime, required int financialYear}) async {
    return await request(
      method: 'POST',
      endpoint: AppConstants.taxRegimeEndpoint,
      data: {'regime': regime, 'financial_year': financialYear},
    );
  }

  Future<Map<String, dynamic>> getInvestmentDeclaration({int? financialYear}) async {
    return await request(
      method: 'GET',
      endpoint: AppConstants.investmentDeclarationEndpoint,
      queryParameters: {'financial_year': financialYear ?? DateTime.now().year},
    );
  }

  Future<Map<String, dynamic>> saveInvestmentDeclaration({
    required int financialYear,
    required List<Map<String, dynamic>> declarations,
  }) async {
    return await request(
      method: 'POST',
      endpoint: AppConstants.investmentDeclarationEndpoint,
      data: {'financial_year': financialYear, 'declarations': declarations},
    );
  }

  Future<Map<String, dynamic>> uploadInvestmentProof({
    required int financialYear,
    required String section,
    required String filePath,
  }) async {
    final formData = FormData.fromMap({
      'financial_year': financialYear,
      'section': section,
      'proof_file': await MultipartFile.fromFile(filePath, filename: 'proof_${DateTime.now().millisecondsSinceEpoch}.pdf'),
    });
    return await request(
      method: 'POST',
      endpoint: AppConstants.uploadInvestmentProofEndpoint,
      data: formData,
      options: Options(headers: {'Content-Type': 'multipart/form-data'}),
    );
  }

  Future<Map<String, dynamic>> getForm16List() async {
    return await request(method: 'GET', endpoint: AppConstants.form16Endpoint);
  }

  Future<Map<String, dynamic>> generateForm16({required int financialYear}) async {
    return await request(
      method: 'POST',
      endpoint: AppConstants.form16GenerateEndpoint,
      data: {'financial_year': financialYear},
    );
  }

  Future<Map<String, dynamic>> downloadForm16(int financialYear) async {
    return await request(
      method: 'GET',
      endpoint: '${AppConstants.form16DownloadEndpoint}$financialYear',
    );
  }

  Future<Map<String, dynamic>> getPayslips({int limit = 24}) async {
    return await request(
      method: 'GET',
      endpoint: AppConstants.payslipsEndpoint,
      queryParameters: {'limit': limit},
    );
  }

  Future<Map<String, dynamic>> downloadPayslip(int id) async {
    // _dio baseUrl already ends with apiVersion ('/api/v2/mobile/'). Passing
    // the full '/api/v2/mobile/...' path here made Dio drop the base path
    // (host-root absolute), 404ing every download. Strip like request() does.
    var path =
        '${AppConstants.payslipDownloadEndpoint}$id${AppConstants.payslipDownloadSuffix}';
    if (path.startsWith('/')) path = path.substring(1);
    if (path.startsWith('api/v2/mobile/')) {
      path = path.substring('api/v2/mobile/'.length);
    }
    final response = await _dio.get(
      path,
      options: Options(responseType: ResponseType.bytes, headers: {'Accept': 'application/pdf'}),
    );
    return {'success': true, 'bytes': response.data, 'filename': 'Payslip_$id.pdf'};
  }

  /// Authenticated demand-letter PDF bytes (Bearer via interceptor) —
  /// mirrors downloadPayslip; the endpoint streams the stored PDF file
  /// after an ownership check (customer sees only own letters).
  Future<Map<String, dynamic>> downloadDemandLetterPdf(String id) async {
    final response = await _dio.get(
      'demand-letters/$id/pdf',
      options: Options(responseType: ResponseType.bytes, headers: {'Accept': 'application/pdf'}),
    );
    return {'success': true, 'bytes': response.data, 'filename': 'DemandLetter_$id.pdf'};
  }

  /// Authenticated passbook statement PDF bytes (mirror of the web
  /// CustomerPassbookController::statementPdf with token identity).
  Future<Map<String, dynamic>> downloadPassbookStatement(int bookingId) async {
    final response = await _dio.get(
      'passbook/$bookingId/statement-pdf',
      options: Options(responseType: ResponseType.bytes, headers: {'Accept': 'application/pdf'}),
    );
    return {'success': true, 'bytes': response.data, 'filename': 'Passbook_Statement_$bookingId.pdf'};
  }

  Future<Map<String, dynamic>> getLeaveBalances({int? year}) async {
    return await request(
      method: 'GET',
      endpoint: AppConstants.leaveBalancesEndpoint,
      queryParameters: {'year': year ?? DateTime.now().year},
    );
  }

  Future<Map<String, dynamic>> getLeaveTypes() async {
    return await request(method: 'GET', endpoint: AppConstants.leaveTypesEndpoint);
  }

  Future<Map<String, dynamic>> applyLeave({
    required int leaveTypeId,
    required String startDate,
    required String endDate,
    required String reason,
    String? emergencyContact,
    String? workCoverage,
  }) async {
    return await request(
      method: 'POST',
      endpoint: AppConstants.leaveApplyEndpoint,
      data: {
        'leave_type_id': leaveTypeId,
        'start_date': startDate,
        'end_date': endDate,
        'reason': reason,
        'emergency_contact': emergencyContact,
        'work_coverage': workCoverage,
      },
    );
  }

  Future<Map<String, dynamic>> getLeaveHistory({int limit = 50}) async {
    return await request(
      method: 'GET',
      endpoint: AppConstants.leaveHistoryEndpoint,
      queryParameters: {'limit': limit},
    );
  }

  Future<Map<String, dynamic>> getReimbursements({int limit = 50}) async {
    return await request(
      method: 'GET',
      endpoint: AppConstants.reimbursementsEndpoint,
      queryParameters: {'limit': limit},
    );
  }

  Future<Map<String, dynamic>> submitReimbursement({
    required String claimType,
    required double amount,
    required String expenseDate,
    required String description,
    String? filePath,
  }) async {
    final formData = FormData.fromMap({
      'claim_type': claimType,
      'amount': amount,
      'expense_date': expenseDate,
      'description': description,
      if (filePath != null) 'receipt_file': await MultipartFile.fromFile(filePath),
    });
    return await request(
      method: 'POST',
      endpoint: AppConstants.reimbursementsEndpoint,
      data: formData,
      options: Options(headers: {'Content-Type': 'multipart/form-data'}),
    );
  }

  Future<Map<String, dynamic>> getSelfServiceProfile() async {
    return await request(method: 'GET', endpoint: AppConstants.selfServiceProfileEndpoint);
  }

  Future<Map<String, dynamic>> updateSelfServiceProfile(Map<String, dynamic> data) async {
    return await request(method: 'POST', endpoint: AppConstants.selfServiceProfileEndpoint, data: data);
  }

  Future<Map<String, dynamic>> selfServiceChangePassword({required String currentPassword, required String newPassword}) async {
    return await request(
      method: 'POST',
      endpoint: AppConstants.changePasswordEndpoint,
      data: {'current_password': currentPassword, 'new_password': newPassword},
    );
  }

  Future<Map<String, dynamic>> getAttendance({String? month}) async {
    return await request(
      method: 'GET',
      endpoint: AppConstants.attendanceEndpoint,
      queryParameters: {'month': month ?? DateTime.now().toString().substring(0, 7)},
    );
  }

  Future<Map<String, dynamic>> getAttendanceStats({String? month}) async {
    return await request(
      method: 'GET',
      endpoint: AppConstants.attendanceStatsEndpoint,
      queryParameters: {'month': month ?? DateTime.now().toString().substring(0, 7)},
    );
  }

  Future<Map<String, dynamic>> getSelfServiceDashboard() async {
    return await request(method: 'GET', endpoint: AppConstants.selfServiceDashboardEndpoint);
  }

  // ============================================================
  // GRATUITY CALCULATOR
  // ============================================================

  Future<Map<String, dynamic>> gratuityCalculator({String? calculationDate}) async {
    return await request(
      method: 'GET',
      endpoint: AppConstants.gratuityCalculatorEndpoint,
      queryParameters: {'calculation_date': calculationDate ?? DateTime.now().toIso8601String().substring(0, 10)},
    );
  }

  Future<Map<String, dynamic>> gratuityEligibilityReport() async {
    return await request(method: 'GET', endpoint: AppConstants.gratuityReportEndpoint);
  }

  Future<Map<String, dynamic>> gratuityDetail(int id) async {
    return await request(method: 'GET', endpoint: '${AppConstants.gratuityDetailEndpoint}$id');
  }

  // ============================================================
  // FULL & FINAL SETTLEMENT
  // ============================================================

  Future<Map<String, dynamic>> fnfCalculator({
    required int employeeId,
    required String lastWorkingDay,
    String? resignationDate,
    int noticePeriodDays = 30,
    int noticeServedDays = 0,
    String exitType = 'resignation',
  }) async {
    return await request(
      method: 'POST',
      endpoint: AppConstants.fnfCalculatorEndpoint,
      data: {
        'employee_id': employeeId,
        'last_working_day': lastWorkingDay,
        'resignation_date': resignationDate ?? DateTime.now().toIso8601String().substring(0, 10),
        'notice_period_days': noticePeriodDays,
        'notice_served_days': noticeServedDays,
        'exit_type': exitType,
      },
    );
  }

  Future<Map<String, dynamic>> fnfProcess({
    required int employeeId,
    required String lastWorkingDay,
    String? resignationDate,
    int noticePeriodDays = 30,
    int noticeServedDays = 0,
    String exitType = 'resignation',
  }) async {
    return await request(
      method: 'POST',
      endpoint: AppConstants.fnfProcessEndpoint,
      data: {
        'employee_id': employeeId,
        'last_working_day': lastWorkingDay,
        'resignation_date': resignationDate ?? DateTime.now().toIso8601String().substring(0, 10),
        'notice_period_days': noticePeriodDays,
        'notice_served_days': noticeServedDays,
        'exit_type': exitType,
      },
    );
  }

  // ============================================================
  // INVESTMENT (Customer)
  // ============================================================

  Future<List<Map<String, dynamic>>> getInvestmentPlans() async {
    final response = await get(AppConstants.investmentPlansEndpoint);
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<List<Map<String, dynamic>>> getUserInvestments() async {
    final response = await get(AppConstants.userInvestmentsEndpoint);
    return (response['data'] ?? []) as List<Map<String, dynamic>>;
  }

  Future<Map<String, dynamic>> createInvestment({
    required int planId,
    required double amount,
    String? paymentMode,
    int? referrerUserId,
  }) async {
    return await post(
      AppConstants.investmentCreateEndpoint,
      data: {
        'plan_id': planId,
        'amount': amount,
        'payment_mode': paymentMode ?? 'wallet',
        'referrer_user_id': ?referrerUserId,
      },
    );
  }

  Future<Map<String, dynamic>> cancelInvestment(int investmentId, String reason) async {
    return await post(
      AppConstants.investmentCancelEndpoint,
      data: {'investment_id': investmentId, 'reason': reason},
    );
  }

  // ============================================================
  // REFERRAL (Customer / Associate)
  // ============================================================

  Future<Map<String, dynamic>> getReferralEarnings() async {
    final response = await get(AppConstants.referralEarningsEndpointV2);
    return Map<String, dynamic>.from(response['data'] as Map? ?? {});
  }

  Future<Map<String, dynamic>> getReferralShareUrl() async {
    final response = await get(AppConstants.referralShareUrlEndpointV2);
    return Map<String, dynamic>.from(response['data'] as Map? ?? {});
  }

  Future<Map<String, dynamic>> getReferralLeaderboard() async {
    final response = await get(AppConstants.referralLeaderboardEndpointV2);
    return Map<String, dynamic>.from(response['data'] as Map? ?? {});
  }

  // ============================================================
  // OFFERS (Associate / Agent campaigns with progress)
  // ============================================================

  Future<List<Map<String, dynamic>>> getAssociateOffers() async {
    final response = await get(AppConstants.associateOffersEndpointV2);
    return ((response['data'] as List?) ?? [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
  }

  Future<List<Map<String, dynamic>>> getAgentOffers() async {
    final response = await get(AppConstants.agentOffersEndpointV2);
    return ((response['data'] as List?) ?? [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
  }

  Future<Map<String, dynamic>> getAgentSalary() async {
    final response = await get(AppConstants.agentSalaryEndpointV2);
    return Map<String, dynamic>.from(response['data'] as Map? ?? {});
  }

  Future<List<Map<String, dynamic>>> getPromotionalOffers() async {
    final response = await get(AppConstants.promotionalOffersEndpointV2);
    return ((response['data'] as List?) ?? [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
  }

  /// Validate a customer festival promo code server-side.
  /// Returns the raw backend payload: {valid, offer_id, title, promo_code,
  /// festival_name, discount_type, discount_amount, net_payable, message}.
  Future<Map<String, dynamic>> validatePromoCode({
    required String promoCode,
    required double plotValue,
    int? colonyId,
  }) async {
    return post(
      AppConstants.validatePromoEndpoint,
      data: {
        'promo_code': promoCode.trim().toUpperCase(),
        'plot_value': plotValue,
        if (colonyId != null && colonyId > 0) 'colony_id': colonyId,
      },
    );
  }

  // ============================================================
  // WALLET ACTIVATION (Customer)
  // ============================================================

  Future<List<Map<String, dynamic>>> getWalletActivationPackages() async {
    final response =
        await get(AppConstants.walletActivationPackagesEndpointV2);
    return ((response['data'] as List?) ?? [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
  }

  Future<Map<String, dynamic>> getMyWalletActivation() async {
    final response =
        await get(AppConstants.walletActivationMyWalletEndpointV2);
    return Map<String, dynamic>.from(response['data'] as Map? ?? {});
  }

  Future<Map<String, dynamic>> purchaseWalletActivation({
    required int packageId,
  }) async {
    return await post(
      AppConstants.walletActivationPurchaseEndpointV2,
      data: {'package_id': packageId, 'payment_mode': 'razorpay'},
    );
  }

  Future<Map<String, dynamic>> verifyWalletActivationPayment({
    required int purchaseId,
    required String razorpayPaymentId,
    required String razorpayOrderId,
    required String razorpaySignature,
  }) async {
    return await post(
      AppConstants.walletActivationVerifyPaymentEndpointV2,
      data: {
        'purchase_id': purchaseId,
        'razorpay_payment_id': razorpayPaymentId,
        'razorpay_order_id': razorpayOrderId,
        'razorpay_signature': razorpaySignature,
      },
    );
  }
}

// Offline EMI Result wrapper
class OfflineEmiResult {
  final List<Map<String, dynamic>> emis;
  final bool fromCache;
  final DateTime? cacheTimestamp;
  final bool isStale;

  OfflineEmiResult({
    required this.emis,
    required this.fromCache,
    this.cacheTimestamp,
    this.isStale = false,
  });

  bool get hasData => emis.isNotEmpty;
}

class AuthInterceptor extends Interceptor {
  final ApiService _apiService;

  AuthInterceptor(this._apiService);

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    final token = await _apiService.getToken();
    if (token != null) {
      options.headers['Authorization'] = 'Bearer $token';
    }
    handler.next(options);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    if (err.response?.statusCode == 401) {
      // Only logout if we actually have a token (i.e. the request was authenticated)
      final token = await _apiService.getToken();
      if (token != null) {
        // We had a token but it was rejected — token expired or invalid
        await _apiService.logout();
      }
      // If no token was sent (public endpoint), don't logout — just pass the error through
    }
    handler.next(err);
  }
}
