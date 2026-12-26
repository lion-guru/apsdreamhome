import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../core/utils/parse_helpers.dart';
import '../customer/inquiry_threads_page.dart';

/// Tinder-Style Property Discovery Page
/// Users swipe right (interested) or left (skip) on property cards.
class PropertySwipePage extends ConsumerStatefulWidget {
  const PropertySwipePage({super.key});

  @override
  ConsumerState<PropertySwipePage> createState() => _PropertySwipePageState();
}

class _PropertySwipePageState extends ConsumerState<PropertySwipePage>
    with TickerProviderStateMixin {
  late AnimationController _swipeController;

  Offset _dragOffset = Offset.zero;
  int _currentIndex = 0;
  final List<Map<String, dynamic>> _savedProperties = [];
  List<Map<String, dynamic>> _properties = [];
  bool _isLoading = true;
  String? _error;

  static const _gradients = [
    [0xFF1A237E, 0xFF283593],
    [0xFF1B5E20, 0xFF2E7D32],
    [0xFF4A148C, 0xFF6A1B9A],
    [0xFF880E4F, 0xFFAD1457],
    [0xFF006064, 0xFF00838F],
    [0xFFE65100, 0xFFF57C00],
    [0xFF283593, 0xFF3949AB],
  ];

  static const _icons = [
    Icons.landscape,
    Icons.home,
    Icons.apartment,
    Icons.store,
    Icons.villa,
    Icons.domain,
    Icons.location_city,
  ];

  @override
  void initState() {
    super.initState();
    _swipeController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 300),
    );
    _loadColonies();
  }

  Future<void> _loadColonies() async {
    try {
      // Merged deck: verified owner-posted (resell) listings first,
      // then company colonies. See MobilePropertyApiController::discoverFeed.
      final resp = await ApiService().get('/api/v2/mobile/discover/feed');
      final raw = resp['data'];
      if (resp['success'] == true && raw is List && raw.isNotEmpty) {
        final items = raw.cast<Map<String, dynamic>>();
        setState(() {
          _properties = items.asMap().entries.map((e) {
            final i = e.key;
            final c = e.value;
            final isResell = c['kind'] == 'resell';
            final price = parseDouble(c['price']);
            final priceText = isResell
                ? (c['listing_type'] == 'rent'
                    ? '${_formatPrice(price)}/month'
                    : _formatPrice(price))
                : (price > 0 ? '₹${price.toStringAsFixed(0)}/sq.ft onwards' : 'Price on request');
            return {
              ...c,
              'title': c['title'] ?? 'Property',
              'location': c['location'] ?? 'Uttar Pradesh',
              'price': priceText,
              'size': c['size'] ?? '',
              'type': c['type'] ?? 'Residential',
              'badge': c['badge'] ?? (isResell ? 'RESELL' : 'NEW COLONY'),
              'color': _gradients[i % _gradients.length],
              'icon': _icons[i % _icons.length],
            };
          }).toList();
          _isLoading = false;
        });
        return;
      }
    } catch (_) {}
    // Fallback: honest empty state (no fake property cards)
    setState(() {
      _properties = [];
      _isLoading = false;
    });
  }

  String _formatPrice(double price) {
    if (price >= 10000000) {
      return '₹${(price / 10000000).toStringAsFixed(2)} Cr';
    } else if (price >= 100000) {
      return '₹${(price / 100000).toStringAsFixed(1)} L';
    } else if (price >= 1000) {
      return '₹${(price / 1000).toStringAsFixed(0)}K';
    }
    return '₹${price.toStringAsFixed(0)}';
  }

  @override
  void dispose() {
    _swipeController.dispose();
    super.dispose();
  }

  void _onDragUpdate(DragUpdateDetails details) {
    setState(() {
      _dragOffset += details.delta;
    });
  }

  void _onDragEnd(DragEndDetails details) {
    const threshold = 120.0;

    if (_dragOffset.dx > threshold) {
      _swipeLike();
    } else if (_dragOffset.dx < -threshold) {
      _swipeDislike();
    } else {
      // Snap back
      setState(() {
        _dragOffset = Offset.zero;
      });
    }
  }

  void _swipeLike() {
    if (_currentIndex < _properties.length) {
      final prop = _properties[_currentIndex];
      setState(() {
        _savedProperties.add(prop);
      });
      if (prop['kind'] == 'resell') {
        // Resell interest goes straight to the seller as an inquiry
        // (lead + chat thread), not into the company CRM pipeline.
        _expressResellInterest(prop, openChat: false);
      } else {
        // Persist colony interest as a CRM lead so the deal team can call the buyer
        _writeInterestLead(prop);
      }
    }
    _nextCard();
  }

  String _waDigits(String raw) {
    var d = raw.replaceAll(RegExp(r'\D'), '');
    if (d.length == 10) d = '91$d';
    return d;
  }

  Future<void> _launch(String url) async {
    final uri = Uri.parse(url);
    try {
      if (await canLaunchUrl(uri)) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      }
    } catch (_) {}
  }

  /// Create (or reuse via a fresh inquiry) a seller chat thread.
  /// Returns inquiry_id on success, null otherwise.
  Future<int?> _createSellerThread(Map<String, dynamic> prop) async {
    final user = ref.read(currentUserProvider);
    final phone = (user?.phone ?? '').trim();
    if (user == null || phone.isEmpty) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).loginWithMobileToChatSeller),
          ),
        );
      }
      return null;
    }
    try {
      final res = await ApiService().post('/api/v2/mobile/properties/inquiry', data: {
        'listing_type': 'user',
        'listing_id': parseInt(prop['listing_id']),
        'name': user.name,
        'phone': phone,
        'message': 'Hi, I saw your listing on APS Dream Home and I am interested. Please share more details.',
      });
      if (res['success'] == true) {
        final data = (res['data'] as Map?)?.cast<String, dynamic>() ?? {};
        return parseInt(data['inquiry_id'] ?? res['inquiry_id']);
      }
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Could not reach the seller right now.'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(AppLocalizations.of(context).couldNotReachSellerNow),
          backgroundColor: Colors.red,
        ));
      }
    }
    return null;
  }

  Future<void> _expressResellInterest(Map<String, dynamic> prop, {required bool openChat}) async {
    final inquiryId = await _createSellerThread(prop);
    if (inquiryId == null || !mounted) return;
    if (openChat) {
      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => InquiryThreadDetailPage(
            inquiryId: inquiryId,
            title: (prop['title'] ?? 'Seller').toString(),
          ),
        ),
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context).sellerNotifiedTapChat),
          duration: const Duration(seconds: 3),
        ),
      );
    }
  }

  Future<void> _writeInterestLead(Map<String, dynamic> prop) async {
    try {
      final user = ref.read(currentUserProvider);
      final phone = user?.phone ?? '';
      // Only authenticated buyers with a contact number generate a lead -
      // anonymous swipes would pollute the CRM with nameless rows.
      if (user == null || phone.trim().isEmpty) {
        return;
      }
      final name = user.name;
      final colonyId = prop['id'];
      await ApiService().post(
        '/crm/leads',
        data: {
          'name': name,
          'phone': phone,
          'source': 'mobile_swipe',
          'property_interest': prop['title'] ?? 'Colony',
          'location_preference': prop['location'] ?? 'UP',
          'tags': 'mobile_swipe,colony:$colonyId',
          'notes': 'Swipe right - interested in ${prop['title']} (mobile_swipe)',
        },
      );
    } catch (_) {
      // Lead auto-save must never break the UX — swallow silently
    }
  }

  void _swipeDislike() {
    _nextCard();
  }

  void _nextCard() {
    setState(() {
      _dragOffset = Offset.zero;
      if (_currentIndex < _properties.length) {
        _currentIndex++;
      }
    });
  }

  double get _swipeAngle => (_dragOffset.dx / 300.0) * 0.2;
  bool get _isLiking => _dragOffset.dx > 60;
  bool get _isDisliking => _dragOffset.dx < -60;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF0A1628),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1628),
        title: const Text(
          'Discover Properties',
          style: TextStyle(color: Colors.white),
        ),
        iconTheme: const IconThemeData(color: Colors.white),
        actions: [
          if (_savedProperties.isNotEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 8.0),
              child: Center(
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.green.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: Colors.green),
                  ),
                  child: Text(
                    '✓ ${_savedProperties.length} Saved',
                    style: const TextStyle(
                      color: Colors.green,
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
      body: _isLoading
          ? const Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  CircularProgressIndicator(color: Colors.white),
                  SizedBox(height: 16),
                  Text(
                    'Loading colonies...',
                    style: TextStyle(color: Colors.white70),
                  ),
                ],
              ),
            )
          : _error != null
          ? Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(Icons.error_outline, color: Colors.red, size: 48),
                  const SizedBox(height: 12),
                  Text(_error!, style: const TextStyle(color: Colors.white70)),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: () {
                      setState(() {
                        _isLoading = true;
                        _error = null;
                      });
                      _loadColonies();
                    },
                    child: Text(AppLocalizations.of(context).retry),
                  ),
                ],
              ),
            )
          : Column(
              children: [
                const SizedBox(height: 20),
                Expanded(
                  child: _currentIndex >= _properties.length
                      ? _buildAllDoneView()
                      : Stack(
                          alignment: Alignment.center,
                          children: [
                            if (_currentIndex + 1 < _properties.length)
                              Transform.scale(
                                scale: 0.94,
                                child: _buildCard(
                                  _properties[_currentIndex + 1],
                                  false,
                                ),
                              ),
                            GestureDetector(
                              onPanUpdate: _onDragUpdate,
                              onPanEnd: _onDragEnd,
                              child: Transform.translate(
                                offset: _dragOffset,
                                child: Transform.rotate(
                                  angle: _swipeAngle,
                                  child: Stack(
                                    children: [
                                      _buildCard(
                                        _properties[_currentIndex],
                                        true,
                                      ),
                                      if (_isLiking)
                                        Positioned(
                                          top: 40,
                                          left: 20,
                                          child: _buildSwipeBadge(
                                            '❤️ LIKE',
                                            Colors.green,
                                          ),
                                        ),
                                      if (_isDisliking)
                                        Positioned(
                                          top: 40,
                                          right: 20,
                                          child: _buildSwipeBadge(
                                            '✖ SKIP',
                                            Colors.red,
                                          ),
                                        ),
                                    ],
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 40,
                    vertical: 20,
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                    children: [
                      _buildActionBtn(Icons.close, Colors.red, _swipeDislike),
                      _buildActionBtn(Icons.info_outline, Colors.blue, () {
                        if (_currentIndex < _properties.length) {
                          final prop = _properties[_currentIndex];
                          if (prop['kind'] == 'resell') {
                            _showResellSheet(prop);
                          } else {
                            context.push('/colonies/${prop['id']}');
                          }
                        }
                      }),
                      _buildActionBtn(Icons.favorite, Colors.green, _swipeLike),
                    ],
                  ),
                ),
              ],
            ),
    );
  }

  Widget _buildCard(Map<String, dynamic> property, bool isTop) {
    final colors = (property['color'] as List).cast<int>();
    final isResell = property['kind'] == 'resell';
    final imageUrl = (property['image_url'] ?? '').toString();
    return Container(
      width: MediaQuery.of(context).size.width - 48,
      height: MediaQuery.of(context).size.height * 0.62,
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [Color(colors[0]), Color(colors[1])],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.3),
            blurRadius: 15,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (imageUrl.isNotEmpty)
              SizedBox(
                height: MediaQuery.of(context).size.height * 0.17,
                width: double.infinity,
                child: Image.network(
                  imageUrl,
                  fit: BoxFit.cover,
                  errorBuilder: (_, _, _) => Container(
                    color: Color(colors[0]),
                    child: Icon(
                      property['icon'] as IconData,
                      color: Colors.white.withValues(alpha: 0.3),
                      size: 64,
                    ),
                  ),
                ),
              ),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        property['badge'] as String,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                    if (imageUrl.isEmpty) ...[
                      const Spacer(),
                      Icon(
                        property['icon'] as IconData,
                        color: Colors.white.withValues(alpha: 0.3),
                        size: 80,
                      ),
                      const Spacer(),
                    ] else
                      const SizedBox(height: 14),
                    Text(
                      property['title'] as String,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        const Icon(Icons.location_on, color: Colors.white70, size: 16),
                        const SizedBox(width: 4),
                        Expanded(
                          child: Text(
                            property['location'] as String,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Colors.white70, fontSize: 14),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        _buildPill('💰 ${property['price']}'),
                        if ((property['size'] ?? '').toString().isNotEmpty)
                          _buildPill('📐 ${property['size']}'),
                        _buildPill('🏷️ ${property['type']}'),
                      ],
                    ),
                    if (isResell) ...[
                      const SizedBox(height: 14),
                      _buildSellerActions(property),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSellerActions(Map<String, dynamic> property) {
    final phone = _waDigits((property['seller_phone'] ?? '').toString());
    final sellerName = (property['seller_name'] ?? '').toString();
    Widget action(IconData icon, String label, Color color, VoidCallback onTap) {
      return Expanded(
        child: GestureDetector(
          onTap: onTap,
          child: Container(
            padding: const EdgeInsets.symmetric(vertical: 10),
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.22),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: color.withValues(alpha: 0.7)),
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(icon, color: Colors.white, size: 20),
                const SizedBox(height: 3),
                Text(label,
                    style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11,
                        fontWeight: FontWeight.w600)),
              ],
            ),
          ),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (sellerName.isNotEmpty)
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Row(
              children: [
                const Icon(Icons.person_outline, color: Colors.white70, size: 16),
                const SizedBox(width: 4),
                Text(AppLocalizations.of(context).sellerLabel(sellerName),
                    style: const TextStyle(color: Colors.white70, fontSize: 13)),
              ],
            ),
          ),
        Row(
          children: [
            action(Icons.chat_bubble_outline_rounded, 'Chat', Colors.blueAccent,
                () => _expressResellInterest(property, openChat: true)),
            const SizedBox(width: 8),
            if (phone.isNotEmpty) ...[
              action(Icons.call_rounded, 'Call', Colors.green,
                  () => _launch('tel:+$phone')),
              const SizedBox(width: 8),
              action(
                  Icons.chat_rounded,
                  'WhatsApp',
                  const Color(0xFF25D366),
                  () => _launch(
                      'https://wa.me/$phone?text=${Uri.encodeComponent('Hi, I saw your listing on APS Dream Home and I am interested.')}')),
            ],
          ],
        ),
      ],
    );
  }

  void _showResellSheet(Map<String, dynamic> prop) {
    showModalBottomSheet(
      context: context,
      backgroundColor: const Color(0xFF12233F),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              (prop['title'] ?? 'Listing').toString(),
              style: const TextStyle(
                  color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 6),
            Text(
              (prop['location'] ?? '').toString(),
              style: const TextStyle(color: Colors.white70),
            ),
            const SizedBox(height: 14),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                _buildPill('💰 ${prop['price']}'),
                if ((prop['size'] ?? '').toString().isNotEmpty)
                  _buildPill('📐 ${prop['size']}'),
                _buildPill('🏷️ ${prop['type']}'),
              ],
            ),
            const SizedBox(height: 18),
            _buildSellerActions(prop),
            const SizedBox(height: 8),
            const Text(
              'Chat stays inside the app. Call / WhatsApp / SMS open your phone apps.',
              style: TextStyle(color: Colors.white38, fontSize: 11.5),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildPill(String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: Colors.black.withValues(alpha: 0.25),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        text,
        style: const TextStyle(color: Colors.white, fontSize: 12),
      ),
    );
  }

  Widget _buildSwipeBadge(String text, Color color) {
    return Transform.rotate(
      angle: text.contains('LIKE') ? -0.3 : 0.3,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.9),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: Colors.white, width: 3),
        ),
        child: Text(
          text,
          style: const TextStyle(
            color: Colors.white,
            fontSize: 22,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
    );
  }

  Widget _buildActionBtn(IconData icon, Color color, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        width: 60,
        height: 60,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: color.withValues(alpha: 0.15),
          border: Border.all(color: color, width: 2),
          boxShadow: [
            BoxShadow(color: color.withValues(alpha: 0.3), blurRadius: 8),
          ],
        ),
        child: Icon(icon, color: color, size: 30),
      ),
    );
  }

  Widget _buildAllDoneView() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Text('🎉', style: TextStyle(fontSize: 72)),
          const SizedBox(height: 16),
          const Text(
            'You\'ve seen all properties!',
            style: TextStyle(
              color: Colors.white,
              fontSize: 20,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            '${_savedProperties.length} properties saved ✓',
            style: const TextStyle(color: Colors.white54, fontSize: 16),
          ),
          const SizedBox(height: 24),
          ElevatedButton(
            onPressed: () => setState(() {
              _currentIndex = 0;
              _savedProperties.clear();
            }),
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF1A237E),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 14),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            child: Text(AppLocalizations.of(context).restartDiscovery),
          ),
        ],
      ),
    );
  }
}
