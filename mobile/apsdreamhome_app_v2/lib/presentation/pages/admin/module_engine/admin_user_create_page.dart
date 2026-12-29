import 'package:flutter/material.dart';
import '../../../../core/localization/app_localizations.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../../../../data/models/admin_module_models.dart';
import '../../../../data/services/admin_module_service.dart';
import 'admin_module_widgets.dart';

/// Admin "Create User" screen, reached from the users module through the
/// schema's optional `create_route` (`/admin/users/create`).
///
/// Loads the role options from the server, validates the same rules as the
/// API contract (name/email/phone/password required, 10-digit phone, 6-char
/// minimum password) and pops `true` after a successful create so the list
/// behind it reloads.
class AdminUserCreatePage extends StatefulWidget {
  /// Test hook: inject a fake client. Production uses the singleton.
  final AdminModuleService? service;

  const AdminUserCreatePage({super.key, this.service});

  @override
  State<AdminUserCreatePage> createState() => _AdminUserCreatePageState();
}

class _AdminUserCreatePageState extends State<AdminUserCreatePage> {
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _passwordController = TextEditingController();
  final _cityController = TextEditingController();

  AdminModuleService get _service =>
      widget.service ?? AdminModuleService.instance;

  List<AdminUserRole> _roles = const [];
  Object? _rolesError;
  bool _loadingRoles = true;

  String? _role;
  bool _obscurePassword = true;
  bool _submitting = false;
  String? _serverError;
  Map<String, String> _fieldErrors = const {};

  @override
  void initState() {
    super.initState();
    _loadRoles();
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _passwordController.dispose();
    _cityController.dispose();
    super.dispose();
  }

  Future<void> _loadRoles() async {
    setState(() {
      _loadingRoles = true;
      _rolesError = null;
    });
    try {
      final roles = await _service.fetchUserRoles();
      if (!mounted) return;
      setState(() {
        _roles = roles;
        // A retry can change the list: keep the choice only if still valid.
        if (!roles.any((role) => role.value == _role)) _role = null;
        _loadingRoles = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _rolesError = e;
        _loadingRoles = false;
      });
    }
  }

  void _clearFieldError(String name) {
    if (!_fieldErrors.containsKey(name)) return;
    setState(() {
      _fieldErrors = Map.of(_fieldErrors)..remove(name);
    });
  }

  String? _serverFieldError(String name) => _fieldErrors[name];

  String? _validateName(String? raw) {
    if ((raw ?? '').trim().isEmpty) return 'Name is required';
    return _serverFieldError('name');
  }

  String? _validateEmail(String? raw) {
    final value = (raw ?? '').trim();
    if (value.isEmpty) return 'Email is required';
    if (!RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(value)) {
      return 'Enter a valid email';
    }
    return _serverFieldError('email');
  }

  String? _validatePhone(String? raw) {
    final value = (raw ?? '').trim();
    if (value.isEmpty) return 'Phone is required';
    if (!RegExp(r'^\d{10}$').hasMatch(value)) {
      return 'Phone must be 10 digits';
    }
    return _serverFieldError('phone');
  }

  String? _validatePassword(String? raw) {
    final value = raw ?? '';
    if (value.isEmpty) return 'Password is required';
    if (value.length < 6) return 'Password must be at least 6 characters';
    return _serverFieldError('password');
  }

  /// Honest hint only - the server remains the authority on password policy.
  String get _passwordStrength {
    final value = _passwordController.text;
    if (value.isEmpty) return '';
    if (value.length < 6) return 'Too short (min 6)';
    var score = 0;
    if (value.length >= 8) score++;
    if (RegExp(r'[A-Z]').hasMatch(value)) score++;
    if (RegExp(r'[0-9]').hasMatch(value)) score++;
    if (RegExp(r'[^A-Za-z0-9]').hasMatch(value)) score++;
    if (score <= 1) return 'Weak';
    if (score <= 3) return 'Medium';
    return 'Strong';
  }

  Future<void> _submit() async {
    if (_submitting || _loadingRoles) return;
    FocusScope.of(context).unfocus();
    setState(() {
      _serverError = null;
      _fieldErrors = const {};
    });
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final payload = <String, dynamic>{
      'role': _role,
      'name': _nameController.text.trim(),
      'email': _emailController.text.trim(),
      'phone': _phoneController.text.trim(),
      'password': _passwordController.text,
    };
    final city = _cityController.text.trim();
    if (city.isNotEmpty) payload['city'] = city;

    setState(() => _submitting = true);
    try {
      final res = await _service.createAdminUser(payload);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ?? 'User created'),
          backgroundColor: const Color(0xFF15803D),
        ),
      );
      Navigator.of(context).pop(true);
    } on AdminModuleFormException catch (e) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _serverError = e.message;
        _fieldErrors = e.fieldErrors;
      });
      // Surface mapped field errors right away instead of on the next tap.
      _formKey.currentState?.validate();
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _serverError = 'User create nahi hua: $e';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AdminModuleHeader(
          title: AppLocalizations.of(context).createUserTitle,
          subtitle: AppLocalizations.of(context).adminPanelUserSubtitle,
          onBack: () => context.pop(),
        ),
        Expanded(child: _body()),
      ],
    );
  }

  Widget _body() {
    if (_loadingRoles) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_rolesError != null) {
      return AdminModuleErrorState(error: _rolesError!, onRetry: _loadRoles);
    }
    if (_roles.isEmpty) {
      return AdminModuleEmptyState(
        title: AppLocalizations.of(context).noCreatableRoleTitle,
        message: AppLocalizations.of(context).noCreatableRoleMessage,
        icon: Icons.badge_outlined,
      );
    }
    return Form(
      key: _formKey,
      autovalidateMode: AutovalidateMode.onUserInteraction,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
        children: [
          if (_serverError != null) ...[
            _serverErrorBanner(_serverError!),
            const SizedBox(height: 12),
          ],
          DropdownButtonFormField<String>(
            key: const ValueKey('field-role'),
            initialValue: _role,
            isExpanded: true,
            decoration: InputDecoration(
              labelText: AppLocalizations.of(context).roleRequiredLabel,
              border: const OutlineInputBorder(),
              isDense: true,
            ),
            items: [
              for (final role in _roles)
                DropdownMenuItem(
                  value: role.value,
                  child: Text(role.label, overflow: TextOverflow.ellipsis),
                ),
            ],
            onChanged: (value) {
              setState(() => _role = value);
              _clearFieldError('role');
            },
            validator: (value) {
              if (value == null || value.isEmpty) return 'Role is required';
              return _serverFieldError('role');
            },
          ),
          const SizedBox(height: 12),
          TextFormField(
            key: const ValueKey('field-name'),
            controller: _nameController,
            textCapitalization: TextCapitalization.words,
            decoration: InputDecoration(
              labelText: AppLocalizations.of(context).fullNameRequiredLabel,
              border: const OutlineInputBorder(),
              isDense: true,
            ),
            validator: _validateName,
            onChanged: (_) => _clearFieldError('name'),
          ),
          const SizedBox(height: 12),
          TextFormField(
            key: const ValueKey('field-email'),
            controller: _emailController,
            keyboardType: TextInputType.emailAddress,
            decoration: InputDecoration(
              labelText: AppLocalizations.of(context).emailRequiredLabel,
              border: const OutlineInputBorder(),
              isDense: true,
            ),
            validator: _validateEmail,
            onChanged: (_) => _clearFieldError('email'),
          ),
          const SizedBox(height: 12),
          TextFormField(
            key: const ValueKey('field-phone'),
            controller: _phoneController,
            keyboardType: TextInputType.phone,
            inputFormatters: [
              FilteringTextInputFormatter.digitsOnly,
              LengthLimitingTextInputFormatter(10),
            ],
            decoration: InputDecoration(
              labelText: AppLocalizations.of(context).phoneRequiredLabel,
              hintText: AppLocalizations.of(context).tenDigitMobileNumberHint,
              border: const OutlineInputBorder(),
              isDense: true,
            ),
            validator: _validatePhone,
            onChanged: (_) => _clearFieldError('phone'),
          ),
          const SizedBox(height: 12),
          TextFormField(
            key: const ValueKey('field-password'),
            controller: _passwordController,
            obscureText: _obscurePassword,
            decoration: InputDecoration(
              labelText: AppLocalizations.of(context).passwordRequiredLabel,
              helperText: _passwordStrength.isEmpty
                  ? 'Minimum 6 characters'
                  : 'Minimum 6 characters · Strength: $_passwordStrength',
              border: const OutlineInputBorder(),
              isDense: true,
              suffixIcon: IconButton(
                tooltip: _obscurePassword ? 'Show password' : 'Hide password',
                icon: Icon(
                  _obscurePassword
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                  size: 20,
                ),
                onPressed: () =>
                    setState(() => _obscurePassword = !_obscurePassword),
              ),
            ),
            validator: _validatePassword,
            onChanged: (_) {
              _clearFieldError('password');
              // Rebuild so the strength hint follows the typed value.
              setState(() {});
            },
          ),
          const SizedBox(height: 12),
          TextFormField(
            key: const ValueKey('field-city'),
            controller: _cityController,
            textCapitalization: TextCapitalization.words,
            decoration: InputDecoration(
              labelText: AppLocalizations.of(context).cityLabel,
              border: const OutlineInputBorder(),
              isDense: true,
            ),
            validator: (_) => _serverFieldError('city'),
            onChanged: (_) => _clearFieldError('city'),
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              key: const ValueKey('submit-user'),
              onPressed: _submitting ? null : _submit,
              child: _submitting
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : Text(AppLocalizations.of(context).createUser),
            ),
          ),
        ],
      ),
    );
  }

  Widget _serverErrorBanner(String message) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: const Color(0xFFFEE2E2),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFFCA5A5)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.error_outline, size: 16, color: Color(0xFF991B1B)),
          const SizedBox(width: 6),
          Expanded(
            child: Text(
              message,
              style: const TextStyle(fontSize: 12, color: Color(0xFF991B1B)),
            ),
          ),
        ],
      ),
    );
  }
}
