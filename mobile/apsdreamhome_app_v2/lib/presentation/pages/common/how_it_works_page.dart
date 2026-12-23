import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class HowItWorksPage extends StatelessWidget {
  const HowItWorksPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final steps = [
      _StepData(
        Icons.search_rounded,
        l10n.browseProperties,
        l10n.hiwStep1Desc,
      ),
      _StepData(
        Icons.favorite_border_rounded,
        l10n.hiwStep2Title,
        l10n.hiwStep2Desc,
      ),
      _StepData(
        Icons.calendar_today_rounded,
        l10n.hiwStep3Title,
        l10n.hiwStep3Desc,
      ),
      _StepData(
        Icons.handshake_rounded,
        l10n.hiwStep4Title,
        l10n.hiwStep4Desc,
      ),
      _StepData(
        Icons.description_rounded,
        l10n.hiwStep5Title,
        l10n.hiwStep5Desc,
      ),
      _StepData(Icons.key_rounded, l10n.possessionLabel, l10n.hiwStep6Desc),
    ];
    final tools = [
      _ToolData(
        Icons.calculate_rounded,
        l10n.toolLabel('EMI Calculator'),
        l10n.hiwToolPlanFinances,
      ),
      _ToolData(
        Icons.monetization_on_rounded,
        l10n.toolLabel('Stamp Duty Calculator'),
        l10n.hiwToolEstimateCosts,
      ),
      _ToolData(
        Icons.assessment_rounded,
        l10n.toolLabel('Property Valuation'),
        l10n.hiwToolKnowWorth,
      ),
      _ToolData(
        Icons.square_foot_rounded,
        l10n.toolLabel('Area Converter'),
        l10n.hiwToolConvertUnits,
      ),
    ];
    final features = [
      _FeatureData(
        Icons.people_rounded,
        l10n.hiwForBuyers,
        l10n.hiwForBuyersDesc,
      ),
      _FeatureData(
        Icons.trending_up_rounded,
        l10n.hiwForAssociates,
        l10n.hiwForAssociatesDesc,
      ),
      _FeatureData(
        Icons.admin_panel_settings_rounded,
        l10n.hiwForAgents,
        l10n.hiwForAgentsDesc,
      ),
      _FeatureData(
        Icons.business_rounded,
        l10n.hiwForEmployees,
        l10n.hiwForEmployeesDesc,
      ),
    ];
    return Scaffold(
      body: MeshGradientBackground(
        child: SafeArea(
          child: SingleChildScrollView(
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildHeader(context, l10n),
                  const SizedBox(height: 24),
                  _buildSectionTitle(l10n.hiwJourneyTitle),
                  const SizedBox(height: 16),
                  ...List.generate(
                    steps.length,
                    (i) => Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: _buildStepCard(steps[i], i + 1),
                    ),
                  ),
                  const SizedBox(height: 28),
                  _buildSectionTitle(l10n.hiwUsefulTools),
                  const SizedBox(height: 16),
                  _buildToolsGrid(tools),
                  const SizedBox(height: 28),
                  _buildSectionTitle(l10n.hiwWhoCanUse),
                  const SizedBox(height: 16),
                  ...features.map(
                    (f) => Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: _buildFeatureCard(f),
                    ),
                  ),
                  const SizedBox(height: 28),
                  _buildCTASection(context, l10n),
                  const SizedBox(height: 40),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(BuildContext context, AppLocalizations l10n) {
    return Column(
      children: [
        Align(
          alignment: Alignment.centerLeft,
          child: Container(
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: IconButton(
              tooltip: l10n.back,
              onPressed: () => context.pop(),
              icon: const Icon(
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
              colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
            ),
            borderRadius: BorderRadius.circular(20),
            boxShadow: [
              BoxShadow(
                color: AppTheme.primaryColor.withValues(alpha: 0.3),
                blurRadius: 20,
                offset: const Offset(0, 8),
              ),
            ],
          ),
          child: const Icon(
            Icons.explore_rounded,
            size: 40,
            color: Colors.white,
          ),
        ),
        const SizedBox(height: 16),
        ShaderMask(
          shaderCallback: (bounds) => const LinearGradient(
            colors: [AppTheme.primaryColor, AppTheme.accentColor],
          ).createShader(bounds),
          child: Text(
            l10n.toolLabel('How It Works'),
            style: Theme.of(context).textTheme.headlineLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          l10n.hiwSubtitle,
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

  Widget _buildStepCard(_StepData step, int number) {
    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.1,
      blur: 8,
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
              ),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Center(
              child: Text(
                '$number',
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.w800,
                  fontSize: 18,
                ),
              ),
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  step.title,
                  style: const TextStyle(
                    color: AppTheme.primaryColor,
                    fontWeight: FontWeight.w600,
                    fontSize: 15,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  step.description,
                  style: const TextStyle(
                    color: AppTheme.textSecondaryLight,
                    fontSize: 13,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildToolsGrid(List<_ToolData> tools) {
    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        childAspectRatio: 1.4,
        crossAxisSpacing: 12,
        mainAxisSpacing: 12,
      ),
      itemCount: tools.length,
      itemBuilder: (context, index) {
        final tool = tools[index];
        return GlassCard(
          padding: const EdgeInsets.all(14),
          opacity: 0.08,
          blur: 6,
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(tool.icon, color: AppTheme.accentColor, size: 28),
              const SizedBox(height: 8),
              Text(
                tool.title,
                style: const TextStyle(
                  color: AppTheme.primaryColor,
                  fontWeight: FontWeight.w600,
                  fontSize: 13,
                ),
                textAlign: TextAlign.center,
              ),
              Text(
                tool.subtitle,
                style: const TextStyle(
                  color: AppTheme.textSecondaryLight,
                  fontSize: 11,
                ),
                textAlign: TextAlign.center,
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildFeatureCard(_FeatureData feature) {
    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.1,
      blur: 8,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: AppTheme.accentColor.withValues(alpha: 0.15),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(feature.icon, color: AppTheme.accentColor, size: 22),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  feature.title,
                  style: const TextStyle(
                    color: AppTheme.primaryColor,
                    fontWeight: FontWeight.w600,
                    fontSize: 14,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  feature.description,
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

  Widget _buildCTASection(BuildContext context, AppLocalizations l10n) {
    return GlassCard(
      padding: const EdgeInsets.all(24),
      opacity: 0.15,
      blur: 10,
      child: Column(
        children: [
          const Icon(
            Icons.rocket_launch_rounded,
            color: AppTheme.accentColor,
            size: 40,
          ),
          const SizedBox(height: 12),
          Text(
            l10n.hiwCtaTitle,
            style: const TextStyle(
              color: AppTheme.primaryColor,
              fontWeight: FontWeight.w700,
              fontSize: 18,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            l10n.hiwCtaSubtitle,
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
                onPressed: () => context.go('/home'),
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.transparent,
                  shadowColor: Colors.transparent,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: Text(
                  l10n.browseProperties,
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

class _StepData {
  final IconData icon;
  final String title;
  final String description;
  const _StepData(this.icon, this.title, this.description);
}

class _ToolData {
  final IconData icon;
  final String title;
  final String subtitle;
  const _ToolData(this.icon, this.title, this.subtitle);
}

class _FeatureData {
  final IconData icon;
  final String title;
  final String description;
  const _FeatureData(this.icon, this.title, this.description);
}
