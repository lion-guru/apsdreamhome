import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

/// News & Updates: published news from the `news` table (admin-published
/// + externally fetched real-estate headlines with source attribution).
/// Views are real (POST /news/{id}/view on open). Logged-in users can
/// submit their own news; submissions stay 'draft' until the admin News
/// Feed Manager publishes them.
class NewsPage extends StatefulWidget {
  const NewsPage({super.key});

  @override
  State<NewsPage> createState() => _NewsPageState();
}

class _NewsPageState extends State<NewsPage> {
  int _selectedTab = 0;
  List<Map<String, dynamic>> _allPosts = [];
  bool _loading = true;
  bool _canSubmit = false;
  final _searchController = TextEditingController();
  String _query = '';

  @override
  void initState() {
    super.initState();
    _loadPosts();
    _checkSubmitAccess();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _checkSubmitAccess() async {
    try {
      final token = await ApiService().getToken();
      if (mounted) setState(() => _canSubmit = token != null && token.isNotEmpty);
    } catch (_) {}
  }

  Future<void> _loadPosts() async {
    try {
      AppConstants.initBaseUrl();
      final res = await ApiService().get('/news');
      if (res['success'] == true && res['data'] is List) {
        final posts = (res['data'] as List)
            .whereType<Map<dynamic, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        if (mounted) {
          setState(() {
            _allPosts = posts;
            _loading = false;
          });
        }
        return;
      }
    } catch (_) {}
    if (mounted) {
      setState(() {
        _allPosts = [];
        _loading = false;
      });
    }
  }

  List<Map<String, dynamic>> get _newsItems {
    var items = _allPosts;
    if (_selectedTab == 1) {
      items = items
          .where((p) =>
              (p['category'] ?? '').toString().toLowerCase() == 'company')
          .toList();
    } else if (_selectedTab == 2) {
      items = items
          .where((p) {
            final c = (p['category'] ?? '').toString().toLowerCase();
            return c.contains('policy') || c.contains('regulatory');
          })
          .toList();
    }
    final q = _query.trim().toLowerCase();
    if (q.isNotEmpty) {
      items = items
          .where((p) =>
              (p['title'] ?? '').toString().toLowerCase().contains(q) ||
              (p['summary'] ?? '').toString().toLowerCase().contains(q) ||
              (p['category'] ?? '').toString().toLowerCase().contains(q))
          .toList();
    }
    return items;
  }

  Future<void> _openItem(Map<String, dynamic> item) async {
    // Count the view first (POST - never in a GET), then show the sheet
    // with the incremented number.
    final id = (item['id'] as num?)?.toInt() ?? 0;
    var views = (item['views'] as num?)?.toInt() ?? 0;
    if (id > 0) {
      try {
        final res = await ApiService().post('/news/$id/view', data: {});
        if (res['counted'] == true) views++;
      } catch (_) {}
    }
    if (!mounted) return;
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (context) => DraggableScrollableSheet(
        initialChildSize: 0.85,
        minChildSize: 0.4,
        maxChildSize: 0.95,
        expand: false,
        builder: (context, scrollController) => Container(
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
          ),
          child: ListView(
            controller: scrollController,
            padding: const EdgeInsets.all(20),
            children: [
              Text(
                (item['title'] ?? '').toString(),
                style: const TextStyle(
                    fontSize: 20, fontWeight: FontWeight.w800, height: 1.3),
              ),
              const SizedBox(height: 6),
              Row(
                children: [
                  Text(
                    '${item['category'] ?? 'News'} · ${_dateStr(item)}',
                    style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                  ),
                  const Spacer(),
                  Icon(Icons.remove_red_eye_rounded,
                      size: 14, color: Colors.grey.shade500),
                  const SizedBox(width: 3),
                  Text('$views views',
                      style: TextStyle(
                          fontSize: 12, color: Colors.grey.shade600)),
                ],
              ),
              if ((item['source_name'] ?? '').toString().isNotEmpty) ...[
                const SizedBox(height: 4),
                Text('Source: ${item['source_name']}',
                    style: TextStyle(
                        fontSize: 12,
                        color: Colors.grey.shade600,
                        fontStyle: FontStyle.italic)),
              ],
              const Divider(height: 24),
              Text(
                (item['content'] ?? item['summary'] ?? '').toString(),
                style: const TextStyle(fontSize: 14, height: 1.55),
              ),
              if ((item['source_url'] ?? '').toString().isNotEmpty) ...[
                const SizedBox(height: 20),
                OutlinedButton.icon(
                  onPressed: () => launchUrl(
                    Uri.parse(item['source_url'].toString()),
                    mode: LaunchMode.externalApplication,
                  ),
                  icon: const Icon(Icons.open_in_new, size: 18),
                  label: const Text('Original article padhein'),
                ),
              ],
            ],
          ),
        ),
      ),
    );
    if (mounted) setState(() {}); // views changed locally
  }

  Future<void> _submitDialog() async {
    final titleController = TextEditingController();
    final summaryController = TextEditingController();
    final contentController = TextEditingController();
    String category = 'Market Trends';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('News submit karein'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                  'Aapki news admin review ke baad publish hogi (abhi draft me jayegi).',
                  style: TextStyle(fontSize: 12)),
              const SizedBox(height: 10),
              TextField(
                controller: titleController,
                maxLength: 255,
                decoration: const InputDecoration(
                  labelText: 'Title *',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 8),
              DropdownButtonFormField<String>(
                initialValue: category,
                decoration: const InputDecoration(
                  labelText: 'Category',
                  border: OutlineInputBorder(),
                ),
                items: const [
                  'Market Trends',
                  'Company',
                  'Regulatory',
                  'Buyer Guide',
                  'Legal',
                ]
                    .map((c) =>
                        DropdownMenuItem<String>(value: c, child: Text(c)))
                    .toList(),
                onChanged: (v) {
                  if (v != null) category = v;
                },
              ),
              const SizedBox(height: 8),
              TextField(
                controller: summaryController,
                maxLength: 1000,
                decoration: const InputDecoration(
                  labelText: 'Short summary',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: contentController,
                minLines: 4,
                maxLines: 8,
                decoration: const InputDecoration(
                  labelText: 'Full content *',
                  border: OutlineInputBorder(),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () {
              if (titleController.text.trim().isEmpty ||
                  contentController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  const SnackBar(
                    content: Text('Title aur content zaroori hai'),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            child: const Text('Submit for review'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      titleController.dispose();
      summaryController.dispose();
      contentController.dispose();
      return;
    }
    try {
      AppConstants.initBaseUrl();
      final res = await ApiService().post('/user/news', data: {
        'title': titleController.text.trim(),
        'category': category,
        'summary': summaryController.text.trim(),
        'content': contentController.text,
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ??
              (res['success'] == true ? 'Submitted' : 'Submit nahi hui')),
          backgroundColor: res['success'] == true
              ? const Color(0xFF15803D)
              : Colors.red,
        ),
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Submit nahi hui: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      titleController.dispose();
      summaryController.dispose();
      contentController.dispose();
    }
  }

  static String _dateStr(Map<String, dynamic> item) {
    final raw = item['published_at'] ?? item['date'] ?? item['created_at'];
    if (raw == null || raw.toString().isEmpty) return '';
    try {
      final dt = DateTime.parse(raw.toString());
      return '${dt.day} ${_monthName(dt.month)} ${dt.year}';
    } catch (_) {
      return raw.toString();
    }
  }

  static String _monthName(int m) => const [
        'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
        'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
      ][m - 1];

  @override
  Widget build(BuildContext context) {
    final items = _newsItems;
    return Scaffold(
      appBar: AppBar(
        title: const Text('News & Updates'),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        actions: [
          if (_canSubmit)
            IconButton(
              onPressed: _submitDialog,
              icon: const Icon(Icons.add_circle_outline),
              tooltip: 'News submit karein',
            ),
        ],
      ),
      floatingActionButton: _canSubmit
          ? FloatingActionButton.extended(
              onPressed: _submitDialog,
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
              icon: const Icon(Icons.edit_outlined),
              label: const Text('Post News'),
            )
          : null,
      body: Column(
        children: [
          _buildSearchBar(),
          _buildTabBar(),
          Expanded(
            child: _loading
                ? const Center(
                    child: CircularProgressIndicator(
                      color: AppTheme.primaryColor,
                    ),
                  )
                : items.isEmpty
                    ? Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(
                              Icons.article_outlined,
                              size: 64,
                              color: Colors.grey.shade400,
                            ),
                            const SizedBox(height: 16),
                            Text(
                              _query.isNotEmpty
                                  ? 'Search se kuch nahi mila'
                                  : 'No news found',
                              style: TextStyle(
                                fontSize: 16,
                                color: Colors.grey.shade600,
                              ),
                            ),
                          ],
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _loadPosts,
                        child: ListView.builder(
                          padding: const EdgeInsets.fromLTRB(16, 8, 16, 90),
                          itemCount: items.length,
                          itemBuilder: (context, i) =>
                              _buildNewsCard(items[i]),
                        ),
                      ),
          ),
        ],
      ),
    );
  }

  Widget _buildSearchBar() {
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
      child: TextField(
        controller: _searchController,
        onChanged: (v) => setState(() => _query = v),
        decoration: InputDecoration(
          hintText: 'Search news & updates...',
          hintStyle: TextStyle(color: Colors.grey.shade500, fontSize: 14),
          prefixIcon: Icon(
            Icons.search_rounded,
            color: Colors.grey.shade500,
            size: 22,
          ),
          suffixIcon: _query.isEmpty
              ? null
              : IconButton(
                  tooltip: 'Clear search',
                  icon: const Icon(Icons.clear, size: 18),
                  onPressed: () {
                    _searchController.clear();
                    setState(() => _query = '');
                  },
                ),
          filled: true,
          fillColor: Colors.grey.withValues(alpha: 0.1),
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: BorderSide.none,
          ),
          contentPadding: const EdgeInsets.symmetric(vertical: 12),
        ),
      ),
    );
  }

  Widget _buildTabBar() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      // Scrollable so longer labels (Hindi) or narrow phones never overflow.
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            _buildTab('News', 0),
            const SizedBox(width: 8),
            _buildTab('Company', 1),
            const SizedBox(width: 8),
            _buildTab('Regulatory', 2),
          ],
        ),
      ),
    );
  }

  Widget _buildTab(String label, int index) {
    final isSelected = _selectedTab == index;
    return GestureDetector(
      onTap: () => setState(() => _selectedTab = index),
      child: Container(
        constraints: const BoxConstraints(minHeight: 48),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        decoration: BoxDecoration(
          color: isSelected
              ? AppTheme.primaryColor
              : Colors.grey.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: isSelected
                ? AppTheme.primaryColor
                : Colors.grey.withValues(alpha: 0.2),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 13,
            fontWeight: isSelected ? FontWeight.w600 : FontWeight.normal,
            color: isSelected ? Colors.white : Colors.grey.shade700,
          ),
        ),
      ),
    );
  }

  Widget _buildNewsCard(Map<String, dynamic> item) {
    final categoryColors = {
      'Company': const Color(0xFF1565C0),
      'Market Trends': const Color(0xFFE65100),
      'Project': const Color(0xFF2E7D32),
      'Policy': const Color(0xFF6A1B9A),
      'Regulatory': const Color(0xFF37474F),
      'Buyer Guide': const Color(0xFF00838F),
      'Legal': const Color(0xFF37474F),
    };

    final category = (item['category'] ?? '').toString();
    final catColor = categoryColors[category] ?? Colors.grey;
    final source = (item['source_name'] ?? '').toString();

    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: GestureDetector(
        onTap: () => _openItem(item),
        child: GlassCard(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: catColor.withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                      category.isNotEmpty ? category : 'News',
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: catColor,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      _dateStr(item),
                      style: TextStyle(
                          fontSize: 11, color: Colors.grey.shade500),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  if (source.isNotEmpty)
                    Flexible(
                      child: Text(
                        source,
                        style: TextStyle(
                            fontSize: 10,
                            color: Colors.grey.shade500,
                            fontStyle: FontStyle.italic),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 10),
              Text(
                (item['title'] ?? '').toString(),
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w600,
                  height: 1.3,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                (item['summary'] ?? '').toString(),
                style: TextStyle(
                  fontSize: 12,
                  color: Colors.grey.shade600,
                  height: 1.4,
                ),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Icon(
                    Icons.remove_red_eye_rounded,
                    size: 14,
                    color: Colors.grey.shade500,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    '${item['views'] ?? 0} views',
                    style:
                        TextStyle(fontSize: 11, color: Colors.grey.shade500),
                  ),
                  const Spacer(),
                  const Text(
                    'Read more',
                    style: TextStyle(
                      fontSize: 12,
                      color: AppTheme.primaryColor,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const Icon(
                    Icons.arrow_forward_rounded,
                    size: 14,
                    color: AppTheme.primaryColor,
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
