import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/router/app_router.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/utils/logger.dart';
import '../../../data/models/user_model.dart';
import '../../../data/services/auth_service.dart';
import '../../widgets/app_widgets.dart';
import '../../widgets/glass_card.dart';

class RegisterPage extends ConsumerStatefulWidget {
  const RegisterPage({super.key});

  @override
  ConsumerState<RegisterPage> createState() => _RegisterPageState();
}

class _RegisterPageState extends ConsumerState<RegisterPage> {
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _referralCodeController = TextEditingController();

  bool _isLoading = false;
  /// DPDP: explicit, unbundled consent before an account is created.
  bool _consentAccepted = false;
  bool _obscurePassword = true;
  bool _obscureConfirmPassword = true;
  String _selectedRole = AppConstants.roleCustomer;

  // Live sponsor-name lookup (cross-check before signup): the typed code is
  // resolved via the existing /api/user/resolve-sponsor endpoint and the
  // sponsor's name/role/masked-phone is shown so a wrong code is caught
  // before submitting. Display-only — the server re-validates at register.
  Timer? _sponsorLookupTimer;
  String? _sponsorName;
  String? _sponsorMeta;
  bool _sponsorInvalid = false;
  bool _sponsorLooking = false;

  void _onSponsorCodeChanged(String value) {
    final code = value.trim().toUpperCase();
    _sponsorLookupTimer?.cancel();
    if (code.length < 4) {
      if (_sponsorName != null || _sponsorInvalid || _sponsorLooking) {
        setState(() {
          _sponsorName = null;
          _sponsorMeta = null;
          _sponsorInvalid = false;
          _sponsorLooking = false;
        });
      }
      return;
    }
    setState(() => _sponsorLooking = true);
    _sponsorLookupTimer =
        Timer(const Duration(milliseconds: 500), () => _resolveSponsor(code));
  }

  Future<void> _resolveSponsor(String code) async {
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api
          .get('/api/user/resolve-sponsor?ref=${Uri.encodeComponent(code)}');
      if (!mounted) return;
      // Ignore stale responses if the user kept typing.
      if (_referralCodeController.text.trim().toUpperCase() != code) return;
      final name = res['name']?.toString() ?? '';
      if (res['success'] == true && name.isNotEmpty) {
        final meta = [res['role']?.toString(), res['masked_phone']?.toString()]
            .where((e) => e != null && e.isNotEmpty)
            .join(' • ');
        setState(() {
          _sponsorName = name;
          _sponsorMeta = meta.isEmpty ? null : meta;
          _sponsorInvalid = false;
          _sponsorLooking = false;
        });
      } else {
        setState(() {
          _sponsorName = null;
          _sponsorMeta = null;
          _sponsorInvalid = true;
          _sponsorLooking = false;
        });
      }
    } catch (_) {
      // Lookup is advisory only; registration itself re-validates server-side.
      if (mounted) {
        setState(() {
          _sponsorName = null;
          _sponsorInvalid = false;
          _sponsorLooking = false;
        });
      }
    }
  }

  Widget? _sponsorLookupLine() {
    final l10n = AppLocalizations.of(context);
    final code = _referralCodeController.text.trim();
    if (code.length < 4) return null;
    if (_sponsorLooking) {
      return Padding(
        padding: const EdgeInsets.only(top: 8),
        child: Row(
          children: [
            const SizedBox(
              width: 14,
              height: 14,
              child: CircularProgressIndicator(strokeWidth: 2),
            ),
            const SizedBox(width: 8),
            Text(l10n.sponsorChecking,
                style:
                    const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
          ],
        ),
      );
    }
    if (_sponsorName != null) {
      return Padding(
        padding: const EdgeInsets.only(top: 8),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Icon(Icons.verified, color: Color(0xFF15803D), size: 16),
            const SizedBox(width: 6),
            Expanded(
              child: Text(
                l10n.sponsorLine(_sponsorName!, _sponsorMeta),
                style: const TextStyle(
                    fontSize: 12,
                    color: Color(0xFF15803D),
                    fontWeight: FontWeight.w600),
              ),
            ),
          ],
        ),
      );
    }
    if (_sponsorInvalid) {
      return Padding(
        padding: const EdgeInsets.only(top: 8),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Icon(Icons.error_outline, color: Color(0xFFB91C1C), size: 16),
            const SizedBox(width: 6),
            Expanded(
              child: Text(
                l10n.sponsorCodeInvalid,
                style: const TextStyle(
                    fontSize: 12,
                    color: Color(0xFFB91C1C),
                    fontWeight: FontWeight.w600),
              ),
            ),
          ],
        ),
      );
    }
    return null;
  }

  @override
  void dispose() {
    _sponsorLookupTimer?.cancel();
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    _referralCodeController.dispose();
    super.dispose();
  }

  Future<void> _register() async {
    if (!_consentAccepted) return;
    if (!_formKey.currentState!.validate()) return;
    final l10n = AppLocalizations.of(context);

    // People often forget to change the role card and register as the
    // default customer (even associates). Confirm the choice first.
    final roleLabel = switch (_selectedRole) {
      AppConstants.roleAssociate => l10n.roleAssociate,
      'agent' => 'Agent',
      _ => l10n.roleCustomer,
    };
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.confirmRoleTitle),
        content: Text(l10n.confirmRoleBody(roleLabel)),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text(l10n.cancel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(l10n.ok),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _isLoading = true);
    try {
      final authService = ref.read(authServiceProvider);
      final credential = await authService.registerWithEmailPassword(
        email: _emailController.text.trim(),
        password: _passwordController.text,
        name: _nameController.text.trim(),
        phone: _phoneController.text.trim(),
        role: _selectedRole,
        parentReferralCode: _referralCodeController.text.trim().isEmpty
            ? null
            : _referralCodeController.text.trim(),
      );
      if (credential != null && mounted) {
        AuthBridge.instance.currentUser.value = credential as User;
        final usedReferral = _referralCodeController.text.trim();
        AppWidgets.showSuccessSnackBar(
          context,
          l10n.registrationSuccessWelcome,
        );
        if (usedReferral.isNotEmpty && mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                l10n.joinedViaReferral(usedReferral),
              ),
              backgroundColor: AppTheme.infoColor,
              duration: const Duration(seconds: 4),
            ),
          );
        }
        if (mounted) {
          context.go(
            '/welcome',
            extra: {
              'userName': _nameController.text.trim(),
              'role': _selectedRole,
              'registeredOnMobile': true,
            },
          );
        }
      } else if (credential == null && mounted) {
        AppWidgets.showSuccessSnackBar(
          context,
          l10n.registrationPendingApproval,
        );
        context.go('/login');
      }
    } on Exception catch (e) {
      AppLogger.error('Registration error', e);
      if (mounted) AppWidgets.showErrorSnackBar(context, e.toString());
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: MeshGradientBackground(
        child: SafeArea(
          child: SingleChildScrollView(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: AnimatedOpacity(
                opacity: 1.0,
                duration: const Duration(milliseconds: 800),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const SizedBox(height: 10),
                    _buildHeader(),
                    const SizedBox(height: 24),
                    _buildRoleSelection(),
                    const SizedBox(height: 24),
                    _buildForm(),
                    const SizedBox(height: 16),
                    _buildRegisterLink(),
                    const SizedBox(height: 16),
                    _buildTerms(),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader() {
    return Column(
      children: [
        GestureDetector(
          onTap: () => context.pop(),
          child: Align(
            alignment: Alignment.centerLeft,
            child: Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFE8DFD0), width: 1.2),
                boxShadow: [
                  BoxShadow(
                    color: const Color(0xFF0B194C).withValues(alpha: 0.05),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: const Icon(
                Icons.arrow_back,
                color: AppTheme.primaryColor,
                size: 20,
              ),
            ),
          ),
        ),
        const SizedBox(height: 16),
        TweenAnimationBuilder(
          tween: Tween<double>(begin: 0, end: 1),
          duration: const Duration(milliseconds: 1000),
          curve: Curves.elasticOut,
          builder: (context, value, child) {
            return Transform.scale(scale: value, child: child);
          },
          child: Container(
            width: 80,
            height: 80,
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(22),
              border: Border.all(
                color: AppTheme.accentColor.withValues(alpha: 0.6),
                width: 2,
              ),
              boxShadow: [
                BoxShadow(
                  color: AppTheme.primaryColor.withValues(alpha: 0.25),
                  blurRadius: 20,
                  offset: const Offset(0, 8),
                ),
              ],
            ),
            child: const Icon(
              Icons.person_add_rounded,
              size: 38,
              color: Colors.white,
            ),
          ),
        ),
        const SizedBox(height: 16),
        Text(
          AppLocalizations.of(context).createAccount,
          style: Theme.of(context).textTheme.headlineMedium?.copyWith(
            color: AppTheme.primaryColor,
            fontWeight: FontWeight.w900,
            letterSpacing: 0.5,
          ),
        ),
        const SizedBox(height: 6),
        Text(
          AppLocalizations.of(context).registerSubtitle,
          style: const TextStyle(
            color: Color(0xFF64748B),
            fontSize: 14,
            fontWeight: FontWeight.w500,
          ),
        ),
      ],
    );
  }

  Widget _buildRoleSelection() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.goldBorder, width: 1.2),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0B194C).withValues(alpha: 0.05),
            blurRadius: 12,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            AppLocalizations.of(context).joinAsLabel,
            style: const TextStyle(
              color: AppTheme.primaryColor,
              fontWeight: FontWeight.w700,
              fontSize: 14,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _buildRoleCard(
                  AppLocalizations.of(context).roleCustomer,
                  AppLocalizations.of(context).roleCustomerSubtitle,
                  Icons.home_outlined,
                  AppConstants.roleCustomer,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _buildRoleCard(
                  AppLocalizations.of(context).roleAssociate,
                  AppLocalizations.of(context).roleAssociateSubtitle,
                  Icons.people_outline,
                  AppConstants.roleAssociate,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildRoleCard(
    String title,
    String subtitle,
    IconData icon,
    String value,
  ) {
    final isSelected = _selectedRole == value;
    return GestureDetector(
      onTap: () => setState(() => _selectedRole = value),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          gradient: isSelected
              ? const LinearGradient(
                  colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
                )
              : null,
          color: isSelected ? null : const Color(0xFFFAF7F0),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: isSelected
                ? AppTheme.accentColor
                : const Color(0xFFE8DFD0),
            width: isSelected ? 1.8 : 1.2,
          ),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: AppTheme.primaryColor.withValues(alpha: 0.2),
                    blurRadius: 8,
                    offset: const Offset(0, 3),
                  ),
                ]
              : null,
        ),
        child: Column(
          children: [
            Icon(
              icon,
              color: isSelected ? AppTheme.accentColor : AppTheme.primaryColor,
              size: 26,
            ),
            const SizedBox(height: 6),
            Text(
              title,
              style: TextStyle(
                fontWeight: FontWeight.w800,
                color: isSelected ? Colors.white : AppTheme.primaryColor,
                fontSize: 14,
              ),
            ),
            Text(
              subtitle,
              style: TextStyle(
                fontSize: 11,
                color: isSelected ? Colors.white70 : const Color(0xFF64748B),
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildForm() {
    final l10n = AppLocalizations.of(context);
    return Form(
      key: _formKey,
      child: Container(
        padding: const EdgeInsets.all(24),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: AppTheme.goldBorder, width: 1.2),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFF0B194C).withValues(alpha: 0.08),
              blurRadius: 20,
              offset: const Offset(0, 6),
            ),
          ],
        ),
        child: Column(
          children: [
            _buildTextField(
              controller: _nameController,
              label: l10n.fieldFullName,
              hint: l10n.registerFullNameHint,
              icon: Icons.person_outline,
              validator: (v) {
                if (v == null || v.isEmpty) return l10n.pleaseEnterName;
                if (v.length < 3) return l10n.registerNameMin3;
                return null;
              },
            ),
            const SizedBox(height: 16),
            _buildTextField(
              controller: _emailController,
              label: l10n.fieldEmail,
              hint: l10n.registerEmailHint,
              icon: Icons.email_outlined,
              keyboardType: TextInputType.emailAddress,
              validator: (v) {
                if (v == null || v.isEmpty) return l10n.pleaseEnterEmail;
                if (!v.contains('@') || !v.contains('.')) {
                  return l10n.pleaseEnterValidEmail;
                }
                return null;
              },
            ),
            const SizedBox(height: 16),
            _buildTextField(
              controller: _phoneController,
              label: l10n.phoneNumberLabel,
              hint: l10n.registerPhoneHint,
              icon: Icons.phone_outlined,
              keyboardType: TextInputType.phone,
              maxLength: 10,
              prefixText: '+91 ',
              validator: (v) {
                if (v == null || v.isEmpty) {
                  return l10n.loginPhoneRequired;
                }
                if (v.length != 10) {
                  return l10n.registerPhoneInvalid10;
                }
                return null;
              },
            ),
            const SizedBox(height: 16),
            _buildTextField(
              controller: _passwordController,
              label: l10n.passwordLabel,
              hint: l10n.registerPasswordHint,
              icon: Icons.lock_outline,
              obscureText: _obscurePassword,
              suffixIcon: IconButton(
                onPressed: () =>
                    setState(() => _obscurePassword = !_obscurePassword),
                icon: Icon(
                  _obscurePassword
                      ? Icons.visibility_off_outlined
                      : Icons.visibility_outlined,
                  color: const Color(0xFF64748B),
                ),
              ),
              validator: (v) {
                if (v == null || v.isEmpty) return l10n.registerPasswordRequired;
                if (v.length < AppConstants.minPasswordLength) {
                  return l10n.passwordMinChars(AppConstants.minPasswordLength);
                }
                return null;
              },
            ),
            const SizedBox(height: 16),
            _buildTextField(
              controller: _confirmPasswordController,
              label: l10n.confirmPasswordLabel,
              hint: l10n.registerConfirmPasswordHint,
              icon: Icons.lock_outline,
              obscureText: _obscureConfirmPassword,
              suffixIcon: IconButton(
                onPressed: () => setState(
                  () => _obscureConfirmPassword = !_obscureConfirmPassword,
                ),
                icon: Icon(
                  _obscureConfirmPassword
                      ? Icons.visibility_off_outlined
                      : Icons.visibility_outlined,
                  color: const Color(0xFF64748B),
                ),
              ),
              validator: (v) {
                if (v == null || v.isEmpty) {
                  return l10n.registerConfirmPasswordRequired;
                }
                if (v != _passwordController.text) {
                  return l10n.passwordsDoNotMatch;
                }
                return null;
              },
            ),
            const SizedBox(height: 16),
            _buildTextField(
              controller: _referralCodeController,
              label: _selectedRole == AppConstants.roleAssociate
                  ? l10n.sponsorReferralCodeLabel
                  : l10n.referralCodeOptionalLabel,
              hint: _selectedRole == AppConstants.roleAssociate
                  ? l10n.sponsorCodeHintAssociate
                  : l10n.referralCodeHint,
              icon: Icons.card_giftcard_outlined,
              textCapitalization: TextCapitalization.characters,
              validator: (v) {
                if (_selectedRole == AppConstants.roleAssociate &&
                    (v == null || v.trim().isEmpty)) {
                  return l10n.sponsorCodeRequired;
                }
                return null;
              },
              onChanged: _onSponsorCodeChanged,
            ),
            if (_sponsorLookupLine() != null) _sponsorLookupLine()!,
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFFAF7F0),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: const Color(0xFFE8DFD0),
                ),
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.info_outline,
                    color: AppTheme.accentColor,
                    size: 18,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      _selectedRole == AppConstants.roleAssociate
                          ? l10n.associateSponsorInfo
                          : l10n.customerReferralInfo,
                      style: const TextStyle(
                        fontSize: 11,
                        color: Color(0xFF64748B),
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              height: 52,
              child: DecoratedBox(
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(14),
                  gradient: const LinearGradient(
                    colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: AppTheme.primaryColor.withValues(alpha: 0.3),
                      blurRadius: 12,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: ElevatedButton(
                  onPressed: (_isLoading || !_consentAccepted) ? null : _register,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.transparent,
                    shadowColor: Colors.transparent,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                  child: _isLoading
                      ? Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                valueColor: AlwaysStoppedAnimation<Color>(
                                  Colors.white,
                                ),
                              ),
                            ),
                            const SizedBox(width: 12),
                            Text(
                              l10n.creatingAccount,
                              style: const TextStyle(color: Colors.white),
                            ),
                          ],
                        )
                      : Text(
                          l10n.createAccount,
                          style: Theme.of(context).textTheme.titleMedium
                              ?.copyWith(
                                color: Colors.white,
                                fontWeight: FontWeight.w700,
                              ),
                        ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTextField({
    required TextEditingController controller,
    required String label,
    required String hint,
    required IconData icon,
    Widget? suffixIcon,
    bool obscureText = false,
    int maxLength = 100,
    String? prefixText,
    TextInputType? keyboardType,
    TextCapitalization textCapitalization = TextCapitalization.none,
    String? Function(String?)? validator,
    ValueChanged<String>? onChanged,
  }) {
    return TextFormField(
      controller: controller,
      onChanged: onChanged,
      obscureText: obscureText,
      keyboardType: keyboardType,
      textCapitalization: textCapitalization,
      maxLength: maxLength == 100 ? null : maxLength,
      style: const TextStyle(
        color: AppTheme.primaryColor,
        fontWeight: FontWeight.w600,
      ),
      decoration: InputDecoration(
        labelText: label,
        hintText: hint,
        hintStyle: const TextStyle(color: Color(0xFF94A3B8)),
        labelStyle: const TextStyle(
          color: Color(0xFF64748B),
          fontWeight: FontWeight.w500,
        ),
        prefixIcon: Icon(icon, color: AppTheme.primaryColor, size: 20),
        prefixText: prefixText,
        prefixStyle: const TextStyle(
          color: AppTheme.primaryColor,
          fontWeight: FontWeight.w600,
        ),
        suffixIcon: suffixIcon,
        counterText: '',
        filled: true,
        fillColor: const Color(0xFFFAF7F0),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: BorderSide.none,
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFFE8DFD0)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: AppTheme.accentColor, width: 1.8),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Colors.redAccent),
        ),
      ),
      validator: validator,
    );
  }

  Widget _buildRegisterLink() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Text(
          AppLocalizations.of(context).alreadyHaveAccount,
          style: const TextStyle(
            color: Color(0xFF475569),
            fontSize: 14,
            fontWeight: FontWeight.w500,
          ),
        ),
        TextButton(
          onPressed: () => context.pop(),
          style: TextButton.styleFrom(
            padding: EdgeInsets.zero,
            minimumSize: Size.zero,
            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
          ),
          child: Text(
            AppLocalizations.of(context).signIn,
            style: const TextStyle(
              color: AppTheme.accentColor,
              fontWeight: FontWeight.w800,
              fontSize: 14,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildTerms() {
    return CheckboxListTile(
      value: _consentAccepted,
      onChanged: (val) => setState(() => _consentAccepted = val ?? false),
      controlAffinity: ListTileControlAffinity.leading,
      activeColor: AppTheme.primaryColor,
      contentPadding: EdgeInsets.zero,
      dense: true,
      title: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            AppLocalizations.of(context).termsConsentText,
            style: const TextStyle(
              color: Color(0xFF64748B),
              fontSize: 11,
            ),
          ),
          const SizedBox(height: 4),
          Wrap(
            spacing: 12,
            children: [
              _legalLink(
                  AppLocalizations.of(context).termsOfService, '/terms'),
              _legalLink(
                  AppLocalizations.of(context).privacyPolicy, '/privacy'),
            ],
          ),
        ],
      ),
    );
  }

  Widget _legalLink(String label, String route) {
    return InkWell(
      onTap: () => context.push(route),
      child: Text(
        label,
        style: const TextStyle(
          color: AppTheme.primaryColor,
          fontSize: 11,
          fontWeight: FontWeight.w600,
          decoration: TextDecoration.underline,
        ),
      ),
    );
  }
}
