import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_localizations.dart';
import '../../widgets/glass_card.dart';

class SellPage extends StatelessWidget {
  const SellPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final benefits = [
      _BenefitData(
        l10n.sellBenefitFreeTitle,
        l10n.sellBenefitFreeDesc,
        Icons.money_off,
        Colors.green,
      ),
      _BenefitData(
        l10n.sellBenefitReachTitle,
        l10n.sellBenefitReachDesc,
        Icons.people,
        Colors.blue,
      ),
      _BenefitData(
        l10n.sellBenefitSupportTitle,
        l10n.sellBenefitSupportDesc,
        Icons.support_agent,
        Colors.orange,
      ),
      _BenefitData(
        l10n.sellBenefitQuickTitle,
        l10n.sellBenefitQuickDesc,
        Icons.timer,
        Colors.red,
      ),
    ];

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.sellPropertyTitle),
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
                      l10n.sellHeroTitle,
                      style: const TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      l10n.sellHeroSubtitle,
                      style: TextStyle(color: Colors.grey[600], fontSize: 14),
                    ),
                    const SizedBox(height: 20),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: () => context.push('/post-property'),
                        icon: const Icon(Icons.add_circle),
                        label: Text(l10n.sellListProperty),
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
              l10n.sellWhyUsTitle,
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            ...benefits.map(
              (b) => Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: GlassCard(
                  child: ListTile(
                    leading: Icon(b.icon, color: b.color, size: 28),
                    title: Text(
                      b.title,
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                    subtitle: Text(
                      b.desc,
                      style: TextStyle(color: Colors.grey[600], fontSize: 13),
                    ),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 24),
            Text(
              l10n.sellProcessTitle,
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            _buildStep(
              '1',
              l10n.sellStepListTitle,
              l10n.sellStepListDesc,
            ),
            _buildStep(
              '2',
              l10n.sellStepVerifyTitle,
              l10n.sellStepVerifyDesc,
            ),
            _buildStep(
              '3',
              l10n.sellStepBuyersTitle,
              l10n.sellStepBuyersDesc,
            ),
            _buildStep(
              '4',
              l10n.sellStepCloseTitle,
              l10n.sellStepCloseDesc,
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed: () => context.push('/post-property'),
                icon: const Icon(Icons.arrow_forward),
                label: Text(l10n.sellStartSelling),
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

  Widget _buildStep(String num, String title, String desc) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: const Color(0xFF1A237E),
              borderRadius: BorderRadius.circular(18),
            ),
            child: Center(
              child: Text(
                num,
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontWeight: FontWeight.w600),
                ),
                Text(
                  desc,
                  style: TextStyle(color: Colors.grey[600], fontSize: 13),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _BenefitData {
  final String title;
  final String desc;
  final IconData icon;
  final Color color;
  const _BenefitData(this.title, this.desc, this.icon, this.color);
}
