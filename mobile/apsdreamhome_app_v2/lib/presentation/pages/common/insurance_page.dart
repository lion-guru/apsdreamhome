import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class InsurancePage extends StatelessWidget {
  const InsurancePage({super.key});

  List<_InsurancePlan> _insurancePlansFor(AppLocalizations l10n) => [
    _InsurancePlan(
      l10n.insurancePagePlanShieldName,
      l10n.insurancePagePlanShieldDesc,
      Icons.shield_rounded,
      const Color(0xFF4CAF50),
    ),
    _InsurancePlan(
      l10n.insurancePagePlanConstructionName,
      l10n.insurancePagePlanConstructionDesc,
      Icons.construction_rounded,
      const Color(0xFFFF9800),
    ),
    _InsurancePlan(
      l10n.insurancePagePlanTitleName,
      l10n.insurancePagePlanTitleDesc,
      Icons.description_rounded,
      const Color(0xFF2196F3),
    ),
    _InsurancePlan(
      l10n.insurancePagePlanEarthquakeName,
      l10n.insurancePagePlanEarthquakeDesc,
      Icons.landslide_rounded,
      const Color(0xFF9C27B0),
    ),
  ];

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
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
                _buildSectionTitle(l10n.insurancePagePlansTitle),
                const SizedBox(height: 16),
                ..._insurancePlansFor(l10n).map(
                  (p) => Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: _buildPlanCard(context, p),
                  ),
                ),
                const SizedBox(height: 24),
                _buildSectionTitle(l10n.insurancePageBenefitsTitle),
                const SizedBox(height: 12),
                ..._benefitsFor(l10n).map(
                  (b) => Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: _buildBenefitRow(b),
                  ),
                ),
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
          child: Tooltip(
            message: l10n.back,
            child: GestureDetector(
              onTap: () => context.pop(),
              child: Container(
                constraints: const BoxConstraints(
                  minWidth: 48,
                  minHeight: 48,
                ),
                alignment: Alignment.center,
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
        ),
        const SizedBox(height: 20),
        Container(
          width: 80,
          height: 80,
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xFF4CAF50), Color(0xFF66BB6A)],
            ),
            borderRadius: BorderRadius.circular(20),
            boxShadow: [
              BoxShadow(
                color: const Color(0xFF4CAF50).withValues(alpha: 0.3),
                blurRadius: 20,
                offset: const Offset(0, 8),
              ),
            ],
          ),
          child: const Icon(
            Icons.health_and_safety_rounded,
            size: 40,
            color: Colors.white,
          ),
        ),
        const SizedBox(height: 16),
        ShaderMask(
          shaderCallback: (bounds) => const LinearGradient(
            colors: [AppTheme.primaryColor, Color(0xFF4CAF50)],
          ).createShader(bounds),
          child: Text(
            l10n.insurancePageTitle,
            style: Theme.of(context).textTheme.headlineLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          l10n.insurancePageSubtitle,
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

  Widget _buildPlanCard(BuildContext context, _InsurancePlan plan) {
    final l10n = AppLocalizations.of(context);
    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.1,
      blur: 8,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: plan.color.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(plan.icon, color: plan.color, size: 24),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      plan.name,
                      style: const TextStyle(
                        color: AppTheme.primaryColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 15,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      l10n.insurancePageQuoteOnRequest,
                      style: const TextStyle(
                        color: AppTheme.accentColor,
                        fontWeight: FontWeight.w700,
                        fontSize: 14,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            plan.description,
            style: const TextStyle(
              color: AppTheme.textSecondaryLight,
              fontSize: 13,
            ),
          ),
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            height: 48,
            child: DecoratedBox(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(10),
                gradient: LinearGradient(
                  colors: [
                    Color.alphaBlend(
                        Colors.black.withValues(alpha: 0.32), plan.color),
                    plan.color,
                  ],
                ),
              ),
              child: ElevatedButton(
                onPressed: () {
                  showDialog(
                    context: context,
                    builder: (_) => AlertDialog(
                      backgroundColor: const Color(0xFF1A237E),
                      title: Text(
                        plan.name,
                        style: const TextStyle(color: Colors.white),
                      ),
                      content: Text(
                        plan.description,
                        style: const TextStyle(color: Colors.white70),
                      ),
                      actions: [
                        TextButton(
                          onPressed: () => Navigator.pop(context),
                          child: Text(
                            l10n.closeAction,
                            style: const TextStyle(color: Colors.white54),
                          ),
                        ),
                      ],
                    ),
                  );
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.transparent,
                  shadowColor: Colors.transparent,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
                child: Text(
                  l10n.viewDetails,
                  style: const TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.w700,
                    fontSize: 13,
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBenefitRow(_BenefitData benefit) {
    return GlassCard(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      opacity: 0.06,
      blur: 6,
      child: Row(
        children: [
          Icon(benefit.icon, color: const Color(0xFF4CAF50), size: 20),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              benefit.text,
              style: const TextStyle(
                color: AppTheme.textSecondaryLight,
                fontSize: 13,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCTASection(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return GlassCard(
      padding: const EdgeInsets.all(24),
      opacity: 0.15,
      blur: 10,
      child: Column(
        children: [
          const Icon(
            Icons.support_agent_rounded,
            color: AppTheme.accentColor,
            size: 40,
          ),
          const SizedBox(height: 12),
          Text(
            l10n.insurancePageNeedHelp,
            style: const TextStyle(
              color: AppTheme.primaryColor,
              fontWeight: FontWeight.w700,
              fontSize: 18,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            l10n.insurancePageAdvisorHint,
            style: const TextStyle(
              color: AppTheme.textSecondaryLight,
              fontSize: 13,
            ),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            height: 48,
            child: DecoratedBox(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(14),
                gradient: const LinearGradient(
                  colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
                ),
                boxShadow: [
                  BoxShadow(
                    color: AppTheme.primaryColor.withValues(alpha: 0.4),
                    blurRadius: 12,
                    offset: const Offset(0, 4),
                  ),
                ],
              ),
              child: ElevatedButton(
                onPressed: () async {
                  final phoneUri = Uri.parse(
                    'tel:${AppConstants.supportPhone}',
                  );
                  if (await canLaunchUrl(phoneUri)) {
                    await launchUrl(
                      phoneUri,
                      mode: LaunchMode.externalApplication,
                    );
                  }
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.transparent,
                  shadowColor: Colors.transparent,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: Text(
                  l10n.insurancePageContactAdvisor,
                  style: const TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.w600,
                    fontSize: 15,
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _InsurancePlan {
  final String name;
  final String description;
  final IconData icon;
  final Color color;
  const _InsurancePlan(
    this.name,
    this.description,
    this.icon,
    this.color,
  );
}

List<_BenefitData> _benefitsFor(AppLocalizations l10n) => [
  _BenefitData(
    Icons.check_circle_rounded,
    l10n.insurancePageBenefit1,
  ),
  _BenefitData(
    Icons.check_circle_rounded,
    l10n.insurancePageBenefit2,
  ),
  _BenefitData(
    Icons.check_circle_rounded,
    l10n.insurancePageBenefit3,
  ),
  _BenefitData(Icons.check_circle_rounded, l10n.insurancePageBenefit4),
  _BenefitData(
    Icons.check_circle_rounded,
    l10n.insurancePageBenefit5,
  ),
];

class _BenefitData {
  final IconData icon;
  final String text;
  const _BenefitData(this.icon, this.text);
}
