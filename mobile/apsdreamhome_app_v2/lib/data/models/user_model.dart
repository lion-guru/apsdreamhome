import 'package:json_annotation/json_annotation.dart';
import '../../core/utils/parse_helpers.dart';

part 'user_model.g.dart';

// Create UserModel type alias for compatibility
typedef UserModel = User;

@JsonSerializable()
class User {
  final String userId;
  final String name;
  final String email;
  final String? phone;
  final String rank;
  final String? role;
  final double target;
  final String? avatar;
  final String createdAt;
  final String updatedAt;

  // Referral code / profile image carried from profile payloads.
  // Ignored by generated (de)serialization; populated in fromJson below.
  @JsonKey(includeFromJson: false, includeToJson: false)
  final String? referralCode;
  @JsonKey(includeFromJson: false, includeToJson: false)
  final String? profileImage;

  const User({
    required this.userId,
    required this.name,
    required this.email,
    this.phone,
    required this.rank,
    this.role,
    required this.target,
    this.avatar,
    required this.createdAt,
    required this.updatedAt,
    this.referralCode,
    this.profileImage,
  });

  // Server sends userId as an integer (DB primary key) and target as int 0/1.
  // The generated parser casts userId to String, which throws on int input and
  // surfaced to users as "Login failed: type 'int' is not a subtype of ...".
  // Normalize first, then hand off to the generated parser.
  factory User.fromJson(Map<String, dynamic> json) {
    final base = _$UserFromJson({
      ...json,
      'userId': (json['userId'] ?? json['id'])?.toString(),
      'target': parseDouble(json['target']),
      'rank': json['rank']?.toString() ?? '',
      'name': json['name']?.toString() ?? '',
      'email': json['email']?.toString() ?? '',
      'createdAt': json['createdAt']?.toString() ?? '',
      'updatedAt': json['updatedAt']?.toString() ?? '',
    });
    final code = (json['referral_code'] ?? json['referralCode'])?.toString();
    final img = (json['profile_image'] ??
            json['profileImage'] ??
            json['avatar_url'] ??
            json['avatar'])
        ?.toString();
    return base.copyWith(
      referralCode: (code != null && code.isNotEmpty) ? code : null,
      profileImage: (img != null && img.isNotEmpty) ? img : null,
    );
  }
  Map<String, dynamic> toJson() => _$UserToJson(this);

  User copyWith({
    String? userId,
    String? name,
    String? email,
    String? phone,
    String? role,
    String? rank,
    double? target,
    String? avatar,
    String? createdAt,
    String? updatedAt,
    String? referralCode,
    String? profileImage,
  }) {
    return User(
      userId: userId ?? this.userId,
      name: name ?? this.name,
      email: email ?? this.email,
      phone: phone ?? this.phone,
      role: role ?? this.role,
      rank: rank ?? this.rank,
      target: target ?? this.target,
      avatar: avatar ?? this.avatar,
      createdAt: createdAt ?? this.createdAt,
      updatedAt: updatedAt ?? this.updatedAt,
      referralCode: referralCode ?? this.referralCode,
      profileImage: profileImage ?? this.profileImage ?? avatar,
    );
  }

  // Alias getter for compatibility (profileImage field falls back to
  // avatar in copyWith; direct reads prefer the dedicated image).
  String get id => userId;
  int get totalSales => 0;

  // Role helper getters — use role column (users.role) first, fallback to rank.
  // users.role holds ~57 distinct strings in production data (hr_manager,
  // finance_director, telecalling_lead, ceo, ...). Normalize once and map
  // every known role to exactly one portal; mirrors backend portalForRole.
  String get _roleNorm {
    final r = (role ?? '').trim().toLowerCase();
    if (r.isNotEmpty) return r;
    // Empty/absent role: fall back to MLM rank titles (old payloads).
    final rankNorm = rank.toLowerCase().trim();
    if (rankNorm.contains('associate') ||
        rankNorm.contains('bdm') ||
        rankNorm.contains('vice')) {
      return 'associate';
    }
    return rankNorm;
  }

  static const _powerRoles = {
    'super_admin', 'admin', 'ceo', 'coo', 'cfo', 'cto', 'cmo', 'chro',
    'director', 'manager', 'department_manager', 'project_manager',
    'property_manager', 'land_manager', 'it_manager',
  };

  bool get isAdmin =>
      _powerRoles.contains(_roleNorm) ||
      _roleNorm.endsWith('_director') ||
      _roleNorm.endsWith('_head');

  bool get isAgent =>
      _roleNorm == 'agent' ||
      _roleNorm == 'senior_agent' ||
      _roleNorm == 'sales_team_lead';

  bool get isAssociate =>
      _roleNorm == 'associate' ||
      _roleNorm == 'senior_associate' ||
      _roleNorm == 'associate_team_lead' ||
      _roleNorm == 'franchise_owner';

  bool get isTelecaller => _roleNorm.contains('telecall');

  bool get isCustomer =>
      _roleNorm == 'user' ||
      _roleNorm == 'customer' ||
      _roleNorm == 'premium_customer' ||
      _roleNorm == 'verified_customer' ||
      _roleNorm == 'guest_customer' ||
      _roleNorm == 'investor' ||
      _roleNorm == 'builder' ||
      _roleNorm == 'farmer';

  bool get isEmployee =>
      !isAdmin &&
      !isAgent &&
      !isAssociate &&
      !isCustomer &&
      (_roleNorm == 'employee' ||
          _roleNorm.startsWith('hr') ||
          _roleNorm.startsWith('finance') ||
          _roleNorm.contains('accountant') ||
          _roleNorm.startsWith('legal') ||
          _roleNorm.startsWith('operations') ||
          _roleNorm.startsWith('construction') ||
          _roleNorm.startsWith('sales_') ||
          _roleNorm.startsWith('marketing_') ||
          _roleNorm.contains('developer') ||
          _roleNorm == 'it' ||
          _roleNorm.startsWith('support') ||
          _roleNorm.contains('telecall') ||
          _roleNorm == 'team_lead' ||
          _roleNorm == 'data_entry_operator' ||
          _roleNorm == 'backoffice_staff' ||
          _roleNorm == 'content_writer' ||
          _roleNorm == 'graphic_designer' ||
          // Catch-all mirrors backend portalForRole: any other non-empty
          // staff role lands on the employee portal instead of /home.
          _roleNorm.isNotEmpty);

  // Get rank commission rate
  double get commissionRate {
    switch (rank) {
      case 'Associate':
        return 6.0;
      case 'Sr. Associate':
        return 8.0;
      case 'BDM':
        return 10.0;
      case 'Sr. BDM':
        return 12.0;
      case 'Vice President':
        return 15.0;
      case 'President':
        return 18.0;
      case 'Site Manager':
        return 20.0;
      default:
        return 0.0;
    }
  }

  // Check if user is senior to another user
  bool isSeniorTo(String otherRank) {
    final rankHierarchy = [
      'Associate',
      'Sr. Associate',
      'BDM',
      'Sr. BDM',
      'Vice President',
      'President',
      'Site Manager',
    ];

    final currentIndex = rankHierarchy.indexOf(rank);
    final otherIndex = rankHierarchy.indexOf(otherRank);

    return currentIndex > otherIndex;
  }

  // Calculate differential commission
  double calculateDifferentialCommission(String juniorRank, double saleAmount) {
    if (!isSeniorTo(juniorRank)) return 0.0;

    final seniorRate = commissionRate;
    final juniorRate = getCommissionRateForRank(juniorRank);
    final differential = seniorRate - juniorRate;

    return saleAmount * (differential / 100);
  }

  static double getCommissionRateForRank(String rank) {
    switch (rank) {
      case 'Associate':
        return 6.0;
      case 'Sr. Associate':
        return 8.0;
      case 'BDM':
        return 10.0;
      case 'Sr. BDM':
        return 12.0;
      case 'Vice President':
        return 15.0;
      case 'President':
        return 18.0;
      case 'Site Manager':
        return 20.0;
      default:
        return 0.0;
    }
  }
}
