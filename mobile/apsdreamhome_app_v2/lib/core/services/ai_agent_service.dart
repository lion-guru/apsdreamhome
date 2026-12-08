import 'dart:developer' as developer;
import 'package:dio/dio.dart';
import '../constants/app_constants.dart';
import 'api_service.dart';

/// AI Agent Roles
enum AIAgentRole {
  customerSupport,
  salesAssistant,
  propertyExpert,
  investmentAdvisor,
  managerAssistant,
  telecallerCoach,
  documentAnalyzer,
  leadScorer,
}

/// AI Agent Capability
class AIAgentCapability {
  final String name;
  final String description;
  final bool requiresContext;
  final List<String> requiredData;

  AIAgentCapability({
    required this.name,
    required this.description,
    this.requiresContext = false,
    this.requiredData = const [],
  });
}

/// AI Agent Configuration
class AIAgentConfig {
  final String id;
  final String name;
  final AIAgentRole role;
  final String systemPrompt;
  final List<AIAgentCapability> capabilities;
  final Map<String, dynamic> metadata;

  AIAgentConfig({
    required this.id,
    required this.name,
    required this.role,
    required this.systemPrompt,
    required this.capabilities,
    this.metadata = const {},
  });
}

/// AI Agent Service - connects to backend AI APIs.
/// On API failure returns an honest unavailable message / empty
/// results — never fabricated prices, guarantees or scores.
class AIAgentService {
  static final AIAgentService _instance = AIAgentService._internal();
  factory AIAgentService() => _instance;

  /// Normalize the base URL once. AppConstants.baseUrl ships WITHOUT a
  /// trailing slash, and Dio concatenates baseUrl+path directly - so every
  /// AI call was hitting 'https://host/apsdreamhomeapi/v2/...' and silently
  /// degrading to canned mock responses.
  static String _normalizedBaseUrl() {
    final b = AppConstants.baseUrl;
    return b.endsWith('/') ? b : '$b/';
  }
  AIAgentService._internal() {
    // Every AI backend call needs the same Bearer token the rest of the app
    // uses. Nothing in the app ever called setAuthToken() (grep confirms zero
    // call sites), so all /ai-agent/* calls left without Authorization and
    // the server answered 401 - silently served by mock fallbacks instead.
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          try {
            final token = await ApiService().getToken();
            if (token != null && token.isNotEmpty) {
              options.headers['Authorization'] = 'Bearer $token';
            }
          } catch (_) {
            // Unauthenticated (guest) - server answered 401 and the caller
            // falls back to mock; never crash the interceptor.
          }
          handler.next(options);
        },
      ),
    );
  }

  final Dio _dio = Dio(
    BaseOptions(
      baseUrl: _normalizedBaseUrl(),
      connectTimeout: const Duration(seconds: 30),
      receiveTimeout: const Duration(seconds: 60),
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
    ),
  );


  /// Set auth token for authenticated requests
  void setAuthToken(String? token) {
    if (token != null) {
      _dio.options.headers['Authorization'] = 'Bearer $token';
    } else {
      _dio.options.headers.remove('Authorization');
    }
  }

  /// Initialize the AI Agent Service
  Future<void> initialize() async {
    // baseUrl fixed at construction; do not reassign without the trailing slash (see _normalizedBaseUrl)
    developer.log('AI Agent Service initialized with baseUrl: ${AppConstants.baseUrl}');
  }

  /// Create an AI agent for a specific role
  Future<AIAgentConfig> createAgent({
    required AIAgentRole role,
    String? customName,
    Map<String, dynamic>? context,
  }) async {
    final id = DateTime.now().millisecondsSinceEpoch.toString();

    return AIAgentConfig(
      id: id,
      name: customName ?? _getDefaultName(role),
      role: role,
      systemPrompt: _getSystemPrompt(role),
      capabilities: _getCapabilities(role),
      metadata: context ?? {},
    );
  }

  /// Send a message to the AI agent — calls backend voice-bot/chat API
  Future<String> sendMessage(
    AIAgentConfig agent,
    String message, {
    Map<String, dynamic>? context,
  }) async {
    // baseUrl fixed at construction; do not reassign without the trailing slash (see _normalizedBaseUrl)

    try {
      final response = await _dio.post(
        'api/v2/mobile/ai-agent/chat',
        data: {
          'message': message,
          'agent_role': agent.role.name,
          'agent_id': agent.id,
          'session': agent.id,
          'context': context ?? {},
        },
      );

      final data = response.data;
      if (data is Map<String, dynamic>) {
        return data['reply']?.toString() ??
            data['response']?.toString() ??
            data['message']?.toString() ??
            data['data']?['response']?.toString() ??
            'AI assistant is currently unavailable. Please try again in a moment or call us at +91 92771 21112.';
      }
      return 'AI assistant is currently unavailable. Please try again in a moment or call us at +91 92771 21112.';
    } catch (e) {
      developer.log('AI sendMessage network fallback: $e');
      return 'AI assistant is currently unavailable. Please try again in a moment or call us at +91 92771 21112.';
    }
  }

  /// Process lead with AI — calls backend AI scoring
  Future<Map<String, dynamic>> processLead(
    AIAgentConfig agent,
    Map<String, dynamic> leadData,
  ) async {

    try {
      final response = await _dio.post(
        '${AppConstants.apiVersion}/ai-agent/process-lead',
        data: {'lead_data': leadData, 'agent_role': agent.role.name},
      );

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        final d = data['data'];
        return Map<String, dynamic>.from(d is Map ? d : {});
      }
      return <String, dynamic>{};
    } catch (e) {
      developer.log('AI processLead failed: $e');
      return <String, dynamic>{};
    }
  }

  /// Analyze property — calls backend AI analysis
  Future<Map<String, dynamic>> analyzeProperty(
    AIAgentConfig agent,
    Map<String, dynamic> propertyData,
  ) async {

    try {
      final response = await _dio.post(
        '${AppConstants.apiVersion}/ai-agent/analyze-property',
        data: {'property_data': propertyData, 'agent_role': agent.role.name},
      );

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        final d = data['data'];
        return Map<String, dynamic>.from(d is Map ? d : {});
      }
      return <String, dynamic>{};
    } catch (e) {
      developer.log('AI analyzeProperty failed: $e');
      return <String, dynamic>{};
    }
  }

  /// Get agent suggestions — calls backend AI recommendations
  Future<List<String>> getSuggestions(
    AIAgentConfig agent,
    String context,
  ) async {

    try {
      final response = await _dio.post(
        '${AppConstants.apiVersion}/ai-agent/recommendations',
        data: {'context': context, 'agent_role': agent.role.name},
      );

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        final d = data['data'];
        final map = d is Map ? d : {};
        final suggestions = map['suggestions'];
        if (suggestions is List) {
          return suggestions.map((s) => s.toString()).toList();
        }
      }
      return <String>[];
    } catch (e) {
      developer.log('AI getSuggestions failed: $e');
      return <String>[];
    }
  }

  /// Process a message with AI agent — calls backend chat API
  Future<String> processMessage({
    required String agentId,
    required String message,
    Map<String, dynamic>? context,
  }) async {
    developer.log('Processing message for agent: $agentId');

    // baseUrl fixed at construction; do not reassign without the trailing slash (see _normalizedBaseUrl)

    try {
      final response = await _dio.post(
        'api/v2/mobile/ai-agent/chat',
        data: {
          'message': message,
          'agent_id': agentId,
          'session': agentId,
          'context': context ?? {},
        },
      );

      final data = response.data;
      if (data is Map<String, dynamic>) {
        return data['reply']?.toString() ??
            data['response']?.toString() ??
            data['message']?.toString() ??
            data['data']?['response']?.toString() ??
            'AI assistant is currently unavailable. Please try again in a moment or call us at +91 92771 21112.';
      }
      return 'AI assistant is currently unavailable. Please try again in a moment or call us at +91 92771 21112.';
    } catch (e) {
      developer.log('AI processMessage network fallback: $e');
      return 'AI assistant is currently unavailable. Please try again in a moment or call us at +91 92771 21112.';
    }
  }

  /// Make a decision based on context — calls backend AI decision engine
  Future<Map<String, dynamic>> makeDecision({
    String? agentId,
    String? decisionType,
    Map<String, dynamic>? data,
    dynamic context,
  }) async {
    developer.log('Making decision for agent: $agentId');


    try {
      final response = await _dio.post(
        '${AppConstants.apiVersion}/ai-agent/decide',
        data: {
          'agent_id': agentId,
          'decision_type': decisionType,
          'data': data ?? {},
          'context': context,
        },
      );

      final responseData = response.data;
      if (responseData is Map<String, dynamic> &&
          responseData['success'] == true) {
        final d = responseData['data'];
        return Map<String, dynamic>.from(d is Map ? d : {});
      }
      return <String, dynamic>{};
    } catch (e) {
      developer.log('AI makeDecision failed: $e');
      return <String, dynamic>{};
    }
  }

  /// Provide feedback to improve AI performance
  Future<void> provideFeedback({
    required String agentId,
    required String feedback,
    required int rating,
  }) async {
    developer.log('Providing feedback for agent: $agentId, rating: $rating');

    try {
      await _dio.post(
        '${AppConstants.apiVersion}/ai-agent/feedback',
        data: {
          'agent_id': agentId,
          'feedback': feedback,
          'rating': rating,
          'timestamp': DateTime.now().toIso8601String(),
        },
      );
    } catch (e) {
      developer.log('AI feedback failed: $e');
    }
  }

  /// Get agent statistics — calls backend stats API
  Future<Map<String, dynamic>> getAgentStats({required String agentId}) async {
    developer.log('Getting stats for agent: $agentId');


    try {
      final response = await _dio.get(
        '${AppConstants.apiVersion}/ai-agent/stats',
        queryParameters: {'agent_id': agentId},
      );

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        final d = data['data'];
        return Map<String, dynamic>.from(d is Map ? d : {});
      }
      return <String, dynamic>{};
    } catch (e) {
      developer.log('AI getAgentStats failed: $e');
      return <String, dynamic>{};
    }
  }

  /// Start a voice call session — calls backend voice-agent API
  Future<Map<String, dynamic>> startVoiceCall({
    required String leadId,
    required String phone,
    String? script,
  }) async {
    try {
      final response = await _dio.post(
        '${AppConstants.apiVersion}/voice/start-call',
        data: {
          'lead_id': leadId,
          'phone': phone,
          'script': script ?? 'default',
        },
      );

      final data = response.data;
      if (data is Map<String, dynamic>) {
        return data;
      }
      return {'success': false, 'error': 'Invalid response'};
    } catch (e) {
      developer.log('Voice start call failed: $e');
      return {'success': false, 'error': e.toString()};
    }
  }

  /// End a voice call session
  Future<Map<String, dynamic>> endVoiceCall({
    required String sessionId,
    String? outcome,
    String? notes,
  }) async {
    try {
      final response = await _dio.post(
        '${AppConstants.apiVersion}/voice/end-call',
        data: {
          'session_id': sessionId,
          'outcome': outcome ?? 'completed',
          'notes': notes,
        },
      );

      final data = response.data;
      if (data is Map<String, dynamic>) {
        return data;
      }
      return {'success': false, 'error': 'Invalid response'};
    } catch (e) {
      developer.log('Voice end call failed: $e');
      return {'success': false, 'error': e.toString()};
    }
  }

  /// Get voice call stats
  Future<Map<String, dynamic>> getVoiceStats() async {
    try {
      final response = await _dio.get('${AppConstants.apiVersion}/voice/stats');
      final data = response.data;
      if (data is Map<String, dynamic>) {
        return data;
      }
      return {};
    } catch (e) {
      developer.log('Voice stats failed: $e');
      return {};
    }
  }

  /// Get voice call history
  Future<List<Map<String, dynamic>>> getVoiceCallHistory({
    int limit = 20,
    int offset = 0,
  }) async {
    try {
      final response = await _dio.get(
        '${AppConstants.apiVersion}/voice/call-history',
        queryParameters: {'limit': limit, 'offset': offset},
      );
      final data = response.data;
      if (data is Map<String, dynamic> && data['data'] is List) {
        return (data['data'] as List)
            .map((e) => Map<String, dynamic>.from(e as Map))
            .toList();
      }
      return [];
    } catch (e) {
      developer.log('Voice call history failed: $e');
      return [];
    }
  }

  /// Schedule a voice call
  Future<Map<String, dynamic>> scheduleVoiceCall({
    required String leadId,
    required String phone,
    required DateTime scheduledAt,
    String? script,
  }) async {
    try {
      final response = await _dio.post(
        'api/voice-agent/schedule',
        data: {
          'lead_id': leadId,
          'phone': phone,
          'scheduled_at': scheduledAt.toIso8601String(),
          'script': script ?? 'default',
        },
      );
      final data = response.data;
      if (data is Map<String, dynamic>) {
        return data;
      }
      return {'success': false};
    } catch (e) {
      developer.log('Voice schedule failed: $e');
      return {'success': false, 'error': e.toString()};
    }
  }

  /// Get AI analytics
  Future<Map<String, dynamic>> getAnalytics() async {
    try {
      final response = await _dio.get(
        '${AppConstants.apiVersion}/ai-agent/analytics',
      );
      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        final d = data['data'];
        return Map<String, dynamic>.from(d is Map ? d : {});
      }
      return {};
    } catch (e) {
      developer.log('AI analytics failed: $e');
      return {};
    }
  }

  // ─── Helper Methods ───

  String _getDefaultName(AIAgentRole role) {
    return switch (role) {
      AIAgentRole.customerSupport => 'Customer Support AI',
      AIAgentRole.salesAssistant => 'Sales Assistant AI',
      AIAgentRole.propertyExpert => 'Property Expert AI',
      AIAgentRole.investmentAdvisor => 'Investment Advisor AI',
      AIAgentRole.managerAssistant => 'Manager Assistant AI',
      AIAgentRole.telecallerCoach => 'Telecaller Coach AI',
      AIAgentRole.documentAnalyzer => 'Document Analyzer AI',
      AIAgentRole.leadScorer => 'Lead Scorer AI',
    };
  }

  String _getSystemPrompt(AIAgentRole role) {
    return switch (role) {
      AIAgentRole.customerSupport =>
        'You are a helpful customer support agent for APS Dream Home real estate platform. Help customers with inquiries, complaints, and general assistance.',
      AIAgentRole.salesAssistant =>
        'You are a sales assistant for APS Dream Home. Help convert leads into customers by providing property information, pricing, and scheduling site visits.',
      AIAgentRole.propertyExpert =>
        'You are a property expert for APS Dream Home. Provide detailed information about plots, colonies, amenities, and investment potential.',
      AIAgentRole.investmentAdvisor =>
        'You are an investment advisor for APS Dream Home. Help customers understand ROI, property appreciation, and investment strategies.',
      AIAgentRole.managerAssistant =>
        'You are a manager assistant for APS Dream Home. Help managers with team performance, reports, and operational tasks.',
      AIAgentRole.telecallerCoach =>
        'You are a telecaller coach for APS Dream Home. Help telecallers with call scripts, objection handling, and lead conversion techniques.',
      AIAgentRole.documentAnalyzer =>
        'You are a document analyzer for APS Dream Home. Help analyze property documents, agreements, and legal papers.',
      AIAgentRole.leadScorer =>
        'You are a lead scoring AI for APS Dream Home. Analyze and score leads based on their data and behavior.',
    };
  }

  List<AIAgentCapability> _getCapabilities(AIAgentRole role) {
    return switch (role) {
      AIAgentRole.customerSupport => [
        AIAgentCapability(
          name: 'chat',
          description: 'Handle customer inquiries',
        ),
        AIAgentCapability(
          name: 'complaint_resolution',
          description: 'Resolve customer complaints',
        ),
        AIAgentCapability(
          name: 'ticket_management',
          description: 'Manage support tickets',
        ),
      ],
      AIAgentRole.salesAssistant => [
        AIAgentCapability(
          name: 'lead_qualification',
          description: 'Qualify incoming leads',
        ),
        AIAgentCapability(
          name: 'property_recommendation',
          description: 'Recommend properties based on needs',
        ),
        AIAgentCapability(
          name: 'site_visit_scheduling',
          description: 'Schedule property site visits',
        ),
      ],
      AIAgentRole.propertyExpert => [
        AIAgentCapability(
          name: 'property_analysis',
          description: 'Analyze property details and value',
        ),
        AIAgentCapability(
          name: 'market_comparison',
          description: 'Compare with market rates',
        ),
      ],
      AIAgentRole.investmentAdvisor => [
        AIAgentCapability(
          name: 'roi_calculation',
          description: 'Calculate return on investment',
        ),
        AIAgentCapability(
          name: 'market_trends',
          description: 'Provide market trend analysis',
        ),
      ],
      _ => [
        AIAgentCapability(
          name: 'basic_chat',
          description: 'Basic conversation handling',
        ),
      ],
    };
  }

  /// Dispose the service
  Future<void> dispose() async {
    developer.log('AI Agent Service disposed');
  }
}
