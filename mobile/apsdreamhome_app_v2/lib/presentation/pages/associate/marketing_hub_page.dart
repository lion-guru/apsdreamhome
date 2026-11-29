import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:cached_network_image/cached_network_image.dart';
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
  Map<String, dynamic> _associate = {
    'name': 'APS Associate',
    'phone': '+91 9876543210',
    'referral_code': 'APS001'
  };
  List<Map<String, dynamic>> _posters = [];

  final List<String> _categories = [
    'All',
    'Township Launch',
    'Site Visit Offer',
    'Green Energy',
    'Festive Special'
  ];

  @override
  void initState() {
    super.initState();
    _loadPosters();
  }

  Future<void> _loadPosters() async {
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
      // Use fallback posters if offline or error
      if (_posters.isEmpty && mounted) {
        _loadFallbackPosters();
      }
    }

    if (mounted) {
      setState(() => _loading = false);
    }
  }

  void _loadFallbackPosters() {
    final user = ref.read(authProvider);
    final name = user?.name ?? 'APS Associate';
    final phone = user?.phone ?? '+91 9876543210';
    final refCode = 'APS${user?.id.toString() ?? '101'}';

    _associate = {'name': name, 'phone': phone, 'referral_code': refCode};

    _posters = [
      {
        'id': 1,
        'title': 'Ganga Township — Gorakhpur Airport Express',
        'category': 'Township Launch',
        'badge': 'Exclusive Launch',
        'headline': 'Own a RERA-Approved Villa Plot at ₹1,199/sq.ft.',
        'image_url':
            'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?auto=format&fit=crop&w=800&q=80',
        'caption':
            '🏡 *APS Dream Home — Ganga Township (Gorakhpur Airport Road)*\n\n✨ 100% Legal & Mutation Guarantee\n✨ 40 ft Wide Main Roads + Security Gate\n✨ Free AC Car Site Visit This Weekend!\n\n📞 Call/WhatsApp: $name ($phone)\n🌐 Referral Code: $refCode\n🔗 https://apsdreamhome.com/projects'
      },
      {
        'id': 2,
        'title': 'Complimentary VIP AC Car Site Visit',
        'category': 'Site Visit Offer',
        'badge': 'Free Pickup & Drop',
        'headline': 'Free Home/Station Pickup in Chauffeur-Driven AC Car',
        'image_url':
            'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&w=800&q=80',
        'caption':
            '🚗 *Plan Your Family Site Visit in Luxury with APS Dream Home!*\n\nGet FREE AC Car pickup from Gorakhpur Junction, Mohaddipur, or Airport.\n\nBook your slot today with:\n👤 $name\n📱 $phone'
      },
      {
        'id': 3,
        'title': 'PM Surya Ghar Solar Ready Plots',
        'category': 'Green Energy',
        'badge': 'Save ₹1.08 Lakhs',
        'headline': 'Get up to ₹1,08,000 Govt Solar Rooftop Subsidy',
        'image_url':
            'https://images.unsplash.com/photo-1509391365360-2e959784a276?auto=format&fit=crop&w=800&q=80',
        'caption':
            '☀️ *PM Surya Ghar Muft Bijli Yojana + APS Dream Home!*\n\nBuild your dream home with 0 Electricity Bills. Central + UP Govt subsidy up to ₹1,08,000.\n\nContact your trusted advisor:\n$name | $phone'
      },
      {
        'id': 4,
        'title': 'Diwali / Shubh Muhurat Plots',
        'category': 'Festive Special',
        'badge': 'Festive Bonanza',
        'headline': 'Instant Gold Coin on Every Plot Registry',
        'image_url':
            'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=800&q=80',
        'caption':
            '🪔 *Shubh Muhurat Investment with APS Dream Home*\n\nBook your dream plot and get assured Gold Coin on registry.\n\nFor details, call:\n$name ($phone)'
      }
    ];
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
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('WhatsApp खोलने में समस्या। टेक्स्ट क्लिपबोर्ड पर कॉपी हो गया!'),
            backgroundColor: Colors.green,
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _selectedCategory == 'All'
        ? _posters
        : _posters
            .where((p) =>
                (p['category'] ?? '').toString().toLowerCase() ==
                _selectedCategory.toLowerCase())
            .toList();

    return Scaffold(
      appBar: AppBar(
        title: const Text('WhatsApp Marketing Flyers'),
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
                                    (_associate['name'] ?? 'Associate').toString(),
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                  Text(
                                    '📱 ${_associate['phone']} | Ref: ${_associate['referral_code']}',
                                    style: const TextStyle(color: Colors.white70, fontSize: 13),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        const Text(
                          '⚡ 1-क्लिक में अपने नाम व नंबर के साथ प्रचार पोस्टर WhatsApp स्टेटस व ग्रुप्स में भेजें और रोज़ाना ग्राहक पाएँ!',
                          style: TextStyle(color: Colors.white, fontSize: 13, height: 1.3),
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
                            label: Text(cat),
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
                    const Center(
                      child: Padding(
                        padding: EdgeInsets.all(32),
                        child: Text('इस श्रेणी में कोई पोस्टर नहीं मिला'),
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
    final String title = (poster['title'] ?? 'Township').toString();
    final String badge = (poster['badge'] ?? 'New').toString();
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
                        label: const Text(
                          'Share WhatsApp',
                          style: TextStyle(fontWeight: FontWeight.bold),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton(
                      icon: const Icon(Icons.copy_rounded, color: Colors.grey),
                      tooltip: 'Copy Text',
                      onPressed: () {
                        Clipboard.setData(ClipboardData(text: caption));
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text('पोस्टर टेक्स्ट कॉपी हो गया!'),
                            backgroundColor: Colors.black87,
                            duration: Duration(seconds: 2),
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
