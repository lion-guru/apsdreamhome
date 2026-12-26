import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:http/http.dart' as http;
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class ServicesDirectoryPage extends StatefulWidget {
  const ServicesDirectoryPage({super.key});

  @override
  State<ServicesDirectoryPage> createState() => _ServicesDirectoryPageState();
}

class _ServicesDirectoryPageState extends State<ServicesDirectoryPage> {
  List<Map<String, dynamic>> _categories = [];
  List<Map<String, dynamic>> _featuredListings = [];
  List<Map<String, dynamic>> _jobs = [];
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

      // Fetch all 3 endpoints in parallel
      final results = await Future.wait([
        http
            .get(Uri.parse('$baseUrl/api/v2/mobile/directory/categories'))
            .timeout(const Duration(seconds: 10)),
        http
            .get(Uri.parse('$baseUrl/api/v2/mobile/directory/featured'))
            .timeout(const Duration(seconds: 10)),
        http
            .get(Uri.parse('$baseUrl/api/v2/mobile/directory/jobs'))
            .timeout(const Duration(seconds: 10)),
      ]);

      List<Map<String, dynamic>> cats = [];
      List<Map<String, dynamic>> listings = [];
      List<Map<String, dynamic>> jobs = [];

      // Parse categories
      if (results[0].statusCode == 200) {
        final data = jsonDecode(results[0].body);
        if (data['success'] == true && data['data'] is List) {
          cats = List<Map<String, dynamic>>.from(data['data'] as List);
        }
      }

      // Parse featured listings
      if (results[1].statusCode == 200) {
        final data = jsonDecode(results[1].body);
        if (data['success'] == true && data['data'] is List) {
          listings = List<Map<String, dynamic>>.from(data['data'] as List);
        }
      }

      // Parse jobs
      if (results[2].statusCode == 200) {
        final data = jsonDecode(results[2].body);
        if (data['success'] == true && data['data'] is List) {
          jobs = List<Map<String, dynamic>>.from(data['data'] as List);
        }
      }

      setState(() {
        _categories = cats;
        _featuredListings = listings;
        _jobs = jobs;
        _loading = false;
      });
      return;
    } catch (_) {}

    // Fallback: honest empty state (no fake listings)
    setState(() {
      _categories = [];
      _featuredListings = [];
      _jobs = [];
      _loading = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      body: MeshGradientBackground(
        child: SafeArea(
          child: _loading
              ? const Center(
                  child: CircularProgressIndicator(
                    color: AppTheme.primaryColor,
                  ),
                )
              : SingleChildScrollView(
                  padding: const EdgeInsets.all(20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildHeader(context),
                      const SizedBox(height: 24),
                      _buildSearchBar(),
                      const SizedBox(height: 24),
                      _buildSectionTitle(
                        l10n.svcCategoriesTitle(_categories.length),
                      ),
                      const SizedBox(height: 16),
                      _buildCategoriesGrid(),
                      const SizedBox(height: 24),
                      _buildSectionTitle(l10n.svcFeaturedProviders),
                      const SizedBox(height: 16),
                      _buildFeaturedListings(),
                      const SizedBox(height: 24),
                      _buildSectionTitle(l10n.svcJobsTitle),
                      const SizedBox(height: 12),
                      _buildJobsSection(context),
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
                constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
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
              colors: [Color(0xFF6A1B9A), Color(0xFF9C27B0)],
            ),
            borderRadius: BorderRadius.circular(20),
            boxShadow: [
              BoxShadow(
                color: const Color(0xFF6A1B9A).withValues(alpha: 0.3),
                blurRadius: 20,
                offset: const Offset(0, 8),
              ),
            ],
          ),
          child: const Icon(
            Icons.storefront_rounded,
            size: 40,
            color: Colors.white,
          ),
        ),
        const SizedBox(height: 16),
        ShaderMask(
          shaderCallback: (bounds) => const LinearGradient(
            colors: [AppTheme.primaryColor, Color(0xFF6A1B9A)],
          ).createShader(bounds),
          child: Text(
            l10n.toolLabel('Services Directory'),
            style: Theme.of(context).textTheme.headlineLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          l10n.svcSubtitle,
          style: Theme.of(
            context,
          ).textTheme.bodyMedium?.copyWith(color: AppTheme.textSecondaryLight),
          textAlign: TextAlign.center,
        ),
      ],
    );
  }

  Widget _buildSearchBar() {
    final l10n = AppLocalizations.of(context);
    return GlassCard(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      opacity: 0.12,
      blur: 10,
      child: Row(
        children: [
          const Icon(
            Icons.search_rounded,
            color: AppTheme.textSecondaryLight,
            size: 22,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              l10n.svcSearchHint,
              style: const TextStyle(
                color: AppTheme.textSecondaryLight,
                fontSize: 14,
              ),
            ),
          ),
        ],
      ),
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

  Widget _buildCategoriesGrid() {
    final l10n = AppLocalizations.of(context);
    if (_categories.isEmpty) {
      return Center(
        child: Text(
          l10n.svcNoCategories,
          style: const TextStyle(color: AppTheme.textSecondaryLight),
        ),
      );
    }

    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 3,
        // Fixed tile height: icon (48) + label (2 lines) + providers line +
        // paddings needs ~130dp. An aspect ratio of 1.1 gave only ~105dp on
        // a 411dp phone and clipped the category labels.
        mainAxisExtent: 140,
        crossAxisSpacing: 12,
        mainAxisSpacing: 12,
      ),
      itemCount: _categories.length,
      itemBuilder: (context, index) {
        final cat = _categories[index];
        final color = _catColor(index);
        final iconData = _catIcon(cat['icon']?.toString() ?? '');

        return GlassCard(
          padding: const EdgeInsets.all(12),
          opacity: 0.08,
          blur: 6,
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Icon(iconData, color: color, size: 24),
              ),
              const SizedBox(height: 10),
              Flexible(
                flex: 3,
                child: Text(
                  '${cat['name'] ?? ''}',
                  style: const TextStyle(
                    color: AppTheme.primaryColor,
                    fontWeight: FontWeight.w600,
                    fontSize: 12,
                  ),
                  textAlign: TextAlign.center,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              const SizedBox(height: 4),
              Flexible(
                flex: 1,
                child: Text(
                  l10n.svcProvidersCount('${cat['listing_count'] ?? 0}'),
                  style: const TextStyle(
                    color: AppTheme.textSecondaryLight,
                    fontSize: 10,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildFeaturedListings() {
    final l10n = AppLocalizations.of(context);
    if (_featuredListings.isEmpty) {
      return SizedBox(
        height: 120,
        child: Center(
          child: Text(
            l10n.svcNoFeatured,
            style: const TextStyle(color: AppTheme.textSecondaryLight),
          ),
        ),
      );
    }

    return SizedBox(
      height: 160,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: _featuredListings.length,
        separatorBuilder: (_, _) => const SizedBox(width: 12),
        itemBuilder: (context, index) {
          final listing = _featuredListings[index];
          final color = _catColor(index);

          return GlassCard(
            width: (MediaQuery.of(context).size.width * 0.82).clamp(
              260.0,
              340.0,
            ),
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
                        color: color.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Icon(
                        _catIcon(
                          '${listing['icon'] ?? listing['category_icon'] ?? listing['category_name'] ?? ''}',
                        ),
                        color: color,
                        size: 22,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${listing['business_name'] ?? ''}',
                            style: const TextStyle(
                              color: AppTheme.primaryColor,
                              fontWeight: FontWeight.w600,
                              fontSize: 14,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          Text(
                            '${listing['category_name'] ?? ''}',
                            style: const TextStyle(
                              color: AppTheme.textSecondaryLight,
                              fontSize: 11,
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (listing['is_verified'] == true)
                      const Icon(
                        Icons.verified,
                        color: AppTheme.accentColor,
                        size: 18,
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                Text(
                  (int.tryParse('${listing['review_count'] ?? 0}') ?? 0) == 0
                      ? l10n.svcNoReviewsYet
                      : l10n.svcReviewCount(
                          '${listing['rating'] ?? 0}',
                          '${listing['review_count'] ?? 0}',
                        ),
                  style: const TextStyle(
                    color: AppTheme.primaryColor,
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                ),
                const Spacer(),
                Row(
                  children: [
                    const Icon(
                      Icons.location_on_rounded,
                      color: AppTheme.textSecondaryLight,
                      size: 14,
                    ),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        '${listing['city'] ?? ''}',
                        style: const TextStyle(
                          color: AppTheme.textSecondaryLight,
                          fontSize: 12,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _buildJobsSection(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    if (_jobs.isEmpty) {
      return GlassCard(
        padding: const EdgeInsets.all(16),
        opacity: 0.1,
        blur: 8,
        child: Center(
          child: Text(
            l10n.svcNoJobs,
            style: const TextStyle(color: AppTheme.textSecondaryLight),
          ),
        ),
      );
    }

    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.1,
      blur: 8,
      child: Column(
        children: [
          for (int i = 0; i < _jobs.length && i < 5; i++) ...[
            if (i > 0) const Divider(color: Color(0xFFEEEEEE), height: 24),
            _buildJobRow(
              '${_jobs[i]['title'] ?? ''}',
              '${_jobs[i]['company'] ?? ''}',
              '${_jobs[i]['location'] ?? ''}',
              _formatSalary(
                _jobs[i]['salary_min'] ?? 0,
                _jobs[i]['salary_max'] ?? 0,
              ),
              Icons.work_rounded,
              _catColor(i),
            ),
          ],
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              onPressed: () {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(l10n.svcViewAllJobsSnack),
                    backgroundColor: AppTheme.primaryColor,
                  ),
                );
              },
              style: OutlinedButton.styleFrom(
                foregroundColor: AppTheme.primaryColor,
                padding: const EdgeInsets.symmetric(vertical: 14),
                side: BorderSide(
                  color: AppTheme.primaryColor.withValues(alpha: 0.3),
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
              child: Text(
                l10n.svcViewAllJobs,
                style: const TextStyle(fontWeight: FontWeight.w600),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildJobRow(
    String title,
    String company,
    String location,
    String salary,
    IconData icon,
    Color color,
  ) {
    return Row(
      children: [
        Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.2),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, color: color, size: 18),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: const TextStyle(
                  color: AppTheme.primaryColor,
                  fontWeight: FontWeight.w600,
                  fontSize: 13,
                ),
              ),
              Text(
                '$company • $location',
                style: const TextStyle(
                  color: AppTheme.textSecondaryLight,
                  fontSize: 11,
                ),
              ),
            ],
          ),
        ),
        Text(
          salary,
          style: const TextStyle(
            color: AppTheme.accentColor,
            fontWeight: FontWeight.w600,
            fontSize: 12,
          ),
        ),
      ],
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
            Icons.add_business_rounded,
            color: AppTheme.accentColor,
            size: 28,
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  l10n.svcListServiceTitle,
                  style: const TextStyle(
                    color: AppTheme.primaryColor,
                    fontWeight: FontWeight.w700,
                    fontSize: 15,
                  ),
                ),
                Text(
                  l10n.svcListServiceSubtitle,
                  style: const TextStyle(
                    color: AppTheme.textSecondaryLight,
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
          SizedBox(
            height: 44,
            child: ElevatedButton(
              onPressed: () {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(l10n.svcListBusinessSnack),
                    backgroundColor: AppTheme.successColor,
                  ),
                );
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.accentColor,
                foregroundColor: AppTheme.primaryColor,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
              child: Text(
                l10n.svcListNow,
                style: const TextStyle(fontWeight: FontWeight.w600),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Color _catColor(int index) {
    const colors = [
      Color(0xFF1A237E),
      Color(0xFF4CAF50),
      Color(0xFFFF6F00),
      Color(0xFFE91E63),
      Color(0xFF00897B),
      Color(0xFF6A1B9A),
      Color(0xFF1565C0),
      Color(0xFF43A047),
      Color(0xFF9C27B0),
      Color(0xFFD32F2F),
      Color(0xFF006064),
      Color(0xFFD32F2F),
    ];
    return colors[index % colors.length];
  }

  IconData _catIcon(String iconName) {
    final name = iconName.toLowerCase();
    // DB sends FontAwesome class strings (fa-hard-hat, fa-wrench...) and the
    // featured-listing fallback passes category_name; match both.
    if (name.contains('hard-hat') ||
        name.contains('helmet') ||
        name.contains('construct') ||
        name.contains('worker')) {
      return Icons.construction_rounded;
    }
    if (name.contains('wrench') ||
        name.contains('screwdriver') ||
        name.contains('plumb')) {
      return Icons.plumbing_rounded;
    }
    if (name.contains('bolt') ||
        name.contains('plug') ||
        name.contains('electric')) {
      return Icons.bolt_rounded;
    }
    if (name.contains('paint')) return Icons.format_paint_rounded;
    if (name.contains('drafting') ||
        name.contains('pencil-ruler') ||
        name.contains('architect') ||
        name.contains('engineer')) {
      return Icons.architecture_rounded;
    }
    if (name.contains('sofa') ||
        name.contains('couch') ||
        name.contains('chair') ||
        name.contains('carpent') ||
        name.contains('interior')) {
      return Icons.weekend_rounded;
    }
    if (name.contains('truck') ||
        name.contains('shipping') ||
        name.contains('material') ||
        name.contains('supplier')) {
      return Icons.local_shipping_rounded;
    }
    if (name.contains('gavel') ||
        name.contains('legal') ||
        name.contains('documentation')) {
      return Icons.gavel_rounded;
    }
    if (name.contains('handshake') ||
        name.contains('real estate') ||
        name.contains('agent')) {
      return Icons.handshake_rounded;
    }
    if (name.contains('briefcase') ||
        name.contains('job') ||
        name.contains('employ')) {
      return Icons.work_rounded;
    }
    if (name.contains('home service') || name.contains('fa-home')) {
      return Icons.home_repair_service_rounded;
    }
    if (name.contains('people')) return Icons.people_alt_rounded;
    if (name.contains('account')) return Icons.account_balance_rounded;
    if (name.contains('design')) return Icons.design_services_rounded;
    if (name.contains('assess') || name.contains('valuation')) {
      return Icons.assessment_rounded;
    }
    if (name.contains('health') || name.contains('safety')) {
      return Icons.health_and_safety_rounded;
    }
    if (name.contains('strai') || name.contains('survey')) {
      return Icons.straighten_rounded;
    }
    if (name.contains('hammer') || name.contains('handyman')) {
      return Icons.handyman_rounded;
    }
    return Icons.storefront_rounded;
  }

  String _formatSalary(dynamic min, dynamic max) {
    final l10n = AppLocalizations.current;
    final minVal = min is int ? min : int.tryParse('${min ?? 0}') ?? 0;
    final maxVal = max is int ? max : int.tryParse('${max ?? 0}') ?? 0;
    if (minVal == 0 && maxVal == 0) return l10n.svcNegotiable;
    if (minVal > 0 && maxVal > 0) {
      return '₹${(minVal / 1000).toStringAsFixed(0)}K-${(maxVal / 1000).toStringAsFixed(0)}K/mo';
    }
    if (maxVal > 0) {
      return l10n.svcUpToSalary((maxVal / 1000).toStringAsFixed(0));
    }
    return '₹${(minVal / 1000).toStringAsFixed(0)}K+/mo';
  }
}
