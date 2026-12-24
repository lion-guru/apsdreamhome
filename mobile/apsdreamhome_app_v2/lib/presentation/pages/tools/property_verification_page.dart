import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class PropertyVerificationPage extends StatelessWidget {
  const PropertyVerificationPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.pvTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildHeader(l10n),
            const SizedBox(height: 20),
            _buildHowItWorks(l10n),
            const SizedBox(height: 24),
            _buildVerificationLevels(l10n),
            const SizedBox(height: 24),
            _buildBenefits(l10n),
            const SizedBox(height: 24),
            _buildFAQ(l10n),
            const SizedBox(height: 30),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(AppLocalizations l10n) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF1B5E20), Color(0xFF43A047)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.verified_rounded, size: 40, color: Colors.white),
          const SizedBox(height: 12),
          Text(
            l10n.pvHeader,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            l10n.pvSubtitle,
            style: TextStyle(
              fontSize: 13,
              color: Colors.white.withValues(alpha: 0.85),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHowItWorks(AppLocalizations l10n) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          l10n.pvHowItWorks,
          style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold),
        ),
        const SizedBox(height: 12),
        _buildStepCard('1', l10n.pvStep1Title, l10n.pvStep1Desc, Icons.upload_file_rounded, const Color(0xFF1565C0)),
        const SizedBox(height: 8),
        _buildStepCard('2', l10n.pvStep2Title, l10n.pvStep2Desc, Icons.verified_user_rounded, const Color(0xFF2E7D32)),
        const SizedBox(height: 8),
        _buildStepCard('3', l10n.pvStep3Title, l10n.pvStep3Desc, Icons.location_on_rounded, const Color(0xFFE65100)),
        const SizedBox(height: 8),
        _buildStepCard('4', l10n.pvStep4Title, l10n.pvStep4Desc, Icons.verified_rounded, const Color(0xFF6A1B9A)),
      ],
    );
  }

  Widget _buildStepCard(
    String step,
    String title,
    String description,
    IconData icon,
    Color color,
  ) {
    return GlassCard(
      padding: const EdgeInsets.all(14),
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [color, color.withValues(alpha: 0.7)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Center(
              child: Text(
                step,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.textPrimaryLight,
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  description,
                  style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
                ),
              ],
            ),
          ),
          Icon(icon, size: 24, color: color),
        ],
      ),
    );
  }

  Widget _buildVerificationLevels(AppLocalizations l10n) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(l10n.pvLevelsTitle, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
        const SizedBox(height: 4),
        Text(l10n.pvLevelsNote, style: const TextStyle(fontSize: 12, color: Colors.grey)),
        const SizedBox(height: 12),
        _buildLevelCard(l10n.pvBasicTitle, l10n.pvBasicSub, [l10n.pvBasicF1, l10n.pvBasicF2, l10n.pvBasicF3], const Color(0xFF4CAF50), Icons.check_circle_rounded, l10n.pvBasicPrice),
        const SizedBox(height: 10),
        _buildLevelCard(l10n.pvPremiumTitle, l10n.pvPremiumSub, [l10n.pvPremiumF1, l10n.pvPremiumF2, l10n.pvPremiumF3, l10n.pvPremiumF4], const Color(0xFF1565C0), Icons.shield_rounded, l10n.pvOnRequest),
        const SizedBox(height: 10),
        _buildLevelCard(l10n.pvGoldTitle, l10n.pvGoldSub, [l10n.pvGoldF1, l10n.pvGoldF2, l10n.pvGoldF3, l10n.pvGoldF4, l10n.pvGoldF5], const Color(0xFFF9A825), Icons.verified_rounded, l10n.pvOnRequest),
        const SizedBox(height: 10),
        _buildLevelCard(l10n.pvPlatinumTitle, l10n.pvPlatinumSub, [l10n.pvPlatinumF1, l10n.pvPlatinumF2, l10n.pvPlatinumF3, l10n.pvPlatinumF4], const Color(0xFF6A1B9A), Icons.diamond_rounded, l10n.pvOnRequest),
      ],
    );
  }

  Widget _buildLevelCard(
    String title,
    String subtitle,
    List<String> features,
    Color color,
    IconData icon,
    String price,
  ) {
    return GlassCard(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: color, size: 24),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    Text(
                      subtitle,
                      style: TextStyle(
                        fontSize: 11,
                        color: Colors.grey.shade600,
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Text(
                  price,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: color,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          const Divider(height: 1),
          const SizedBox(height: 10),
          ...features.map(
            (f) => Padding(
              padding: const EdgeInsets.only(bottom: 4),
              child: Row(
                children: [
                  Icon(Icons.check_rounded, size: 16, color: color),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      f,
                      style: TextStyle(fontSize: 12, color: Colors.grey.shade700),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBenefits(AppLocalizations l10n) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(l10n.pvBenefitsTitle, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(child: _buildBenefitCard(Icons.verified_user_rounded, l10n.pvBenefit1Title, l10n.pvBenefit1Sub, const Color(0xFF2E7D32))),
            const SizedBox(width: 10),
            Expanded(child: _buildBenefitCard(Icons.timer_rounded, l10n.pvBenefit2Title, l10n.pvBenefit2Sub, const Color(0xFF1565C0))),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(child: _buildBenefitCard(Icons.gavel_rounded, l10n.pvBenefit3Title, l10n.pvBenefit3Sub, const Color(0xFF6A1B9A))),
            const SizedBox(width: 10),
            Expanded(child: _buildBenefitCard(Icons.trending_up_rounded, l10n.pvBenefit4Title, l10n.pvBenefit4Sub, const Color(0xFFE65100))),
          ],
        ),
      ],
    );
  }

  Widget _buildBenefitCard(
    IconData icon,
    String title,
    String subtitle,
    Color color,
  ) {
    return GlassCard(
      padding: const EdgeInsets.all(14),
      child: Column(
        children: [
          Icon(icon, size: 32, color: color),
          const SizedBox(height: 8),
          Text(
            title,
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 2),
          Text(
            subtitle,
            style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }

  Widget _buildFAQ(AppLocalizations l10n) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(l10n.pvFaqTitle, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
        const SizedBox(height: 12),
        _buildFaqItem(l10n.pvFaq1Q, l10n.pvFaq1A),
        const SizedBox(height: 8),
        _buildFaqItem(l10n.pvFaq2Q, l10n.pvFaq2A),
        const SizedBox(height: 8),
        _buildFaqItem(l10n.pvFaq3Q, l10n.pvFaq3A),
        const SizedBox(height: 8),
        _buildFaqItem(l10n.pvFaq4Q, l10n.pvFaq4A),
      ],
    );
  }

  Widget _buildFaqItem(String question, String answer) {
    return GlassCard(
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.help_outline_rounded,
                size: 18,
                color: AppTheme.primaryColor,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  question,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            answer,
            style: TextStyle(
              fontSize: 12,
              color: Colors.grey.shade600,
              height: 1.4,
            ),
          ),
        ],
      ),
    );
  }
}
