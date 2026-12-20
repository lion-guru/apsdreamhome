import 'biometric_auth_service.dart';

/// Confirms money-sensitive actions (bank details, payout requests) with
/// biometrics when the device has them.
///
/// Policy: a device without biometrics/device credential must not be
/// locked out of its own banking actions - the app-wide lock, session
/// auth and server-side checks still apply there.
class SensitiveActionGuard {
  /// Pure policy decision so it stays unit-testable without a platform.
  static bool shouldAllow({
    required bool biometricsAvailable,
    required bool authenticated,
  }) => !biometricsAvailable || authenticated;

  /// Returns true when the action may proceed.
  static Future<bool> confirm(String action) async {
    final biometrics = BiometricAuthService();
    final available = await biometrics.checkBiometricAvailability();
    if (!available) return shouldAllow(biometricsAvailable: false, authenticated: false);
    final authenticated = await biometrics.authenticateForAction(action);
    return shouldAllow(
      biometricsAvailable: true,
      authenticated: authenticated,
    );
  }
}
