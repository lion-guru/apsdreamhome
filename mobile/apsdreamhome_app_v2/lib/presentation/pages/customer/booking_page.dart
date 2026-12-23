import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../../data/services/colony_service.dart';
import '../../../data/models/plot_model.dart';
import '../../widgets/app_widgets.dart';

class BookingPage extends ConsumerStatefulWidget {
  final String plotId;
  final String? promoCode;

  const BookingPage({super.key, required this.plotId, this.promoCode});

  @override
  ConsumerState<BookingPage> createState() => _BookingPageState();
}

class _BookingPageState extends ConsumerState<BookingPage> {
  final formKey = GlobalKey<FormState>();
  final nameController = TextEditingController();
  final phoneController = TextEditingController();
  final emailController = TextEditingController();
  final addressController = TextEditingController();
  final promoCodeController = TextEditingController();

  String selectedPaymentPlan = 'token';
  bool agreeToTerms = false;
  bool isLoading = false;

  bool _applyingPromo = false;
  Map<String, dynamic>? _appliedPromo;
  String? _promoMessage;
  bool _promoValid = false;
  bool _autoApplyScheduled = false;

  @override
  void initState() {
    super.initState();
    final prefill = widget.promoCode?.trim() ?? '';
    if (prefill.isNotEmpty) {
      promoCodeController.text = prefill.toUpperCase();
    }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final user = ref.read(authProvider);
      if (user != null && mounted) {
        nameController.text = user.name;
        emailController.text = user.email;
        phoneController.text = user.phone ?? '';
      }
    });
  }

  double _promoDiscount() {
    if (_appliedPromo == null) return 0.0;
    final d = _appliedPromo!['discount_amount'];
    if (d is num) return d.toDouble();
    return double.tryParse('$d') ?? 0.0;
  }

  double _netPrice(PlotModel plot) =>
      (plot.totalPrice - _promoDiscount()).clamp(0.0, double.infinity).toDouble();

  double _paymentAmount(PlotModel plot) {
    final net = _netPrice(plot);
    return selectedPaymentPlan == 'full' ? net : net * 0.1;
  }

  Future<void> _applyPromo(PlotModel plot) async {
    final code = promoCodeController.text.trim().toUpperCase();
    if (code.isEmpty) {
      setState(() {
        _promoMessage = AppLocalizations.current.enterPromoCode;
        _promoValid = false;
        _appliedPromo = null;
      });
      return;
    }
    setState(() {
      _applyingPromo = true;
      _promoMessage = null;
    });
    try {
      final api = ref.read(apiServiceProvider);
      final colonyId = int.tryParse(plot.colonyId);
      final result = await api.validatePromoCode(
        promoCode: code,
        plotValue: plot.totalPrice,
        colonyId: (colonyId != null && colonyId > 0) ? colonyId : null,
      );
      if (!mounted) return;
      final valid = result['valid'] == true;
      setState(() {
        _promoValid = valid;
        _appliedPromo = valid ? result : null;
        _promoMessage = (result['message'] ??
                (valid
                    ? AppLocalizations.current.promoApplied
                    : AppLocalizations.current.invalidPromoCode))
            .toString();
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _promoValid = false;
        _appliedPromo = null;
        _promoMessage = AppLocalizations.current.couldNotVerifyPromo;
      });
    } finally {
      if (mounted) {
        setState(() => _applyingPromo = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final plotAsync = ref
        .watch(colonyServiceProvider)
        .getPlotById(widget.plotId);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.bookPlotTitle)),
      body: FutureBuilder<PlotModel?>(
        future: plotAsync,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return Center(
              child: AppWidgets.shimmerLoading(
                child: Container(
                  height: 200,
                  margin: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                  ),
                ),
              ),
            );
          }

          final plot = snapshot.data;
          if (plot == null) {
            return AppWidgets.errorWidget(
              message: l10n.plotNotFound,
              onRetry: () => setState(() {}),
            );
          }

          if (widget.promoCode != null &&
              widget.promoCode!.trim().isNotEmpty &&
              !_autoApplyScheduled) {
            _autoApplyScheduled = true;
            WidgetsBinding.instance.addPostFrameCallback((_) {
              if (mounted) _applyPromo(plot);
            });
          }

          return Column(
            children: [
              // Plot Summary Card
              buildPlotSummary(plot),

              // Booking Form
              Expanded(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.all(16),
                  child: Form(
                    key: formKey,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          l10n.customerDetails,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),

                        const SizedBox(height: 16),

                        // Name
                        TextFormField(
                          controller: nameController,
                          decoration: InputDecoration(
                            labelText: l10n.fullNameLabel,
                            prefixIcon: const Icon(Icons.person_outline),
                          ),
                          validator: (value) {
                            if (value == null || value.isEmpty) {
                              return l10n.pleaseEnterName;
                            }
                            return null;
                          },
                        ),

                        const SizedBox(height: 16),

                        // Phone
                        TextFormField(
                          controller: phoneController,
                          keyboardType: TextInputType.phone,
                          maxLength: 10,
                          decoration: InputDecoration(
                            labelText: l10n.phoneNumberRequired,
                            prefixIcon: const Icon(Icons.phone_outlined),
                            prefixText: '+91 ',
                            counterText: '',
                          ),
                          validator: (value) {
                            if (value == null || value.isEmpty) {
                              return l10n.pleaseEnterPhone;
                            }
                            if (value.length != 10) {
                              return l10n.pleaseEnter10Digit;
                            }
                            return null;
                          },
                        ),

                        const SizedBox(height: 16),

                        // Email
                        TextFormField(
                          controller: emailController,
                          keyboardType: TextInputType.emailAddress,
                          decoration: InputDecoration(
                            labelText: l10n.emailAddressLabel,
                            prefixIcon: const Icon(Icons.email_outlined),
                          ),
                        ),

                        const SizedBox(height: 16),

                        // Address
                        TextFormField(
                          controller: addressController,
                          maxLines: 2,
                          decoration: InputDecoration(
                            labelText: l10n.addressTitle,
                            prefixIcon: const Icon(Icons.home_outlined),
                            alignLabelWithHint: true,
                          ),
                        ),

                        const SizedBox(height: 24),

                        // Festival Promo Code
                        _buildPromoSection(plot),

                        const SizedBox(height: 24),

                        // Payment Plan
                        Text(
                          l10n.paymentPlan,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),

                        const SizedBox(height: 16),

                        // NOTE (S453): Radio.groupValue / Radio.onChanged were
                        // deprecated in Flutter 3.32 - a RadioGroup ancestor
                        // now owns the group value.
                        RadioGroup<String>(
                          groupValue: selectedPaymentPlan,
                          onChanged: (v) {
                            if (v != null) {
                              setState(() => selectedPaymentPlan = v);
                            }
                          },
                          child: Column(
                            children: [
                              buildPaymentPlanOption(
                          value: 'token',
                          title: l10n.tokenAmount,
                          subtitle: l10n.tokenSubtitle,
                          amount: _netPrice(plot) * 0.1,
                          selected: selectedPaymentPlan == 'token',
                          onSelect: () =>
                              setState(() => selectedPaymentPlan = 'token'),
                        ),

                        const SizedBox(height: 12),

                              buildPaymentPlanOption(
                                value: 'full',
                                title: l10n.fullPayment,
                                subtitle: l10n.fullPaymentSubtitle,
                                amount: _netPrice(plot),
                                selected: selectedPaymentPlan == 'full',
                                onSelect: () =>
                                    setState(() => selectedPaymentPlan = 'full'),
                              ),
                            ],
                          ),
                        ),

                        const SizedBox(height: 24),

                        // Terms
                        CheckboxListTile(
                          value: agreeToTerms,
                          onChanged: (value) {
                            setState(() => agreeToTerms = value ?? false);
                          },
                          title: Text(
                            l10n.agreeTerms,
                            style: const TextStyle(fontSize: 14),
                          ),
                          subtitle: Text(
                            l10n.agreeTermsHint,
                            style: TextStyle(
                              fontSize: 12,
                              color: Colors.grey.shade600,
                            ),
                          ),
                        ),

                        const SizedBox(height: 100),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          );
        },
      ),

      // Bottom Action Bar
      bottomNavigationBar: FutureBuilder<PlotModel?>(
        future: plotAsync,
        builder: (context, snapshot) {
          final plot = snapshot.data;
          if (plot == null) return const SizedBox.shrink();

          final amount = _paymentAmount(plot);

          return Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.1),
                  blurRadius: 10,
                ),
              ],
            ),
            child: SafeArea(
              child: Row(
                children: [
                          Expanded(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  selectedPaymentPlan == 'token'
                                      ? l10n.tokenAmount
                                      : l10n.totalAmountLabel,
                                  style: TextStyle(
                                    fontSize: 12,
                                    color: Colors.grey.shade600,
                                  ),
                                ),
                                if (_appliedPromo != null)
                                  Text(
                                    l10n.afterPromoOff(
                                        _promoDiscount().toStringAsFixed(0)),
                                    style: const TextStyle(
                                      fontSize: 10,
                                      color: Colors.green,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                        AppWidgets.priceTag(
                          amount: amount,
                          prefix: '₹',
                          style: const TextStyle(
                            fontSize: 24,
                            fontWeight: FontWeight.bold,
                            color: AppTheme.primaryColor,
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(width: 16),

                  SizedBox(
                    height: 56,
                    child: ElevatedButton.icon(
                      onPressed: isLoading || !agreeToTerms
                          ? null
                          : () => processBooking(plot),
                      icon: isLoading
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : const Icon(Icons.payment),
                      label: Text(
                        isLoading ? l10n.processing : l10n.payNow,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget buildPlotSummary(PlotModel plot) {
    return Container(
      padding: const EdgeInsets.all(16),
      margin: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Icon(Icons.home_work, color: Colors.white),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      AppLocalizations.of(context).plotWithNumber(plot.plotNumber),
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    Text(
                      plot.colonyName,
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.8),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),

          const SizedBox(height: 16),

          const Divider(color: Colors.white24),

          const SizedBox(height: 16),

          Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              buildPlotInfo(AppLocalizations.of(context).areaLabel,
                  '${plot.areaSqft.toStringAsFixed(0)} sqft'),
              buildPlotInfo(AppLocalizations.of(context).facingLabel, plot.facing),
              buildPlotInfo(
                AppLocalizations.of(context).priceLabel,
                _appliedPromo != null
                    ? '₹${_netPrice(plot).toStringAsFixed(0)}'
                    : '₹${plot.totalPrice.toStringAsFixed(0)}',
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget buildPlotInfo(String label, String value) {
    return Column(
      children: [
        Text(
          label,
          style: TextStyle(
            color: Colors.white.withValues(alpha: 0.7),
            fontSize: 12,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          value,
          style: const TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.bold,
          ),
        ),
      ],
    );
  }

  Widget _buildPromoSection(PlotModel plot) {
    final l10n = AppLocalizations.of(context);
    final net = _netPrice(plot);
    final discount = _promoDiscount();
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppTheme.primaryColor.withValues(alpha: 0.04),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: _promoValid
              ? Colors.green.withValues(alpha: 0.6)
              : AppTheme.primaryColor.withValues(alpha: 0.25),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.confirmation_number_outlined,
                  color: AppTheme.primaryColor, size: 20),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  l10n.festivalPromoCode,
                  style: Theme.of(context)
                      .textTheme
                      .titleMedium
                      ?.copyWith(fontWeight: FontWeight.bold),
                ),
              ),
              if (_promoValid)
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(
                    color: Colors.green.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    l10n.appliedLabel,
                    style: const TextStyle(
                      color: Colors.green,
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: TextFormField(
                  controller: promoCodeController,
                  textCapitalization: TextCapitalization.characters,
                  decoration: InputDecoration(
                    hintText: l10n.promoCodeHint,
                    prefixIcon: const Icon(Icons.local_offer_outlined),
                    isDense: true,
                  ),
                  onChanged: (_) {
                    // Typing again resets the previous validation state.
                    if (_appliedPromo != null || _promoMessage != null) {
                      setState(() {
                        _appliedPromo = null;
                        _promoValid = false;
                        _promoMessage = null;
                      });
                    }
                  },
                  onFieldSubmitted: (_) => _applyPromo(plot),
                ),
              ),
              const SizedBox(width: 8),
              SizedBox(
                height: 48,
                child: ElevatedButton(
                  onPressed: _applyingPromo ? null : () => _applyPromo(plot),
                  child: _applyingPromo
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : Text(l10n.applyAction),
                ),
              ),
            ],
          ),
          if (_promoMessage != null) ...[
            const SizedBox(height: 8),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(
                  _promoValid
                      ? Icons.check_circle_outline
                      : Icons.info_outline,
                  size: 16,
                  color: _promoValid ? Colors.green : Colors.red,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    _promoMessage!,
                    style: TextStyle(
                      fontSize: 12,
                      color: _promoValid ? Colors.green : Colors.red,
                    ),
                  ),
                ),
              ],
            ),
          ],
          if (_promoValid && discount > 0) ...[
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              decoration: BoxDecoration(
                color: Colors.green.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    l10n.youSave(discount.toStringAsFixed(0)),
                    style: const TextStyle(
                      color: Colors.green,
                      fontWeight: FontWeight.bold,
                      fontSize: 12,
                    ),
                  ),
                  Text(
                    l10n.agreementValue(
                      plot.totalPrice.toStringAsFixed(0),
                      discount.toStringAsFixed(0),
                      net.toStringAsFixed(0),
                    ),
                    style: TextStyle(
                      color: Colors.green.shade800,
                      fontSize: 11,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget buildPaymentPlanOption({
    required String value,
    required String title,
    required String subtitle,
    required double amount,
    required bool selected,
    required VoidCallback onSelect,
  }) {
    return GestureDetector(
      onTap: onSelect,
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: selected
              ? AppTheme.primaryColor.withValues(alpha: 0.1)
              : Colors.grey.shade50,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: selected ? AppTheme.primaryColor : Colors.grey.shade300,
            width: selected ? 2 : 1,
          ),
        ),
        child: Row(
          children: [
            Radio<String>(
              value: value,
              activeColor: AppTheme.primaryColor,
            ),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    subtitle,
                    style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                  ),
                ],
              ),
            ),
            AppWidgets.priceTag(
              amount: amount,
              prefix: '₹',
              style: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: AppTheme.primaryColor,
              ),
            ),
          ],
        ),
      ),
    );
  }

  double getPaymentAmount(PlotModel plot) => _paymentAmount(plot);

  Future<void> processBooking(PlotModel plot) async {
    final l10n = AppLocalizations.of(context);
    if (!formKey.currentState!.validate()) return;
    if (!agreeToTerms) {
      AppWidgets.showErrorSnackBar(context, l10n.pleaseAgreeTerms);
      return;
    }

    setState(() => isLoading = true);

    Map<String, dynamic>? abandonedPayment;
    try {
      // Hold the plot first
      final user = ref.read(authProvider);
      final held = await ref
          .read(colonyServiceProvider)
          .holdPlot(
            plotId: plot.id,
            userId: user?.userId ?? '',
            holdDuration: const Duration(hours: 24),
          );

      if (!held) {
        throw Exception(l10n.plotNoLongerAvailable);
      }

      // Create the booking row BEFORE payment so the payment attaches to
      // a real booking (previously no booking was ever created in-app:
      // hold succeeded, then a generic payment page with nowhere to land).
      final api = ref.read(apiServiceProvider);
      final now = DateTime.now();
      final created = await api.post(
        'bookings',
        data: {
          // Plot booking: plots.id belongs in plot_id (bookings.property_id
          // FK-references `properties` — sending the plot id there 500'd).
          'plot_id': int.tryParse(plot.id) ?? plot.id,
          'booking_date':
              '${now.year}-${now.month.toString().padLeft(2, '0')}-${now.day.toString().padLeft(2, '0')}',
        },
      );
      if (created['success'] != true || created['booking_id'] == null) {
        throw Exception(
          created['error']?.toString() ?? l10n.couldNotCreateBooking,
        );
      }
      final bookingId = created['booking_id'];

      // Calculate amount based on payment plan (net of any festival promo)
      final double amount = getPaymentAmount(plot);
      final double discount = _promoDiscount();

      // Navigate to payment page and wait for it to close. A successful
      // payment replaces the whole stack (this page is disposed), so
      // returning here with the page still mounted means the user backed
      // out without paying.
      if (mounted) {
        final paymentExtra = <String, dynamic>{
          'amount': amount,
          'description': '${l10n.plotBookingDesc(plot.plotNumber)}'
              '${_appliedPromo != null ? l10n.promoAppliedSuffix : ''}',
          'entity_type': 'plot',
          'entity_id': plot.id,
          'booking_id': bookingId,
          'entity_name': '${plot.plotNumber} - ${plot.colonyName}',
          if (_appliedPromo != null && discount > 0) ...{
            'promo_code': _appliedPromo!['promo_code'] ?? '',
            'discount_amount': discount,
            'net_payable': _netPrice(plot),
          },
        };
        await context.push('/payment', extra: paymentExtra);
        if (!mounted) return;
        abandonedPayment = paymentExtra;
      }
    } catch (e) {
      if (!mounted) return;
      AppWidgets.showErrorSnackBar(context, l10n.bookingFailed('$e'));
    } finally {
      if (mounted) {
        setState(() => isLoading = false);
      }
    }

    if (abandonedPayment != null && mounted) {
      await _handleAbandonedPayment(plot, abandonedPayment);
    }
  }

  /// The user left the payment page without paying. The plot hold would
  /// otherwise block the plot for everyone until it expires, so offer to
  /// resume the payment or release it (the release endpoint existed but
  /// nothing in the app ever called it).
  Future<void> _handleAbandonedPayment(
    PlotModel plot,
    Map<String, dynamic> paymentExtra,
  ) async {
    while (mounted) {
      final l10n = AppLocalizations.of(context);
      final choice = await showDialog<String>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: Text(l10n.paymentNotCompletedTitle),
          content: Text(l10n.paymentNotCompletedBody),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, 'release'),
              child: Text(l10n.releasePlotAction),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(ctx, 'resume'),
              child: Text(l10n.resumePaymentAction),
            ),
          ],
        ),
      );
      if (!mounted) return;
      if (choice == 'resume') {
        await context.push('/payment', extra: paymentExtra);
        // If the payment succeeded the stack was replaced and we are gone.
        if (!mounted) return;
        continue;
      }
      if (choice == 'release') {
        final released =
            await ref.read(colonyServiceProvider).releasePlotHold(plot.id);
        // Also cancel the pending booking row, otherwise "Pay Now" could
        // still resurrect a plot that was just released to someone else.
        try {
          await ref.read(apiServiceProvider).delete(
            'bookings/${paymentExtra['booking_id']}',
          );
        } catch (_) {
          // Server may already have expired it - the release is what matters.
        }
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              released ? l10n.plotReleased : l10n.plotReleaseFailed,
            ),
          ),
        );
      }
      return;
    }
  }
}
