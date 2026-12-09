import 'dart:developer' as developer;
import 'package:flutter/services.dart';
// import 'package:upi_india/upi_india.dart';  // Disabled - dependency issue

import '../../core/services/api_service.dart';

// Import the common UpiApp class to avoid conflicts
import '../../presentation/providers/payment_provider.dart';

class UpiPaymentStatus {
  final String status;
  final String message;
  final String? transactionRefId;

  UpiPaymentStatus({
    required this.status,
    required this.message,
    this.transactionRefId,
  });
}

class UpiIndia {
  Future<List<UpiApp>> getAllUpiApps(
      {bool mandatoryTransactionId = true}) async {
    // No UPI app integration is wired up yet; returning a fake
    // installed-apps list made the payment sheet offer UPI options
    // that cannot complete.
    return [];
  }

  Future<UpiPaymentStatus> startTransaction({
    required UpiApp app,
    required String receiverUpiId,
    required String receiverName,
    required double amount,
    required String transactionNote,
    String? transactionRefId,
  }) async {
    // No real UPI rail is integrated yet. Never fabricate success: callers
    // (payment_provider) mark transactions 'completed' on a success status,
    // so a fake success here recorded payments that never happened.
    return UpiPaymentStatus(
      status: 'failed',
      message: 'UPI payments are not available yet',
    );
  }
}

/// UPI Payment Service for GPay, PhonePe, Paytm integration
/// Stub implementation due to dependency issues
class UpiPaymentService {
  static final UpiPaymentService _instance = UpiPaymentService._internal();
  factory UpiPaymentService() => _instance;
  UpiPaymentService._internal();

  final UpiIndia _upiIndia = UpiIndia();

  // Backend calls go through ApiService (tunnel/prod base + Bearer
  // token); the old hardcoded https://apsdreamhome.com/api/v1 base
  // pointed at endpoints that never existed.

  /// Initialize UPI payment service
  Future<void> initialize() async {
    // Check for available UPI apps
    final apps = await _upiIndia.getAllUpiApps(mandatoryTransactionId: false);
    developer.log('Available UPI apps: ${apps.length}',
        name: 'UpiPaymentService');
  }

  /// Get list of installed UPI apps
  Future<List<UpiApp>> getAvailableUpiApps() async {
    try {
      return await _upiIndia.getAllUpiApps(mandatoryTransactionId: false);
    } catch (e) {
      developer.log('Error getting UPI apps: $e', name: 'UpiPaymentService');
      return [];
    }
  }

  /// Initiate UPI payment
  /// Returns transaction response
  Future<UpiPaymentStatus> initiatePayment({
    required UpiApp app,
    required String receiverUpiId,
    required String receiverName,
    required double amount,
    required String transactionNote,
    String? transactionRefId,
  }) async {
    try {
      final response = await _upiIndia.startTransaction(
        app: app,
        receiverUpiId: receiverUpiId,
        receiverName: receiverName,
        transactionRefId:
            transactionRefId ?? 'APS${DateTime.now().millisecondsSinceEpoch}',
        transactionNote: transactionNote,
        amount: amount,
      );

      developer.log(
        'UPI Payment Response: ${response.status} - ${response.transactionRefId}',
        name: 'UpiPaymentService',
      );

      return response;
    } on PlatformException catch (e) {
      developer.log('Platform Exception: ${e.message}',
          name: 'UpiPaymentService');
      rethrow;
    } catch (e) {
      developer.log('UPI Payment Error: $e', name: 'UpiPaymentService');
      rethrow;
    }
  }

  /// Create payment order on backend
  /// Returns order details including transaction ID
  Future<Map<String, dynamic>> createOrder({
    required String userId,
    required String userType,
    required double amount,
    required String entityType,
    required int entityId,
    required String description,
  }) async {
    // No backend order endpoint exists for client-side UPI intents, and
    // the UPI rail itself is not integrated (initiatePayment always
    // fails honestly). Return a local reference only — previously this
    // POSTed to a nonexistent /api/v1/payments/create-order and threw,
    // so callers never even reached the honest not-available failure.
    developer.log(
      'Local UPI order reference (no backend ordering available)',
      name: 'UpiPaymentService',
    );
    return {
      'id': '',
      'order_id': 'UPI_${DateTime.now().millisecondsSinceEpoch}',
    };
  }

  /// Verify payment with backend
  /// Confirms transaction status
  Future<bool> verifyPayment({
    required String orderId,
    required String transactionRefId,
    required String status,
  }) async {
    // No backend verification endpoint exists for client-side UPI
    // transactions (the old /api/v1/payments/verify never existed).
    // Never fabricate a verification: callers treat false as
    // 'initiated, unverified', which is the honest state until a real
    // verify/record endpoint + gateway credentials land.
    developer.log(
      'UPI verify unavailable on backend (order $orderId)',
      name: 'UpiPaymentService',
    );
    return false;
  }

  /// Get payment history for user
  Future<List<Map<String, dynamic>>> getPaymentHistory({
    required String userId,
    required String userType,
    int limit = 20,
  }) async {
    try {
      // Real endpoint: the signed-in user's recorded booking payments
      // (identity from the Bearer token; userId/userType kept for caller
      // compatibility). Rows are mapped onto PaymentTransaction keys.
      final api = ApiService();
      final response = await api.get('user/payment-history');
      final data = response['data'];
      final payments = (data is Map ? data['payments'] : null);
      if (payments is! List) return [];
      return payments
          .whereType<Map<String, dynamic>>()
          .take(limit)
          .map((p) => <String, dynamic>{
                'id': p['id']?.toString() ?? '',
                'order_id': p['booking_number']?.toString() ?? '',
                'amount': p['amount'] ?? 0,
                'currency': 'INR',
                'status': p['status']?.toString() ?? 'completed',
                'method': p['payment_method']?.toString(),
                'transaction_ref_id': p['transaction_id']?.toString(),
                'entity_type': 'booking',
                'entity_id': p['booking_id'],
                'created_at': p['payment_date']?.toString() ?? '',
              })
          .toList();
    } catch (e) {
      developer.log('Get history error: $e', name: 'UpiPaymentService');
      return [];
    }
  }

  /// Parse UPI response status
  String getStatusMessage(UpiPaymentStatus status) {
    // Use toString() comparison for enum values
    final statusString = status.toString();
    if (statusString.contains('success') || statusString.contains('SUCCESS')) {
      return 'Payment successful';
    } else if (statusString.contains('submitted') ||
        statusString.contains('SUBMITTED')) {
      return 'Payment submitted';
    } else if (statusString.contains('cancelled') ||
        statusString.contains('CANCELLED')) {
      return 'Payment cancelled by user';
    } else if (statusString.contains('pending') ||
        statusString.contains('PENDING')) {
      return 'Payment pending';
    }
    return 'Payment failed';
  }
}

/// UPI App types for easy reference
class UpiApps {
  static const String gpay = 'com.google.android.apps.nbu.paisa.user';
  static const String phonepe = 'com.phonepe.app';
  static const String paytm = 'net.one97.paytm';
  static const String amazonPay = 'in.amazon.mShop.android.shopping';
  static const String bhim = 'in.org.npci.upiapp';

  /// Get app name from package name
  static String getAppName(String packageName) {
    switch (packageName) {
      case gpay:
        return 'Google Pay';
      case phonepe:
        return 'PhonePe';
      case paytm:
        return 'Paytm';
      case amazonPay:
        return 'Amazon Pay';
      case bhim:
        return 'BHIM';
      default:
        return 'UPI App';
    }
  }

  /// Get app icon asset (placeholder - use actual assets)
  static String getAppIcon(String packageName) {
    switch (packageName) {
      case gpay:
        return 'assets/images/gpay.png';
      case phonepe:
        return 'assets/images/phonepe.png';
      case paytm:
        return 'assets/images/paytm.png';
      default:
        return 'assets/images/upi.png';
    }
  }
}
