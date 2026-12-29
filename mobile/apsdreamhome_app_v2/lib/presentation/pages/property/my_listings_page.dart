import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/logger.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/parse_helpers.dart';
import '../customer/post_property_page.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

/// Provider to fetch user's posted properties
final myListingsProvider = FutureProvider<List<Map<String, dynamic>>>((ref) async {
  try {
    final api = ApiService();
    final response = await api.get(AppConstants.myListingsEndpoint);
    // Backend returns {success, listings:[...]} at the top level.
    final raw = (response['listings'] as List?) ??
        (response['data'] is List ? response['data'] as List : null);
    if (raw != null) {
      return raw
          .whereType<Map<dynamic, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    }
    return [];
  } catch (e) {
    AppLogger.error('Error fetching my listings', e);
    return [];
  }
});

class MyListingsPage extends ConsumerStatefulWidget {
  const MyListingsPage({super.key});

  @override
  ConsumerState<MyListingsPage> createState() => _MyListingsPageState();
}

class _MyListingsPageState extends ConsumerState<MyListingsPage> {
  Future<void> _deleteListing(Map<String, dynamic> listing) async {
    final id = parseInt(listing['id']);
    final title = (listing['name'] ?? listing['title'] ?? 'listing').toString();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(AppLocalizations.of(ctx).deleteListingTitle),
        content: Text(AppLocalizations.of(ctx).deleteListingBody(title)),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: Text(AppLocalizations.of(ctx).cancelLabel)),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            child: Text(AppLocalizations.of(ctx).deleteLabel),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    try {
      final api = ApiService();
      final res = await api.delete('/properties/owner-listing/$id');
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(AppLocalizations.of(context).listingDeletedMessage),
          backgroundColor: Colors.green,
        ));
        ref.invalidate(myListingsProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? AppLocalizations.of(context).couldNotDeleteListing),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).couldNotDeleteWithError(e.toString())), backgroundColor: Colors.red),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final listingsAsync = ref.watch(myListingsProvider);
    final user = ref.watch(authProvider);

    if (user == null) {
      return _buildLoginRequired();
    }

    return Scaffold(
      backgroundColor: const Color(0xFF0f172a),
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).myListingsTitle),
        backgroundColor: const Color(0xFF0f172a),
        foregroundColor: Colors.white,
        elevation: 0,
        actions: [
          listingsAsync.when(
            data: (listings) => Center(
              child: Padding(
                padding: const EdgeInsets.only(right: 16),
                child: Text(
                  AppLocalizations.of(context).totalCount('${listings.length}'),
                  style: const TextStyle(color: Colors.white54, fontSize: 14),
                ),
              ),
            ),
        loading: () => const SizedBox.shrink(),
        error: (_, _) => const SizedBox.shrink(),
          ),
        ],
      ),
      body: listingsAsync.when(
        data: (listings) {
          if (listings.isEmpty) return _buildEmptyState();
          return RefreshIndicator(
            onRefresh: () async => ref.refresh(myListingsProvider),
            color: AppTheme.accentColor,
            backgroundColor: const Color(0xFF1e293b),
            child: ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: listings.length,
              itemBuilder: (context, index) => _ListingCard(
                listing: listings[index],
                onEdit: () async {
                  await Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) =>
                          PostPropertyPage(listing: listings[index]),
                    ),
                  );
                  if (mounted) ref.invalidate(myListingsProvider);
                },
                onDelete: () => _deleteListing(listings[index]),
              ),
            ),
          );
        },
        loading: () => const Center(
          child: CircularProgressIndicator(color: AppTheme.accentColor),
        ),
        error: (err, _) => Center(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              const Icon(Icons.error_outline, size: 48, color: Colors.red),
              const SizedBox(height: 12),
              Text(
                AppLocalizations.of(context).failedToLoadListings,
                style: const TextStyle(color: Colors.white70, fontSize: 16),
              ),
              const SizedBox(height: 16),
              ElevatedButton(
                onPressed: () => ref.refresh(myListingsProvider),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.accentColor,
                  foregroundColor: Colors.black,
                ),
                child: Text(AppLocalizations.of(context).retryLabel),
              ),
            ],
          ),
        ),
      ),
      // SafeArea-style bottom offset: on gesture-nav devices the default
      // FAB slot sat under the system gesture bar and clipped the label
      // (screenshot IMG-09). Extra clearance is harmless when the
      // Scaffold already insets.
      floatingActionButton: Padding(
        padding: EdgeInsets.only(
            bottom: MediaQuery.of(context).padding.bottom + 8),
        child: FloatingActionButton.extended(
          onPressed: () => context.push('/post-property'),
          backgroundColor: AppTheme.accentColor,
          foregroundColor: Colors.black,
          icon: const Icon(Icons.add),
          label: Text(
            AppLocalizations.of(context).postProperty,
            style: const TextStyle(fontWeight: FontWeight.w600),
          ),
        ),
      ),
    );
  }

  Widget _buildLoginRequired() {
    return Scaffold(
      backgroundColor: const Color(0xFF0f172a),
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).myListingsTitle),
        backgroundColor: const Color(0xFF0f172a),
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: const Color(0xFF1e293b),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: const Color(0xFF334155)),
                ),
                child: Column(
                  children: [
                    const Icon(
                      Icons.lock_outline,
                      size: 56,
                      color: AppTheme.accentColor,
                    ),
                    const SizedBox(height: 20),
                    Text(
                      AppLocalizations.of(context).loginRequiredTitle,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      AppLocalizations.of(context).loginToManageListingsMessage,
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: Colors.white54, fontSize: 14),
                    ),
                    const SizedBox(height: 28),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: () => context.push('/login'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.accentColor,
                          foregroundColor: Colors.black,
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        child: Text(
                          AppLocalizations.of(context).loginLabel,
                          style: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: const Color(0xFF1e293b),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: const Color(0xFF334155)),
              ),
              child: Column(
                children: [
                  const Icon(
                    Icons.home_work_outlined,
                    size: 64,
                    color: Colors.white38,
                  ),
                  const SizedBox(height: 20),
                  Text(
                    AppLocalizations.of(context).noListingsYetTitle,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 22,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    AppLocalizations.of(context).noListingsYetMessage,
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: Colors.white54, fontSize: 14),
                  ),
                  const SizedBox(height: 28),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton.icon(
                      onPressed: () => context.push('/post-property'),
                      icon: const Icon(Icons.add),
                      label: Text(
                        AppLocalizations.of(context).postYourFirstProperty,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.accentColor,
                        foregroundColor: Colors.black,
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
          ],
        ),
      ),
    );
  }
}

class _ListingCard extends StatelessWidget {
  final Map<String, dynamic> listing;
  final VoidCallback? onEdit;
  final VoidCallback? onDelete;

  const _ListingCard({required this.listing, this.onEdit, this.onDelete});

  String _timeAgo(String? dateStr) {
    if (dateStr == null || dateStr.isEmpty) return '';
    final l10n = AppLocalizations.current;
    try {
      final date = DateTime.parse(dateStr);
      final diff = DateTime.now().difference(date);
      if (diff.inDays > 365) return l10n.yearsAgoShort((diff.inDays / 365).floor());
      if (diff.inDays > 30) return l10n.monthsAgoShort((diff.inDays / 30).floor());
      if (diff.inDays > 0) return l10n.daysAgoShort(diff.inDays);
      if (diff.inHours > 0) return l10n.hoursAgoShort(diff.inHours);
      if (diff.inMinutes > 0) return l10n.minutesAgoShort(diff.inMinutes);
      return l10n.justNow;
    } catch (_) {
      return '';
    }
  }

  String _formatPrice(dynamic price) {
    if (price == null) return AppLocalizations.current.priceOnRequest;
    final p = double.tryParse(price.toString()) ?? 0;
    if (p >= 10000000) return '\u20B9${(p / 10000000).toStringAsFixed(2)} Cr';
    if (p >= 100000) return '\u20B9${(p / 100000).toStringAsFixed(2)} L';
    if (p >= 1000) return '\u20B9${(p / 1000).toStringAsFixed(0)} K';
    return '\u20B9${p.toStringAsFixed(0)}';
  }

  @override
  Widget build(BuildContext context) {
    final title = listing['title']?.toString() ?? AppLocalizations.of(context).untitledProperty;
    final location = listing['location']?.toString() ??
        listing['address']?.toString() ??
        '';
    final price = listing['price'];
    final isFeatured = listing['is_featured'] == true ||
        listing['is_featured'] == 1;
    final isPremium =
        listing['is_premium'] == true || listing['is_premium'] == 1;
    final isUrgent =
        listing['is_urgent'] == true || listing['is_urgent'] == 1;
    final createdAt = listing['created_at']?.toString();
    final imageUrl = listing['main_image']?.toString() ??
        listing['image']?.toString() ??
        listing['image_url']?.toString() ??
        '';
    final propertyId = listing['id']?.toString() ?? '';
    final status = listing['status']?.toString() ?? 'active';
    final views = listing['views'] ?? 0;
    final inquiries = parseInt(listing['inquiries']);
    final boostExpires =
        DateTime.tryParse('${listing['boost_expires_at'] ?? ''}'.replaceFirst(' ', 'T'));
    final boostActive = boostExpires != null && boostExpires.isAfter(DateTime.now());

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: const Color(0xFF1e293b),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFF334155)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Image + badges row
          Stack(
            children: [
              ClipRRect(
                borderRadius:
                    const BorderRadius.vertical(top: Radius.circular(16)),
                child: imageUrl.isNotEmpty
                    ? Image.network(
                        imageUrl,
                        height: 180,
                        width: double.infinity,
                        fit: BoxFit.cover,
                        errorBuilder: (_, _, _) => Container(
                          height: 180,
                          color: const Color(0xFF0f172a),
                          child: const Center(
                            child: Icon(
                              Icons.home_outlined,
                              size: 48,
                              color: Colors.white24,
                            ),
                          ),
                        ),
                      )
                    : Container(
                        height: 180,
                        color: const Color(0xFF0f172a),
                        child: const Center(
                          child: Icon(
                            Icons.home_outlined,
                            size: 48,
                            color: Colors.white24,
                          ),
                        ),
                      ),
              ),
              // Status badge
              Positioned(
                top: 12,
                left: 12,
                child: Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    // Real user_properties statuses: pending / verified /
                    // approved / rejected / sold. Live ones are green.
                    color: (status.toLowerCase() == 'verified' ||
                            status.toLowerCase() == 'approved' ||
                            status.toLowerCase() == 'active')
                        ? AppTheme.successColor
                        : status.toLowerCase() == 'rejected'
                            ? Colors.red
                            : status.toLowerCase() == 'sold'
                                ? Colors.grey
                                : AppTheme.warningColor,
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    statusLabel(AppLocalizations.of(context), status),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ),
              // Views
              Positioned(
                top: 12,
                right: 12,
                child: Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: Colors.black.withValues(alpha: 0.6),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.visibility_outlined,
                          size: 14, color: Colors.white70),
                      const SizedBox(width: 4),
                      Text(
                        '$views',
                        style: const TextStyle(
                            color: Colors.white70, fontSize: 12),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          // Content
          Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Title
                Text(
                  title,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 17,
                    fontWeight: FontWeight.w600,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 6),
                // Location
                if (location.isNotEmpty)
                  Row(
                    children: [
                      const Icon(Icons.location_on_outlined,
                          size: 14, color: Colors.white38),
                      const SizedBox(width: 4),
                      Expanded(
                        child: Text(
                          location,
                          style: const TextStyle(
                              color: Colors.white54, fontSize: 13),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ],
                  ),
                const SizedBox(height: 10),
                // Price
                Text(
                  _formatPrice(price),
                  style: const TextStyle(
                    color: AppTheme.accentColor,
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 10),
                // Badges row
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    if (isFeatured)
                      _Badge(
                        label: AppLocalizations.of(context).featuredLabel,
                        color: const Color(0xFFf59e0b),
                        icon: Icons.trending_up,
                      ),
                    if (isPremium)
                      _Badge(
                        label: AppLocalizations.of(context).premiumLabel,
                        color: const Color(0xFF8b5cf6),
                        icon: Icons.star,
                      ),
                    if (isUrgent)
                      _Badge(
                        label: AppLocalizations.of(context).urgentLabel,
                        color: const Color(0xFFef4444),
                        icon: Icons.priority_high,
                      ),
                    if (boostActive)
                      _Badge(
                        label: AppLocalizations.of(context).boostedTillLabel(
                            '${boostExpires.day}/${boostExpires.month}/${boostExpires.year}'),
                        color: const Color(0xFF0ea5e9),
                        icon: Icons.rocket_launch_outlined,
                      ),
                    if (inquiries > 0)
                      _Badge(
                        label: AppLocalizations.of(context).inquiriesCountLabel('$inquiries'),
                        color: const Color(0xFF22c55e),
                        icon: Icons.chat_bubble_outline_rounded,
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                // Time + action row
                Row(
                  children: [
                    if (createdAt != null)
                      Text(
                        AppLocalizations.of(context).postedTimeAgo(_timeAgo(createdAt)),
                        style: const TextStyle(
                            color: Colors.white38, fontSize: 12),
                      ),
                    const Spacer(),
                    if (onEdit != null)
                      IconButton(
                        tooltip: AppLocalizations.of(context).editListingTooltip,
                        onPressed: onEdit,
                        icon: const Icon(Icons.edit_outlined,
                            size: 19, color: Colors.white70),
                      ),
                    if (onDelete != null)
                      IconButton(
                        tooltip: AppLocalizations.of(context).deleteListingTooltip,
                        onPressed: onDelete,
                        icon: const Icon(Icons.delete_outline_rounded,
                            size: 19, color: Colors.redAccent),
                      ),
                    // Boost button
                    OutlinedButton.icon(
                      onPressed: () {
                        if (propertyId.isNotEmpty) {
                          context.push('/listing-packages/$propertyId');
                        }
                      },
                      icon: const Icon(Icons.rocket_launch_outlined,
                          size: 16, color: AppTheme.accentColor),
                      label: Text(
                        AppLocalizations.of(context).boostLabel,
                        style: const TextStyle(
                          color: AppTheme.accentColor,
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      style: OutlinedButton.styleFrom(
                        side: const BorderSide(
                            color: AppTheme.accentColor, width: 1),
                        padding: const EdgeInsets.symmetric(
                            horizontal: 14, vertical: 8),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8),
                        ),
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
  }
}

class _Badge extends StatelessWidget {
  final String label;
  final Color color;
  final IconData icon;

  const _Badge({
    required this.label,
    required this.color,
    required this.icon,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.15),
        borderRadius: BorderRadius.circular(6),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 12, color: color),
          const SizedBox(width: 4),
          Text(
            label,
            style: TextStyle(
              color: color,
              fontSize: 11,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}

