import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../core/services/api_service.dart';
import '../../../core/services/cache_service.dart';

class MarketingHubPage extends ConsumerStatefulWidget {
  const MarketingHubPage({super.key});

  @override
  ConsumerState<MarketingHubPage> createState() => _MarketingHubPageState();
}

class _MarketingHubPageState extends ConsumerState<MarketingHubPage> {
  bool _loading = true;
  String _selectedCategory = 'All';
  // Starts empty: filled from the signed-in user / API response only.
  // Previously a fake phone (+91 9876543210) and referral code (APS001)
  // were baked in and printed onto shareable posters.
  Map<String, dynamic> _associate = {
    'name': '',
    'phone': '',
    'referral_code': ''
  };
  List<Map<String, dynamic>> _posters = [];

  // Derived from loaded posters (backend categories are e.g. Colony /
  // Site Visit — the old hardcoded labels never matched any poster).
  List<String> get _categories {
    final seen = <String>{};
    for (final p in _posters) {
      final c = (p['category'] ?? '').toString().trim();
      if (c.isNotEmpty) seen.add(c);
    }
    return ['All', ...seen];
  }

  @override
  void initState() {
    super.initState();
    _loadPosters();
  }

  void _applySignedInAssociate() {
    final user = ref.read(authProvider);
    if (user == null) return;
    _associate = {
      'name': user.name,
      'phone': user.phone ?? '',
      'referral_code': user.referralCode ?? '',
    };
  }

  Future<void> _loadPosters() async {
    _applySignedInAssociate();
    // 1. Load from cache first for instant UI
    final cached = await CacheService().getCachedPosters();
    if (cached != null && cached.isNotEmpty && mounted) {
      setState(() {
        _posters = List<Map<String, dynamic>>.from(cached);
        _loading = false;
      });
    }

    // 2. Fetch live from API
    try {
      final api = ApiService();
      final res = await api.get('/associate/posters');
      if (res['success'] == true && res['data'] != null && mounted) {
        final data = res['data'] as Map<String, dynamic>;
        final postersList = (data['posters'] as List? ?? [])
            .map((e) => Map<String, dynamic>.from(e as Map))
            .toList();

        setState(() {
          if (data['associate'] != null) {
            _associate = Map<String, dynamic>.from(data['associate'] as Map);
          }
          _posters = postersList;
          _loading = false;
        });

        // Save to cache
        await CacheService().cachePosters(postersList);
        return;
      }
    } catch (_) {
      // Offline/error: keep cached posters if any; otherwise the honest
      // empty state shows. (Previously invented fallback posters with
      // unverified claims — 'RERA-Approved ₹1,199', '100% Legal &
      // Mutation Guarantee', subsidy/gold-coin offers — were fabricated.)
    }

    if (mounted) {
      setState(() => _loading = false);
    }
  }

  Future<void> _shareOnWhatsApp(String text) async {
    final encoded = Uri.encodeComponent(text);
    final whatsappUri = Uri.parse('whatsapp://send?text=$encoded');
    final webWhatsappUri = Uri.parse('https://wa.me/?text=$encoded');

    try {
      if (await canLaunchUrl(whatsappUri)) {
        await launchUrl(whatsappUri);
      } else {
        await launchUrl(webWhatsappUri, mode: LaunchMode.externalApplication);
      }
    } catch (_) {
      await Clipboard.setData(ClipboardData(text: text));
      if (mounted) {
        final l10n = AppLocalizations.of(context);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.assocMarketingWhatsAppFail),
            backgroundColor: Colors.green,
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final filtered = _selectedCategory == 'All'
        ? _posters
        : _posters
            .where((p) =>
                (p['category'] ?? '').toString().toLowerCase() ==
                _selectedCategory.toLowerCase())
            .toList();

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.assocMarketingTitle),
        backgroundColor: const Color(0xFF0D6EFD),
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _loadPosters,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  // Associate Branding Banner
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Color(0xFF0D6EFD), Color(0xFF0DCAF0)],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius: BorderRadius.circular(16),
                      boxShadow: [
                        BoxShadow(
                          color: const Color(0xFF0D6EFD).withValues(alpha: 0.3),
                          blurRadius: 10,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const CircleAvatar(
                              backgroundColor: Colors.white,
                              radius: 24,
                              child: Icon(Icons.person, color: Color(0xFF0D6EFD), size: 28),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    ((_associate['name']?.toString().isNotEmpty ?? false)
                                        ? _associate['name'].toString()
                                        : l10n.roleAssociate),
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                  Text(
                                    [
                                      if ((_associate['phone']?.toString().isNotEmpty ?? false))
                                        '📱 ${_associate['phone']}',
                                      if ((_associate['referral_code']?.toString().isNotEmpty ?? false))
                                        'Ref: ${_associate['referral_code']}',
                                    ].join(' | '),
                                    style: const TextStyle(color: Colors.white70, fontSize: 13),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Text(
                          l10n.assocMarketingBanner,
                          style: const TextStyle(color: Colors.white, fontSize: 13, height: 1.3),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 16),

                  // Category Filter Chips
                  SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: _categories.map((cat) {
                        final isSel = _selectedCategory == cat;
                        return Padding(
                          padding: const EdgeInsets.only(right: 8),
                          child: FilterChip(
                            label: Text(cat == 'All' ? l10n.filterAll : cat),
                            selected: isSel,
                            selectedColor: const Color(0xFF0D6EFD),
                            labelStyle: TextStyle(
                              color: isSel ? Colors.white : Colors.black87,
                              fontWeight: isSel ? FontWeight.bold : FontWeight.normal,
                              fontSize: 12,
                            ),
                            backgroundColor: Colors.grey.shade100,
                            onSelected: (val) {
                              setState(() => _selectedCategory = cat);
                            },
                          ),
                        );
                      }).toList(),
                    ),
                  ),

                  const SizedBox(height: 16),

                  // Posters List
                  if (filtered.isEmpty)
                    Center(
                      child: Padding(
                        padding: const EdgeInsets.all(32),
                        child: Text(l10n.assocMarketingEmptyCategory),
                      ),
                    )
                  else
                    ...filtered.map((poster) => _buildPosterCard(poster)),
                ],
              ),
            ),
    );
  }

  Widget _buildPosterCard(Map<String, dynamic> poster) {
    final l10n = AppLocalizations.of(context);
    final String title = (poster['title'] ?? l10n.assocMarketingFallbackTitle).toString();
    final String badge = (poster['badge'] ?? l10n.assocMarketingFallbackBadge).toString();
    final String headline = (poster['headline'] ?? '').toString();
    final String imageUrl = (poster['image_url'] ?? '').toString();
    final String caption = (poster['caption'] ?? '').toString();

    return Card(
      margin: const EdgeInsets.only(bottom: 20),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      elevation: 3,
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Banner Image with Badge
          Stack(
            children: [
              CachedNetworkImage(
                imageUrl: imageUrl,
                height: 190,
                width: double.infinity,
                fit: BoxFit.cover,
                placeholder: (c, u) => Container(
                  height: 190,
                  color: Colors.grey.shade200,
                  child: const Center(child: CircularProgressIndicator()),
                ),
                errorWidget: (c, u, e) => Container(
                  height: 190,
                  color: const Color(0xFF0D6EFD).withValues(alpha: 0.1),
                  child: const Icon(Icons.apartment_rounded, size: 50, color: Color(0xFF0D6EFD)),
                ),
              ),
              Positioned(
                top: 12,
                left: 12,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: Colors.black.withValues(alpha: 0.75),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    badge,
                    style: const TextStyle(
                      color: Colors.amber,
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ),
            ],
          ),

          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 4),
                Text(
                  headline,
                  style: TextStyle(
                    fontSize: 13,
                    color: Colors.blue.shade700,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 12),

                // Caption Preview Box
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade50,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.grey.shade200),
                  ),
                  child: Text(
                    caption,
                    maxLines: 4,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 12, height: 1.4, color: Colors.black87),
                  ),
                ),
                const SizedBox(height: 16),

                // Action Buttons
                Row(
                  children: [
                    Expanded(
                      flex: 2,
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF25D366),
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        onPressed: () => _shareOnWhatsApp(caption),
                        icon: const Icon(Icons.share, size: 18),
                        label: Text(
                          l10n.assocMarketingShareWhatsApp,
                          style: const TextStyle(fontWeight: FontWeight.bold),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton(
                      icon: const Icon(Icons.copy_rounded, color: Colors.grey),
                      tooltip: l10n.assocMarketingCopyText,
                      onPressed: () {
                        Clipboard.setData(ClipboardData(text: caption));
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(l10n.assocMarketingCopied),
                            backgroundColor: Colors.black87,
                            duration: const Duration(seconds: 2),
                          ),
                        );
                      },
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
