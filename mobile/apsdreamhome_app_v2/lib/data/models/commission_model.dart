/// Commission Model - MLM Commission Management
class CommissionModel {
  final String id;
  final String userId;
  final String? userName;
  final String? associateId; // alias for userId
  final String? associateName; // alias for userName
  final String? associateRank;
  final String type; // direct, level, bonus
  final double amount;
  final double? commissionAmount; // alias for amount
  final double percentage;
  final String? sourceUserId;
  final String? sourceUserName;
  final String? leadId;
  final String? propertyId;
  final String? plotId;
  final String? plotNumber;
  final String? colonyName;
  final String? customerName;
  final String? bookingId;
  final double? saleAmount;
  final DateTime? saleDate;
  final String? commissionType; // alias for type
  final String? sellerId;
  final String? sellerName;
  final String? sellerRank;
  final String? relationship;
  final String status; // pending, paid, hold
  final DateTime? createdAt;
  final DateTime? paidAt;
  final String? description;
  final int? level;
  final double? maxDistributedPercentage;
  final String? calculationBreakdown;

  CommissionModel({
    required this.id,
    String? userId,
    this.userName,
    this.associateId,
    this.associateName,
    this.associateRank,
    this.type = 'direct',
    this.amount = 0.0,
    this.commissionAmount,
    required this.percentage,
    this.sourceUserId,
    this.sourceUserName,
    this.leadId,
    this.propertyId,
    this.plotId,
    this.plotNumber,
    this.colonyName,
    this.customerName,
    this.bookingId,
    this.saleAmount,
    this.saleDate,
    this.commissionType,
    this.sellerId,
    this.sellerName,
    this.sellerRank,
    this.relationship,
    required this.status,
    this.createdAt,
    this.paidAt,
    this.description,
    this.level,
    this.maxDistributedPercentage,
    this.calculationBreakdown,
  }) : userId = userId ?? associateId ?? '';

  factory CommissionModel.fromJson(Map<String, dynamic> json) {
    // Lenient parsing throughout: MySQL decimals/ints arrive as Strings
    // and ids may be ints — force-casts here crashed MLM screens.
    return CommissionModel(
      id: '${json['id'] ?? ''}',
      userId: json['userId']?.toString() ?? json['associateId']?.toString(),
      userName: json['userName']?.toString() ?? json['associateName']?.toString(),
      associateId: json['associateId']?.toString(),
      associateName: json['associateName']?.toString(),
      associateRank: json['associateRank']?.toString(),
      type: json['type']?.toString() ??
          json['commissionType']?.toString() ??
          'direct',
      amount: double.tryParse('${json['amount'] ?? ''}') ??
          double.tryParse('${json['commissionAmount'] ?? ''}') ??
          0.0,
      commissionAmount: double.tryParse('${json['commissionAmount'] ?? ''}'),
      percentage: double.tryParse('${json['percentage'] ?? ''}') ?? 0,
      sourceUserId: json['sourceUserId']?.toString(),
      sourceUserName: json['sourceUserName']?.toString(),
      leadId: json['leadId']?.toString(),
      propertyId: json['propertyId']?.toString(),
      plotId: json['plotId']?.toString(),
      plotNumber: json['plotNumber']?.toString(),
      colonyName: json['colonyName']?.toString(),
      customerName: json['customerName']?.toString(),
      bookingId: json['bookingId']?.toString(),
      saleAmount: double.tryParse('${json['saleAmount'] ?? ''}'),
      saleDate: DateTime.tryParse('${json['saleDate'] ?? ''}'),
      commissionType: json['commissionType']?.toString(),
      sellerId: json['sellerId']?.toString(),
      sellerName: json['sellerName']?.toString(),
      sellerRank: json['sellerRank']?.toString(),
      relationship: json['relationship']?.toString(),
      status: json['status']?.toString() ?? 'unknown',
      createdAt: DateTime.tryParse('${json['createdAt'] ?? ''}'),
      paidAt: DateTime.tryParse('${json['paidAt'] ?? ''}'),
      description: json['description']?.toString(),
      level: int.tryParse('${json['level'] ?? ''}'),
      maxDistributedPercentage:
          double.tryParse('${json['maxDistributedPercentage'] ?? ''}'),
      calculationBreakdown: json['calculationBreakdown']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'userId': userId,
      'userName': userName,
      'associateId': associateId,
      'associateName': associateName,
      'associateRank': associateRank,
      'type': type,
      'amount': amount,
      'commissionAmount': commissionAmount ?? amount,
      'percentage': percentage,
      'sourceUserId': sourceUserId,
      'sourceUserName': sourceUserName,
      'leadId': leadId,
      'propertyId': propertyId,
      'plotId': plotId,
      'plotNumber': plotNumber,
      'colonyName': colonyName,
      'customerName': customerName,
      'bookingId': bookingId,
      'saleAmount': saleAmount,
      'saleDate': saleDate?.toIso8601String(),
      'commissionType': commissionType ?? type,
      'sellerId': sellerId,
      'sellerName': sellerName,
      'sellerRank': sellerRank,
      'relationship': relationship,
      'status': status,
      'createdAt': createdAt?.toIso8601String(),
      'paidAt': paidAt?.toIso8601String(),
      'description': description,
      'level': level,
      'maxDistributedPercentage': maxDistributedPercentage,
      'calculationBreakdown': calculationBreakdown,
    };
  }

  CommissionModel copyWith({
    String? id,
    String? userId,
    String? userName,
    String? associateId,
    String? associateName,
    String? associateRank,
    String? type,
    double? amount,
    double? commissionAmount,
    double? percentage,
    String? sourceUserId,
    String? sourceUserName,
    String? leadId,
    String? propertyId,
    String? plotId,
    String? plotNumber,
    String? colonyName,
    String? customerName,
    String? bookingId,
    double? saleAmount,
    DateTime? saleDate,
    String? commissionType,
    String? sellerId,
    String? sellerName,
    String? sellerRank,
    String? relationship,
    String? status,
    DateTime? createdAt,
    DateTime? paidAt,
    String? description,
    int? level,
    double? maxDistributedPercentage,
    String? calculationBreakdown,
  }) {
    return CommissionModel(
      id: id ?? this.id,
      userId: userId ?? this.userId,
      userName: userName ?? this.userName,
      associateId: associateId ?? this.associateId,
      associateName: associateName ?? this.associateName,
      associateRank: associateRank ?? this.associateRank,
      type: type ?? this.type,
      amount: amount ?? this.amount,
      commissionAmount: commissionAmount ?? this.commissionAmount,
      percentage: percentage ?? this.percentage,
      sourceUserId: sourceUserId ?? this.sourceUserId,
      sourceUserName: sourceUserName ?? this.sourceUserName,
      leadId: leadId ?? this.leadId,
      propertyId: propertyId ?? this.propertyId,
      plotId: plotId ?? this.plotId,
      plotNumber: plotNumber ?? this.plotNumber,
      colonyName: colonyName ?? this.colonyName,
      customerName: customerName ?? this.customerName,
      bookingId: bookingId ?? this.bookingId,
      saleAmount: saleAmount ?? this.saleAmount,
      saleDate: saleDate ?? this.saleDate,
      commissionType: commissionType ?? this.commissionType,
      sellerId: sellerId ?? this.sellerId,
      sellerName: sellerName ?? this.sellerName,
      sellerRank: sellerRank ?? this.sellerRank,
      relationship: relationship ?? this.relationship,
      status: status ?? this.status,
      createdAt: createdAt ?? this.createdAt,
      paidAt: paidAt ?? this.paidAt,
      description: description ?? this.description,
      level: level ?? this.level,
      maxDistributedPercentage:
          maxDistributedPercentage ?? this.maxDistributedPercentage,
      calculationBreakdown: calculationBreakdown ?? this.calculationBreakdown,
    );
  }
}

/// Commission Summary for MLM
class CommissionSummary {
  final String? associateId;
  final double totalEarned;
  final double totalPaid;
  final double totalPending;
  final double totalHold;
  final int count;
  final int totalSales;
  final int directSales;
  final int indirectSales;
  final Map<String, double> byType;
  final Map<String, double> byLevel;
  final Map<String, double> byMonth;

  CommissionSummary({
    this.associateId,
    required this.totalEarned,
    required this.totalPaid,
    required this.totalPending,
    required this.totalHold,
    required this.count,
    this.totalSales = 0,
    this.directSales = 0,
    this.indirectSales = 0,
    this.byType = const {},
    this.byLevel = const {},
    this.byMonth = const {},
  });

  factory CommissionSummary.fromJson(Map<String, dynamic> json) {
    return CommissionSummary(
      associateId: json['associateId']?.toString(),
      totalEarned: double.tryParse('${json['totalEarned'] ?? ''}') ?? 0,
      totalPaid: double.tryParse('${json['totalPaid'] ?? ''}') ?? 0,
      totalPending: double.tryParse('${json['totalPending'] ?? ''}') ?? 0,
      totalHold: double.tryParse('${json['totalHold'] ?? ''}') ?? 0,
      count: int.tryParse('${json['count'] ?? ''}') ?? 0,
      totalSales: int.tryParse('${json['totalSales'] ?? ''}') ?? 0,
      directSales: int.tryParse('${json['directSales'] ?? ''}') ?? 0,
      indirectSales: int.tryParse('${json['indirectSales'] ?? ''}') ?? 0,
      byType: json['byType'] is Map
          ? (json['byType'] as Map).map(
              (k, v) => MapEntry(k.toString(), double.tryParse('$v') ?? 0),
            )
          : {},
      byLevel: json['byLevel'] is Map
          ? (json['byLevel'] as Map).map(
              (k, v) => MapEntry(k.toString(), double.tryParse('$v') ?? 0),
            )
          : {},
      byMonth: json['byMonth'] is Map
          ? (json['byMonth'] as Map).map(
              (k, v) => MapEntry(k.toString(), double.tryParse('$v') ?? 0),
            )
          : {},
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'associateId': associateId,
      'totalEarned': totalEarned,
      'totalPaid': totalPaid,
      'totalPending': totalPending,
      'totalHold': totalHold,
      'count': count,
      'totalSales': totalSales,
      'directSales': directSales,
      'indirectSales': indirectSales,
      'byType': byType,
      'byLevel': byLevel,
      'byMonth': byMonth,
    };
  }

  CommissionSummary copyWith({
    String? associateId,
    double? totalEarned,
    double? totalPaid,
    double? totalPending,
    double? totalHold,
    int? count,
    int? totalSales,
    int? directSales,
    int? indirectSales,
    Map<String, double>? byType,
    Map<String, double>? byLevel,
    Map<String, double>? byMonth,
  }) {
    return CommissionSummary(
      associateId: associateId ?? this.associateId,
      totalEarned: totalEarned ?? this.totalEarned,
      totalPaid: totalPaid ?? this.totalPaid,
      totalPending: totalPending ?? this.totalPending,
      totalHold: totalHold ?? this.totalHold,
      count: count ?? this.count,
      totalSales: totalSales ?? this.totalSales,
      directSales: directSales ?? this.directSales,
      indirectSales: indirectSales ?? this.indirectSales,
      byType: byType ?? this.byType,
      byLevel: byLevel ?? this.byLevel,
      byMonth: byMonth ?? this.byMonth,
    );
  }
}
