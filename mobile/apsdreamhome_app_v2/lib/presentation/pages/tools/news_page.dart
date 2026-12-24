import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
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
        builder: (context, scrollController) {
          final sheetL10n = AppLocalizations.of(context);
          return Container(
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
                      '${_displayCategory(sheetL10n, (item['category'] ?? '').toString())} • ${_dateStr(item, sheetL10n)}',
                      style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                    ),
                    const Spacer(),
                    Icon(Icons.remove_red_eye_rounded,
                        size: 14, color: Colors.grey.shade500),
                    const SizedBox(width: 3),
                    Text(sheetL10n.newsViewsCount(views),
                        style: TextStyle(
                            fontSize: 12, color: Colors.grey.shade600)),
                  ],
                ),
                if ((item['source_name'] ?? '').toString().isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(sheetL10n.newsSourceLabel(item['source_name'].toString()),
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
                    label: Text(sheetL10n.newsOriginalArticle),
                  ),
                ],
              ],
            ),
          );
        },
      ),
    );
    if (mounted) setState(() {}); // views changed locally
  }

  Future<void> _submitDialog() async {
    final titleController = TextEditingController();
    final summaryController = TextEditingController();
    final contentController = TextEditingController();
    String category = 'Market Trends';
    final l10n = AppLocalizations.of(context);
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) {
        final dl10n = AppLocalizations.of(dialogContext);
        return AlertDialog(
        title: Text(dl10n.newsSubmitTitle),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                  dl10n.newsSubmitIntro,
                  style: const TextStyle(fontSize: 12)),
              const SizedBox(height: 10),
              TextField(
                controller: titleController,
                maxLength: 255,
                decoration: InputDecoration(
                  labelText: dl10n.newsTitleFieldLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 8),
              DropdownButtonFormField<String>(
                initialValue: category,
                decoration: InputDecoration(
                  labelText: dl10n.newsCategoryFieldLabel,
                  border: const OutlineInputBorder(),
                ),
                items: [
                  'Market Trends',
                  'Company',
                  'Regulatory',
                  'Buyer Guide',
                  'Legal',
                ]
                    .map((c) =>
                        DropdownMenuItem<String>(value: c, child: Text(_displayCategory(dl10n, c))))
                    .toList(),
                onChanged: (v) {
                  if (v != null) category = v;
                },
              ),
              const SizedBox(height: 8),
              TextField(
                controller: summaryController,
                maxLength: 1000,
                decoration: InputDecoration(
                  labelText: dl10n.newsSummaryFieldLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: contentController,
                minLines: 4,
                maxLines: 8,
                decoration: InputDecoration(
                  labelText: dl10n.newsContentFieldLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(dl10n.newsCancel),
          ),
          ElevatedButton(
            onPressed: () {
              if (titleController.text.trim().isEmpty ||
                  contentController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(dl10n.newsTitleContentRequired),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(dl10n.newsSubmitForReview),
          ),
        ],
      );
      },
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
              (res['success'] == true ? l10n.newsSubmitted : l10n.newsSubmitFailed)),
          backgroundColor: res['success'] == true
              ? const Color(0xFF15803D)
              : Colors.red,
        ),
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.newsSubmitFailedWithError('$e')),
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

  static String _dateStr(Map<String, dynamic> item, AppLocalizations l10n) {
    final raw = item['published_at'] ?? item['date'] ?? item['created_at'];
    if (raw == null || raw.toString().isEmpty) return '';
    try {
      final dt = DateTime.parse(raw.toString());
      return '${dt.day} ${l10n.newsMonthShort(dt.month)} ${dt.year}';
    } catch (_) {
      return raw.toString();
    }
  }

  static String _displayCategory(AppLocalizations l10n, String category) {
    switch (category) {
      case 'Market Trends':
        return l10n.newsCategoryMarketTrends;
      case 'Company':
        return l10n.newsCategoryCompany;
      case 'Regulatory':
        return l10n.newsCategoryRegulatory;
      case 'Buyer Guide':
        return l10n.newsCategoryBuyerGuide;
      case 'Legal':
        return l10n.newsCategoryLegal;
      case 'Project':
        return l10n.newsCategoryProject;
      case 'Policy':
        return l10n.newsCategoryPolicy;
      case 'News':
      case '':
        return l10n.newsDefaultCategory;
      default:
        return category;
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final items = _newsItems;
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.newsTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        actions: [
          if (_canSubmit)
            IconButton(
              onPressed: _submitDialog,
              icon: const Icon(Icons.add_circle_outline),
              tooltip: l10n.newsSubmitTooltip,
            ),
        ],
      ),
      floatingActionButton: _canSubmit
          ? FloatingActionButton.extended(
              onPressed: _submitDialog,
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
              icon: const Icon(Icons.edit_outlined),
              label: Text(l10n.newsPostFab),
            )
          : null,
      body: Column(
        children: [
          _buildSearchBar(l10n),
          _buildTabBar(l10n),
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
                                  ? l10n.newsNoSearchResults
                                  : l10n.newsNoNewsFound,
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
                              _buildNewsCard(items[i], l10n),
                        ),
                      ),
          ),
        ],
      ),
    );
  }

  Widget _buildSearchBar(AppLocalizations l10n) {
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
      child: TextField(
        controller: _searchController,
        onChanged: (v) => setState(() => _query = v),
        decoration: InputDecoration(
          hintText: l10n.newsSearchHint,
          hintStyle: TextStyle(color: Colors.grey.shade500, fontSize: 14),
          prefixIcon: Icon(
            Icons.search_rounded,
            color: Colors.grey.shade500,
            size: 22,
          ),
          suffixIcon: _query.isEmpty
              ? null
              : IconButton(
                  tooltip: l10n.newsClearSearch,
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

  Widget _buildTabBar(AppLocalizations l10n) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      // Scrollable so longer labels (Hindi) or narrow phones never overflow.
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            _buildTab(l10n.newsTabNews, 0),
            const SizedBox(width: 8),
            _buildTab(l10n.newsTabCompany, 1),
            const SizedBox(width: 8),
            _buildTab(l10n.newsTabRegulatory, 2),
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

  Widget _buildNewsCard(Map<String, dynamic> item, AppLocalizations l10n) {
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
                      _displayCategory(l10n, category),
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
                      _dateStr(item, l10n),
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
                    l10n.newsViewsCount((item['views'] as num?)?.toInt() ?? 0),
                    style:
                        TextStyle(fontSize: 11, color: Colors.grey.shade500),
                  ),
                  const Spacer(),
                  Text(
                    l10n.newsReadMore,
                    style: const TextStyle(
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
