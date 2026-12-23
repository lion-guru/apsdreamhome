import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/constants/app_constants.dart';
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
  static const _steps = [
    _NachStepData(
      Icons.account_balance_rounded,
      'Select Bank',
      'Pick your bank below, or type it in the form.',
    ),
    _NachStepData(
      Icons.edit_note_rounded,
      'Fill Details',
      'Provide your account number, IFSC and monthly amount.',
    ),
    _NachStepData(
      Icons.verified_rounded,
      'Verify & Submit',
      'We verify your details; your bank may ask for e-sign / Aadhaar OTP.',
    ),
    _NachStepData(
      Icons.check_circle_rounded,
      'Active',
      'Your mandate becomes active after bank approval, usually within 2-3 working days.',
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
          _mandatesError = res['error']?.toString() ?? 'Could not load mandates';
          _mandatesLoading = false;
        });
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _mandatesError = 'Could not load mandates. Pull the page down / reopen to retry.';
        _mandatesLoading = false;
      });
    }
  }

  Future<void> _showRegisterDialog() async {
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
        loadError = res['error']?.toString() ?? 'Could not load your bookings';
      }
    } catch (_) {
      loadError = 'Could not load your bookings';
    }
    if (!mounted) return;
    if (bookings.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(loadError ??
              'No eligible booking found. NACH can be set up once you have a booking with us — call us to start.'),
          action: SnackBarAction(
            label: 'CALL',
            onPressed: () =>
                launchUrl(Uri.parse('tel:+91${AppConstants.supportPhone}')),
          ),
          duration: const Duration(seconds: 6),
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
          title: const Text('Register NACH Mandate'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Booking',
                    style: TextStyle(fontWeight: FontWeight.w600)),
                const SizedBox(height: 6),
                DropdownButtonFormField<int>(
                  initialValue: selectedBookingId,
                  items: bookings.map((b) {
                    final label =
                        '${b['booking_number'] ?? 'Booking #${b['id']}'} · ${b['plot_number'] ?? ''} ${b['colony_name'] ?? ''}'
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
                  decoration: const InputDecoration(labelText: 'Bank name *'),
                ),
                TextField(
                  controller: acctCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                      labelText: 'Account number * (9-18 digits)'),
                ),
                TextField(
                  controller: ifscCtrl,
                  textCapitalization: TextCapitalization.characters,
                  decoration: const InputDecoration(
                      labelText: 'IFSC code *', hintText: 'HDFC0001234'),
                ),
                TextField(
                  controller: holderCtrl,
                  decoration:
                      const InputDecoration(labelText: 'Account holder name *'),
                ),
                TextField(
                  controller: amountCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                      labelText: 'Monthly mandate amount (₹) *'),
                ),
                const SizedBox(height: 10),
                Text(
                  'Your mandate activates after bank confirmation (usually 2-3 working days). No debit happens before that.',
                  style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: submitting ? null : () => Navigator.pop(ctx, false),
              child: const Text('Cancel'),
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
                        ScaffoldMessenger.of(ctx).showSnackBar(const SnackBar(
                          content: Text('Booking, bank, holder and amount are required'),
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
                                  'Could not register mandate'),
                              backgroundColor: Colors.red,
                            ),
                          );
                        }
                      } catch (e) {
                        if (!ctx.mounted) return;
                        setDialogState(() => submitting = false);
                        ScaffoldMessenger.of(ctx).showSnackBar(
                          SnackBar(
                            content: Text('Could not register: $e'),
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
                  : const Text('Register'),
            ),
          ],
        ),
      ),
    );
    if (done == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text(
            'Mandate registered. It will be activated after your bank confirms (usually 2-3 working days).'),
      ));
      _fetchMandates();
    }
  }

  @override
  Widget build(BuildContext context) {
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
                _buildSectionTitle('Setup Process'),
                const SizedBox(height: 16),
                ...List.generate(
                  _steps.length,
                  (i) => Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: _buildStepCard(_steps[i], i),
                  ),
                ),
                const SizedBox(height: 24),
                _buildSectionTitle('Major Banks'),
                const SizedBox(height: 12),
                _buildBankGrid(),
                const SizedBox(height: 24),
                _buildSectionTitle('Your Mandates'),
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
    return Column(
      children: [
        Align(
          alignment: Alignment.centerLeft,
          child: IconButton(
            tooltip: 'Back',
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
            'NACH / e-Mandate',
            style: Theme.of(context).textTheme.headlineLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          'Set up automatic EMI payments directly from your bank account',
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
              child: const Text('Retry'),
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
                              ? 'No Mandates Yet'
                              : 'Register Another Mandate',
                          style: const TextStyle(
                            color: AppTheme.primaryColor,
                            fontWeight: FontWeight.w600,
                            fontSize: 15,
                          ),
                        ),
                        const Text(
                          'Automatic EMI collection from your bank account',
                          style:
                              TextStyle(color: Color(0xFF9E9E9E), fontSize: 12),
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
                    child: const Text(
                      'Set Up Auto-Pay',
                      style: TextStyle(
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
                  (m['bank_name'] ?? 'Bank').toString(),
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
                      ? 'ACTIVE'
                      : status == 'cancelled'
                          ? 'CANCELLED'
                          : status == 'completed'
                              ? 'COMPLETED'
                              : 'PENDING BANK CONFIRMATION',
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
            '₹${amount.toStringAsFixed(0)}/month · ${m['frequency'] ?? 'monthly'}',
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
            const Text(
              'Registered — activates after bank confirmation (usually 2-3 working days). No debit before that.',
              style: TextStyle(color: AppTheme.textSecondaryLight, fontSize: 11.5),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildCTASection(BuildContext context) {
    return const GlassCard(
      padding: EdgeInsets.all(20),
      opacity: 0.15,
      blur: 10,
      child: Row(
        children: [
          Icon(
            Icons.security_rounded,
            color: AppTheme.accentColor,
            size: 32,
          ),
          SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Regulated System',
                  style: TextStyle(
                    color: AppTheme.primaryColor,
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                ),
                Text(
                  'NACH is operated by NPCI under RBI oversight. Setup is completed with our team.',
                  style: TextStyle(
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
