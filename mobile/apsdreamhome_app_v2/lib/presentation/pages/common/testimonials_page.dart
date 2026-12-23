import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:dio/dio.dart';
import 'package:image_picker/image_picker.dart';
import 'package:share_plus/share_plus.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../../core/utils/parse_helpers.dart';

class TestimonialsPage extends ConsumerStatefulWidget {
  const TestimonialsPage({super.key});

  @override
  ConsumerState<TestimonialsPage> createState() => _TestimonialsPageState();
}

class _TestimonialsPageState extends ConsumerState<TestimonialsPage> {
  bool _isLoading = true;
  String? _error;
  List<Map<String, dynamic>> _testimonials = [];
  int _selectedRating = 0;

  @override
  void initState() {
    super.initState();
    _loadTestimonials();
  }

  Future<void> _loadTestimonials() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final api = ref.read(apiServiceProvider);
      final response = await api.get('testimonials');
      final raw = response['data'] ?? response['testimonials'] ?? [];
      final data = raw is List ? raw : <dynamic>[];
      if (mounted) {
        setState(() {
          _testimonials = data.map<Map<String, dynamic>>((e) => Map<String, dynamic>.from(e as Map)).toList();
          _isLoading = false;
        });
      }
    } catch (e) {
      // No fabricated fallback: previously five invented reviews were
      // injected on any load failure (and since no testimonials API
      // exists, they were effectively always shown as real).
      if (mounted) {
        setState(() {
          _isLoading = false;
          _testimonials = [];
          _error = AppLocalizations.current.testimonialLoadError;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).testimonialTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? _buildError()
              : _buildContent(),
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.error_outline, size: 64, color: Colors.grey.shade400),
            const SizedBox(height: 16),
            Text(
              _error!,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 16, color: AppTheme.textSecondaryLight),
            ),
            const SizedBox(height: 16),
            ElevatedButton(
              onPressed: _loadTestimonials,
              child: Text(AppLocalizations.current.retry),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildContent() {
    final filtered = _selectedRating > 0
        ? _testimonials
            .where((t) => t['rating'] == _selectedRating)
            .toList()
        : _testimonials;

    return RefreshIndicator(
      onRefresh: _loadTestimonials,
      child: CustomScrollView(
        slivers: [
          SliverToBoxAdapter(
            child: _buildHeader(),
          ),
          SliverToBoxAdapter(
            child: _buildRatingFilter(),
          ),
          SliverToBoxAdapter(
            child: _buildStatsRow(),
          ),
          if (filtered.isEmpty)
            SliverToBoxAdapter(
              child: _buildEmptyState(),
            )
          else
            SliverPadding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              sliver: SliverList(
                delegate: SliverChildBuilderDelegate(
                  (context, index) => _buildTestimonialCard(filtered[index]),
                  childCount: filtered.length,
                ),
              ),
            ),
          const SliverToBoxAdapter(child: SizedBox(height: 24)),
        ],
      ),
    );
  }

  Widget _buildHeader() {
    final l10n = AppLocalizations.current;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      child: Column(
        children: [
          const Icon(Icons.format_quote, size: 48, color: AppTheme.accentColor),
          const SizedBox(height: 12),
          Text(
            l10n.testimonialHeaderTitle,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            l10n.testimonialHappyCustomers(_testimonials.length),
            style: TextStyle(
              fontSize: 14,
              color: Colors.white.withValues(alpha: 0.8),
            ),
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: _openReviewFlow,
            icon: const Icon(Icons.rate_review_outlined,
                size: 18, color: Colors.white),
            label: Text(l10n.testimonialPostReview,
                style: const TextStyle(color: Colors.white)),
            style: OutlinedButton.styleFrom(
              side: BorderSide(color: Colors.white.withValues(alpha: 0.6)),
            ),
          ),
        ],
      ),
    );
  }

  /// Buyer-gated review flow: eligibility (purchase evidence + active
  /// property choices) -> form -> pending-moderation submit.
  Future<void> _openReviewFlow() async {
    final l10n = AppLocalizations.current;
    final api = ref.read(apiServiceProvider);
    Map<String, dynamic>? eligibility;
    try {
      final res = await api.get('/user/reviews/eligibility');
      if (res['success'] == true && res['data'] is Map) {
        eligibility = Map<String, dynamic>.from(res['data'] as Map);
      }
    } catch (_) {}
    if (!mounted) return;
    if (eligibility == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.testimonialDataLoadFailed),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }
    final canReview = eligibility['can_review'] == true;
    final properties = ((eligibility['properties'] as List?) ?? [])
        .whereType<Map<dynamic, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final mine = ((eligibility['mine'] as List?) ?? [])
        .whereType<Map<dynamic, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();

    if (!canReview) {
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: Text(l10n.testimonialBuyersOnlyTitle),
          content: Text(l10n.testimonialBuyersOnlyBody),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogContext).pop(),
              child: Text(l10n.ok),
            ),
          ],
        ),
      );
      return;
    }
    if (properties.isEmpty) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.testimonialNoActiveProperty),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    int? propertyId;
    var rating = 5;
    final contentController = TextEditingController();
    var anonymous = false;
    XFile? pickedPhoto;
    final submitted = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: Text(l10n.testimonialWriteTitle),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (mine.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: Text(
                      l10n.testimonialAlreadySubmitted(
                        mine.length,
                        mine.map((m) => m['status']).join(', '),
                      ),
                      style: const TextStyle(fontSize: 12),
                    ),
                  ),
                DropdownButtonFormField<int>(
                  decoration: InputDecoration(
                    labelText: l10n.testimonialPropertyLabel,
                    border: const OutlineInputBorder(),
                  ),
                  items: properties
                      .map((p) => DropdownMenuItem<int>(
                            value: (p['id'] as num?)?.toInt() ?? 0,
                            child: Text(
                              '${p['title']?.toString() ?? ''}${(p['location']?.toString() ?? '').isNotEmpty ? ' · ${p['location']}' : ''}',
                              overflow: TextOverflow.ellipsis,
                            ),
                          ))
                      .toList(),
                  onChanged: (v) => propertyId = v,
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    for (var i = 1; i <= 5; i++)
                      IconButton(
                        onPressed: () => setDialogState(() => rating = i),
                        icon: Icon(
                          i <= rating ? Icons.star : Icons.star_border,
                          color: AppTheme.accentColor,
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 6),
                TextField(
                  controller: contentController,
                  minLines: 3,
                  maxLines: 6,
                  maxLength: 2000,
                  decoration: InputDecoration(
                    labelText: l10n.testimonialReviewLabel,
                    border: const OutlineInputBorder(),
                  ),
                ),
                Row(
                  children: [
                    OutlinedButton.icon(
                      onPressed: () async {
                        final picked = await ImagePicker().pickImage(
                          source: ImageSource.gallery,
                          maxWidth: 1280,
                          imageQuality: 80,
                        );
                        if (picked != null) {
                          setDialogState(() => pickedPhoto = picked);
                        }
                      },
                      icon: const Icon(Icons.photo_outlined, size: 18),
                      label: Text(pickedPhoto == null
                          ? l10n.testimonialAddPhoto
                          : l10n.testimonialPhotoName(pickedPhoto!.name)),
                    ),
                    if (pickedPhoto != null)
                      IconButton(
                        onPressed: () =>
                            setDialogState(() => pickedPhoto = null),
                        icon: const Icon(Icons.close, size: 18),
                      ),
                  ],
                ),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(l10n.testimonialAnonymous),
                  value: anonymous,
                  onChanged: (v) =>
                      setDialogState(() => anonymous = v ?? false),
                ),
                Text(
                  l10n.testimonialModerationNote,
                  style: const TextStyle(fontSize: 11, color: Colors.black54),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogContext).pop(false),
              child: Text(l10n.cancel),
            ),
            ElevatedButton(
              onPressed: () {
                if (propertyId == null || contentController.text.trim().isEmpty) {
                  ScaffoldMessenger.of(dialogContext).showSnackBar(
                    SnackBar(
                      content: Text(l10n.testimonialRequiredFields),
                      backgroundColor: Colors.red,
                    ),
                  );
                  return;
                }
                Navigator.of(dialogContext).pop(true);
              },
              child: Text(l10n.testimonialSubmit),
            ),
          ],
        ),
      ),
    );
    if (submitted != true || !mounted) {
      contentController.dispose();
      return;
    }
    try {
      final fields = <String, dynamic>{
        'property_id': propertyId,
        'rating': rating,
        'content': contentController.text.trim(),
        'anonymous': anonymous,
      };
      final photo = pickedPhoto;
      final res = await api.post(
        '/user/reviews',
        data: photo == null
            ? fields
            : FormData.fromMap({
                ...fields,
                'image': await MultipartFile.fromFile(
                  photo.path,
                  filename: photo.path.split('/').last,
                ),
              }),
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ??
              (res['success'] == true
                  ? l10n.testimonialSubmitted
                  : l10n.testimonialSubmitFailed)),
          backgroundColor: res['success'] == true
              ? const Color(0xFF15803D)
              : Colors.red,
        ),
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.testimonialSubmitFailedWith(e.toString())),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      contentController.dispose();
    }
  }

  Widget _buildRatingFilter() {
    final l10n = AppLocalizations.current;
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            _buildFilterChip(l10n.filterAll, 0),
            const SizedBox(width: 8),
            _buildFilterChip(l10n.testimonialStarFilter(5), 5),
            const SizedBox(width: 8),
            _buildFilterChip(l10n.testimonialStarFilter(4), 4),
            const SizedBox(width: 8),
            _buildFilterChip(l10n.testimonialStarFilter(3), 3),
          ],
        ),
      ),
    );
  }

  Widget _buildFilterChip(String label, int rating) {
    final isSelected = _selectedRating == rating;
    return FilterChip(
      label: Text(
        label,
        style: TextStyle(
          color: isSelected ? Colors.white : AppTheme.primaryColor,
          fontWeight: FontWeight.w600,
          fontSize: 13,
        ),
      ),
      selected: isSelected,
      selectedColor: AppTheme.primaryColor,
      backgroundColor: AppTheme.primaryColor.withValues(alpha: 0.08),
      checkmarkColor: Colors.white,
      onSelected: (selected) {
        setState(() {
          _selectedRating = selected ? rating : 0;
        });
      },
    );
  }

  Widget _buildStatsRow() {
    final l10n = AppLocalizations.current;
    final total = _testimonials.length;
    final avgRating = total > 0
        ? _testimonials.fold<double>(
                0, (sum, t) => sum + parseDouble(t['rating'])) /
            total
        : 0.0;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Row(
        children: [
          _buildStatCard(l10n.testimonialTotalReviews, '$total', Icons.reviews),
          const SizedBox(width: 12),
          _buildStatCard(
              l10n.testimonialAvgRating, avgRating.toStringAsFixed(1), Icons.star),
        ],
      ),
    );
  }

  Widget _buildStatCard(String label, String value, IconData icon) {
    return Expanded(
      child: Card(
        elevation: 1,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            children: [
              Icon(icon, color: AppTheme.accentColor, size: 28),
              const SizedBox(height: 8),
              Text(
                value,
                style: const TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.primaryColor,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                label,
                style: const TextStyle(
                  fontSize: 12,
                  color: AppTheme.textSecondaryLight,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    final l10n = AppLocalizations.current;
    return Padding(
      padding: const EdgeInsets.all(48),
      child: Column(
        children: [
          Icon(Icons.rate_review_outlined, size: 64, color: Colors.grey.shade300),
          const SizedBox(height: 16),
          Text(
            l10n.testimonialEmptyTitle,
            style: const TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w600,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            l10n.testimonialEmptyHint,
            style: TextStyle(fontSize: 14, color: Colors.grey.shade500),
          ),
        ],
      ),
    );
  }

  Widget _buildTestimonialCard(Map<String, dynamic> testimonial) {
    final l10n = AppLocalizations.current;
    final name = testimonial['name']?.toString() ?? l10n.testimonialAnonymousName;
    final location = testimonial['location']?.toString() ?? '';
    final text = testimonial['text']?.toString() ?? '';
    final rating = parseInt(testimonial['rating']);
    final date = testimonial['date']?.toString() ?? '';
    final imageUrl = testimonial['image_url']?.toString() ?? '';
    final project = testimonial['project_name']?.toString() ?? '';

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      elevation: 1,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                CircleAvatar(
                  radius: 22,
                  backgroundColor: AppTheme.primaryColor.withValues(alpha: 0.1),
                  child: Text(
                    name.isNotEmpty ? name[0].toUpperCase() : '?',
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.primaryColor,
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        name,
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        location,
                        style: TextStyle(
                          fontSize: 12,
                          color: Colors.grey.shade500,
                        ),
                      ),
                    ],
                  ),
                ),
                _buildStarRow(rating),
              ],
            ),
            const SizedBox(height: 12),
            Text(
              text,
              style: const TextStyle(
                fontSize: 14,
                color: AppTheme.textPrimaryLight,
                height: 1.5,
              ),
            ),
            if (imageUrl.isNotEmpty) ...[
              const SizedBox(height: 10),
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: Image.network(
                  imageUrl,
                  height: 160,
                  width: double.infinity,
                  fit: BoxFit.cover,
                  errorBuilder: (_, _, _) => const SizedBox.shrink(),
                ),
              ),
            ],
            const SizedBox(height: 8),
            Row(
              children: [
                if (date.isNotEmpty)
                  Text(
                    date.split(' ').first,
                    style:
                        TextStyle(fontSize: 11, color: Colors.grey.shade400),
                  ),
                const Spacer(),
                // Share sheet -> WhatsApp / Instagram / Facebook etc.
                IconButton(
                  visualDensity: VisualDensity.compact,
                  tooltip: l10n.share,
                  onPressed: () {
                    final shareText = [
                      if (project.isNotEmpty) project,
                      l10n.testimonialShareStars(rating),
                      text,
                      '- APS Dream Home',
                    ].join(' · ');
                    SharePlus.instance.share(ShareParams(text: shareText));
                  },
                  icon: Icon(Icons.share_outlined,
                      size: 18, color: Colors.grey.shade500),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStarRow(int rating) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: List.generate(5, (index) {
        return Icon(
          index < rating ? Icons.star : Icons.star_border,
          size: 18,
          color: AppTheme.accentColor,
        );
      }),
    );
  }
}
