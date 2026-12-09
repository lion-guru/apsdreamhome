import '../../core/utils/parse_helpers.dart';
/// Extended Lead Model with additional fields for AI processing
/// This extends the base Lead class with fields needed for lead management
class LeadModel {
  final String id;
  final int? serverId;
  final String name;
  final String? email;
  final String phone;
  final String? address;
  final String? source;
  final String? priority;
  final double? budgetMin;
  final double? budgetMax;
  final String? interestedIn;
  final String? preferredLocation;
  final String? followUpNotes;
  final String? status;
  final DateTime? createdAt;
  final DateTime? updatedAt;
  final String? assignedTo;
  final String? assignedToName;
  final Map<String, dynamic>? customFields;
  final String? voiceNoteUrl;
  final String? voiceTranscript;
  final bool? isOfflineCreated;
  final double? aiScore;
  final double? dealProbability;
  final Map<String, dynamic>? dealProbabilityFactors;

  const LeadModel({
    required this.id,
    this.serverId,
    required this.name,
    this.email,
    required this.phone,
    this.address,
    this.source,
    this.priority,
    this.budgetMin,
    this.budgetMax,
    this.interestedIn,
    this.preferredLocation,
    this.followUpNotes,
    this.status,
    this.createdAt,
    this.updatedAt,
    this.assignedTo,
    this.assignedToName,
    this.customFields,
    this.voiceNoteUrl,
    this.voiceTranscript,
    this.isOfflineCreated,
    this.aiScore,
    this.dealProbability,
    this.dealProbabilityFactors,
  });

  factory LeadModel.fromJson(Map<String, dynamic> json) {
    // Tolerant parse: backend sends snake_case with int ids; local DB
    // rows use camelCase with String ids. Unsafe `as String` casts here
    // previously threw on every server lead and the repository catch
    // silently fell back to (empty) local rows.
    String? s(String a, [String? b]) {
      final v = json[a] ?? (b != null ? json[b] : null);
      return v?.toString();
    }

    double? d(String a, [String? b]) {
      final v = json[a] ?? (b != null ? json[b] : null);
      return v == null ? null : parseDouble(v);
    }

    DateTime? dt(String a, [String? b]) {
      final v = (json[a] ?? (b != null ? json[b] : null))?.toString();
      if (v == null || v.isEmpty) return null;
      return DateTime.tryParse(v.replaceFirst(' ', 'T'));
    }

    Map<String, dynamic>? m(String a, [String? b]) {
      final v = json[a] ?? (b != null ? json[b] : null);
      return v is Map ? Map<String, dynamic>.from(v) : null;
    }

    final rawId = json['id'] ?? json['server_id'] ?? json['serverId'];
    // budget_range ("5000000-10000000") fallback for min/max display.
    double? budgetMin = d('budgetMin', 'budget_min');
    double? budgetMax = d('budgetMax', 'budget_max');
    final range = s('budget_range');
    if ((budgetMin == null || budgetMax == null) &&
        range != null &&
        range.contains('-')) {
      final parts = range.split('-');
      budgetMin ??= parts.isNotEmpty ? parseDouble(parts.first) : null;
      budgetMax ??= parts.length > 1 ? parseDouble(parts[1]) : null;
    }
    budgetMax ??= d('budget');

    return LeadModel(
      id: rawId?.toString() ?? '',
      serverId: rawId is int
          ? rawId
          : int.tryParse('${rawId ?? ''}'),
      name: s('name') ?? '',
      email: s('email'),
      phone: s('phone') ?? '',
      address: s('address'),
      source: s('source'),
      priority: s('priority'),
      budgetMin: budgetMin,
      budgetMax: budgetMax,
      interestedIn: s('interestedIn', 'interested_in') ?? s('property_interest'),
      preferredLocation:
          s('preferredLocation', 'preferred_location') ?? s('location_preference'),
      followUpNotes: s('followUpNotes', 'follow_up_notes') ?? s('notes'),
      status: s('status'),
      assignedTo: s('assignedTo', 'assigned_to'),
      assignedToName: s('assignedToName', 'assigned_to_name'),
      customFields: m('customFields', 'custom_fields'),
      voiceNoteUrl: s('voiceNoteUrl', 'voice_note_url'),
      voiceTranscript: s('voiceTranscript', 'voice_transcript'),
      isOfflineCreated: json['isOfflineCreated'] is bool
          ? json['isOfflineCreated'] as bool
          : (json['is_offline_created'] == true ||
              json['is_offline_created'] == 1 ||
              json['is_offline_created'] == '1'),
      aiScore: d('aiScore', 'ai_score'),
      dealProbability: d('dealProbability', 'deal_probability'),
      dealProbabilityFactors:
          m('dealProbabilityFactors', 'deal_probability_factors'),
      createdAt: dt('createdAt', 'created_at'),
      updatedAt: dt('updatedAt', 'updated_at'),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'server_id': serverId,
      'name': name,
      'email': email,
      'phone': phone,
      'address': address,
      'source': source,
      'priority': priority,
      'budgetMin': budgetMin,
      'budgetMax': budgetMax,
      'interestedIn': interestedIn,
      'preferredLocation': preferredLocation,
      'followUpNotes': followUpNotes,
      'status': status,
      'assignedTo': assignedTo,
      'assignedToName': assignedToName,
      'customFields': customFields,
      'voiceNoteUrl': voiceNoteUrl,
      'voiceTranscript': voiceTranscript,
      'isOfflineCreated': isOfflineCreated,
      'aiScore': aiScore,
      'dealProbability': dealProbability,
      'dealProbabilityFactors': dealProbabilityFactors,
      'createdAt': createdAt?.toIso8601String(),
      'updatedAt': updatedAt?.toIso8601String(),
    };
  }

  LeadModel copyWith({
    String? id,
    int? serverId,
    String? name,
    String? email,
    String? phone,
    String? address,
    String? source,
    String? priority,
    double? budgetMin,
    double? budgetMax,
    String? interestedIn,
    String? preferredLocation,
    String? followUpNotes,
    String? status,
    DateTime? createdAt,
    DateTime? updatedAt,
    String? assignedTo,
    String? assignedToName,
    Map<String, dynamic>? customFields,
    String? voiceNoteUrl,
    String? voiceTranscript,
    bool? isOfflineCreated,
    double? aiScore,
    double? dealProbability,
    Map<String, dynamic>? dealProbabilityFactors,
  }) {
    return LeadModel(
      id: id ?? this.id,
      serverId: serverId ?? this.serverId,
      name: name ?? this.name,
      email: email ?? this.email,
      phone: phone ?? this.phone,
      address: address ?? this.address,
      source: source ?? this.source,
      priority: priority ?? this.priority,
      budgetMin: budgetMin ?? this.budgetMin,
      budgetMax: budgetMax ?? this.budgetMax,
      interestedIn: interestedIn ?? this.interestedIn,
      preferredLocation: preferredLocation ?? this.preferredLocation,
      followUpNotes: followUpNotes ?? this.followUpNotes,
      status: status ?? this.status,
      createdAt: createdAt ?? this.createdAt,
      updatedAt: updatedAt ?? this.updatedAt,
      assignedTo: assignedTo ?? this.assignedTo,
      assignedToName: assignedToName ?? this.assignedToName,
      customFields: customFields ?? this.customFields,
      voiceNoteUrl: voiceNoteUrl ?? this.voiceNoteUrl,
      voiceTranscript: voiceTranscript ?? this.voiceTranscript,
      isOfflineCreated: isOfflineCreated ?? this.isOfflineCreated,
      aiScore: aiScore ?? this.aiScore,
      dealProbability: dealProbability ?? this.dealProbability,
      dealProbabilityFactors: dealProbabilityFactors ?? this.dealProbabilityFactors,
    );
  }

  // Getters for compatibility
  String? get displayBudget {
    if (budgetMin == null && budgetMax == null) return null;
    if (budgetMin != null && budgetMax != null) {
      return '₹${budgetMin!.toStringAsFixed(0)} - ₹${budgetMax!.toStringAsFixed(0)}';
    }
    return '₹${(budgetMin ?? budgetMax)!.toStringAsFixed(0)}';
  }

  bool get needsFollowUp => status?.toLowerCase() == 'new' || status?.toLowerCase() == 'followup';
}

// Type alias for backward compatibility
typedef Lead = LeadModel;
