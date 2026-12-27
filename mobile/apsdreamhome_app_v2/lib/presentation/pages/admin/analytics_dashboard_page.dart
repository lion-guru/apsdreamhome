import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/services/api_service.dart';
import '../../../core/utils/logger.dart';
import '../../../core/utils/parse_helpers.dart';
import '../../../core/localization/app_localizations.dart';

/// Analytics Dashboard Page
/// Real-time stats and insights for admin
class AnalyticsDashboardPage extends ConsumerStatefulWidget {
  const AnalyticsDashboardPage({super.key});

  @override
  ConsumerState<AnalyticsDashboardPage> createState() =>
      _AnalyticsDashboardPageState();
}

class _AnalyticsDashboardPageState
    extends ConsumerState<AnalyticsDashboardPage> {
  String _timeRange = 'today';

  @override
  Widget build(BuildContext context) {
    final overviewAsync = ref.watch(_adminOverviewProvider);

    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(_adminOverviewProvider),
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildTimeRangeSelector(),
            const SizedBox(height: 24),
            overviewAsync.when(
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.all(40),
                  child: CircularProgressIndicator(),
                ),
              ),
              error: (e, _) => _buildErrorCard(e.toString()),
              data: (data) => _buildContent(data),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildContent(Map<String, dynamic> data) {
    final stats = (data['stats'] as Map<String, dynamic>?) ?? {};
    final recentActivity = (data['recent_activity'] as List<dynamic>?) ?? [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildStatsGrid(stats),
        const SizedBox(height: 24),
        _buildRecentActivity(recentActivity),
      ],
    );
  }

  Widget _buildErrorCard(String message) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Center(
          child: Column(
            children: [
              Icon(Icons.error_outline, size: 48, color: Colors.red.shade300),
              const SizedBox(height: 16),
              Text(
                AppLocalizations.of(context).failedToLoadAnalytics,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Colors.grey.shade800,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                message,
                style: TextStyle(color: Colors.grey.shade600),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                onPressed: () => ref.invalidate(_adminOverviewProvider),
                icon: const Icon(Icons.refresh),
                label: Text(AppLocalizations.of(context).retryLabel),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildTimeRangeSelector() {
    final l10n = AppLocalizations.of(context);
    final ranges = <String, String>{
      'today': l10n.timeRangeToday,
      'week': l10n.timeRangeWeek,
      'month': l10n.timeRangeMonth,
      'year': l10n.timeRangeYear,
    };
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(8),
        child: Row(
          children: ranges.entries.map((entry) {
            final range = entry.key;
            final isSelected = _timeRange == range;
            return Expanded(
              child: GestureDetector(
                onTap: () => setState(() => _timeRange = range),
                child: Container(
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  decoration: BoxDecoration(
                    color: isSelected
                        ? Colors.blue.shade700
                        : Colors.transparent,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    entry.value.toUpperCase(),
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      color: isSelected ? Colors.white : Colors.grey.shade700,
                      fontWeight: FontWeight.bold,
                      fontSize: 12,
                    ),
                  ),
                ),
              ),
            );
          }).toList(),
        ),
      ),
    );
  }

  Widget _buildStatsGrid(Map<String, dynamic> stats) {
    final totalLeads = parseInt(stats['total_leads']);
    final hotLeads = parseInt(stats['hot_leads']);
    final bookingsToday = parseInt(stats['bookings_today']);
    final totalRevenue = parseDouble(stats['total_revenue']);
    final pendingCommissions =
        parseInt(stats['pending_commissions']);
    final totalUsers = parseInt(stats['total_users']);

    return GridView.count(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      crossAxisCount: 2,
      crossAxisSpacing: 12,
      mainAxisSpacing: 12,
      childAspectRatio: 1.5,
      children: [
        _buildStatCard(
          AppLocalizations.of(context).totalUsersLabel,
          '$totalUsers',
          Icons.people,
          Colors.blue,
          AppLocalizations.of(context).hotLeadsCount('$hotLeads'),
        ),
        _buildStatCard(
          AppLocalizations.of(context).revenueLabel,
          '₹${(totalRevenue / 100000).toStringAsFixed(1)}L',
          Icons.account_balance_wallet,
          Colors.green,
          AppLocalizations.of(context).bookingsTodayCount('$bookingsToday'),
        ),
        _buildStatCard(
          AppLocalizations.of(context).totalLeadsLabel,
          '$totalLeads',
          Icons.trending_up,
          Colors.orange,
          AppLocalizations.of(context).hotLeadsCount('$hotLeads'),
        ),
        _buildStatCard(
          AppLocalizations.of(context).pendingCommissionsLabel,
          '$pendingCommissions',
          Icons.payment,
          Colors.purple,
          AppLocalizations.of(context).awaitingApprovalLabel,
        ),
      ],
    );
  }

  Widget _buildStatCard(
    String title,
    String value,
    IconData icon,
    Color color,
    String subtitle,
  ) {
    return Card(
      elevation: 2,
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            colors: [color.withValues(alpha: 0.1), Colors.white],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
          borderRadius: BorderRadius.circular(12),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(icon, color: color, size: 24),
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  value,
                  style: TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.bold,
                    color: color,
                  ),
                ),
                Text(
                  title,
                  style: TextStyle(fontSize: 13, color: Colors.grey.shade600),
                ),
                Text(
                  subtitle,
                  style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRecentActivity(List<dynamic> activities) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context).recentActivityTitle,
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            if (activities.isEmpty)
              Center(
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    children: [
                      Icon(
                        Icons.history,
                        size: 48,
                        color: Colors.grey.shade300,
                      ),
                      const SizedBox(height: 12),
                      Text(
                        AppLocalizations.of(context).noRecentActivity,
                        style: TextStyle(
                          color: Colors.grey.shade500,
                          fontSize: 14,
                        ),
                      ),
                    ],
                  ),
                ),
              )
            else
              ...activities.map((activity) {
                final type =
                    (activity['interaction_type'] as String?) ?? 'note';
                final subject = (activity['subject'] as String?) ?? '';
                final body = (activity['body'] as String?) ?? '';
                final leadName =
                    (activity['lead_name'] as String?) ?? AppLocalizations.current.unknownLeadLabel;
                final createdAt = (activity['created_at'] as String?) ?? '';

                IconData icon;
                Color color;
                switch (type) {
                  case 'call':
                    icon = Icons.phone;
                    color = Colors.green;
                    break;
                  case 'email':
                    icon = Icons.email;
                    color = Colors.blue;
                    break;
                  case 'sms':
                    icon = Icons.sms;
                    color = Colors.orange;
                    break;
                  case 'visit':
                    icon = Icons.location_on;
                    color = Colors.purple;
                    break;
                  default:
                    icon = Icons.note;
                    color = Colors.grey;
                }

                final description = subject.isNotEmpty ? subject : body;
                final timeAgo = _formatTimeAgo(createdAt);

                return _buildActivityItem(
                  icon,
                  color,
                  type.toUpperCase(),
                  '$leadName: $description',
                  timeAgo,
                );
              }),
          ],
        ),
      ),
    );
  }

  String _formatTimeAgo(String dateTimeStr) {
    if (dateTimeStr.isEmpty) return '';
    try {
      final dt = DateTime.parse(dateTimeStr);
      final diff = DateTime.now().difference(dt);
      final l10n = AppLocalizations.current;
      if (diff.inMinutes < 1) return l10n.justNowLabel;
      if (diff.inMinutes < 60) return l10n.minutesAgoShort('${diff.inMinutes}');
      if (diff.inHours < 24) return l10n.hoursAgoShort('${diff.inHours}');
      return l10n.daysAgoShort('${diff.inDays}');
    } catch (_) {
      return dateTimeStr;
    }
  }

  Widget _buildActivityItem(
    IconData icon,
    Color color,
    String title,
    String description,
    String time,
  ) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(icon, color: color, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
                Text(
                  description,
                  style: TextStyle(fontSize: 13, color: Colors.grey.shade600),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                Text(
                  time,
                  style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

// ─── Providers ────────────────────────────────────────────────────────

final _adminOverviewProvider = FutureProvider<Map<String, dynamic>>((
  ref,
) async {
  try {
    final response = await ApiService().get('/crm/admin-overview');
    if (response['success'] == true) {
      return {
        'stats': response['stats'] ?? {},
        'recent_activity': response['recent_activity'] ?? [],
      };
    }
    return {'stats': {}, 'recent_activity': []};
  } catch (e) {
    AppLogger.error('Failed to fetch admin overview', e);
    return {'stats': {}, 'recent_activity': []};
  }
});
