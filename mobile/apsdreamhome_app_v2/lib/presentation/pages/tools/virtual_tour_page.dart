import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class VirtualTourPage extends StatefulWidget {
  const VirtualTourPage({super.key});

  @override
  State<VirtualTourPage> createState() => _VirtualTourPageState();
}

class _VirtualTourPageState extends State<VirtualTourPage> {
  List<_TourItem> _tours = [];
  _TourItem? _featuredTour;
  bool _isLoading = true;

  static const _tourIcons = [
    Icons.videocam_rounded,
    Icons.store_rounded,
    Icons.view_in_ar_rounded,
    Icons.airplanemode_active_rounded,
    Icons.celebration_rounded,
    Icons.streetview_rounded,
    Icons.landscape_rounded,
    Icons.location_city_rounded,
  ];

  @override
  void initState() {
    super.initState();
    _loadTours();
  }

  Future<void> _loadTours() async {
    try {
      AppConstants.initBaseUrl();
      final url = '${AppConstants.baseUrl}/api/v2/mobile/colonies?limit=10';
      final resp = await http
          .get(Uri.parse(url))
          .timeout(const Duration(seconds: 10));
      if (resp.statusCode == 200) {
        final data = jsonDecode(resp.body);
        if (data['success'] == true && data['data'] is List) {
          final colonies = (data['data'] as List).cast<Map<String, dynamic>>();
          if (colonies.isNotEmpty) {
            final tours = colonies.asMap().entries.map((e) {
              final i = e.key;
              final c = e.value;
              final name = (c['name'] ?? 'Colony').toString();
              final district = (c['district_name'] ?? '').toString();
              final plots = (c['total_plots'] ?? 0) is int
                  ? (c['total_plots'] ?? 0) as int
                  : int.tryParse('${c['total_plots']}') ?? 0;
              // Real admin-entered tour links, when recorded in the DB.
              final virtualTourUrl = (c['virtual_tour_url'] ?? '').toString().trim();
              final youtubeUrl = (c['youtube_video_url'] ?? '').toString().trim();
              final tourUrl = virtualTourUrl.isNotEmpty ? virtualTourUrl : youtubeUrl;
              final hasTour = tourUrl.isNotEmpty;
              return _TourItem(
                id: (c['id'] ?? i) is int
                    ? (c['id'] ?? i) as int
                    : int.tryParse('${c['id']}') ?? i,
                title: hasTour ? '$name Walkthrough' : name,
                // Factual only: no invented descriptions/durations/views
                // (previously fabricated per-index values). Colonies
                // without a recorded tour link are presented as colonies
                // to visit, not as videos that do not exist.
                description: hasTour
                    ? (district.isNotEmpty
                        ? 'Virtual tour of $name, $district'
                        : 'Virtual tour of $name')
                    : (district.isNotEmpty
                        ? 'Explore $name, $district — book a free site visit'
                        : 'Explore $name — book a free site visit'),
                duration: '',
                views: 0,
                icon: _tourIcons[i % _tourIcons.length],
                colonyName: name,
                district: district,
                totalPlots: plots,
                tourUrl: tourUrl,
              );
            }).toList();

            setState(() {
              _tours = tours;
              _featuredTour = tours.first;
              _isLoading = false;
            });
            return;
          }
        }
      }
    } catch (_) {}

    // No fabricated fallback tours: previously six invented tours
    // (fake view counts/durations) were shown as real on API failure.
    setState(() {
      _tours = [];
      _featuredTour = null;
      _isLoading = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.vtTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: _isLoading
          ? Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const CircularProgressIndicator(),
                  const SizedBox(height: 16),
                  Text(l10n.vtLoading),
                ],
              ),
            )
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildHeader(l10n),
                  const SizedBox(height: 20),
                  if (_featuredTour != null)
                    _buildFeaturedTour(context, _featuredTour!, l10n),
                  const SizedBox(height: 24),
                  Text(
                    l10n.vtAllTours,
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 12),
                  if (_tours.isEmpty)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 24),
                      child: Center(
                        child: Text(
                          l10n.vtNoWalkthroughs,
                          style: const TextStyle(color: Colors.grey),
                        ),
                      ),
                    ),
                  ..._tours.map(
                    (t) => Padding(
                      padding: const EdgeInsets.only(bottom: 14),
                      child: _buildTourCard(context, t, l10n),
                    ),
                  ),
                  const SizedBox(height: 30),
                ],
              ),
            ),
    );
  }

  String _tourTitle(_TourItem tour, AppLocalizations l10n) {
    if (tour.hasTour) return l10n.vtWalkthroughTitle(tour.colonyName);
    return tour.colonyName.isNotEmpty ? tour.colonyName : tour.title;
  }

  String _tourDescription(_TourItem tour, AppLocalizations l10n) {
    final name = tour.colonyName.isNotEmpty ? tour.colonyName : tour.title;
    final district = tour.district;
    if (tour.hasTour) {
      return district.isNotEmpty ? l10n.vtTourDesc(name, district) : l10n.vtTourDescNoDistrict(name);
    }
    return district.isNotEmpty ? l10n.vtExploreDesc(name, district) : l10n.vtExploreDescNoDistrict(name);
  }

  Widget _buildHeader(AppLocalizations l10n) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF6A1B9A), Color(0xFF9C27B0)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.videocam_rounded, size: 36, color: Colors.white),
          const SizedBox(height: 12),
          Text(
            l10n.vtWalkthroughs,
            style: const TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            _tours.any((t) => t.hasTour) ? l10n.vtHeaderHasTours : l10n.vtHeaderNoTours,
            style: TextStyle(
              fontSize: 13,
              color: Colors.white.withValues(alpha: 0.85),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFeaturedTour(BuildContext context, _TourItem tour, AppLocalizations l10n) {
    return GestureDetector(
      onTap: () => _showTourPreview(context, tour),
      child: Container(
        height: 220,
        width: double.infinity,
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(16),
          gradient: const LinearGradient(
            colors: [Color(0xFF1A237E), Color(0xFF4A148C)],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFF1A237E).withValues(alpha: 0.3),
              blurRadius: 20,
              offset: const Offset(0, 8),
            ),
          ],
        ),
        child: Stack(
          children: [
            Positioned(
              right: -30,
              top: -30,
              child: Icon(
                Icons.videocam_rounded,
                size: 160,
                color: Colors.white.withValues(alpha: 0.08),
              ),
            ),
            Positioned(
              bottom: -20,
              left: -20,
              child: Icon(
                Icons.explore_rounded,
                size: 120,
                color: Colors.white.withValues(alpha: 0.06),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.amber.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.star_rounded, size: 14, color: Colors.amber),
                        const SizedBox(width: 4),
                        Text(
                          tour.hasTour ? l10n.vtFeaturedTour : l10n.vtFeaturedColony,
                          style: const TextStyle(
                            fontSize: 11,
                            color: Colors.amber,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const Spacer(),
                  Text(
                    _tourTitle(tour, l10n),
                    style: const TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                      height: 1.3,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    '${tour.colonyName}${tour.district.isNotEmpty ? " • ${tour.district}" : ""}',
                    style: TextStyle(
                      fontSize: 12,
                      color: Colors.white.withValues(alpha: 0.7),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 20,
                      vertical: 10,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(24),
                      border: Border.all(
                        color: Colors.white.withValues(alpha: 0.3),
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          tour.hasTour
                              ? Icons.play_arrow_rounded
                              : Icons.directions_car_rounded,
                          color: Colors.white,
                          size: 20,
                        ),
                        const SizedBox(width: 6),
                        Text(
                          tour.hasTour ? l10n.vtWatchTour : l10n.vtPlanVisit,
                          style: const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w600,
                            fontSize: 13,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTourCard(BuildContext context, _TourItem tour, AppLocalizations l10n) {
    final colors = <Color>[
      const Color(0xFF1565C0),
      const Color(0xFF2E7D32),
      const Color(0xFFE65100),
      const Color(0xFF6A1B9A),
      const Color(0xFFC62828),
      const Color(0xFF00838F),
    ];

    return GestureDetector(
      onTap: () => _showTourPreview(context, tour),
      child: GlassCard(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            Container(
              width: 64,
              height: 64,
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    colors[tour.id % colors.length],
                    colors[(tour.id + 1) % colors.length],
                  ],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Center(
                child: Icon(tour.icon, color: AppTheme.textPrimaryLight, size: 28),
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          _tourTitle(tour, l10n),
                          style: const TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      if (tour.duration.isNotEmpty)
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 3,
                          ),
                          decoration: BoxDecoration(
                            color: Colors.grey.withValues(alpha: 0.15),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            tour.duration,
                            style: TextStyle(
                              fontSize: 10,
                              color: Colors.grey.shade600,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text(
                    _tourDescription(tour, l10n),
                    style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      if (tour.views > 0) ...[
                        Icon(
                          Icons.visibility_rounded,
                          size: 14,
                          color: Colors.grey.shade500,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          l10n.vtViewsCount(tour.views),
                          style: TextStyle(
                            fontSize: 11,
                            color: Colors.grey.shade500,
                          ),
                        ),
                      ],
                      if (tour.totalPlots > 0) ...[
                        const SizedBox(width: 12),
                        Icon(
                          Icons.landscape_rounded,
                          size: 14,
                          color: Colors.grey.shade500,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          l10n.vtPlotsCount(tour.totalPlots),
                          style: TextStyle(
                            fontSize: 11,
                            color: Colors.grey.shade500,
                          ),
                        ),
                      ],
                      const Spacer(),
                      Icon(
                        tour.hasTour
                            ? Icons.play_circle_fill_rounded
                            : Icons.directions_car_rounded,
                        size: 18,
                        color: AppTheme.primaryColor,
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showTourPreview(BuildContext context, _TourItem tour) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => _TourPreviewSheet(tour: tour),
    );
  }
}

class _TourItem {
  final int id;
  final String title;
  final String description;
  final String duration;
  final int views;
  final IconData icon;
  final String colonyName;
  final String district;
  final int totalPlots;

  /// Real Matterport/YouTube URL from the DB; empty when none recorded.
  final String tourUrl;

  bool get hasTour => tourUrl.isNotEmpty;

  const _TourItem({
    required this.id,
    required this.title,
    required this.description,
    required this.duration,
    required this.views,
    required this.icon,
    this.colonyName = '',
    this.district = '',
    this.totalPlots = 0,
    this.tourUrl = '',
  });
}

class _TourPreviewSheet extends StatelessWidget {
  final _TourItem tour;

  const _TourPreviewSheet({required this.tour});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Container(
      height: MediaQuery.of(context).size.height * 0.6,
      decoration: const BoxDecoration(
        color: Color(0xFF1A1A2E),
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: Column(
        children: [
          Container(
            margin: const EdgeInsets.only(top: 12),
            width: 40,
            height: 4,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.3),
              borderRadius: BorderRadius.circular(2),
            ),
          ),
          const SizedBox(height: 24),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Container(
                    width: 120,
                    height: 120,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      gradient: LinearGradient(
                        colors: [
                          AppTheme.primaryColor,
                          AppTheme.primaryColor.withValues(alpha: 0.5),
                        ],
                      ),
                    ),
                    child: const Icon(
                      Icons.videocam_rounded,
                      size: 56,
                      color: Colors.white,
                    ),
                  ),
                  const SizedBox(height: 24),
                  Text(
                    tour.hasTour ? l10n.vtWalkthroughTitle(tour.colonyName.isNotEmpty ? tour.colonyName : tour.title) : (tour.colonyName.isNotEmpty ? tour.colonyName : tour.title),
                    style: const TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                    ),
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    tour.hasTour
                        ? (tour.district.isNotEmpty
                            ? l10n.vtTourDesc(tour.colonyName.isNotEmpty ? tour.colonyName : tour.title, tour.district)
                            : l10n.vtTourDescNoDistrict(tour.colonyName.isNotEmpty ? tour.colonyName : tour.title))
                        : (tour.district.isNotEmpty
                            ? l10n.vtExploreDesc(tour.colonyName.isNotEmpty ? tour.colonyName : tour.title, tour.district)
                            : l10n.vtExploreDescNoDistrict(tour.colonyName.isNotEmpty ? tour.colonyName : tour.title)),
                    style: TextStyle(
                      fontSize: 13,
                      color: Colors.white.withValues(alpha: 0.7),
                    ),
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 12),
                  if (tour.totalPlots > 0)
                    Text(
                      l10n.vtPlotsAvailable(tour.totalPlots),
                      style: TextStyle(
                        fontSize: 12,
                        color: Colors.white.withValues(alpha: 0.5),
                      ),
                    ),
                  const SizedBox(height: 30),
                  if (tour.hasTour)
                    SizedBox(
                      width: double.infinity,
                      height: 50,
                      child: ElevatedButton.icon(
                        onPressed: () async {
                          final uri = Uri.tryParse(tour.tourUrl);
                          if (uri != null &&
                              await launchUrl(uri, mode: LaunchMode.externalApplication)) {
                            return;
                          }
                          if (context.mounted) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(l10n.vtCouldNotOpen),
                              ),
                            );
                          }
                        },
                        icon: const Icon(Icons.play_arrow_rounded),
                        label: Text(l10n.vtOpenVirtualTour),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.accentColor,
                          foregroundColor: Colors.black,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(16),
                          ),
                          textStyle: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                  if (tour.hasTour) const SizedBox(height: 12),
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        // Colonies without a recorded tour link go straight
                        // to the real free site-visit booking.
                        Navigator.pop(context);
                        context.push('/book-site-visit');
                      },
                      icon: const Icon(Icons.directions_car_rounded),
                      label: Text(tour.hasTour ? l10n.vtOrBookVisit : l10n.vtBookVisit),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.accentColor,
                        foregroundColor: Colors.black,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(16),
                        ),
                        textStyle: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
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
}
