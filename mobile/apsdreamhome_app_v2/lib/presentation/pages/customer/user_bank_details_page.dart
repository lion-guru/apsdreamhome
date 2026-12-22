import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/logger.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class UserBankDetailsPage extends ConsumerStatefulWidget {
  const UserBankDetailsPage({super.key});

  @override
  ConsumerState<UserBankDetailsPage> createState() => _UserBankDetailsPageState();
}

class _UserBankDetailsPageState extends ConsumerState<UserBankDetailsPage> {
  Map<String, dynamic>? _bankDetails;
  bool _isLoading = true;
  bool _isEditing = false;
  final _formKey = GlobalKey<FormState>();
  final _accountHolderController = TextEditingController();
  final _accountNumberController = TextEditingController();
  final _ifscController = TextEditingController();
  final _bankNameController = TextEditingController();
  final _branchController = TextEditingController();
  final _upiIdController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _fetchBankDetails();
  }

  Future<void> _fetchBankDetails() async {
    setState(() => _isLoading = true);
    try {
      final api = ApiService();
      final response = await api.get('/api/v2/mobile/user/bank-details');
      final resData = response;
      if (resData['success'] == true && resData['data'] != null) {
        setState(() {
          _bankDetails = resData['data'] as Map<String, dynamic>;
          _populateFields();
          _isLoading = false;
        });
      } else {
        setState(() => _isLoading = false);
      }
    } catch (e) {
      AppLogger.error('Error fetching bank details', e);
      setState(() => _isLoading = false);
    }
  }

  void _populateFields() {
    if (_bankDetails != null) {
      _accountHolderController.text = _bankDetails!['account_holder_name']?.toString() ?? '';
      _accountNumberController.text = _bankDetails!['account_number']?.toString() ?? '';
      _ifscController.text = _bankDetails!['ifsc_code']?.toString() ?? '';
      _bankNameController.text = _bankDetails!['bank_name']?.toString() ?? '';
      _branchController.text = _bankDetails!['branch']?.toString() ?? '';
      _upiIdController.text = _bankDetails!['upi_id']?.toString() ?? '';
    }
  }

  Future<void> _saveBankDetails() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);
    try {
      final api = ApiService();
      final response = await api.post('/api/v2/mobile/user/bank-details', data: {
        'account_holder_name': _accountHolderController.text.trim(),
        'account_number': _accountNumberController.text.trim(),
        'ifsc_code': _ifscController.text.trim().toUpperCase(),
        'bank_name': _bankNameController.text.trim(),
        'branch': _branchController.text.trim(),
        'upi_id': _upiIdController.text.trim(),
      });
      final resData = response;
      if (mounted) {
        if (resData['success'] == true) {
          setState(() {
            _isLoading = false;
            _isEditing = false;
          });
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text((resData['message'] ?? AppLocalizations.of(context).bankDetailsSaved).toString()),
              backgroundColor: AppTheme.successColor,
            ),
          );
          _fetchBankDetails();
        } else {
          setState(() => _isLoading = false);
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text((resData['error'] ?? resData['message'] ?? AppLocalizations.of(context).bankDetailsRejected).toString()),
              backgroundColor: Colors.red,
            ),
          );
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isLoading = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).failedToSave('$e')), backgroundColor: Colors.red),
        );
      }
    }
  }

  @override
  void dispose() {
    _accountHolderController.dispose();
    _accountNumberController.dispose();
    _ifscController.dispose();
    _bankNameController.dispose();
    _branchController.dispose();
    _upiIdController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: MeshGradientBackground(
        colors: const [Color(0xFF0B194C), Color(0xFF1B2A6B), Color(0xFF2A1A5E), Color(0xFF0B194C)],
        child: SafeArea(
          child: _isLoading && _bankDetails == null
              ? const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor))
              : SingleChildScrollView(
                  padding: const EdgeInsets.fromLTRB(20, 20, 20, 40),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildHeader(),
                      const SizedBox(height: 24),
                      _buildBankDetailsCard(),
                      const SizedBox(height: 24),
                      if (!_isEditing) _buildActionButtons(),
                    ],
                  ),
                ),
        ),
      ),
    );
  }

  Widget _buildHeader() {
    final l10n = AppLocalizations.of(context);
    return Row(
      children: [
        GestureDetector(
          onTap: () => Navigator.pop(context),
          child: Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(Icons.arrow_back, color: Colors.white, size: 22),
          ),
        ),
        const SizedBox(width: 16),
        Expanded(
          child: ShaderMask(
            shaderCallback: (bounds) => const LinearGradient(
              colors: [Colors.white, Color(0xFF5EEAD4)],
            ).createShader(bounds),
            child: Text(
              l10n.bankDetails,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildBankDetailsCard() {
    final l10n = AppLocalizations.of(context);
    return GlassCard(
      padding: const EdgeInsets.all(20),
      opacity: 0.1,
      blur: 10,
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                ShaderMask(
                  shaderCallback: (bounds) => const LinearGradient(
                    colors: [Colors.white, Color(0xFF5EEAD4)],
                  ).createShader(bounds),
                  child: Text(
                    l10n.bankAccountInformation,
                    style: Theme.of(context).textTheme.titleLarge?.copyWith(
                      color: Colors.white,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                if (!_isEditing)
                  TextButton.icon(
                    onPressed: () => setState(() => _isEditing = true),
                    icon: const Icon(Icons.edit_rounded, size: 18),
                    label: Text(l10n.editAction),
                    style: TextButton.styleFrom(foregroundColor: AppTheme.accentColor),
                  ),
              ],
            ),
            const SizedBox(height: 20),
            _buildField(
              controller: _accountHolderController,
              label: l10n.accountHolderNameRequired,
              icon: Icons.person_outline_rounded,
              validator: (v) => v?.trim().isEmpty == true ? l10n.requiredField : null,
              enabled: _isEditing,
            ),
            const SizedBox(height: 16),
            _buildField(
              controller: _accountNumberController,
              label: l10n.accountNumberRequired,
              icon: Icons.account_balance_rounded,
              keyboardType: TextInputType.number,
              validator: (v) => v?.trim().isEmpty == true ? l10n.requiredField : null,
              enabled: _isEditing,
            ),
            const SizedBox(height: 16),
            _buildField(
              controller: _ifscController,
              label: l10n.ifscCodeRequired,
              icon: Icons.confirmation_number_rounded,
              validator: (v) {
                if (v?.trim().isEmpty == true) return l10n.requiredField;
                if (v!.trim().length != 11) return l10n.ifscMustBe11;
                return null;
              },
              enabled: _isEditing,
            ),
            const SizedBox(height: 16),
            _buildField(
              controller: _bankNameController,
              label: l10n.bankNameRequired,
              icon: Icons.business_rounded,
              validator: (v) => v?.trim().isEmpty == true ? l10n.requiredField : null,
              enabled: _isEditing,
            ),
            const SizedBox(height: 16),
            _buildField(
              controller: _branchController,
              label: l10n.fieldBranch,
              icon: Icons.location_on_outlined,
              enabled: _isEditing,
            ),
            const SizedBox(height: 16),
            _buildField(
              controller: _upiIdController,
              label: l10n.upiId,
              icon: Icons.qr_code_rounded,
              enabled: _isEditing,
            ),
            if (_isEditing)
              Column(
                children: [
                  const SizedBox(height: 24),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () => setState(() => _isEditing = false),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: Colors.white,
                            side: BorderSide(color: Colors.white.withValues(alpha: 0.3)),
                            padding: const EdgeInsets.symmetric(vertical: 16),
                          ),
                          child: Text(l10n.cancel),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: ElevatedButton(
                          onPressed: _isLoading ? null : _saveBankDetails,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppTheme.accentColor,
                            foregroundColor: AppTheme.primaryColor,
                            padding: const EdgeInsets.symmetric(vertical: 16),
                          ),
                          child: _isLoading
                              ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: AppTheme.primaryColor))
                              : Text(l10n.saveChanges),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildField({
    required TextEditingController controller,
    required String label,
    required IconData icon,
    TextInputType? keyboardType,
    String? Function(String?)? validator,
    bool enabled = true,
  }) {
    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      validator: validator,
      enabled: enabled,
      style: const TextStyle(color: AppTheme.textPrimaryLight),
      decoration: InputDecoration(
        labelText: label,
        labelStyle: TextStyle(color: Colors.white.withValues(alpha: 0.6)),
        prefixIcon: Icon(icon, color: Colors.white.withValues(alpha: 0.5), size: 20),
        filled: true,
        fillColor: enabled ? Colors.black.withValues(alpha: 0.05) : Colors.black.withValues(alpha: 0.03),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.1))),
        enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.1))),
        focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppTheme.accentColor, width: 1.5)),
        disabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.05))),
        errorBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Colors.red)),
      ),
    );
  }

  Widget _buildActionButtons() {
    final l10n = AppLocalizations.of(context);
    return Column(
      children: [
        SizedBox(
          width: double.infinity,
          height: 52,
          child: ElevatedButton.icon(
            onPressed: () => setState(() => _isEditing = true),
            icon: const Icon(Icons.edit_rounded, size: 20),
            label: Text(l10n.editBankDetails, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 16)),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.accentColor,
              foregroundColor: AppTheme.primaryColor,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),
        ),
        const SizedBox(height: 12),
        GlassCard(
          padding: const EdgeInsets.all(16),
          opacity: 0.08,
          blur: 6,
          child: Row(
            children: [
              const Icon(Icons.security_rounded, color: AppTheme.accentColor, size: 24),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      l10n.secureEncrypted,
                      style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 13),
                    ),
                    Text(
                      l10n.bankDetailsPrivacy,
                      style: TextStyle(color: Colors.white.withValues(alpha: 0.6), fontSize: 11),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}