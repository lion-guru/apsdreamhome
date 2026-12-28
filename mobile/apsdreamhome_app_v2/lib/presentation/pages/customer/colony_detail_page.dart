import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/services/colony_service.dart';
import '../../../data/models/colony_model.dart';
import '../../widgets/app_widgets.dart';
import '../../widgets/amenity_chip.dart';
import '../ai/ai_chatbot_page.dart';

class ColonyDetailPage extends ConsumerWidget {
  final String colonyId;

  const ColonyDetailPage({super.key, required this.colonyId});

  void _shareColony(ColonyModel colony) {
    final l10n = AppLocalizations.current;
    final locationParts = [
      if (colony.district.isNotEmpty) colony.district,
      if (colony.state.isNotEmpty) colony.state,
    ];
    final locationText = locationParts.isNotEmpty
        ? locationParts.join(', ')
        : 'APS Dream Home';
    final message =
        '${l10n.shareColonyIntro(colony.name)}\n'
        '$locationText\n'
        '${colony.pricePerSqft > 0 ? l10n.sharePriceFrom(AppWidgets.formatCurrency(colony.pricePerSqft)) : ""}\n'
        '${l10n.sharePlotsLine(colony.availablePlots, colony.totalPlots)}\n'
        '${l10n.shareViewDetails('https://apsdreamhome.com/colonies/$colonyId')}';
    SharePlus.instance.share(ShareParams(text: message, subject: colony.name));
  }

  Future<void> _launchExternalUrl(
    BuildContext context,
    String? rawUrl, {
    String? unavailableMessage,
  }) async {
    final value = (rawUrl ?? '').trim();
    final uri = Uri.tryParse(value);
    final isHttp = uri != null && (uri.scheme == 'http' || uri.scheme == 'https');
    if (!isHttp) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(unavailableMessage ?? 'Link unavailable')),
        );
      }
      return;
    }
    try {
      final ok = await launchUrl(uri, mode: LaunchMode.externalApplication);
      if (!ok && context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(unavailableMessage ?? 'Could not open link')),
        );
      }
    } catch (_) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(unavailableMessage ?? 'Could not open link')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final colonyAsync = ref.watch(colonyProvider(colonyId));

    return Scaffold(
      body: colonyAsync.when(
        data: (colony) {
          if (colony == null) {
            return AppWidgets.emptyState(
              title: l10n.colonyNotFound,
              subtitle: l10n.colonyNotFoundHint,
            );
          }

          return CustomScrollView(
            slivers: [
              // App Bar with Image
              SliverAppBar(
                expandedHeight: 300,
                floating: false,
                pinned: true,
                actions: [
                  IconButton(
                    onPressed: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => AIChatbotPage(
                            contextType: 'colony',
                            contextId: int.tryParse(colonyId),
                            contextLabel: colony.name,
                          ),
                        ),
                      );
                    },
                    icon: const Icon(Icons.auto_awesome, color: Colors.white),
                    tooltip: l10n.askAiAboutColony,
                  ),
                  IconButton(
                    onPressed: () => _shareColony(colony),
                    icon: const Icon(Icons.share, color: Colors.white),
                    tooltip: l10n.shareColony,
                  ),
                ],
                flexibleSpace: FlexibleSpaceBar(
                  background: Stack(
                    fit: StackFit.expand,
                    children: [
                      // Hero backdrop: website-style navy gradient base
                      // (shows through when the colony photo is missing
                      // or fails to load, instead of a washed-out icon
                      // on the scaffold background).
                      Container(
                        decoration: const BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                            colors: [Color(0xFF1A1A2E), Color(0xFF16213E), Color(0xFF0F3460)],
                          ),
                        ),
                        child: colony.displayImages.isEmpty
                            ? const Center(
                                child: Icon(
                                  Icons.landscape_outlined,
                                  size: 56,
                                  color: Colors.white54,
                                ),
                              )
                            : const SizedBox.shrink(),
                      ),
                      // Background Image (only the colony's own photo;
                      // gradient above shows through on error/none)
                      if (colony.displayImages.isNotEmpty)
                        Image.network(
                          colony.displayImages.first,
                          fit: BoxFit.cover,
                          errorBuilder: (context, error, stackTrace) {
                            return const SizedBox.shrink();
                          },
                        ),

                      // Gradient Overlay
                      Container(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.topCenter,
                            end: Alignment.bottomCenter,
                            colors: [
                              Colors.transparent,
                              Colors.black.withValues(alpha: 0.7),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  title: Text(
                    colony.name,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 20,
                      fontWeight: FontWeight.bold,
                      shadows: [
                        Shadow(
                          color: Colors.black54,
                          blurRadius: 6,
                          offset: Offset(0, 1),
                        ),
                      ],
                    ),
                  ),
                ),
              ),

              // Content
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Header
                      Row(
                        children: [
                          AppWidgets.statusBadge(status: colony.status),
                          const SizedBox(width: 8),
                          if (colony.reraNumber != null)
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: AppTheme.successColor.withValues(
                                  alpha: 0.1,
                                ),
                                borderRadius: BorderRadius.circular(4),
                              ),
                              child: const Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    Icons.verified,
                                    size: 12,
                                    color: AppTheme.successColor,
                                  ),
                                  SizedBox(width: 4),
                                  Text(
                                    'RERA',
                                    style: TextStyle(
                                      fontSize: 10,
                                      color: AppTheme.successColor,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                        ],
                      ),

                      const SizedBox(height: 16),

                      // Location
                      AppWidgets.infoRow(
                        icon: Icons.location_on_outlined,
                        label: l10n.locationLabel,
                        value: [
                          if (colony.district.isNotEmpty) colony.district,
                          if (colony.state.isNotEmpty) colony.state,
                        ].join(', '),
                      ),

                      const SizedBox(height: 12),

                      // Price
                      AppWidgets.infoRow(
                        icon: Icons.currency_rupee,
                        label: l10n.priceLabel,
                        value:
                            '₹${colony.pricePerSqft.toStringAsFixed(0)} per sqft',
                      ),

                      // Block-wise starting rates (from actual plot rows)
                      if (colony.blockWisePricing != null &&
                          colony.blockWisePricing!.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        Text(
                          l10n.blockWisePricing,
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            color: Colors.grey.shade600,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Wrap(
                          spacing: 8,
                          runSpacing: 8,
                          children: colony.blockWisePricing!.entries.map((e) {
                            return Chip(
                              label: Text(
                                l10n.blockPriceLine(
                                    prettyBlockLabel(e.key), e.value.toStringAsFixed(0)),
                                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                              ),
                              backgroundColor: AppTheme.primaryColor.withValues(alpha: 0.08),
                              side: BorderSide(color: AppTheme.primaryColor.withValues(alpha: 0.25)),
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          l10n.premiumCornerNote,
                          style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                        ),
                      ],

                      const SizedBox(height: 24),

                      // Description
                      Text(
                        l10n.aboutThisColony,
                        style: Theme.of(context).textTheme.titleLarge?.copyWith(
                          fontWeight: FontWeight.bold,
                        ),
                      ),

                      const SizedBox(height: 8),

                      Text(
                        colony.description ?? l10n.noDescriptionAvailable,
                        style: TextStyle(
                          fontSize: 14,
                          color: Colors.grey.shade700,
                          height: 1.6,
                        ),
                      ),

                      const SizedBox(height: 24),

                      // Plot Statistics
                      Text(
                        l10n.plotAvailability,
                        style: Theme.of(context).textTheme.titleLarge?.copyWith(
                          fontWeight: FontWeight.bold,
                        ),
                      ),

                      const SizedBox(height: 16),

                      _buildPlotStats(context, colony),

                      const SizedBox(height: 24),

                      // Amenities
                      if (colony.amenities != null &&
                          colony.amenities!.isNotEmpty) ...[
                        Text(
                          l10n.amenitiesLabel,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 16),
                        Wrap(
                          spacing: 8,
                          runSpacing: 8,
                          children: colony.amenities!
                              .map((amenity) => AmenityChip(name: amenity))
                              .toList(),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Gallery Images
                      if (colony.galleryImagesData != null &&
                          colony.galleryImagesData!.isNotEmpty) ...[
                        Text(
                          l10n.toolLabel('Gallery'),
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 12),
                        SizedBox(
                          height: 150,
                          child: ListView.separated(
                            scrollDirection: Axis.horizontal,
                            itemCount: colony.galleryImagesData!.length,
                            separatorBuilder: (_, _) =>
                                const SizedBox(width: 12),
                            itemBuilder: (context, index) {
                              final imgUrl = colony.galleryImagesData![index];
                              return GestureDetector(
                                onTap: () => _showFullScreenImage(
                                    context, colony.galleryImagesData!, index),
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(12),
                                  child: Image.network(
                                    imgUrl,
                                    width: 200,
                                    height: 150,
                                    fit: BoxFit.cover,
                                    errorBuilder: (_, _, _) => Container(
                                      width: 200,
                                      height: 150,
                                      color: Colors.grey.shade200,
                                      child: const Icon(Icons.image,
                                          color: Colors.grey),
                                    ),
                                  ),
                                ),
                              );
                            },
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Layout / Master Plan
                      if (colony.displayLayoutImage != null) ...[
                        Text(
                          l10n.masterPlanLayout,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 12),
                        GestureDetector(
                          onTap: () => _showFullScreenImage(
                              context, [colony.displayLayoutImage!], 0),
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(12),
                            child: Image.network(
                              colony.displayLayoutImage!,
                              height: 250,
                              width: double.infinity,
                              fit: BoxFit.cover,
                              errorBuilder: (context, error, stackTrace) {
                                return Container(
                                  height: 250,
                                  color: Colors.grey.shade200,
                                  child: const Center(
                                    child: Icon(Icons.map_outlined,
                                        size: 60, color: Colors.grey),
                                  ),
                                );
                              },
                            ),
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Master Plan (fallback from old field)
                      if (colony.masterPlanImage != null &&
                          colony.displayLayoutImage == null) ...[
                        Text(
                          l10n.masterPlan,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 16),
                        GestureDetector(
                          onTap: () {
                            // Show full screen master plan
                          },
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(12),
                            child: Image.network(
                              colony.masterPlanImage!,
                              height: 200,
                              width: double.infinity,
                              fit: BoxFit.cover,
                              errorBuilder: (context, error, stackTrace) {
                                return Container(
                                  height: 200,
                                  color: Colors.grey.shade200,
                                  child: const Center(
                                    child: Icon(
                                      Icons.map_outlined,
                                      size: 60,
                                      color: Colors.grey,
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
                        ),
                        const SizedBox(height: 8),
                        Center(
                          child: TextButton.icon(
                            onPressed: () => context.push(
                              '/colony-plots/$colonyId',
                              extra: {'colonyName': colony.name},
                            ),
                            icon: const Icon(Icons.grid_view),
                            label: Text(l10n.viewPlotGrid),
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Video Tour
                      if (colony.youtubeVideoUrl != null &&
                          colony.youtubeVideoUrl!.isNotEmpty) ...[
                        Text(
                          l10n.videoTour,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 12),
                        GestureDetector(
                          onTap: () => _launchExternalUrl(
                            context,
                            colony.youtubeVideoUrl,
                          ),
                          child: Container(
                            height: 200,
                            decoration: BoxDecoration(
                              color: Colors.black87,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Center(
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(Icons.play_circle_fill,
                                      size: 64, color: Colors.white),
                                  const SizedBox(height: 8),
                                  Text(l10n.watchVideoTour,
                                      style: const TextStyle(
                                          color: Colors.white, fontSize: 16)),
                                ],
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Virtual Tour
                      if (colony.virtualTourUrl != null &&
                          colony.virtualTourUrl!.isNotEmpty) ...[
                        SizedBox(
                          width: double.infinity,
                          child: OutlinedButton.icon(
                            onPressed: () => _launchExternalUrl(
                              context,
                              colony.virtualTourUrl,
                            ),
                            icon: const Icon(Icons.view_in_ar),
                            label: Text(l10n.exploreVirtualTour),
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.all(16),
                            ),
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Documents
                      if (colony.brochurePath != null &&
                          colony.brochurePath!.isNotEmpty) ...[
                        Text(
                          l10n.documentsLabel,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 12),
                        _buildDocumentTile(
                          context,
                          icon: Icons.picture_as_pdf,
                          title: l10n.downloadBrochure,
                          onTap: () => _launchExternalUrl(
                            context,
                            colony.brochurePath,
                            unavailableMessage: l10n.invalidPdfFile,
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Location on Map
                      if (colony.directionsUrl != null) ...[
                        Text(
                          l10n.locationLabel,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 12),
                        SizedBox(
                          width: double.infinity,
                          child: OutlinedButton.icon(
                            onPressed: () => _launchExternalUrl(
                              context,
                              colony.directionsUrl,
                            ),
                            icon: const Icon(Icons.directions),
                            label: Text(l10n.getDirections),
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.all(16),
                            ),
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Nearby Places
                      if (colony.nearbyPlacesList.isNotEmpty) ...[
                        Text(
                          l10n.nearbyPlaces,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 12),
                        Wrap(
                          spacing: 8,
                          runSpacing: 8,
                          children: colony.nearbyPlacesList.map((place) {
                            return Chip(
                              avatar: const Icon(
                                Icons.place_outlined,
                                color: AppTheme.primaryColor,
                                size: 18,
                              ),
                              label: Text(place),
                              backgroundColor: AppTheme.primaryColor.withValues(
                                alpha: 0.1,
                              ),
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 24),
                      ],

                      // Contact
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: AppTheme.primaryColor.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                const Icon(
                                  Icons.support_agent,
                                  color: AppTheme.primaryColor,
                                ),
                                const SizedBox(width: 8),
                                Text(
                                  l10n.needHelp,
                                  style: Theme.of(context).textTheme.titleMedium
                                      ?.copyWith(
                                        fontWeight: FontWeight.bold,
                                        color: AppTheme.primaryColor,
                                      ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            Text(
                              l10n.teamAvailable247,
                              style: TextStyle(color: Colors.grey.shade700),
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () => launchUrl(
                                      Uri.parse('tel:+919277121112'),
                                    ),
                                    icon: const Icon(Icons.phone_outlined),
                                    label: Text(l10n.callLabel),
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: ElevatedButton.icon(
                                    onPressed: () => launchUrl(
                                      Uri.parse(
                                        'https://wa.me/919277121112?text=${Uri.encodeComponent(l10n.whatsappInterestMessage)}',
                                      ),
                                      mode: LaunchMode.externalApplication,
                                    ),
                                    icon: const Icon(Icons.chat_outlined),
                                    label: const Text('WhatsApp'),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),

              // Bottom Padding
              const SliverToBoxAdapter(child: SizedBox(height: 100)),
            ],
          );
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, stack) => AppWidgets.errorWidget(
          message: error.toString(),
          onRetry: () => ref.refresh(colonyProvider(colonyId)),
        ),
      ),

      // Bottom Action Bar
      bottomNavigationBar: colonyAsync.when(
        data: (colony) {
          if (colony == null) return const SizedBox.shrink();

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
                          colony.minPlotPrice > 0
                              ? l10n.startingFrom
                              : l10n.rateFrom,
                          style: TextStyle(
                            fontSize: 12,
                            color: Colors.grey.shade600,
                          ),
                        ),
                        AppWidgets.priceTag(
                          amount: colony.minPlotPrice > 0
                              ? colony.minPlotPrice
                              : colony.pricePerSqft,
                          prefix: '₹',
                          style: const TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                            color: AppTheme.primaryColor,
                          ),
                        ),
                        if (colony.minPlotPrice <= 0)
                          Text('/sq.ft',
                              style: TextStyle(
                                  fontSize: 10,
                                  color: Colors.grey.shade500)),
                      ],
                    ),
                  ),
                  const SizedBox(width: 16),
                  SizedBox(
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: colony.availablePlots > 0
                          ? () => context.push(
                              '/colony-plots/$colonyId',
                              extra: {'colonyName': colony.name},
                            )
                          : null,
                      icon: const Icon(Icons.grid_view),
                      label: Text(
                        colony.availablePlots > 0
                            ? l10n.viewPlots(colony.availablePlots)
                            : l10n.soldOut,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          );
        },
        loading: () => const SizedBox.shrink(),
        error: (error, stack) => const SizedBox.shrink(),
      ),
    );
  }

  void _showFullScreenImage(
      BuildContext context, List<String> images, int initialIndex) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => _FullScreenImageViewer(
          images: images,
          initialIndex: initialIndex,
        ),
      ),
    );
  }

  Widget _buildDocumentTile(
    BuildContext context, {
    required IconData icon,
    required String title,
    required VoidCallback onTap,
  }) {
    return ListTile(
      leading: Icon(icon, color: AppTheme.primaryColor),
      title: Text(title),
      trailing: const Icon(Icons.download_outlined),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(8),
        side: BorderSide(color: Colors.grey.shade300),
      ),
      onTap: onTap,
    );
  }

  Widget _buildPlotStats(BuildContext context, ColonyModel colony) {
    final l10n = AppLocalizations.of(context);
    final stats = [
      {
        'label': l10n.availableLabel,
        'count': colony.availablePlots,
        'color': AppTheme.plotAvailable,
      },
      {
        'label': l10n.holdLabel,
        'count': colony.holdPlots,
        'color': AppTheme.plotHold,
      },
      {
        'label': l10n.bookedLabel,
        'count': colony.bookedPlots,
        'color': AppTheme.plotBooked,
      },
      {
        'label': l10n.soldLabel,
        'count': colony.soldPlots,
        'color': AppTheme.plotSold,
      },
    ];

    return Row(
      children: stats.map((stat) {
        return Expanded(
          child: Container(
            margin: const EdgeInsets.only(right: 8),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: (stat['color'] as Color).withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: (stat['color'] as Color).withValues(alpha: 0.3),
              ),
            ),
            child: Column(
              children: [
                Text(
                  stat['count'].toString(),
                  style: TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.bold,
                    color: stat['color'] as Color,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  stat['label'] as String,
                  style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                ),
              ],
            ),
          ),
        );
      }).toList(),
    );
  }
}

class _FullScreenImageViewer extends StatefulWidget {
  final List<String> images;
  final int initialIndex;

  const _FullScreenImageViewer({
    required this.images,
    this.initialIndex = 0,
  });

  @override
  State<_FullScreenImageViewer> createState() => _FullScreenImageViewerState();
}

class _FullScreenImageViewerState extends State<_FullScreenImageViewer> {
  late PageController _pageController;
  late int _currentIndex;

  @override
  void initState() {
    super.initState();
    _currentIndex = widget.initialIndex;
    _pageController = PageController(initialPage: widget.initialIndex);
  }

  @override
  void dispose() {
    _pageController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        title: Text(
          '${_currentIndex + 1} / ${widget.images.length}',
          style: const TextStyle(fontSize: 16),
        ),
      ),
      body: PageView.builder(
        controller: _pageController,
        itemCount: widget.images.length,
        onPageChanged: (index) {
          setState(() => _currentIndex = index);
        },
        itemBuilder: (context, index) {
          return InteractiveViewer(
            minScale: 0.5,
            maxScale: 4.0,
            child: Center(
              child: Image.network(
                widget.images[index],
                fit: BoxFit.contain,
                errorBuilder: (_, _, _) => const Icon(
                  Icons.broken_image,
                  color: Colors.white54,
                  size: 80,
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}
