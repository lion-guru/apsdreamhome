import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/parse_helpers.dart';
import '../../widgets/glass_card.dart';

class NACHMandatePage extends StatefulWidget {
  const NACHMandatePage({super.key});

  @override
  State<NACHMandatePage> createState() => _NACHMandatePageState();
}

class _NACHMandatePageState extends State<NACHMandatePage> {
  final int _currentStep = 0;
  List<Map<String, dynamic>> _mandates = [];
  bool _mandatesLoading = true;
  String? _mandatesError;

  // In-app registration stores your mandate details; activation still
  // needs bank confirmation (2-3 working days), via our team.
  List<_NachStepData> _stepsFor(AppLocalizations l10n) => [
    _NachStepData(
      Icons.account_balance_rounded,
      l10n.nachStep1Title,
      l10n.nachStep1Desc,
    ),
    _NachStepData(
      Icons.edit_note_rounded,
      l10n.nachStep2Title,
      l10n.nachStep2Desc,
    ),
    _NachStepData(
      Icons.verified_rounded,
      l10n.nachStep3Title,
      l10n.nachStep3Desc,
    ),
    _NachStepData(
      Icons.check_circle_rounded,
      l10n.activeLabel,
      l10n.nachStep4Desc,
    ),
  ];

  static const _bankPartners = [
    _BankData(
      'SBI',
      'State Bank of India',
      Icons.account_balance,
      Color(0xFF1A237E),
    ),
    _BankData('HDFC', 'HDFC Bank', Icons.account_balance, Color(0xFFFF6F00)),
    _BankData('ICICI', 'ICICI Bank', Icons.account_balance, Color(0xFFE91E63)),
    _BankData('AXIS', 'Axis Bank', Icons.account_balance, Color(0xFF4CAF50)),
    _BankData(
      'PNB',
      'Punjab National Bank',
      Icons.account_balance,
      Color(0xFF0288D1),
    ),
    _BankData(
      'BOB',
      'Bank of Baroda',
      Icons.account_balance,
      Color(0xFF6A1B9A),
    ),
  ];

  @override
  void initState() {
    super.initState();
    _fetchMandates();
  }

  Future<void> _fetchMandates() async {
    setState(() {
      _mandatesLoading = true;
      _mandatesError = null;
    });
    try {
      final api = ApiService();
      final res = await api.get('/api/v2/mobile/user/nach');
      if (!mounted) return;
      if (res['success'] == true) {
        final data = (res['data'] as List?) ?? const [];
        setState(() {
          _mandates = data
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _mandatesLoading = false;
        });
      } else {
        setState(() {
          _mandatesError = res['error']?.toString() ??
              AppLocalizations.current.nachLoadError;
          _mandatesLoading = false;
        });
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _mandatesError = AppLocalizations.current.nachLoadErrorRetry;
        _mandatesLoading = false;
      });
    }
  }

  Future<void> _showRegisterDialog() async {
    final l10n = AppLocalizations.of(context);
    List<Map<String, dynamic>> bookings = [];
    String? loadError;
    try {
      final api = ApiService();
      final res = await api.get('/api/v2/mobile/user/nach/eligible-bookings');
      if (res['success'] == true) {
        bookings = ((res['data'] as List?) ?? const [])
            .map((e) => Map<String, dynamic>.from(e as Map))
            .toList();
      } else {
        loadError = res['error']?.toString() ?? l10n.nachBookingsLoadError;
      }
    } catch (_) {
      loadError = l10n.nachBookingsLoadError;
    }
    if (!mounted) return;
    if (bookings.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(loadError ?? l10n.nachNoEligibleBooking),
          action: SnackBarAction(
            label: l10n.nachCallAction,
            onPressed: () =>
                launchUrl(Uri.parse('tel:+91${AppConstants.supportPhone}')),
          ),
          duration: const Duration(seconds: 3),
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    final bankCtrl = TextEditingController();
    final acctCtrl = TextEditingController();
    final ifscCtrl = TextEditingController();
    final holderCtrl = TextEditingController();
    final amountCtrl = TextEditingController();
    int? selectedBookingId = parseInt(bookings.first['id']);
    bool submitting = false;

    final done = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(l10n.nachRegisterTitle),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l10n.nachBookingLabel,
                    style: const TextStyle(fontWeight: FontWeight.w600)),
                const SizedBox(height: 6),
                DropdownButtonFormField<int>(
                  initialValue: selectedBookingId,
                  items: bookings.map((b) {
                    final bookingLabel = b['booking_number'] ??
                        l10n.nachBookingFallback('${b['id']}');
                    final label =
                        '$bookingLabel · ${b['plot_number'] ?? ''} ${b['colony_name'] ?? ''}'
                            .trim();
                    return DropdownMenuItem<int>(
                      value: parseInt(b['id']),
                      child: Text(label,
                          maxLines: 1, overflow: TextOverflow.ellipsis),
                    );
                  }).toList(),
                  onChanged: (v) =>
                      setDialogState(() => selectedBookingId = v),
                ),
                TextField(
                  controller: bankCtrl,
                  decoration:
                      InputDecoration(labelText: l10n.nachBankNameRequired),
                ),
                TextField(
                  controller: acctCtrl,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                      labelText: l10n.nachAccountNumberRequired),
                ),
                TextField(
                  controller: ifscCtrl,
                  textCapitalization: TextCapitalization.characters,
                  decoration: InputDecoration(
                      labelText: l10n.nachIfscRequired,
                      hintText: 'HDFC0001234'),
                ),
                TextField(
                  controller: holderCtrl,
                  decoration:
                      InputDecoration(labelText: l10n.nachHolderRequired),
                ),
                TextField(
                  controller: amountCtrl,
                  keyboardType: TextInputType.number,
                  decoration:
                      InputDecoration(labelText: l10n.nachAmountRequired),
                ),
                const SizedBox(height: 10),
                Text(
                  l10n.nachActivationNote,
                  style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: submitting ? null : () => Navigator.pop(ctx, false),
              child: Text(l10n.cancel),
            ),
            ElevatedButton(
              onPressed: submitting
                  ? null
                  : () async {
                      final amount = double.tryParse(amountCtrl.text.trim()) ?? 0;
                      if (selectedBookingId == null ||
                          bankCtrl.text.trim().isEmpty ||
                          holderCtrl.text.trim().isEmpty ||
                          amount <= 0) {
                        ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(
                          content: Text(l10n.nachFieldsRequired),
                          backgroundColor: Colors.red,
                        ));
                        return;
                      }
                      setDialogState(() => submitting = true);
                      try {
                        final api = ApiService();
                        final res = await api.post(
                          '/api/v2/mobile/user/bookings/$selectedBookingId/nach/register',
                          data: {
                            'bank_name': bankCtrl.text.trim(),
                            'account_number': acctCtrl.text.trim(),
                            'ifsc_code': ifscCtrl.text.trim(),
                            'account_holder_name': holderCtrl.text.trim(),
                            'mandate_amount': amount,
                          },
                        );
                        if (!ctx.mounted) return;
                        if (res['success'] == true) {
                          Navigator.pop(ctx, true);
                        } else {
                          setDialogState(() => submitting = false);
                          ScaffoldMessenger.of(ctx).showSnackBar(
                            SnackBar(
                              content: Text(res['error']?.toString() ??
                                  l10n.nachRegisterFailed),
                              backgroundColor: Colors.red,
                            ),
                          );
                        }
                      } catch (e) {
                        if (!ctx.mounted) return;
                        setDialogState(() => submitting = false);
                        ScaffoldMessenger.of(ctx).showSnackBar(
                          SnackBar(
                            content: Text(l10n.nachRegisterError('$e')),
                            backgroundColor: Colors.red,
                          ),
                        );
                      }
                    },
              child: submitting
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2))
                  : Text(l10n.nachRegisterAction),
            ),
          ],
        ),
      ),
    );
    if (done == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(l10n.nachRegisteredSnack),
      ));
      _fetchMandates();
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final steps = _stepsFor(l10n);
    return Scaffold(
      body: MeshGradientBackground(
        child: SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildHeader(context),
                const SizedBox(height: 24),
                _buildSectionTitle(l10n.nachSetupProcess),
                const SizedBox(height: 16),
                ...List.generate(
                  steps.length,
                  (i) => Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: _buildStepCard(steps[i], i),
                  ),
                ),
                const SizedBox(height: 24),
                _buildSectionTitle(l10n.nachMajorBanks),
                const SizedBox(height: 12),
                _buildBankGrid(),
                const SizedBox(height: 24),
                _buildSectionTitle(l10n.nachYourMandates),
                const SizedBox(height: 12),
                _buildActiveMandates(),
                const SizedBox(height: 24),
                _buildCTASection(context),
                const SizedBox(height: 40),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Column(
      children: [
        Align(
          alignment: Alignment.centerLeft,
          child: IconButton(
            tooltip: l10n.back,
            onPressed: () => context.pop(),
            icon: Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(
                Icons.arrow_back,
                color: AppTheme.primaryColor,
                size: 22,
              ),
            ),
          ),
        ),
        const SizedBox(height: 20),
        Container(
          width: 80,
          height: 80,
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xFF00897B), Color(0xFF26A69A)],
            ),
            borderRadius: BorderRadius.circular(20),
            boxShadow: [
              BoxShadow(
                color: const Color(0xFF00897B).withValues(alpha: 0.3),
                blurRadius: 20,
                offset: const Offset(0, 8),
              ),
            ],
          ),
          child: const Icon(
            Icons.receipt_long_rounded,
            size: 40,
            color: Colors.white,
          ),
        ),
        const SizedBox(height: 16),
        ShaderMask(
          shaderCallback: (bounds) => const LinearGradient(
            colors: [AppTheme.primaryColor, Color(0xFF00897B)],
          ).createShader(bounds),
          child: Text(
            l10n.nachTitle,
            style: Theme.of(context).textTheme.headlineLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          l10n.nachSubtitle,
          style: Theme.of(
            context,
          ).textTheme.bodyMedium?.copyWith(color: AppTheme.textSecondaryLight),
          textAlign: TextAlign.center,
        ),
      ],
    );
  }

  Widget _buildSectionTitle(String title) {
    return Text(
      title,
      style: AppTheme.titleLarge.copyWith(
        color: AppTheme.primaryColor,
        fontWeight: FontWeight.w700,
      ),
    );
  }

  Widget _buildStepCard(_NachStepData step, int index) {
    final isActive = index <= _currentStep;
    final isCurrent = index == _currentStep;
    return GlassCard(
      padding: const EdgeInsets.all(14),
      opacity: 0.1,
      blur: 8,
      child: Row(
        children: [
          AnimatedContainer(
            duration: const Duration(milliseconds: 300),
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              gradient: isActive
                  ? const LinearGradient(
                      colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
                    )
                  : null,
              color: isActive ? null : Colors.black.withValues(alpha: 0.05),
              borderRadius: BorderRadius.circular(10),
              border: Border.all(
                color: isCurrent
                    ? AppTheme.accentColor
                    : Colors.black.withValues(alpha: 0.15),
                width: isCurrent ? 2 : 1,
              ),
            ),
            child: Icon(
              isActive ? Icons.check : step.icon,
              color: isActive ? Colors.white : const Color(0xFF9E9E9E),
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  step.title,
                  style: TextStyle(
                    color: isActive
                        ? AppTheme.primaryColor
                        : const Color(0xFF9E9E9E),
                    fontWeight: isCurrent ? FontWeight.w700 : FontWeight.w500,
                    fontSize: 14,
                  ),
                ),
                Text(
                  step.description,
                  style: const TextStyle(
                    color: AppTheme.textSecondaryLight,
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBankGrid() {
    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 3,
        childAspectRatio: 1.0,
        crossAxisSpacing: 10,
        mainAxisSpacing: 10,
      ),
      itemCount: _bankPartners.length,
      itemBuilder: (context, index) {
        final bank = _bankPartners[index];
        return GlassCard(
          padding: const EdgeInsets.all(10),
          opacity: 0.08,
          blur: 6,
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(bank.icon, color: bank.color, size: 28),
              const SizedBox(height: 6),
              Text(
                bank.shortName,
                style: const TextStyle(
                  color: AppTheme.primaryColor,
                  fontWeight: FontWeight.w700,
                  fontSize: 12,
                ),
              ),
              Text(
                bank.fullName,
                style: const TextStyle(
                  color: AppTheme.textSecondaryLight,
                  fontSize: 8,
                ),
                textAlign: TextAlign.center,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildActiveMandates() {
    final l10n = AppLocalizations.of(context);
    if (_mandatesLoading) {
      return const GlassCard(
        padding: EdgeInsets.all(24),
        opacity: 0.1,
        blur: 8,
        child: Center(
          child: CircularProgressIndicator(color: AppTheme.primaryColor),
        ),
      );
    }
    if (_mandatesError != null) {
      return GlassCard(
        padding: const EdgeInsets.all(16),
        opacity: 0.1,
        blur: 8,
        child: Column(
          children: [
            Text(_mandatesError!,
                style: const TextStyle(color: AppTheme.textSecondaryLight)),
            const SizedBox(height: 10),
            ElevatedButton(
              onPressed: _fetchMandates,
              child: Text(l10n.retry),
            ),
          ],
        ),
      );
    }
    return Column(
      children: [
        ..._mandates.map((m) => Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: _buildMandateCard(m),
            )),
        GlassCard(
          padding: const EdgeInsets.all(16),
          opacity: 0.1,
          blur: 8,
          child: Column(
            children: [
              Row(
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      color: AppTheme.warningColor.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: const Icon(
                      Icons.pending_rounded,
                      color: AppTheme.warningColor,
                      size: 22,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _mandates.isEmpty
                              ? l10n.nachNoMandatesYet
                              : l10n.nachRegisterAnother,
                          style: const TextStyle(
                            color: AppTheme.primaryColor,
                            fontWeight: FontWeight.w600,
                            fontSize: 15,
                          ),
                        ),
                        Text(
                          l10n.nachAutoEmiHint,
                          style: const TextStyle(
                              color: Color(0xFF9E9E9E), fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: DecoratedBox(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(12),
                    gradient: const LinearGradient(
                      colors: [Color(0xFF00897B), Color(0xFF26A69A)],
                    ),
                  ),
                  child: ElevatedButton(
                    onPressed: _showRegisterDialog,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.transparent,
                      shadowColor: Colors.transparent,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: Text(
                      l10n.nachSetUpAutoPay,
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildMandateCard(Map<String, dynamic> m) {
    final l10n = AppLocalizations.of(context);
    final status = (m['status']?.toString() ?? '').toLowerCase();
    final isActive = status == 'active';
    final amount = parseDouble(m['mandate_amount']);
    final plot =
        '${m['plot_number'] ?? ''} ${m['colony_name'] ?? ''}'.trim();
    final bookingNo = (m['booking_number'] ?? '').toString();
    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.12,
      blur: 8,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  (m['bank_name'] ?? l10n.fieldBank).toString(),
                  style: const TextStyle(
                    color: AppTheme.primaryColor,
                    fontWeight: FontWeight.w700,
                    fontSize: 15,
                  ),
                ),
              ),
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                decoration: BoxDecoration(
                  color: (isActive ? Colors.green : Colors.orange)
                      .withValues(alpha: 0.25),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  isActive
                      ? l10n.nachStatusActive
                      : status == 'cancelled'
                          ? l10n.nachStatusCancelled
                          : status == 'completed'
                              ? l10n.nachStatusCompleted
                              : l10n.nachStatusPendingBank,
                  style: TextStyle(
                    color: isActive
                        ? const Color(0xFF2E7D32)
                        : const Color(0xFFE65100),
                    fontSize: 10,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            '${m['bank_account_number_masked'] ?? ''} · ${m['ifsc_code'] ?? ''}',
            style: const TextStyle(color: AppTheme.textSecondaryLight, fontSize: 13),
          ),
          const SizedBox(height: 4),
          Text(
            '₹${amount.toStringAsFixed(0)}/month · ${m['frequency'] ?? l10n.nachMonthlyFallback}',
            style: const TextStyle(color: AppTheme.primaryColor, fontSize: 13),
          ),
          if (plot.isNotEmpty || bookingNo.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              [bookingNo, plot].where((e) => e.isNotEmpty).join(' · '),
              style: const TextStyle(color: AppTheme.textSecondaryLight, fontSize: 12),
            ),
          ],
          if (!isActive && status != 'cancelled' && status != 'completed') ...[
            const SizedBox(height: 6),
            Text(
              l10n.nachCardActivationNote,
              style: const TextStyle(color: AppTheme.textSecondaryLight, fontSize: 11.5),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildCTASection(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return GlassCard(
      padding: const EdgeInsets.all(20),
      opacity: 0.15,
      blur: 10,
      child: Row(
        children: [
          const Icon(
            Icons.security_rounded,
            color: AppTheme.accentColor,
            size: 32,
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  l10n.nachRegulatedTitle,
                  style: const TextStyle(
                    color: AppTheme.primaryColor,
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                ),
                Text(
                  l10n.nachRegulatedBody,
                  style: const TextStyle(
                    color: AppTheme.textSecondaryLight,
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _NachStepData {
  final IconData icon;
  final String title;
  final String description;
  const _NachStepData(this.icon, this.title, this.description);
}

class _BankData {
  final String shortName;
  final String fullName;
  final IconData icon;
  final Color color;
  const _BankData(this.shortName, this.fullName, this.icon, this.color);
}
