import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

final townshipGrievancesProvider = FutureProvider<List<dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  try {
    final res = await api.get('/api/v2/mobile/township-grievances');
    if (res['grievances'] is List) {
      return (res['grievances'] as List).toList();
    }
  } catch (e) {
    debugPrint('Error loading grievances: $e');
  }
  return [];
});

class TownshipGrievancesPage extends ConsumerStatefulWidget {
  const TownshipGrievancesPage({super.key});

  @override
  ConsumerState<TownshipGrievancesPage> createState() => _TownshipGrievancesPageState();
}

class _TownshipGrievancesPageState extends ConsumerState<TownshipGrievancesPage> {
  final _titleController = TextEditingController();
  final _descController = TextEditingController();
  String _selectedCategory = 'water_supply';
  String _selectedPriority = 'medium';
  bool _isSubmitting = false;

  static const List<String> _categoryKeys = [
    'water_supply',
    'street_lighting',
    'drainage_sanitation',
    'security_gate',
    'road_civil_work',
    'park_horticulture',
    'other',
  ];

  String _categoryLabel(AppLocalizations l10n, String key) {
    switch (key) {
      case 'water_supply':
        return l10n.townGrievCatWater;
      case 'street_lighting':
        return l10n.townGrievCatLighting;
      case 'drainage_sanitation':
        return l10n.townGrievCatDrainage;
      case 'security_gate':
        return l10n.townGrievCatSecurity;
      case 'road_civil_work':
        return l10n.townGrievCatRoads;
      case 'park_horticulture':
        return l10n.townGrievCatParks;
      case 'other':
        return l10n.townGrievCatOther;
      default:
        return key;
    }
  }

  String _priorityLabel(AppLocalizations l10n, String value) {
    switch (value) {
      case 'low':
        return l10n.townGrievPriorityLow;
      case 'medium':
        return l10n.townGrievPriorityMedium;
      case 'high':
        return l10n.townGrievPriorityHigh;
      case 'emergency':
        return l10n.townGrievPriorityEmergency;
      default:
        return value.toUpperCase();
    }
  }

  @override
  void dispose() {
    _titleController.dispose();
    _descController.dispose();
    super.dispose();
  }

  void _showLodgeDialog() {
    final l10n = AppLocalizations.of(context);
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Container(
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
          ),
          padding: EdgeInsets.only(
            left: 20,
            right: 20,
            top: 20,
            bottom: MediaQuery.of(ctx).viewInsets.bottom + 24,
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      l10n.townGrievLodgeTitle,
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF0B194C)),
                    ),
                    IconButton(
                      icon: const Icon(Icons.close),
                      onPressed: () => Navigator.pop(ctx),
                    ),
                  ],
                ),
                Text(
                  l10n.townGriev48hNote,
                  style: const TextStyle(fontSize: 12, color: Colors.grey),
                ),
                const SizedBox(height: 16),

                // Category
                Text(l10n.categoryLabel, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13, color: Color(0xFF0B194C))),
                const SizedBox(height: 6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: const Color(0xFFE8DFD0)),
                  ),
                  child: DropdownButtonHideUnderline(
                    child: DropdownButton<String>(
                      isExpanded: true,
                      value: _selectedCategory,
                      items: _categoryKeys.map((k) {
                        return DropdownMenuItem(value: k, child: Text(_categoryLabel(l10n, k), style: const TextStyle(fontSize: 14)));
                      }).toList(),
                      onChanged: (val) {
                        if (val != null) setModalState(() => _selectedCategory = val);
                      },
                    ),
                  ),
                ),
                const SizedBox(height: 14),

                // Priority
                Text(l10n.priorityLabel, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13, color: Color(0xFF0B194C))),
                const SizedBox(height: 6),
                Row(
                  children: ['low', 'medium', 'high', 'emergency'].map((p) {
                    final isSel = _selectedPriority == p;
                    return Expanded(
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 3),
                        child: InkWell(
                          onTap: () => setModalState(() => _selectedPriority = p),
                          borderRadius: BorderRadius.circular(8),
                          child: Container(
                            padding: const EdgeInsets.symmetric(vertical: 8),
                            decoration: BoxDecoration(
                              color: isSel ? const Color(0xFF0B194C) : const Color(0xFFFAF7F0),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: isSel ? const Color(0xFF0B194C) : const Color(0xFFE8DFD0)),
                            ),
                            alignment: Alignment.center,
                            child: Text(
                              _priorityLabel(l10n, p),
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                                color: isSel ? const Color(0xFFD4AF37) : const Color(0xFF1E293B),
                              ),
                            ),
                          ),
                        ),
                      ),
                    );
                  }).toList(),
                ),
                const SizedBox(height: 14),

                // Title
                Text(l10n.townGrievComplaintTitle, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13, color: Color(0xFF0B194C))),
                const SizedBox(height: 6),
                TextField(
                  controller: _titleController,
                  decoration: InputDecoration(
                    hintText: l10n.townGrievTitleHint,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFE8DFD0))),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                  ),
                ),
                const SizedBox(height: 14),

                // Description
                Text(l10n.townGrievDescription, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13, color: Color(0xFF0B194C))),
                const SizedBox(height: 6),
                TextField(
                  controller: _descController,
                  maxLines: 3,
                  decoration: InputDecoration(
                    hintText: l10n.townGrievDescriptionHint,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFE8DFD0))),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                  ),
                ),
                const SizedBox(height: 20),

                // Submit Button
                SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: ElevatedButton(
                    onPressed: _isSubmitting ? null : () => _submitGrievance(ctx, setModalState),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0B194C),
                      foregroundColor: const Color(0xFFD4AF37),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      elevation: 0,
                    ),
                    child: _isSubmitting
                        ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Color(0xFFD4AF37)))
                        : Text(l10n.townGrievSubmit, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _submitGrievance(BuildContext modalCtx, StateSetter setModalState) async {
    final title = _titleController.text.trim();
    final desc = _descController.text.trim();
    if (title.isEmpty || desc.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
            content:
                Text(AppLocalizations.of(context).townGrievFillBoth)),
      );
      return;
    }

    setModalState(() => _isSubmitting = true);
    final api = ApiService();
    try {
      final res = await api.post('/api/v2/mobile/township-grievances', data: {
        'category': _selectedCategory,
        'priority': _selectedPriority,
        'title': title,
        'description': desc,
      });

      if (!modalCtx.mounted) return;
      Navigator.pop(modalCtx);
      _titleController.clear();
      _descController.clear();
      ref.invalidate(townshipGrievancesProvider);
      if (!mounted) return;
      final message = (res['message'] as String?) ??
          AppLocalizations.of(context)
              .townGrievSubmitted('${res['ticket_token']}');
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: const Color(0xFF0B194C),
        ),
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(
                AppLocalizations.of(context).townGrievSubmitFailed('$e'))));
      }
    } finally {
      setModalState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final grievancesAsync = ref.watch(townshipGrievancesProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(l10n.townGrievHelpdeskTitle, style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(townshipGrievancesProvider),
            tooltip: l10n.refresh,
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _showLodgeDialog,
        backgroundColor: const Color(0xFF0B194C),
        foregroundColor: const Color(0xFFD4AF37),
        icon: const Icon(Icons.add_circle_outline),
        label: Text(l10n.townGrievLodgeComplaint, style: const TextStyle(fontWeight: FontWeight.w700)),
      ),
      body: grievancesAsync.when(
        data: (list) => _buildList(context, list),
        loading: () => const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => Center(child: Text(l10n.errorWith('$e'))),
      ),
    );
  }

  Widget _buildList(BuildContext context, List<dynamic> list) {
    final l10n = AppLocalizations.of(context);
    if (list.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(Icons.thumb_up_alt_outlined, size: 64, color: Colors.green[400]),
              const SizedBox(height: 16),
              Text(
                l10n.townGrievEmptyTitle,
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: Color(0xFF0B194C)),
              ),
              const SizedBox(height: 8),
              Text(
                l10n.townGrievEmptyHint,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 13, color: Colors.grey),
              ),
              const SizedBox(height: 24),
              ElevatedButton.icon(
                onPressed: _showLodgeDialog,
                icon: const Icon(Icons.add),
                label: Text(l10n.townGrievLodgeFirst),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0B194C),
                  foregroundColor: const Color(0xFFD4AF37),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ],
          ),
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: list.length,
      itemBuilder: (context, index) {
        final g = list[index] as Map<String, dynamic>;
        final token = g['ticket_token']?.toString() ?? '#$index';
        final title = g['title']?.toString() ?? l10n.townGrievFallbackTitle;
        final desc = g['description']?.toString() ?? '';
        final status = (g['status'] ?? 'open').toString().toLowerCase();
        final category = g['category']?.toString() ?? 'other';
        final catLabel = _categoryLabel(l10n, category);

        Color statusColor = const Color(0xFFD97706);
        if (status == 'resolved' || status == 'closed') {
          statusColor = const Color(0xFF10B981);
        } else if (status == 'in_progress') {
          statusColor = const Color(0xFF0284C7);
        }

        return Container(
          margin: const EdgeInsets.only(bottom: 12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: const Color(0xFFE8DFD0)),
            boxShadow: [
              BoxShadow(color: Colors.black.withValues(alpha: 0.03), blurRadius: 10, offset: const Offset(0, 4)),
            ],
          ),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      token,
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Colors.grey),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                      decoration: BoxDecoration(
                        color: statusColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(color: statusColor),
                      ),
                      child: Text(
                        statusLabel(AppLocalizations.of(context), status),
                        style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: statusColor),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  title,
                  style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF0B194C)),
                ),
                const SizedBox(height: 4),
                Text(
                  desc,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 13, color: Color(0xFF4B5563)),
                ),
                const SizedBox(height: 12),
                Divider(color: Colors.grey.withValues(alpha: 0.15), height: 1),
                const SizedBox(height: 8),
                Wrap(
                  alignment: WrapAlignment.spaceBetween,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  spacing: 8,
                  runSpacing: 4,
                  children: [
                    Text(
                      catLabel,
                      style: const TextStyle(fontSize: 11, color: Colors.grey, fontWeight: FontWeight.w500),
                    ),
                    Row(
                      children: [
                        const Icon(Icons.timer_outlined, size: 14, color: Colors.grey),
                        const SizedBox(width: 4),
                        Text(l10n.townGrievTarget48h, style: const TextStyle(fontSize: 11, color: Colors.grey)),
                      ],
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}

