import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_riverpod/legacy.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/parse_helpers.dart';
import '../../../core/providers/auth_provider.dart';
import '../../widgets/app_widgets.dart';
import '../../widgets/glass_card.dart';
import '../site_visit/site_visit_page.dart';

/// Agent Site Visits Page - View and manage site visit schedules
class AgentSiteVisitsPage extends ConsumerWidget {
  const AgentSiteVisitsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final userAsync = ref.watch(currentUserDataProvider);

    return Scaffold(
      body: userAsync.when(
        data: (user) {
          if (user == null) {
            return AppWidgets.errorWidget(
              message: AppLocalizations.of(context).agentUserNotFound,
              onRetry: () => ref.refresh(currentUserDataProvider),
            );
          }
          return _buildBody(context, ref, user);
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, stack) => AppWidgets.errorWidget(
          message: error.toString(),
          onRetry: () => ref.refresh(currentUserDataProvider),
        ),
      ),
    );
  }

  Widget _buildBody(BuildContext context, WidgetRef ref, dynamic user) {
    final l10n = AppLocalizations.of(context);
    final userId = parseInt(user is Map ? (user['id'] ?? user['userId']) : user.id);
    final filterIndex = ref.watch(_agentSiteVisitFilterProvider);
    final visitsAsync = ref.watch(_agentSiteVisitsProvider(userId));

    return RefreshIndicator(
      onRefresh: () async {
        ref.invalidate(_agentSiteVisitsProvider(userId));
        await Future.delayed(const Duration(milliseconds: 500));
      },
      color: AppTheme.primaryColor,
      child: CustomScrollView(
        slivers: [
          SliverToBoxAdapter(child: _buildAppBar(context)),
          SliverToBoxAdapter(child: _buildFilterChips(context, ref)),
          SliverToBoxAdapter(
            child: AppWidgets.sectionHeader(
              title: l10n.agentVisitTitle,
              subtitle: l10n.agentVisitSubtitle,
              onSeeAll: () {},
            ),
          ),
          SliverToBoxAdapter(
            child: visitsAsync.when(
              data: (visits) {
                final filtered = _filterVisits(visits, filterIndex);
                if (filtered.isEmpty) {
                  return _buildEmptyState(context);
                }
                return _buildVisitsList(context, ref, userId, filtered);
              },
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.all(32),
                  child:
                      CircularProgressIndicator(color: AppTheme.primaryColor),
                ),
              ),
              error: (error, stack) => AppWidgets.errorWidget(
                message: error.toString(),
                onRetry: () =>
                    ref.invalidate(_agentSiteVisitsProvider(userId)),
              ),
            ),
          ),
          const SliverToBoxAdapter(child: SizedBox(height: 32)),
        ],
      ),
    );
  }

  Widget _buildAppBar(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
      ),
      child: SafeArea(
        child: Row(
          children: [
            Container(
              width: 60,
              height: 60,
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(16),
              ),
              child: const Icon(
                Icons.location_on_rounded,
                color: Colors.white,
                size: 30,
              ),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    l10n.agentVisitTitle,
                    style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                          color: Colors.white,
                          fontWeight: FontWeight.w800,
                        ),
                  ),
                  Text(
                    l10n.agentVisitAppBarSubtitle,
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: Colors.white.withValues(alpha: 0.8),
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

  List<dynamic> _filterVisits(List<dynamic> visits, int filterIndex) {
    if (filterIndex == 0) return visits;
    final now = DateTime.now();
    bool isUpcoming(dynamic v) {
      final m = v as Map;
      final at = DateTime.tryParse('${m['scheduled_at'] ?? ''}');
      final st = '${m['status'] ?? ''}'.toLowerCase();
      if (st == 'completed' || st == 'cancelled') return false;
      return at != null ? at.isAfter(now) : true;
    }

    return visits.where((v) {
      final st = '${(v as Map)['status'] ?? ''}'.toLowerCase();
      return switch (filterIndex) {
        1 => isUpcoming(v),
        2 => st == 'completed',
        3 => st == 'cancelled',
        _ => true,
      };
    }).toList();
  }

  Widget _buildFilterChips(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final filters = [
      l10n.filterAll,
      l10n.agentVisitUpcoming,
      l10n.statusCompleted,
      l10n.statusCancelled,
    ];
    final selected = ref.watch(_agentSiteVisitFilterProvider);
    return Container(
      height: 50,
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: filters.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          final isSelected = index == selected;
          return FilterChip(
            label: Text(filters[index]),
            selected: isSelected,
            onSelected: (_) {
              ref.read(_agentSiteVisitFilterProvider.notifier).state = index;
            },
            selectedColor: AppTheme.primaryColor.withValues(alpha: 0.2),
            checkmarkColor: AppTheme.primaryColor,
            labelStyle: TextStyle(
              color: isSelected ? AppTheme.primaryColor : Colors.grey[700],
              fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
            ),
          );
        },
      ),
    );
  }

  Widget _buildEmptyState(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 100,
              height: 100,
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    AppTheme.primaryColor.withValues(alpha: 0.2),
                    AppTheme.secondaryColor.withValues(alpha: 0.2),
                  ],
                ),
                borderRadius: BorderRadius.circular(24),
              ),
              child: const Icon(Icons.map_outlined, size: 50, color: Colors.grey),
            ),
            const SizedBox(height: 24),
            Text(
              l10n.agentVisitEmptyTitle,
              style: AppTheme.headlineMedium.copyWith(
                color: Colors.grey[800],
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              l10n.agentVisitEmptyHint,
              style: TextStyle(color: Colors.grey[600], fontSize: 16),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildVisitsList(BuildContext context, WidgetRef ref, int userId, List<dynamic> visits) {
    return ListView.separated(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: visits.length,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (context, index) {
        final visit = visits[index] as Map<String, dynamic>;
        return _buildVisitCard(context, ref, userId, visit);
      },
    );
  }

  Widget _buildVisitCard(BuildContext context, WidgetRef ref, int userId, Map<String, dynamic> visit) {
    final l10n = AppLocalizations.of(context);
    final leadName = visit['lead_name']?.toString() ?? l10n.agentVisitUnknownLead;
    final leadPhone = visit['lead_phone']?.toString() ?? '';
    final colonyName =
        visit['colony_name']?.toString() ?? visit['property_title']?.toString() ?? '';
    final scheduledAt = visit['scheduled_at']?.toString() ?? '';
    final status = visit['status']?.toString() ?? 'scheduled';
    final visitId = visit['id']?.toString() ?? '';

    final isUpcoming = scheduledAt.isNotEmpty &&
        DateTime.tryParse(scheduledAt)?.isAfter(DateTime.now()) == true;

    Color statusColor;
    IconData statusIcon;
    String statusLabel;
    switch (status.toLowerCase()) {
      case 'completed':
        statusColor = AppTheme.successColor;
        statusIcon = Icons.check_circle_rounded;
        statusLabel = l10n.statusCompleted;
        break;
      case 'cancelled':
        statusColor = Colors.red;
        statusIcon = Icons.cancel_rounded;
        statusLabel = l10n.statusCancelled;
        break;
      default:
        statusColor = isUpcoming ? AppTheme.warningColor : Colors.grey;
        statusIcon = Icons.schedule_rounded;
        statusLabel = isUpcoming ? l10n.agentVisitUpcoming : l10n.agentVisitPast;
    }

    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.1,
      blur: 8,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: AppTheme.primaryColor.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.location_on_rounded,
                    color: AppTheme.primaryColor, size: 24),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      leadName,
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        fontSize: 16,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    if (colonyName.isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Row(
                          children: [
                            Icon(Icons.home_work_rounded,
                                size: 14, color: Colors.grey[600]),
                            const SizedBox(width: 6),
                            Expanded(
                              child: Text(
                                colonyName,
                                style: TextStyle(
                                    color: Colors.grey[600], fontSize: 12),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(statusIcon, color: statusColor, size: 12),
                    const SizedBox(width: 4),
                    Text(
                      statusLabel,
                      style: TextStyle(
                        color: statusColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 11,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (scheduledAt.isNotEmpty) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                const Icon(Icons.calendar_today_rounded,
                    size: 16, color: AppTheme.primaryColor),
                const SizedBox(width: 8),
                Text(
                  l10n.agentVisitWhen(_formatDateTime(scheduledAt)),
                  style: TextStyle(color: Colors.grey[700], fontSize: 13),
                ),
              ],
            ),
          ],
          if (leadPhone.isNotEmpty) ...[
            const SizedBox(height: 6),
            Row(
              children: [
                Icon(Icons.phone_rounded, size: 14, color: Colors.grey[600]),
                const SizedBox(width: 8),
                Text(
                  leadPhone,
                  style: TextStyle(color: Colors.grey[600], fontSize: 13),
                ),
              ],
            ),
          ],
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              OutlinedButton.icon(
                onPressed: visitId.isEmpty ? null : () => _sendPin(context, ref, visitId, userId),
                icon: const Icon(Icons.share_location, size: 16),
                label: Text(l10n.agentVisitSendPin,
                    style: const TextStyle(fontSize: 12)),
                style: OutlinedButton.styleFrom(foregroundColor: AppTheme.successColor, side: BorderSide(color: AppTheme.successColor.withValues(alpha: 0.5))),
              ),
              OutlinedButton.icon(
                onPressed: visitId.isEmpty ? null : () => _showOutcomeSheet(context, ref, visitId, userId),
                icon: const Icon(Icons.task_alt, size: 16),
                label: Text(l10n.agentVisitOutcome,
                    style: const TextStyle(fontSize: 12)),
                style: OutlinedButton.styleFrom(foregroundColor: Colors.orange, side: BorderSide(color: Colors.orange.withValues(alpha: 0.5))),
              ),
              if (isUpcoming && status.toLowerCase() == 'scheduled')
                ElevatedButton.icon(
                  onPressed: () => _startVisit(context, visitId, visit),
                  icon: const Icon(Icons.play_arrow_rounded, size: 16, color: Colors.white),
                  label: Text(l10n.agentVisitStart,
                      style: const TextStyle(fontSize: 12)),
                  style: ElevatedButton.styleFrom(backgroundColor: AppTheme.primaryColor, foregroundColor: Colors.white),
                ),
              if (visitId.isNotEmpty)
                OutlinedButton.icon(
                  // Direct push like _startVisit: context.push('/agent/...')
                  // hits the router role guard for telecaller/associate
                  // assignees (this page serves all three roles).
                  onPressed: () => _startVisit(context, visitId, visit),
                  icon: const Icon(Icons.info_outline_rounded, size: 16),
                  label: Text(l10n.agentVisitDetails,
                      style: const TextStyle(fontSize: 12)),
                  style: OutlinedButton.styleFrom(foregroundColor: AppTheme.infoColor, side: BorderSide(color: AppTheme.infoColor.withValues(alpha: 0.5))),
                ),
            ],
          ),
        ],
      ),
    );
  }

  String _formatDateTime(String dateStr) {
    try {
      final date = DateTime.parse(dateStr);
      return '${date.day}/${date.month}/${date.year} ${date.hour}:${date.minute.toString().padLeft(2, '0')}';
    } catch (_) {
      return dateStr;
    }
  }

  void _startVisit(BuildContext context, String visitId, Map<String, dynamic> visit) {
    final id = int.tryParse(visitId);
    final propName = visit['colony_name']?.toString() ??
        visit['property_title']?.toString() ??
        AppLocalizations.of(context).agentVisitFallbackName;
    final lat = double.tryParse(
        visit['colony_lat']?.toString() ?? visit['latitude']?.toString() ?? '');
    final lng = double.tryParse(
        visit['colony_lng']?.toString() ?? visit['longitude']?.toString() ?? '');
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => SiteVisitPage(
          visitId: id,
          propertyName: propName,
          destLat: lat,
          destLng: lng,
        ),
      ),
    );
  }

  Future<void> _sendPin(BuildContext context, WidgetRef ref, String visitId, int userId) async {
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.sendSiteVisitPin(visitId);
      if (context.mounted) {
        final l10n = AppLocalizations.of(context);
        final url = res['whatsapp_customer_url']?.toString() ?? res['colony_gps_url']?.toString() ?? '';
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(url.isNotEmpty
                ? l10n.agentVisitPinReady(url)
                : l10n.agentVisitPinSent)));
      }
      ref.invalidate(_agentSiteVisitsProvider(userId));
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content:
                Text(AppLocalizations.of(context).agentVisitSendPinFailed('$e'))));
      }
    }
  }

  void _showOutcomeSheet(BuildContext context, WidgetRef ref, String visitId, int userId) {
    final l10n = AppLocalizations.of(context);
    final outcomes = ['completed', 'interested', 'token_booked', 'not_interested', 'rescheduled'];
    String selected = outcomes.first;
    final notesCtrl = TextEditingController();
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom, left: 16, right: 16, top: 16),
        child: StatefulBuilder(builder: (ctx, setS) {
          return Column(mainAxisSize: MainAxisSize.min, children: [
            Text(l10n.agentVisitOutcomeTitle,
                style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: selected,
              items: outcomes.map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
              onChanged: (v) => setS(() => selected = v ?? outcomes.first),
              decoration: InputDecoration(
                  labelText: l10n.agentVisitOutcome,
                  border: const OutlineInputBorder()),
            ),
            const SizedBox(height: 12),
            TextField(controller: notesCtrl, decoration: InputDecoration(labelText: l10n.notesOptional, border: const OutlineInputBorder()), maxLines: 3),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () async {
                  try {
                    final api = ApiService();
                    AppConstants.initBaseUrl();
                    await api.markSiteVisitOutcome(visitId: visitId, outcome: selected, outcomeNotes: notesCtrl.text.trim().isEmpty ? null : notesCtrl.text.trim());
                    if (ctx.mounted) Navigator.pop(ctx);
                    if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.agentVisitOutcomeSaved)));
                    ref.invalidate(_agentSiteVisitsProvider(userId));
                  } catch (e) {
                    if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(l10n.agentVisitFailed('$e'))));
                  }
                },
                style: ElevatedButton.styleFrom(backgroundColor: AppTheme.primaryColor, foregroundColor: Colors.white),
                child: Text(l10n.agentVisitSaveOutcome),
              ),
            ),
            const SizedBox(height: 16),
          ]);
        }),
      ),
    );
  }
}

// Provider
final _agentSiteVisitFilterProvider = StateProvider<int>((ref) => 0);

final _agentSiteVisitsProvider =
    FutureProvider.family<List<dynamic>, int>((ref, userId) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final response =
      await api.get('${AppConstants.apiVersion}/agent/site-visits');
  if (response['success'] == true && response['data'] != null) {
    final data = response['data'];
    final visits = (data is List ? data : data['visits'] ?? []) as List;
    return List<Map<String, dynamic>>.from(visits);
  }
  // Surface failures to the error widget instead of masquerading as
  // an empty schedule (previous catch-all returned []).
  throw Exception(response['message']?.toString() ??
      AppLocalizations.current.agentVisitLoadFailed);
});
