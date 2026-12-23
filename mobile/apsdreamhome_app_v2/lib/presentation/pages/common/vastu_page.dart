import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class VastuPage extends StatefulWidget {
  const VastuPage({super.key});

  @override
  State<VastuPage> createState() => _VastuPageState();
}

class _VastuPageState extends State<VastuPage> {
  List<Map<String, dynamic>> _colonies = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    try {
      AppConstants.initBaseUrl();
      final baseUrl = AppConstants.baseUrl;

      final response = await http
          .get(Uri.parse('$baseUrl/api/v2/mobile/colonies'))
          .timeout(const Duration(seconds: 10));

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] is List) {
          final colonies = (data['data'] as List)
              .cast<Map<String, dynamic>>()
              .where((c) => (c['vastu_compliant'] == true || c['vastu_verified'] == true))
              .toList();
          if (mounted) {
            setState(() {
              _colonies = colonies;
              _loading = false;
            });
          }
          return;
        }
      }
    } catch (_) {}

    // Fallback: honest empty state (no fake colonies)
    if (mounted) {
      setState(() {
        _colonies = [];
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: MeshGradientBackground(
        colors: const [Color(0xFF1A237E), Color(0xFF4A148C), Color(0xFF6A1B9A)],
        child: SafeArea(
          child: _loading
              ? const Center(child: CircularProgressIndicator(color: Colors.white))
              : SingleChildScrollView(
                  child: Column(
                    children: [
                      _buildHero(),
                      _buildIntro(),
                      _buildPrinciples(),
                      _buildColonies(),
                      _buildCTA(),
                      _buildFAQ(),
                      const SizedBox(height: 40),
                    ],
                  ),
                ),
        ),
      ),
    );
  }

  Widget _buildHero() {
    final l10n = AppLocalizations.of(context);
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 40, 20, 30),
      child: Column(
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
                icon: const Icon(Icons.arrow_back, color: Colors.white, size: 22),
              ),
            ),
          ),
          const SizedBox(height: 20),
          Container(
            width: 90,
            height: 90,
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [Color(0xFF6A1B9A), Color(0xFF9C27B0)]),
              borderRadius: BorderRadius.circular(22),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF6A1B9A).withValues(alpha: 0.3),
                  blurRadius: 24,
                  offset: const Offset(0, 10),
                ),
              ],
            ),
            child: const Icon(Icons.compass_calibration_rounded, size: 44, color: Colors.white),
          ),
          const SizedBox(height: 20),
          ShaderMask(
            shaderCallback: (bounds) => const LinearGradient(
              colors: [Colors.white, Color(0xFFE1BEE7)],
            ).createShader(bounds),
            child: Text(
              l10n.vastuHeroTitle,
              style: Theme.of(context).textTheme.headlineLarge?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.w800,
                height: 1.1,
              ),
              textAlign: TextAlign.center,
            ),
          ),
          const SizedBox(height: 10),
          Text(
            l10n.vastuHeroSubtitle,
            style: Theme.of(context).textTheme.bodyLarge?.copyWith(color: Colors.white70),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 24),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Expanded(child: _ctaButton(l10n.vastuConsultExpert, Icons.phone_rounded, AppTheme.warningColor, () => _launchPhone())),
              const SizedBox(width: 12),
              Expanded(child: _ctaButton(l10n.vastuViewColonies, Icons.apartment_rounded, Colors.white.withValues(alpha: 0.2), () => context.go('/colonies'))),
            ],
          ),
        ],
      ),
    );
  }

  Widget _ctaButton(String label, IconData icon, Color bgColor, VoidCallback onTap,
      {Color? fgColor}) {
    return SizedBox(
      height: 52,
      child: ElevatedButton.icon(
        onPressed: onTap,
        icon: Icon(icon, size: 20),
        label: Text(label, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
        style: ElevatedButton.styleFrom(
          backgroundColor: bgColor,
          foregroundColor: fgColor ??
              (bgColor == Colors.white.withValues(alpha: 0.2)
                  ? Colors.white
                  : AppTheme.primaryColor),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          side: bgColor == Colors.white.withValues(alpha: 0.2)
              ? BorderSide(color: Colors.white.withValues(alpha: 0.3))
              : BorderSide.none,
        ),
      ),
    );
  }

  Widget _buildIntro() {
    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: GlassCard(
        padding: const EdgeInsets.all(20),
        opacity: 0.1,
        blur: 8,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 48,
                  height: 48,
                  decoration: BoxDecoration(
                    color: AppTheme.accentColor.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.auto_awesome_rounded, color: AppTheme.accentColor, size: 24),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Text(
                    l10n.vastuWhyMatters,
                    style: AppTheme.titleLarge.copyWith(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Text(
              l10n.vastuIntroBody,
              style: const TextStyle(color: AppTheme.textSecondaryLight, fontSize: 14, height: 1.6),
            ),
            const SizedBox(height: 16),
            ...[
              {'icon': Icons.wb_sunny_rounded, 'title': l10n.vastuPositiveEnergyTitle, 'desc': l10n.vastuPositiveEnergyDesc},
              {'icon': Icons.balance_rounded, 'title': l10n.vastuElementBalanceTitle, 'desc': l10n.vastuElementBalanceDesc},
              {'icon': Icons.trending_up_rounded, 'title': l10n.vastuProsperityTitle, 'desc': l10n.vastuProsperityDesc},
              {'icon': Icons.psychology_rounded, 'title': l10n.vastuWellBeingTitle, 'desc': l10n.vastuWellBeingDesc},
            ].map((item) => Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 36,
                    height: 36,
                    decoration: BoxDecoration(
                      color: AppTheme.accentColor.withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(item['icon'] as IconData, color: AppTheme.accentColor, size: 18),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          item['title'] as String,
                          style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 13),
                        ),
                        Text(
                          item['desc'] as String,
                          style: const TextStyle(color: Color(0xFF9E9E9E), fontSize: 11),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            )),
          ],
        ),
      ),
    );
  }

  Widget _buildPrinciples() {
    final l10n = AppLocalizations.of(context);
    final principles = _principles;
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.vastuCorePrinciples, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Text(l10n.vastuCorePrinciplesSubtitle, style: const TextStyle(color: Colors.white70, fontSize: 14)),
          const SizedBox(height: 20),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 2,
              childAspectRatio: 1.1,
              crossAxisSpacing: 14,
              mainAxisSpacing: 14,
            ),
            itemCount: principles.length,
            itemBuilder: (context, index) {
              final p = principles[index];
              return GlassCard(
                padding: const EdgeInsets.all(16),
                opacity: 0.1,
                blur: 8,
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Container(
                      width: 56,
                      height: 56,
                      decoration: BoxDecoration(
                        color: (p['color'] as Color).withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(16),
                      ),
                      child: Icon(p['icon'] as IconData, color: p['color'] as Color, size: 28),
                    ),
                    const SizedBox(height: 12),
                    Text(
                      p['title'] as String,
                      style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 14),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      p['desc'] as String,
                      style: TextStyle(color: Colors.black.withValues(alpha: 0.6), fontSize: 11),
                      textAlign: TextAlign.center,
                    ),
                  ],
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildColonies() {
    final l10n = AppLocalizations.of(context);
    if (_colonies.isEmpty) {
      return Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
        child: GlassCard(
          padding: const EdgeInsets.all(20),
          opacity: 0.1,
          blur: 8,
          child: Column(
            children: [
              const Icon(Icons.compass_calibration_rounded, size: 48, color: Color(0xFFBDBDBD)),
              const SizedBox(height: 12),
              Text(l10n.vastuColoniesTitle, style: AppTheme.titleLarge.copyWith(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              Text(
                l10n.vastuColoniesEmptyBody,
                style: const TextStyle(color: Color(0xFF9E9E9E), fontSize: 13),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 12),
              TextButton(
                onPressed: () => context.go('/colonies'),
                child: Text(l10n.vastuViewAllColonies, style: const TextStyle(color: AppTheme.accentColor, fontWeight: FontWeight.w600)),
              ),
            ],
          ),
        ),
      );
    }

    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(l10n.vastuCompliantColonies, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
              TextButton(
                onPressed: () => context.go('/colonies'),
                child: Text(l10n.viewAll, style: const TextStyle(color: AppTheme.accentColor, fontWeight: FontWeight.w600)),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(l10n.vastuCompliantNote, style: const TextStyle(color: Colors.white70, fontSize: 14)),
          const SizedBox(height: 20),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 2,
              childAspectRatio: 0.85,
              crossAxisSpacing: 14,
              mainAxisSpacing: 14,
            ),
            itemCount: _colonies.length > 4 ? 4 : _colonies.length,
            itemBuilder: (context, index) {
              final colony = _colonies[index];
              final imgUrl = (colony['image_path'] ?? colony['image'] ?? '').toString();
              final isUrl = imgUrl.startsWith('http');

              return GlassCard(
                padding: EdgeInsets.zero,
                opacity: 0.1,
                blur: 8,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    ClipRRect(
                      borderRadius: const BorderRadius.vertical(top: Radius.circular(16)),
                      child: Stack(
                        children: [
                          isUrl
                              ? Image.network(imgUrl, height: 140, width: double.infinity, fit: BoxFit.cover,
                                  errorBuilder: (_, _, _) => _colonyPlaceholder())
                              : _colonyPlaceholder(),
                          Positioned(
                            top: 8,
                            right: 8,
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: AppTheme.warningColor.withValues(alpha: 0.9),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(Icons.verified_rounded, size: 10, color: Colors.white),
                                  const SizedBox(width: 3),
                                  Text(
                                    l10n.vastuVerified,
                                    style: const TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.w600),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.all(12),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            colony['name']?.toString() ?? l10n.vastuColonyFallback,
                            style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 13),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 4),
                          Row(
                            children: [
                              const Icon(Icons.location_on_rounded, size: 11, color: Color(0xFF9E9E9E)),
                              const SizedBox(width: 4),
                              Expanded(
                                child: Text(
                                  colony['location']?.toString() ?? '',
                                  style: const TextStyle(color: Color(0xFF9E9E9E), fontSize: 10),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                colony['starting_price'] != null
                                    ? '₹${_formatPrice(colony['starting_price'])}'
                                    : l10n.contactUsTitle,
                                style: const TextStyle(color: AppTheme.accentColor, fontWeight: FontWeight.w700, fontSize: 13),
                              ),
                              InkWell(
                                onTap: () => context.go('/colony-detail/${colony['id'] ?? colony['slug'] ?? index}'),
                                child: Text(
                                  l10n.viewDetails,
                                  style: TextStyle(color: AppTheme.accentColor.withValues(alpha: 0.8), fontSize: 11, fontWeight: FontWeight.w600),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _colonyPlaceholder() {
    return Container(
      height: 140,
      width: double.infinity,
      color: Colors.grey.shade800,
      child: const Center(child: Icon(Icons.apartment_rounded, size: 40, color: Colors.white30)),
    );
  }

  Widget _buildCTA() {
    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: GlassCard(
        padding: const EdgeInsets.all(24),
        opacity: 0.15,
        blur: 12,
        child: Column(
          children: [
            const Icon(Icons.support_agent_rounded, size: 40, color: AppTheme.accentColor),
            const SizedBox(height: 12),
            Text(
              l10n.vastuConsultationTitle,
              style: AppTheme.titleLarge.copyWith(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Text(
              l10n.vastuConsultationBody,
              style: const TextStyle(color: AppTheme.textSecondaryLight, fontSize: 13),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 20),
            Row(
              children: [
                Expanded(child: _ctaButton(l10n.callNow, Icons.phone_rounded, AppTheme.warningColor, () => _launchPhone())),
                const SizedBox(width: 12),
                Expanded(child: _ctaButton(l10n.whatsappLabel, Icons.chat_rounded, AppTheme.primaryColor, () => _launchWhatsApp(), fgColor: Colors.white)),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFAQ() {
    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.vastuFaqsTitle, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Text(l10n.vastuFaqsSubtitle, style: const TextStyle(color: Colors.white70, fontSize: 14)),
          const SizedBox(height: 16),
          ..._faqs.asMap().entries.map((entry) {
            final faq = entry.value;
            return Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: GlassCard(
                padding: EdgeInsets.zero,
                opacity: 0.08,
                blur: 6,
                child: Material(
                  type: MaterialType.transparency,
                  child: ExpansionTile(
                  tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                  iconColor: AppTheme.accentColor,
                  collapsedIconColor: const Color(0xFF9E9E9E),
                  title: Text(
                    faq['question']?.toString() ?? '',
                    style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 13),
                  ),
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                      child: Text(
                        faq['answer']?.toString() ?? '',
                        style: const TextStyle(color: AppTheme.textSecondaryLight, fontSize: 12, height: 1.5),
                      ),
                    ),
                  ],
                  ),
                ),
              ),
            );
          }),
        ],
      ),
    );
  }

  Future<void> _launchPhone() async {
    await launchUrl(Uri.parse('tel:9277121112'));
  }

  Future<void> _launchWhatsApp() async {
    await launchUrl(Uri.parse('https://wa.me/919277121112'));
  }

  String _formatPrice(dynamic price) {
    final p = price is int ? price : int.tryParse('${price ?? 0}') ?? 0;
    if (p >= 10000000) {
      return '${(p / 10000000).toStringAsFixed(1)} Cr';
    } else if (p >= 100000) {
      return '${(p / 100000).toStringAsFixed(1)} L';
    }
    return p.toString();
  }

  List<Map<String, dynamic>> get _principles {
    final l10n = AppLocalizations.of(context);
    return [
      {'icon': Icons.explore_rounded, 'color': const Color(0xFF6A1B9A), 'title': l10n.vastuPrincipleDirectionTitle, 'desc': l10n.vastuPrincipleDirectionDesc},
      {'icon': Icons.crop_free_rounded, 'color': const Color(0xFFE91E63), 'title': l10n.vastuPrincipleShapeTitle, 'desc': l10n.vastuPrincipleShapeDesc},
      {'icon': Icons.balance_rounded, 'color': const Color(0xFF4CAF50), 'title': l10n.vastuPrincipleElementsTitle, 'desc': l10n.vastuPrincipleElementsDesc},
      {'icon': Icons.kitchen_rounded, 'color': const Color(0xFFFF6F00), 'title': l10n.vastuPrincipleKitchenTitle, 'desc': l10n.vastuPrincipleKitchenDesc},
      {'icon': Icons.bedroom_parent_rounded, 'color': const Color(0xFF2979FF), 'title': l10n.vastuPrincipleBedroomTitle, 'desc': l10n.vastuPrincipleBedroomDesc},
      {'icon': Icons.water_drop_rounded, 'color': const Color(0xFF00BCD4), 'title': l10n.vastuPrincipleWaterTitle, 'desc': l10n.vastuPrincipleWaterDesc},
      {'icon': Icons.wc_rounded, 'color': const Color(0xFF795548), 'title': l10n.vastuPrincipleToiletsTitle, 'desc': l10n.vastuPrincipleToiletsDesc},
      {'icon': Icons.park_rounded, 'color': const Color(0xFF8BC34A), 'title': l10n.vastuPrincipleOpenSpaceTitle, 'desc': l10n.vastuPrincipleOpenSpaceDesc},
    ];
  }

  List<Map<String, String>> get _faqs {
    final l10n = AppLocalizations.of(context);
    return [
      {
        'question': l10n.vastuFaqNecessaryQ,
        'answer': l10n.vastuFaqNecessaryA,
      },
      {
        'question': l10n.vastuFaqModifyQ,
        'answer': l10n.vastuFaqModifyA,
      },
      {
        'question': l10n.vastuFaqEntranceQ,
        'answer': l10n.vastuFaqEntranceA,
      },
      {
        'question': l10n.vastuFaqShapeQ,
        'answer': l10n.vastuFaqShapeA,
      },
      {
        'question': l10n.vastuFaqColoniesQ,
        'answer': l10n.vastuFaqColoniesA,
      },
    ];
  }

}
