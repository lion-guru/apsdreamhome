import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/localization/app_localizations.dart';

/// Forgot Password — 3-step flow: Email → OTP → New Password.
class ForgotPasswordPage extends StatefulWidget {
  const ForgotPasswordPage({super.key});

  @override
  State<ForgotPasswordPage> createState() => _ForgotPasswordPageState();
}

class _ForgotPasswordPageState extends State<ForgotPasswordPage> {
  // Step tracking
  int _currentStep = 1;
  bool _isSuccess = false;

  // Step 1 — Email
  final _emailController = TextEditingController();
  bool _isSendingOtp = false;

  // Step 2 — OTP
  final List<TextEditingController> _otpControllers =
      List.generate(6, (_) => TextEditingController());
  final List<FocusNode> _otpFocusNodes = List.generate(6, (_) => FocusNode());
  bool _isVerifyingOtp = false;
  int _resendSeconds = 60;
  Timer? _resendTimer;
  bool _canResend = false;

  // Step 3 — New Password
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  bool _obscurePassword = true;
  bool _obscureConfirm = true;
  bool _isResetting = false;

  // API
  final _api = ApiService();
  String _serverToken = '';

  @override
  void dispose() {
    _emailController.dispose();
    for (final c in _otpControllers) {
      c.dispose();
    }
    for (final n in _otpFocusNodes) {
      n.dispose();
    }
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    _resendTimer?.cancel();
    super.dispose();
  }

  // ─── Step 1: Send OTP ──────────────────────────────

  Future<void> _sendOtp() async {
    final l10n = AppLocalizations.of(context);
    final email = _emailController.text.trim();
    if (email.isEmpty || !_isValidEmail(email)) {
      _showSnack(l10n.enterValidEmailAddress, isError: true);
      return;
    }

    setState(() => _isSendingOtp = true);

    try {
      await _api.post('auth/forgot-password', data: {'email': email});
      if (!mounted) return;
      setState(() {
        _currentStep = 2;
        _isSendingOtp = false;
      });
      _startResendTimer();
      _otpFocusNodes[0].requestFocus();
    } catch (e) {
      if (!mounted) return;
      setState(() => _isSendingOtp = false);
      _showSnack(_extractError(e, l10n.failedToSendOtp), isError: true);
    }
  }

  // ─── Step 2: Verify OTP ────────────────────────────

  Future<void> _verifyOtp() async {
    final l10n = AppLocalizations.of(context);
    final otp = _otpControllers.map((c) => c.text).join();
    if (otp.length != 6) {
      _showSnack(l10n.complete6DigitOtp, isError: true);
      return;
    }

    setState(() => _isVerifyingOtp = true);

    try {
      final response = await _api.post('auth/verify-otp', data: {
        'email': _emailController.text.trim(),
        'otp': otp,
      });
      _serverToken = response['token']?.toString() ??
          response['data']?['token']?.toString() ??
          '';
      if (!mounted) return;
      setState(() {
        _currentStep = 3;
        _isVerifyingOtp = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _isVerifyingOtp = false);
      _showSnack(_extractError(e, l10n.invalidOtpCode), isError: true);
    }
  }

  // ─── Step 3: Reset Password ────────────────────────

  Future<void> _resetPassword() async {
    final l10n = AppLocalizations.of(context);
    final password = _passwordController.text;
    final confirm = _confirmPasswordController.text;

    if (password.length < 6) {
      _showSnack(l10n.passwordMinChars(6), isError: true);
      return;
    }
    if (password != confirm) {
      _showSnack(l10n.passwordsDoNotMatch, isError: true);
      return;
    }

    setState(() => _isResetting = true);

    try {
      await _api.post('auth/reset-password', data: {
        'email': _emailController.text.trim(),
        'otp': _otpControllers.map((c) => c.text).join(),
        'password': password,
        'password_confirmation': confirm,
        if (_serverToken.isNotEmpty) 'token': _serverToken,
      });
      if (!mounted) return;
      setState(() {
        _isSuccess = true;
        _isResetting = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _isResetting = false);
      _showSnack(_extractError(e, l10n.failedToResetPassword), isError: true);
    }
  }

  // ─── Resend Timer ──────────────────────────────────

  void _startResendTimer() {
    _resendSeconds = 60;
    _canResend = false;
    _resendTimer?.cancel();
    _resendTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }
      setState(() {
        _resendSeconds--;
        if (_resendSeconds <= 0) {
          _canResend = true;
          timer.cancel();
        }
      });
    });
  }

  Future<void> _resendOtp() async {
    if (!_canResend) return;
    final l10n = AppLocalizations.of(context);
    setState(() => _canResend = false);
    _startResendTimer();
    try {
      await _api.post('auth/forgot-password', data: {
        'email': _emailController.text.trim(),
      });
      if (mounted) _showSnack(l10n.otpResentSuccess);
    } catch (_) {
      if (mounted) _showSnack(l10n.failedToResendOtp, isError: true);
    }
  }

  // ─── Helpers ───────────────────────────────────────

  bool _isValidEmail(String email) =>
      RegExp(r'^[\w\-\.]+@([\w\-]+\.)+[\w\-]{2,}$').hasMatch(email);

  String _extractError(Object e, String fallback) {
    final msg = e.toString();
    if (msg.contains(':')) return msg.split(':').last.trim();
    return fallback;
  }

  void _showSnack(String message, {bool isError = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isError ? AppTheme.errorColor : AppTheme.successColor,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        margin: const EdgeInsets.all(16),
      ),
    );
  }

  // ─── Build ─────────────────────────────────────────

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).forgotPasswordTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        elevation: 0,
        centerTitle: true,
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24),
          child: _isSuccess ? _buildSuccessView() : _buildFormView(),
        ),
      ),
    );
  }

  // ─── Step Indicator ────────────────────────────────

  Widget _buildStepIndicator() {
    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.only(top: 32, bottom: 24),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          _StepDot(number: 1, label: l10n.fieldEmail, isActive: _currentStep >= 1, isCurrent: _currentStep == 1),
          _StepConnector(isActive: _currentStep >= 2),
          _StepDot(number: 2, label: l10n.stepOtp, isActive: _currentStep >= 2, isCurrent: _currentStep == 2),
          _StepConnector(isActive: _currentStep >= 3),
          _StepDot(number: 3, label: l10n.passwordLabel, isActive: _currentStep >= 3, isCurrent: _currentStep == 3),
        ],
      ),
    );
  }

  Widget _buildFormView() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        _buildStepIndicator(),
        AnimatedSwitcher(
          duration: const Duration(milliseconds: 350),
          transitionBuilder: (child, anim) => FadeTransition(
            opacity: anim,
            child: SlideTransition(
              position: Tween<Offset>(
                begin: const Offset(0.1, 0),
                end: Offset.zero,
              ).animate(anim),
              child: child,
            ),
          ),
          child: _currentStep == 1
              ? _buildEmailStep(key: const ValueKey(1))
              : _currentStep == 2
                  ? _buildOtpStep(key: const ValueKey(2))
                  : _buildPasswordStep(key: const ValueKey(3)),
        ),
      ],
    );
  }

  // ─── Step 1: Email ────────────────────────────────

  Widget _buildEmailStep({Key? key}) {
    final l10n = AppLocalizations.of(context);
    return Column(
      key: key,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Icon(
          Icons.lock_reset_outlined,
          size: 64,
          color: AppTheme.primaryColor.withValues(alpha: 0.8),
        ),
        const SizedBox(height: 20),
        Text(
          l10n.resetYourPassword,
          style: const TextStyle(
            fontSize: 22,
            fontWeight: FontWeight.bold,
            color: AppTheme.textPrimaryLight,
          ),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 8),
        Text(
          l10n.resetPasswordIntro,
          style: TextStyle(fontSize: 14, color: Colors.grey.shade600),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 32),
        TextField(
          controller: _emailController,
          keyboardType: TextInputType.emailAddress,
          textInputAction: TextInputAction.done,
          onSubmitted: (_) => _sendOtp(),
          decoration: InputDecoration(
            labelText: l10n.emailAddressLabel,
            hintText: l10n.emailExampleHint,
            prefixIcon: const Icon(Icons.email_outlined, color: AppTheme.primaryColor),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8),
              borderSide: const BorderSide(color: AppTheme.primaryColor, width: 2),
            ),
            filled: true,
            fillColor: Colors.grey.shade50,
          ),
        ),
        const SizedBox(height: 24),
        SizedBox(
          height: 50,
          child: ElevatedButton(
            onPressed: _isSendingOtp ? null : _sendOtp,
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
              disabledBackgroundColor: AppTheme.primaryColor.withValues(alpha: 0.5),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              elevation: 2,
            ),
            child: _isSendingOtp
                ? const SizedBox(
                    width: 22,
                    height: 22,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.5,
                      color: Colors.white,
                    ),
                  )
                : Text(
                    l10n.sendOtp,
                    style: const TextStyle(
                        fontSize: 16, fontWeight: FontWeight.w600),
                  ),
          ),
        ),
        const SizedBox(height: 16),
        TextButton(
          onPressed: () => context.pop(),
          child: Text(l10n.backToLogin),
        ),
      ],
    );
  }

  // ─── Step 2: OTP ──────────────────────────────────

  Widget _buildOtpStep({Key? key}) {
    final l10n = AppLocalizations.of(context);
    return Column(
      key: key,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Icon(
          Icons.pin_outlined,
          size: 64,
          color: AppTheme.primaryColor.withValues(alpha: 0.8),
        ),
        const SizedBox(height: 20),
        Text(
          l10n.enterVerificationCode,
          style: const TextStyle(
            fontSize: 22,
            fontWeight: FontWeight.bold,
            color: AppTheme.textPrimaryLight,
          ),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 8),
        Text(
          l10n.otpSentToEmail(_emailController.text.trim()),
          style: TextStyle(fontSize: 14, color: Colors.grey.shade600),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 32),
        _buildOtpInput(),
        const SizedBox(height: 12),
        _buildResendRow(),
        const SizedBox(height: 24),
        SizedBox(
          height: 50,
          child: ElevatedButton(
            onPressed: _isVerifyingOtp ? null : _verifyOtp,
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
              disabledBackgroundColor: AppTheme.primaryColor.withValues(alpha: 0.5),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              elevation: 2,
            ),
            child: _isVerifyingOtp
                ? const SizedBox(
                    width: 22,
                    height: 22,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.5,
                      color: Colors.white,
                    ),
                  )
                : Text(
                    l10n.verifyOtp,
                    style: const TextStyle(
                        fontSize: 16, fontWeight: FontWeight.w600),
                  ),
          ),
        ),
        const SizedBox(height: 16),
        TextButton(
          onPressed: () => setState(() => _currentStep = 1),
          child: Text(l10n.changeEmail),
        ),
      ],
    );
  }

  Widget _buildOtpInput() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceEvenly,
      children: List.generate(6, (index) {
        return SizedBox(
          width: 48,
          height: 56,
          child: TextField(
            controller: _otpControllers[index],
            focusNode: _otpFocusNodes[index],
            keyboardType: TextInputType.number,
            textAlign: TextAlign.center,
            maxLength: 1,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
              color: AppTheme.textPrimaryLight,
            ),
            inputFormatters: [
              FilteringTextInputFormatter.digitsOnly,
            ],
            decoration: InputDecoration(
              counterText: '',
              contentPadding: EdgeInsets.zero,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: BorderSide(color: Colors.grey.shade300),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(color: AppTheme.primaryColor, width: 2),
              ),
              filled: true,
              fillColor: Colors.grey.shade50,
            ),
            onChanged: (value) {
              if (value.isNotEmpty && index < 5) {
                _otpFocusNodes[index + 1].requestFocus();
              } else if (value.isEmpty && index > 0) {
                _otpFocusNodes[index - 1].requestFocus();
              }
              // Auto-submit when all digits entered
              if (_otpControllers.every((c) => c.text.isNotEmpty)) {
                _verifyOtp();
              }
            },
          ),
        );
      }),
    );
  }

  Widget _buildResendRow() {
    final l10n = AppLocalizations.of(context);
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Text(
          l10n.didntReceiveCode,
          style: TextStyle(fontSize: 13, color: Colors.grey.shade600),
        ),
        if (_canResend)
          GestureDetector(
            onTap: _resendOtp,
            child: Text(
              l10n.resendOtp,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: AppTheme.primaryColor,
              ),
            ),
          )
        else
          Text(
            l10n.resendInSeconds(_resendSeconds),
            style: TextStyle(
              fontSize: 13,
              color: Colors.grey.shade500,
            ),
          ),
      ],
    );
  }

  // ─── Step 3: New Password ─────────────────────────

  Widget _buildPasswordStep({Key? key}) {
    final l10n = AppLocalizations.of(context);
    return Column(
      key: key,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Icon(
          Icons.password_outlined,
          size: 64,
          color: AppTheme.primaryColor.withValues(alpha: 0.8),
        ),
        const SizedBox(height: 20),
        Text(
          l10n.setNewPassword,
          style: const TextStyle(
            fontSize: 22,
            fontWeight: FontWeight.bold,
            color: AppTheme.textPrimaryLight,
          ),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 8),
        Text(
          l10n.createStrongPasswordForAccount,
          style: TextStyle(fontSize: 14, color: Colors.grey.shade600),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 32),
        TextField(
          controller: _passwordController,
          obscureText: _obscurePassword,
          textInputAction: TextInputAction.next,
          decoration: InputDecoration(
            labelText: l10n.newPasswordLabel,
            prefixIcon: const Icon(Icons.lock_outline, color: AppTheme.primaryColor),
            suffixIcon: IconButton(
              icon: Icon(
                _obscurePassword ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                color: Colors.grey.shade500,
              ),
              onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
            ),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8),
              borderSide: const BorderSide(color: AppTheme.primaryColor, width: 2),
            ),
            filled: true,
            fillColor: Colors.grey.shade50,
          ),
        ),
        const SizedBox(height: 16),
        TextField(
          controller: _confirmPasswordController,
          obscureText: _obscureConfirm,
          textInputAction: TextInputAction.done,
          onSubmitted: (_) => _resetPassword(),
          decoration: InputDecoration(
            labelText: l10n.confirmPasswordLabel,
            prefixIcon: const Icon(Icons.lock_outline, color: AppTheme.primaryColor),
            suffixIcon: IconButton(
              icon: Icon(
                _obscureConfirm ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                color: Colors.grey.shade500,
              ),
              onPressed: () => setState(() => _obscureConfirm = !_obscureConfirm),
            ),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8),
              borderSide: const BorderSide(color: AppTheme.primaryColor, width: 2),
            ),
            filled: true,
            fillColor: Colors.grey.shade50,
          ),
        ),
        const SizedBox(height: 8),
        _buildPasswordHints(),
        const SizedBox(height: 24),
        SizedBox(
          height: 50,
          child: ElevatedButton(
            onPressed: _isResetting ? null : _resetPassword,
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
              disabledBackgroundColor: AppTheme.primaryColor.withValues(alpha: 0.5),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              elevation: 2,
            ),
            child: _isResetting
                ? const SizedBox(
                    width: 22,
                    height: 22,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.5,
                      color: Colors.white,
                    ),
                  )
                : Text(
                    l10n.resetPasswordAction,
                    style: const TextStyle(
                        fontSize: 16, fontWeight: FontWeight.w600),
                  ),
          ),
        ),
      ],
    );
  }

  Widget _buildPasswordHints() {
    final l10n = AppLocalizations.of(context);
    final password = _passwordController.text;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _PasswordHint(
          label: l10n.hintMin6Chars,
          met: password.length >= 6,
        ),
        const SizedBox(height: 4),
        _PasswordHint(
          label: l10n.hintContainsNumber,
          met: RegExp(r'\d').hasMatch(password),
        ),
        const SizedBox(height: 4),
        _PasswordHint(
          label: l10n.hintPasswordsMatch,
          met: password.isNotEmpty &&
              password == _confirmPasswordController.text,
        ),
      ],
    );
  }

  // ─── Success View ─────────────────────────────────

  Widget _buildSuccessView() {
    final l10n = AppLocalizations.of(context);
    return Column(
      children: [
        const SizedBox(height: 60),
        Container(
          width: 88,
          height: 88,
          decoration: BoxDecoration(
            color: AppTheme.successColor.withValues(alpha: 0.1),
            shape: BoxShape.circle,
          ),
          child: const Icon(
            Icons.check_circle_outline,
            size: 56,
            color: AppTheme.successColor,
          ),
        ),
        const SizedBox(height: 28),
        Text(
          l10n.passwordResetTitle,
          style: const TextStyle(
            fontSize: 24,
            fontWeight: FontWeight.bold,
            color: AppTheme.textPrimaryLight,
          ),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 12),
        Text(
          l10n.passwordResetSuccessBody,
          style: TextStyle(fontSize: 14, color: Colors.grey.shade600),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 40),
        SizedBox(
          width: double.infinity,
          height: 50,
          child: ElevatedButton(
            onPressed: () => context.go('/login'),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              elevation: 2,
            ),
            child: Text(
              l10n.loginAction,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
            ),
          ),
        ),
      ],
    );
  }
}

// ═══════════════════════════════════════════════════════
// Sub-widgets
// ═══════════════════════════════════════════════════════

class _StepDot extends StatelessWidget {
  final int number;
  final String label;
  final bool isActive;
  final bool isCurrent;

  const _StepDot({
    required this.number,
    required this.label,
    required this.isActive,
    required this.isCurrent,
  });

  @override
  Widget build(BuildContext context) {
    final color = isActive ? AppTheme.primaryColor : Colors.grey.shade400;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(
            color: isCurrent
                ? AppTheme.primaryColor
                : isActive
                    ? AppTheme.primaryColor.withValues(alpha: 0.15)
                    : Colors.grey.shade100,
            shape: BoxShape.circle,
            border: Border.all(
              color: color,
              width: isCurrent ? 2 : 1.5,
            ),
          ),
          child: Center(
            child: isCurrent
                ? const SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: Colors.white,
                    ),
                  )
                : Text(
                    '$number',
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: isActive ? AppTheme.primaryColor : Colors.grey,
                    ),
                  ),
          ),
        ),
        const SizedBox(height: 4),
        Text(
          label,
          style: TextStyle(
            fontSize: 11,
            fontWeight: isCurrent ? FontWeight.w600 : FontWeight.w500,
            color: isActive ? AppTheme.primaryColor : Colors.grey,
          ),
        ),
      ],
    );
  }
}

class _StepConnector extends StatelessWidget {
  final bool isActive;

  const _StepConnector({required this.isActive});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 40,
      height: 2,
      margin: const EdgeInsets.only(bottom: 20),
      color: isActive ? AppTheme.primaryColor : Colors.grey.shade300,
    );
  }
}

class _PasswordHint extends StatelessWidget {
  final String label;
  final bool met;

  const _PasswordHint({required this.label, required this.met});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Icon(
          met ? Icons.check_circle : Icons.radio_button_unchecked,
          size: 16,
          color: met ? AppTheme.successColor : Colors.grey.shade400,
        ),
        const SizedBox(width: 8),
        Text(
          label,
          style: TextStyle(
            fontSize: 12,
            color: met ? AppTheme.successColor : Colors.grey.shade500,
          ),
        ),
      ],
    );
  }
}
