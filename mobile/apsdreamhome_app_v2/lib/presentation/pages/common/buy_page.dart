import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_localizations.dart';
import '../../widgets/glass_card.dart';

class BuyPage extends StatelessWidget {
  const BuyPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final steps = [
      _StepData(
        l10n.buyStepSearch,
        Icons.search,
        l10n.buyStepSearchDesc,
      ),
      _StepData(
        l10n.buyStepVisit,
        Icons.visibility,
        l10n.buyStepVisitDesc,
      ),
      _StepData(
        l10n.buyStepSelect,
        Icons.favorite_border,
        l10n.buyStepSelectDesc,
      ),
      _StepData(
        l10n.buyStepOwn,
        Icons.key,
        l10n.buyStepOwnDesc,
      ),
    ];
    final features = [
      _FeatureData(
        l10n.buyFeatureDocsTitle,
        l10n.buyFeatureDocsDesc,
        Icons.verified,
        Colors.green,
      ),
      _FeatureData(
        l10n.buyFeaturePricingTitle,
        l10n.buyFeaturePricingDesc,
        Icons.currency_rupee,
        Colors.amber,
      ),
      _FeatureData(
        l10n.buyFeatureLegalTitle,
        l10n.buyFeatureLegalDesc,
        Icons.gavel,
        Colors.indigo,
      ),
      _FeatureData(
        l10n.buyFeatureLoanTitle,
        l10n.buyFeatureLoanDesc,
        Icons.account_balance,
        Colors.blue,
      ),
    ];

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.buyPropertyTitle),
        centerTitle: true,
        flexibleSpace: Container(
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              colors: [Color(0xFF1A237E), Color(0xFF283593)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
          ),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            GlassCard(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      l10n.buyHeroTitle,
                      style: const TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      l10n.buyHeroSubtitle,
                      style: TextStyle(color: Colors.grey[600], fontSize: 14),
                    ),
                    const SizedBox(height: 20),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: () => context.push('/properties'),
                        icon: const Icon(Icons.search),
                        label: Text(l10n.browseProperties),
                        style: ElevatedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),
            Text(
              l10n.toolLabel('How It Works'),
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            ...steps.map(
              (s) => Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: const Color(0xFF1A237E).withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Icon(s.icon, color: const Color(0xFF1A237E)),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            s.title,
                            style: const TextStyle(fontWeight: FontWeight.w600),
                          ),
                          Text(
                            s.desc,
                            style: TextStyle(
                              color: Colors.grey[600],
                              fontSize: 13,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),
            Text(
              l10n.buyWhyUsTitle,
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            ...features.map(
              (f) => Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: GlassCard(
                  child: ListTile(
                    leading: Icon(f.icon, color: f.color, size: 28),
                    title: Text(
                      f.title,
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                    subtitle: Text(
                      f.desc,
                      style: TextStyle(color: Colors.grey[600], fontSize: 13),
                    ),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed: () => context.push('/properties'),
                icon: const Icon(Icons.arrow_forward),
                label: Text(l10n.buyStartSearch),
                style: ElevatedButton.styleFrom(
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  backgroundColor: const Color(0xFF1A237E),
                  foregroundColor: Colors.white,
                ),
              ),
            ),
            const SizedBox(height: 40),
          ],
        ),
      ),
    );
  }
}

class _StepData {
  final String title;
  final IconData icon;
  final String desc;
  const _StepData(this.title, this.icon, this.desc);
}

class _FeatureData {
  final String title;
  final String desc;
  final IconData icon;
  final Color color;
  const _FeatureData(this.title, this.desc, this.icon, this.color);
}
