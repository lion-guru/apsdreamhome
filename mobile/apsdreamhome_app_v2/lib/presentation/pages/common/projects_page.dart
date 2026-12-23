import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../widgets/glass_card.dart';
import '../../../core/utils/parse_helpers.dart';

class ProjectsPage extends ConsumerStatefulWidget {
  const ProjectsPage({super.key});

  @override
  ConsumerState<ProjectsPage> createState() => _ProjectsPageState();
}

class _ProjectsPageState extends ConsumerState<ProjectsPage> {
  bool _isLoading = true;
  List<Map<String, dynamic>> _colonies = [];
  String _selectedFilter = 'All';

  static const _filters = ['All', 'Active', 'Coming Soon', 'Featured', 'Available'];

  /// Real client-side filtering over the loaded colony maps (status /
  /// features come straight from the API payload).
  List<Map<String, dynamic>> get _filteredColonies {
    switch (_selectedFilter) {
      case 'Active':
        return _colonies.where((c) => c['status'] == 'Active').toList();
      case 'Coming Soon':
        return _colonies.where((c) => c['status'] == 'Coming Soon').toList();
      case 'Featured':
        return _colonies.where((c) => c['is_featured'] == true).toList();
      case 'Available':
        return _colonies
            .where((c) => ((c['available_plots'] as int?) ?? 0) > 0)
            .toList();
      default:
        return _colonies;
    }
  }


  @override
  void initState() {
    super.initState();
    _loadColonies();
  }

  Future<void> _loadColonies() async {
    setState(() => _isLoading = true);
    try {
      final api = ref.read(apiServiceProvider);
      final response = await api.get('colonies');
      final data = response['data'] ?? [];
      if (mounted && data is List && data.isNotEmpty) {
        setState(() {
          _colonies = data
              .map(
                (e) => _mapColonyToProject(Map<String, dynamic>.from(e as Map)),
              )
              .toList();
          _isLoading = false;
        });
        return;
      }
    } catch (_) {}
    if (mounted) {
      setState(() {
        _colonies = [];
        _isLoading = false;
      });
    }
  }

  Map<String, dynamic> _mapColonyToProject(Map<String, dynamic> colony) {
    final name = colony['name']?.toString() ?? '';
    final location = colony['description']?.toString() ?? '';
    final sp = colony['starting_price'];
    final num startingPrice = sp is num ? sp : 0;
    final tp = colony['total_plots'];
    final num totalPlots = tp is num ? tp : 0;
    final ap = colony['available_plots'];
    final num availablePlots = ap is num ? ap : 0;

    String? priceRange;
    if (startingPrice > 0) {
      if (startingPrice >= 10000000) {
        priceRange = '₹${(startingPrice / 10000000).toStringAsFixed(1)}Cr+';
      } else if (startingPrice >= 100000) {
        priceRange = '₹${(startingPrice / 100000).toStringAsFixed(0)}L+';
      } else {
        priceRange = '₹${startingPrice.toStringAsFixed(0)}';
      }
    }

    final num sold = totalPlots - availablePlots;
    final int completion = totalPlots > 0
        ? ((sold / totalPlots) * 100).round()
        : 0;

    final status = colony['is_active'] == true ? 'Active' : 'Coming Soon';
    final district = colony['district_name']?.toString() ?? '';
    final shortLocation = district.isNotEmpty
        ? district
        : location.split(',').first;

    return {
      'id': colony['id']?.toString() ?? '',
      'name': name,
      'location': shortLocation,
      'price_range': priceRange,
      'status': status,
      'completion': completion,
      'total_plots': totalPlots.toInt(),
      'available_plots': availablePlots.toInt(),
      'is_featured': colony['is_featured'] == true,
      'image_url': colony['image_url']?.toString() ?? '',
    };
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      body: MeshGradientBackground(
        child: SafeArea(
          child: _isLoading
              ? const Center(
                  child: CircularProgressIndicator(
                    color: AppTheme.primaryColor,
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _loadColonies,
                  color: AppTheme.primaryColor,
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        _buildHeader(context),
                        const SizedBox(height: 24),
                        _buildFilterChips(),
                        const SizedBox(height: 20),
                        if (_filteredColonies.isEmpty)
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 40),
                            child: Center(
                              child: Text(
                                _colonies.isEmpty
                                    ? l10n.projectsEmptyAll
                                    : l10n.projectsEmptyFiltered(
                                        _selectedFilter,
                                      ),
                                style: const TextStyle(
                                  color: AppTheme.textSecondaryLight,
                                  fontSize: 15,
                                ),
                                textAlign: TextAlign.center,
                              ),
                            ),
                          )
                        else
                          ..._filteredColonies.map(
                            (p) => Padding(
                              padding: const EdgeInsets.only(bottom: 16),
                              child: _buildProjectCard(context, p),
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
      ),
    );
  }

  Widget _buildHeader(BuildContext context) {
    return Column(
      children: [
        GestureDetector(
          onTap: () => context.pop(),
          child: Align(
            alignment: Alignment.centerLeft,
            child: Container(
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
              colors: [Color(0xFF1565C0), Color(0xFF42A5F5)],
            ),
            borderRadius: BorderRadius.circular(20),
            boxShadow: [
              BoxShadow(
                color: const Color(0xFF1565C0).withValues(alpha: 0.3),
                blurRadius: 20,
                offset: const Offset(0, 8),
              ),
            ],
          ),
          child: const Icon(
            Icons.business_rounded,
            size: 40,
            color: Colors.white,
          ),
        ),
        const SizedBox(height: 16),
        ShaderMask(
          shaderCallback: (bounds) => const LinearGradient(
            colors: [AppTheme.primaryColor, Color(0xFF1565C0)],
          ).createShader(bounds),
          child: Text(
            AppLocalizations.of(context).projectsTitle,
            style: Theme.of(context).textTheme.headlineLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          AppLocalizations.of(context).projectsSubtitle,
          style: Theme.of(
            context,
          ).textTheme.bodyMedium?.copyWith(color: AppTheme.textSecondaryLight),
          textAlign: TextAlign.center,
        ),
      ],
    );
  }

  Widget _buildFilterChips() {
    return SizedBox(
      height: 40,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: _filters.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          final isSelected = _selectedFilter == _filters[index];
          return FilterChip(
            label: Text(_filterLabel(_filters[index])),
            selected: isSelected,
            onSelected: (_) {
              setState(() => _selectedFilter = _filters[index]);
            },
            backgroundColor: Colors.black.withValues(alpha: 0.05),
            selectedColor: AppTheme.primaryColor,
            labelStyle: TextStyle(
              color: isSelected ? Colors.white : AppTheme.textSecondaryLight,
              fontWeight: isSelected ? FontWeight.w600 : FontWeight.w400,
            ),
            side: BorderSide(
                color: AppTheme.textSecondaryLight.withValues(alpha: 0.4)),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(20),
            ),
          );
        },
      ),
    );
  }

  /// Localized caption for an internal filter value. The value itself stays
  /// English because it drives the filtering comparisons.
  String _filterLabel(String filter) {
    final l10n = AppLocalizations.current;
    switch (filter) {
      case 'All':
        return l10n.filterAll;
      case 'Active':
        return l10n.activeLabel;
      case 'Coming Soon':
        return l10n.comingSoonStatus;
      case 'Featured':
        return l10n.featuredLabel;
      case 'Available':
        return l10n.availableLabel;
      default:
        return filter;
    }
  }

  /// Localized caption for a colony status; `_getStatusColor` keeps matching
  /// on the English value.
  String _statusLabel(String status) {
    final l10n = AppLocalizations.current;
    if (status == 'Active') return l10n.activeLabel;
    if (status == 'Coming Soon') return l10n.comingSoonStatus;
    return status;
  }

  Widget _buildProjectCard(BuildContext context, Map<String, dynamic> project) {
    final l10n = AppLocalizations.of(context);
    final colonyId = project['id']?.toString() ?? '';
    final name = project['name']?.toString() ?? '';
    final location = project['location']?.toString() ?? '';
    final type = l10n.residentialPlotsType;
    final rawPrice = project['price_range']?.toString() ?? '';
    final priceRange = rawPrice.isEmpty ? l10n.contactForPrice : rawPrice;
    final status = project['status']?.toString() ?? '';
    final completion = project['completion'] == null ? 0 : parseInt(project['completion']);
    final totalPlots = (project['total_plots'] as int?) ?? 0;
    final availablePlots = (project['available_plots'] as int?) ?? 0;
    final isFeatured = project['is_featured'] == true;
    final features = <String>[
      if (totalPlots > 0) l10n.projectsPlotsFeature('$totalPlots'),
      if (availablePlots > 0) l10n.projectsAvailableFeature('$availablePlots'),
      if (isFeatured) l10n.featuredLabel,
    ];

    final iconColors = [
      const Color(0xFF4CAF50),
      const Color(0xFF2196F3),
      const Color(0xFFFF9800),
      const Color(0xFF9C27B0),
      const Color(0xFFE91E63),
    ];
    final color = iconColors[_colonies.indexOf(project) % iconColors.length];

    final icons = [
      Icons.landscape_rounded,
      Icons.location_city_rounded,
      Icons.apartment_rounded,
      Icons.home_rounded,
      Icons.business_rounded,
    ];
    final icon = icons[_colonies.indexOf(project) % icons.length];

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
                width: 56,
                height: 56,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Icon(icon, color: color, size: 28),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      name,
                      style: const TextStyle(
                        color: AppTheme.primaryColor,
                        fontWeight: FontWeight.w700,
                        fontSize: 17,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Row(
                      children: [
                        const Icon(
                          Icons.location_on_rounded,
                          color: AppTheme.textSecondaryLight,
                          size: 14,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          location,
                          style: const TextStyle(
                            color: AppTheme.textSecondaryLight,
                            fontSize: 13,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 5,
                ),
                decoration: BoxDecoration(
                  color: _getStatusColor(status).withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  _statusLabel(status),
                  style: TextStyle(
                    color: _getStatusColor(status),
                    fontWeight: FontWeight.w600,
                    fontSize: 11,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _buildInfoChip(Icons.category_rounded, type, color),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildInfoChip(
                  Icons.currency_rupee_rounded,
                  priceRange,
                  AppTheme.accentColor,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildInfoChip(
                  Icons.percent_rounded,
                  l10n.projectsSoldPercent('$completion'),
                  const Color(0xFF4CAF50),
                ),
              ),
            ],
          ),
          if (features.isNotEmpty) ...[
            const SizedBox(height: 16),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: features
                  .map(
                    (f) => Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: AppTheme.primaryColor.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: AppTheme.primaryColor.withValues(alpha: 0.15),
                        ),
                      ),
                      child: Text(
                        f.toString(),
                        style: const TextStyle(
                          color: AppTheme.primaryColor,
                          fontSize: 11,
                        ),
                      ),
                    ),
                  )
                  .toList(),
            ),
          ],
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: () {
                    // Routes/API expect the numeric colony id; a name slug
                    // here produced "Colony Not Found" (detail) / crashed
                    // int.parse (plots).
                    if (colonyId.isEmpty) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(l10n.projectsDetailsUnavailable),
                        ),
                      );
                      return;
                    }
                    context.push('/colony-detail/$colonyId');
                  },
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppTheme.primaryColor,
                    side: BorderSide(
                      color: AppTheme.primaryColor.withValues(alpha: 0.3),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                  child: Text(
                    l10n.viewDetails,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: ElevatedButton(
                  onPressed: () {
                    if (colonyId.isEmpty) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(l10n.projectsPlotsUnavailable),
                        ),
                      );
                      return;
                    }
                    context.push(
                      '/colony-plots/$colonyId',
                      extra: {'colonyName': name},
                    );
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primaryColor,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                  child: Text(
                    l10n.projectsViewPlots,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildInfoChip(IconData icon, String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.15),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(icon, color: color, size: 14),
          const SizedBox(width: 6),
          Flexible(
            child: Text(
              label,
              style: TextStyle(
                color: color,
                fontWeight: FontWeight.w600,
                fontSize: 11,
              ),
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  Color _getStatusColor(String status) {
    if (status == 'Active' || status.contains('Ready')) {
      return const Color(0xFF4CAF50);
    }
    if (status.contains('Under') || status.contains('Development')) {
      return const Color(0xFFFF9800);
    }
    if (status == 'Coming Soon' || status.contains('Launch')) {
      return const Color(0xFF2196F3);
    }
    return AppTheme.primaryColor;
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
            Icons.assignment_rounded,
            color: AppTheme.accentColor,
            size: 40,
          ),
          const SizedBox(height: 12),
          Text(
            l10n.projectsPartnerTitle,
            style: const TextStyle(
              color: AppTheme.primaryColor,
              fontWeight: FontWeight.w700,
              fontSize: 18,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            l10n.projectsPartnerSubtitle,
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
                onPressed: () {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      content: Text(l10n.projectsPartnerSnack),
                      backgroundColor: AppTheme.successColor,
                    ),
                  );
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.transparent,
                  shadowColor: Colors.transparent,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: Text(
                  l10n.projectsSubmitProposal,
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
