import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/services/api_service.dart';
import '../../../core/constants/app_constants.dart';

/// Provider for telecaller dashboard data
final telecallerDashboardProvider = FutureProvider<Map<String, dynamic>>((
  ref,
) async {
  final api = ApiService();
  try {
    final response = await api.get('admin/telecaller-dashboard');
    if (response['success'] == true) {
      return Map<String, dynamic>.from(response['data'] as Map? ?? {});
    }
  } catch (e) {
    // Fall back to empty data
  }
  return {};
});

/// Claimable pool (unassigned leads) — web telecaller portal parity.
/// Throws on failure so the section shows an honest error, not a fake empty pool.
final telecallerPoolProvider = FutureProvider<List<Map<String, dynamic>>>((
  ref,
) async {
  final api = ApiService();
  final response = await api.get('telecaller/leads/pool');
  if (response['success'] == true && response['data'] is List) {
    return (response['data'] as List)
        .whereType<Map<String, dynamic>>()
        .toList();
  }
  throw StateError(
    response['error']?.toString() ?? 'Failed to load claimable pool',
  );
});

/// Telecaller/Daily Caller Dashboard
/// Salary + Commission based calling system
class TelecallerDashboardPage extends ConsumerStatefulWidget {
  const TelecallerDashboardPage({super.key});

  @override
  ConsumerState<TelecallerDashboardPage> createState() =>
      _TelecallerDashboardPageState();
}

class _TelecallerDashboardPageState
    extends ConsumerState<TelecallerDashboardPage> {
  int _selectedIndex = 0;
  String? _actionLeadId;

  @override
  Widget build(BuildContext context) {
    final dashboardAsync = ref.watch(telecallerDashboardProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Telecaller Dashboard'),
        actions: [
          IconButton(
            icon: const Icon(Icons.phone_in_talk),
            tooltip: 'Auto-Dialer',
            onPressed: () => context.push('/auto-dialer'),
          ),
          IconButton(
            icon: const Icon(Icons.notifications),
            tooltip: 'Notifications',
            onPressed: () => context.push('/notifications'),
          ),
          IconButton(
            icon: const Icon(Icons.person),
            tooltip: 'Profile',
            onPressed: () => context.push('/profile'),
          ),
        ],
      ),
      body: dashboardAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => _buildBody(context, {}),
        data: (data) => _buildBody(context, data),
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedIndex,
        onDestinationSelected: (index) =>
            setState(() => _selectedIndex = index),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home),
            label: 'Home',
          ),
          NavigationDestination(
            icon: Icon(Icons.people_outlined),
            selectedIcon: Icon(Icons.people),
            label: 'My Leads',
          ),
          NavigationDestination(
            icon: Icon(Icons.assessment_outlined),
            selectedIcon: Icon(Icons.assessment),
            label: 'Report',
          ),
          NavigationDestination(
            icon: Icon(Icons.account_balance_wallet_outlined),
            selectedIcon: Icon(Icons.account_balance_wallet),
            label: 'Earnings',
          ),
        ],
      ),
    );
  }

  Widget _buildBody(BuildContext context, Map<String, dynamic> data) {
    final leads = (data['leads'] as List? ?? []).cast<Map<String, dynamic>>();
    final stats = Map<String, dynamic>.from(
      (data['today_stats'] as Map?) ?? {},
    );
    final earnings = Map<String, dynamic>.from(
      (data['earnings'] as Map?) ?? {},
    );
    final performance = Map<String, dynamic>.from(
      (data['monthly_performance'] as Map?) ?? {},
    );

    return IndexedStack(
      index: _selectedIndex,
      children: [
        _buildHomeTab(stats, leads),
        _buildLeadsTab(leads),
        _buildReportTab(stats, performance),
        _buildEarningsTab(earnings),
      ],
    );
  }

  Widget _buildHomeTab(
    Map<String, dynamic> stats,
    List<Map<String, dynamic>> leads,
  ) {
    final completedCalls = int.tryParse('${stats['completed_calls'] ?? ''}') ?? 0;
    final targetCalls = int.tryParse('${stats['target_calls'] ?? ''}') ?? 50;
    final connected = int.tryParse('${stats['connected'] ?? ''}') ?? 0;
    final validLeads = int.tryParse('${stats['valid_leads'] ?? ''}') ?? 0;

    final highPriorityLeads = leads
        .where((lead) => lead['priority'] == 'high')
        .toList();

    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(telecallerDashboardProvider),
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildWelcomeCard(),
            const SizedBox(height: 16),
            _buildProgressCard(completedCalls, targetCalls),
            const SizedBox(height: 16),
            _buildQuickStats(connected, validLeads),
            const SizedBox(height: 12),
            Card(
              child: InkWell(
                onTap: () => context.push('/telecaller/site-visits'),
                child: const Padding(
                  padding: EdgeInsets.all(16),
                  child: Row(
                    children: [
                      Icon(Icons.location_on_outlined, color: Colors.teal),
                      SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Site Visits Assigned to Me',
                                style: TextStyle(
                                    fontWeight: FontWeight.w700, fontSize: 15)),
                            Text(
                                'Aapko assign ki gayi visits dekhein, pin bhejein, outcome bharein',
                                style:
                                    TextStyle(fontSize: 12, color: Colors.grey)),
                          ],
                        ),
                      ),
                      Icon(Icons.chevron_right),
                    ],
                  ),
                ),
              ),
            ),
            const SizedBox(height: 16),
            _buildPriorityLeadsSection(highPriorityLeads),
            const SizedBox(height: 16),
            _buildPoolSection(),
            const SizedBox(height: 16),
            _buildQuickActions(),
          ],
        ),
      ),
    );
  }

  Widget _buildWelcomeCard() {
    return Card(
      color: Theme.of(context).colorScheme.primaryContainer,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            const CircleAvatar(radius: 30, child: Icon(Icons.person, size: 30)),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Welcome Back!',
                    style: TextStyle(fontSize: 14, fontWeight: FontWeight.w500),
                  ),
                  const Text(
                    'Telecaller',
                    style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
                  ),
                  Text(
                    DateFormat('EEEE, d MMMM').format(DateTime.now()),
                    style: TextStyle(color: Colors.grey[600]),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildProgressCard(int completed, int target) {
    final progress = target > 0 ? completed / target : 0.0;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  "Today's Progress",
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                ),
                Text(
                  '${(progress * 100).toInt()}%',
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                    color: Colors.blue,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            LinearProgressIndicator(
              value: progress,
              minHeight: 10,
              backgroundColor: Colors.grey[300],
              valueColor: AlwaysStoppedAnimation<Color>(
                progress >= 1.0 ? Colors.green : Colors.blue,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              '$completed / $target calls completed',
              style: TextStyle(color: Colors.grey[600]),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildQuickStats(int connected, int validLeads) {
    return Row(
      children: [
        _buildStatCard(
          'Connected',
          '$connected',
          Icons.phone_in_talk,
          Colors.green,
        ),
        const SizedBox(width: 8),
        _buildStatCard(
          'Valid Leads',
          '$validLeads',
          Icons.verified_user,
          Colors.orange,
        ),
        const SizedBox(width: 8),
        _buildStatCard('Bookings', '0', Icons.book_online, Colors.purple),
      ],
    );
  }

  Widget _buildStatCard(
    String title,
    String value,
    IconData icon,
    Color color,
  ) {
    return Expanded(
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            children: [
              Icon(icon, color: color, size: 24),
              const SizedBox(height: 4),
              Text(
                value,
                style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.bold,
                ),
              ),
              Text(
                title,
                style: TextStyle(fontSize: 12, color: Colors.grey[600]),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPriorityLeadsSection(List<Map<String, dynamic>> leads) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text(
              'Priority Leads',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            TextButton(
              onPressed: () => setState(() => _selectedIndex = 1),
              child: const Text('View All'),
            ),
          ],
        ),
        const SizedBox(height: 8),
        if (leads.isEmpty)
          const Card(
            child: Padding(
              padding: EdgeInsets.all(16),
              child: Text('No priority leads assigned'),
            ),
          )
        else
          ...leads.take(2).map((lead) => _buildLeadCard(lead)),
      ],
    );
  }

  Widget _buildPoolSection() {
    final poolAsync = ref.watch(telecallerPoolProvider);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Claimable Pool',
          style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
        ),
        const SizedBox(height: 4),
        Text(
          'Unassigned leads — claim one to start calling it',
          style: TextStyle(color: Colors.grey[600], fontSize: 13),
        ),
        const SizedBox(height: 8),
        poolAsync.when(
          loading: () => const Padding(
            padding: EdgeInsets.symmetric(vertical: 12),
            child: Center(child: CircularProgressIndicator()),
          ),
          error: (e, _) => Padding(
            padding: const EdgeInsets.symmetric(vertical: 8),
            child: Text(
              'Pool unavailable right now — pull to refresh.',
              style: TextStyle(color: Colors.grey[600]),
            ),
          ),
          data: (pool) => pool.isEmpty
              ? Padding(
                  padding: const EdgeInsets.symmetric(vertical: 8),
                  child: Text(
                    'No unassigned leads right now',
                    style: TextStyle(color: Colors.grey[600]),
                  ),
                )
              : Column(
                  children: pool.map(_buildPoolCard).toList(),
                ),
        ),
      ],
    );
  }

  Widget _buildPoolCard(Map<String, dynamic> lead) {
    final id = lead['id']?.toString() ?? '';
    final busy = _actionLeadId == id;
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: ListTile(
        leading: const CircleAvatar(
          child: Icon(Icons.person_add_alt_outlined, size: 18),
        ),
        title: Text((lead['name'] ?? 'Unknown').toString()),
        subtitle: Text(
          [
            (lead['phone'] ?? '').toString(),
            (lead['source'] ?? '').toString(),
          ].where((s) => s.isNotEmpty).join(' · '),
        ),
        trailing: ElevatedButton(
          onPressed: (busy || _actionLeadId != null || id.isEmpty)
              ? null
              : () => _claimLead(lead),
          child: busy
              ? const SizedBox(
                  width: 16,
                  height: 16,
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : const Text('Claim'),
        ),
      ),
    );
  }

  Future<void> _claimLead(Map<String, dynamic> lead) async {
    final id = lead['id']?.toString() ?? '';
    if (id.isEmpty || _actionLeadId != null) return;
    setState(() => _actionLeadId = id);
    try {
      final api = ApiService();
      final res = await api.post('telecaller/leads/$id/claim');
      ref.invalidate(telecallerDashboardProvider);
      ref.invalidate(telecallerPoolProvider);
      if (!mounted) return;
      final ok = res['success'] == true;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            ok
                ? (res['message']?.toString() ?? 'Lead claimed')
                : (res['error']?.toString() ?? 'Claim failed'),
          ),
          backgroundColor: ok ? Colors.green : Colors.red,
        ),
      );
    } catch (e) {
      // 409 (already taken) lands here with the server's reason attached.
      ref.invalidate(telecallerPoolProvider);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Claim failed: $e'), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _actionLeadId = null);
    }
  }

  Future<void> _releaseLead(Map<String, dynamic> lead) async {
    final id = lead['id']?.toString() ?? '';
    if (id.isEmpty || _actionLeadId != null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Release lead?'),
        content: Text(
          'Release ${(lead['name'] ?? 'this lead').toString()} back to the claimable pool?',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Release'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _actionLeadId = id);
    try {
      final api = ApiService();
      final res = await api.post('telecaller/leads/$id/release');
      ref.invalidate(telecallerDashboardProvider);
      ref.invalidate(telecallerPoolProvider);
      if (!mounted) return;
      final ok = res['success'] == true;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            ok
                ? (res['message']?.toString() ?? 'Lead released')
                : (res['error']?.toString() ?? 'Release failed'),
          ),
          backgroundColor: ok ? Colors.green : Colors.red,
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Release failed: $e'), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _actionLeadId = null);
    }
  }

  Widget _buildLeadCard(Map<String, dynamic> lead) {
    final priority = (lead['priority'] ?? 'medium') as String;
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: ListTile(
        leading: CircleAvatar(
          backgroundColor: _getPriorityColor(priority).withValues(alpha: 0.2),
          child: Icon(Icons.person, color: _getPriorityColor(priority)),
        ),
        title: Text((lead['name'] ?? 'Unknown') as String),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text((lead['phone'] ?? '') as String),
            Text(
              (lead['notes'] ?? '') as String,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(color: Colors.grey[600]),
            ),
          ],
        ),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            IconButton(
              icon: const Icon(Icons.call, color: Colors.green),
              tooltip: 'Call lead',
              onPressed: () => _makeCall(lead),
            ),
            IconButton(
              icon: const FaIcon(
                FontAwesomeIcons.whatsapp,
                color: Colors.green,
              ),
              tooltip: 'WhatsApp',
              onPressed: () => _openWhatsApp(lead),
            ),
            IconButton(
              icon: const Icon(
                Icons.assignment_return_outlined,
                color: Colors.orange,
              ),
              tooltip: 'Release to pool',
              onPressed: _actionLeadId != null
                  ? null
                  : () => _releaseLead(lead),
            ),
          ],
        ),
        onTap: () => _showLeadDetails(lead),
      ),
    );
  }

  Widget _buildQuickActions() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Quick Actions',
          style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
        ),
        const SizedBox(height: 8),
        Row(
          children: [
            Expanded(
              child: _buildActionButton(
                _isCallingSessionActive ? 'Stop Calling' : 'Start Calling',
                _isCallingSessionActive ? Icons.stop : Icons.call,
                _isCallingSessionActive ? Colors.red : Colors.green,
                () => _startCallingSession(),
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: _buildActionButton(
                'Submit Report',
                Icons.assessment,
                Colors.blue,
                () => _submitDailyReport(),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildActionButton(
    String label,
    IconData icon,
    Color color,
    VoidCallback onTap,
  ) {
    return ElevatedButton.icon(
      onPressed: onTap,
      icon: Icon(icon),
      label: Text(label),
      style: ElevatedButton.styleFrom(
        backgroundColor: color,
        foregroundColor: Colors.white,
        padding: const EdgeInsets.symmetric(vertical: 16),
      ),
    );
  }

  Widget _buildLeadsTab(List<Map<String, dynamic>> leads) {
    if (leads.isEmpty) {
      return const Center(child: Text('No leads assigned'));
    }
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(telecallerDashboardProvider),
      child: ListView.builder(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        itemCount: leads.length,
        itemBuilder: (context, index) => _buildLeadCard(leads[index]),
      ),
    );
  }

  Widget _buildReportTab(
    Map<String, dynamic> stats,
    Map<String, dynamic> performance,
  ) {
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(telecallerDashboardProvider),
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            const Text(
              'Daily Report',
              style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            _buildReportForm(stats, performance),
          ],
        ),
      ),
    );
  }

  Widget _buildReportForm(
    Map<String, dynamic> stats,
    Map<String, dynamic> performance,
  ) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            _buildReportField(
              'Total Calls Made',
              '${stats['completed_calls'] ?? 0}',
              Icons.phone,
            ),
            const SizedBox(height: 12),
            _buildReportField(
              'Connected Calls',
              '${stats['connected'] ?? 0}',
              Icons.phone_in_talk,
            ),
            const SizedBox(height: 12),
            _buildReportField(
              'Valid Leads Generated',
              '${stats['valid_leads'] ?? 0}',
              Icons.verified_user,
            ),
            const SizedBox(height: 12),
            _buildReportField(
              'Site Visits Scheduled',
              '${stats['callback'] ?? 0}',
              Icons.location_on,
            ),
            const SizedBox(height: 12),
            _buildReportField(
              'Monthly Total Calls',
              '${performance['total_calls'] ?? 0}',
              Icons.assessment,
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () async {
                  // Success is shown only when the server confirms the
                  // report landed. (Previously the catch swallowed the
                  // failure — the endpoint didn't even exist for POST —
                  // and a green "submitted successfully" showed anyway.)
                  try {
                    final api = ApiService();
                    final res = await api.post(
                      AppConstants.telecallerReportEndpoint,
                      data: {
                        'date': DateTime.now().toIso8601String(),
                        'type': 'daily_report',
                      },
                    );
                    if (!mounted) return;
                    if (res['success'] == true) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text('Report submitted successfully'),
                          backgroundColor: Colors.green,
                        ),
                      );
                    } else {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text(
                              'Report was not saved by the server. Please try again.'),
                          backgroundColor: Colors.red,
                        ),
                      );
                    }
                  } catch (e) {
                    if (mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text('Failed to submit report: $e'),
                          backgroundColor: Colors.red,
                        ),
                      );
                    }
                  }
                },
                child: const Text('Submit Report'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildReportField(String label, String value, IconData icon) {
    return Row(
      children: [
        Icon(icon, color: Colors.grey),
        const SizedBox(width: 16),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: TextStyle(color: Colors.grey[600])),
              Text(
                value,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildEarningsTab(Map<String, dynamic> earnings) {
    final totalEarnings = double.tryParse('${earnings['total_earnings'] ?? ''}') ?? 0;
    final pendingEarnings =
        double.tryParse('${earnings['pending_earnings'] ?? ''}') ?? 0;

    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(telecallerDashboardProvider),
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            _buildEarningsSummary(totalEarnings, pendingEarnings),
            const SizedBox(height: 16),
            _buildCommissionBreakdown(earnings),
          ],
        ),
      ),
    );
  }

  Widget _buildEarningsSummary(double total, double pending) {
    return Card(
      color: Colors.green.shade50,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            const Text('This Month Earnings', style: TextStyle(fontSize: 16)),
            const SizedBox(height: 8),
            Text(
              '₹${total.toStringAsFixed(0)}',
              style: const TextStyle(
                fontSize: 36,
                fontWeight: FontWeight.bold,
                color: Colors.green,
              ),
            ),
            const SizedBox(height: 16),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceEvenly,
              children: [
                _buildEarningItem('Commission', '₹${total.toStringAsFixed(0)}'),
                _buildEarningItem('Pending', '₹${pending.toStringAsFixed(0)}'),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEarningItem(String label, String value) {
    return Column(
      children: [
        Text(
          value,
          style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
        ),
        Text(label, style: TextStyle(fontSize: 12, color: Colors.grey[600])),
      ],
    );
  }

  Widget _buildCommissionBreakdown(Map<String, dynamic> earnings) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Earnings Summary',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            _buildCommissionRow(
              'Total Earned',
              '₹${earnings['total_earnings'] ?? 0}',
            ),
            const Divider(),
            _buildCommissionRow(
              'Pending Payout',
              '₹${earnings['pending_earnings'] ?? 0}',
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCommissionRow(String description, String amount) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(description),
          Text(amount, style: const TextStyle(fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }

  Color _getPriorityColor(String priority) {
    switch (priority) {
      case 'high':
        return Colors.red;
      case 'medium':
        return Colors.orange;
      case 'low':
        return Colors.green;
      default:
        return Colors.grey;
    }
  }

  void _makeCall(Map<String, dynamic> lead) async {
    final phone = (lead['phone'] ?? '') as String;
    if (phone.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('No phone number available')),
      );
      return;
    }

    // Clean phone number — remove spaces, dashes, parentheses
    final cleanPhone = phone.replaceAll(RegExp(r'[\s\-\(\)]'), '');
    final formattedPhone = cleanPhone.startsWith('+91')
        ? cleanPhone
        : cleanPhone.startsWith('91') && cleanPhone.length == 12
        ? '+$cleanPhone'
        : cleanPhone.length == 10
        ? '+91$cleanPhone'
        : cleanPhone;

    // Log call attempt to backend
    _logCallAttempt(lead, 'dialing');

    // Launch native phone dialer
    final Uri callUri = Uri.parse('tel:$formattedPhone');
    if (await canLaunchUrl(callUri)) {
      await launchUrl(callUri);

      // Show call outcome dialog after dialer opens
      // (User will come back to app after call ends)
      if (mounted) {
        _showCallOutcomeDialog(lead);
      }
    } else {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Cannot open phone dialer')),
        );
      }
    }
  }

  Future<void> _logCallAttempt(Map<String, dynamic> lead, String action) async {
    try {
      final api = ApiService();
      await api.post(
        AppConstants.callLogEndpoint,
        data: {
          'lead_id': lead['id'],
          'phone': lead['phone'],
          'action': action,
          'timestamp': DateTime.now().toIso8601String(),
        },
      );
    } catch (e) {
      // Silently fail — don't block the call
    }
  }

  void _openWhatsApp(Map<String, dynamic> lead) async {
    final phone = (lead['phone'] ?? '') as String;
    if (phone.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('No phone number available')),
      );
      return;
    }

    // Clean phone number for WhatsApp (needs country code without +)
    final cleanPhone = phone.replaceAll(RegExp(r'[\s\-\(\)]'), '');
    final whatsappPhone = cleanPhone.startsWith('+91')
        ? cleanPhone.substring(1)
        : cleanPhone.startsWith('91') && cleanPhone.length == 12
        ? cleanPhone.substring(1)
        : cleanPhone.length == 10
        ? '91$cleanPhone'
        : cleanPhone;

    // Default greeting message
    final name = (lead['name'] ?? '') as String;
    final greeting = name.isNotEmpty
        ? 'Hello $name, this is APS Dream Home. '
        : 'Hello, this is APS Dream Home. ';
    final message = Uri.encodeComponent(
      '${greeting}Thank you for your interest in our properties. How can we help you today?',
    );

    // Try WhatsApp first, fallback to WhatsApp Business
    final Uri whatsappUri = Uri.parse(
      'https://wa.me/$whatsappPhone?text=$message',
    );
    final Uri whatsappBusinessUri = Uri.parse(
      'https://wa.me/$whatsappPhone?text=$message',
    );

    if (await canLaunchUrl(whatsappUri)) {
      await launchUrl(whatsappUri, mode: LaunchMode.externalApplication);
      // Log WhatsApp attempt
      _logCallAttempt(lead, 'whatsapp');
    } else if (await canLaunchUrl(whatsappBusinessUri)) {
      await launchUrl(
        whatsappBusinessUri,
        mode: LaunchMode.externalApplication,
      );
      _logCallAttempt(lead, 'whatsapp_business');
    } else {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('WhatsApp not installed. Please install WhatsApp.'),
          ),
        );
      }
    }
  }

  void _showLeadDetails(Map<String, dynamic> lead) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (context) => DraggableScrollableSheet(
        initialChildSize: 0.7,
        maxChildSize: 0.9,
        minChildSize: 0.5,
        expand: false,
        builder: (context, scrollController) {
          return Container(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  (lead['name'] ?? 'Unknown') as String,
                  style: const TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                Text(
                  (lead['phone'] ?? '') as String,
                  style: const TextStyle(fontSize: 18),
                ),
                const SizedBox(height: 16),
                _buildDetailRow('Source', (lead['source'] ?? 'N/A') as String),
                _buildDetailRow('Status', (lead['status'] ?? 'N/A') as String),
                _buildDetailRow(
                  'Priority',
                  (lead['priority'] ?? 'N/A') as String,
                ),
                _buildDetailRow('Notes', (lead['notes'] ?? 'N/A') as String),
                const Spacer(),
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () {
                          Navigator.pop(context);
                          _makeCall(lead);
                        },
                        icon: const Icon(Icons.call),
                        label: const Text('Call'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () async {
                          // Honest outcome: only show success when the
                          // server actually confirmed. (Previously the
                          // endpoint 404'd, the error was swallowed, and
                          // a green "request sent" was shown anyway.)
                          try {
                            final api = ApiService();
                            final res = await api.post(
                              '${AppConstants.crmPrefix}/leads/${lead['id']}/transfer',
                              data: {
                                'lead_id': lead['id'],
                                'reason': 'manager_review',
                              },
                            );
                            if (!context.mounted) return;
                            if (res['success'] == true) {
                              Navigator.pop(context);
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(
                                  content: Text(
                                    'Lead transfer request sent to manager',
                                  ),
                                  backgroundColor: Colors.green,
                                ),
                              );
                              ref.invalidate(telecallerDashboardProvider);
                            } else {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(
                                    res['message']?.toString() ??
                                        'Transfer failed. Please try again.',
                                  ),
                                  backgroundColor: Colors.red,
                                ),
                              );
                            }
                          } catch (e) {
                            if (!context.mounted) return;
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text('Transfer failed: $e'),
                                backgroundColor: Colors.red,
                              ),
                            );
                          }
                        },
                        icon: const Icon(Icons.transfer_within_a_station),
                        label: const Text('Transfer'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.orange,
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _buildDetailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('$label: ', style: const TextStyle(fontWeight: FontWeight.bold)),
          Expanded(child: Text(value)),
        ],
      ),
    );
  }

  void _showCallOutcomeDialog(Map<String, dynamic> lead) {
    final notesController = TextEditingController();

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Call Outcome'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                'Lead: ${lead['name'] ?? 'Unknown'}',
                style: const TextStyle(fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 12),
              _buildOutcomeButton(
                lead,
                'Connected - Interested',
                'interested',
                Colors.green,
                notesController,
              ),
              _buildOutcomeButton(
                lead,
                'Connected - Not Interested',
                'not_interested',
                Colors.red,
                notesController,
              ),
              _buildOutcomeButton(
                lead,
                'Not Answered',
                'not_answered',
                Colors.orange,
                notesController,
              ),
              _buildOutcomeButton(
                lead,
                'Busy',
                'busy',
                Colors.orange,
                notesController,
              ),
              _buildOutcomeButton(
                lead,
                'Call Later',
                'callback_requested',
                Colors.blue,
                notesController,
              ),
              _buildOutcomeButton(
                lead,
                'Wrong Number',
                'wrong_number',
                Colors.grey,
                notesController,
              ),
              _buildOutcomeButton(
                lead,
                'Switched Off',
                'switched_off',
                Colors.black,
                notesController,
              ),
              const SizedBox(height: 12),
              TextField(
                controller: notesController,
                decoration: const InputDecoration(
                  labelText: 'Notes (optional)',
                  border: OutlineInputBorder(),
                  isDense: true,
                ),
                maxLines: 2,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildOutcomeButton(
    Map<String, dynamic> lead,
    String label,
    String value,
    Color color,
    TextEditingController notesController,
  ) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: ElevatedButton(
        onPressed: () async {
          Navigator.pop(context);
          await _logCallOutcome(lead, value, label, notesController.text);
        },
        style: ElevatedButton.styleFrom(
          backgroundColor: color,
          foregroundColor: Colors.white,
          minimumSize: const Size(double.infinity, 40),
        ),
        child: Text(label),
      ),
    );
  }

  Future<void> _logCallOutcome(
    Map<String, dynamic> lead,
    String value,
    String label,
    String notes,
  ) async {
    try {
      final api = ApiService();
      // Web-portal parity endpoint (ManualCallingDesk mapping): writes
      // call_logs + lead status transitions + callback follow-up rows.
      final res = await api.post(
        'telecaller/leads/${lead['id']}/outcome',
        data: {'outcome': value, 'notes': notes},
      );
      if (!mounted) return;
      final ok = res['success'] == true;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            ok
                ? 'Call logged: $label'
                : (res['error']?.toString() ?? 'Failed to log call'),
          ),
          backgroundColor: ok ? Colors.green : Colors.red,
        ),
      );
      if (ok) {
        // Refresh dashboard
        ref.invalidate(telecallerDashboardProvider);
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Failed to log call: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  bool _isCallingSessionActive = false;
  Timer? _callingSessionTimer;

  void _startCallingSession() {
    if (_isCallingSessionActive) {
      // Stop session
      _callingSessionTimer?.cancel();
      setState(() => _isCallingSessionActive = false);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Calling session ended'),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    // Get leads sorted by priority
    final dashboardAsync = ref.read(telecallerDashboardProvider);
    final data = dashboardAsync.when(
      data: (d) => d,
      loading: () => <String, dynamic>{},
      error: (_, _) => <String, dynamic>{},
    );
    final leads = (data['leads'] as List? ?? []).cast<Map<String, dynamic>>();

    if (leads.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('No leads available to call')),
      );
      return;
    }

    // Start session
    setState(() => _isCallingSessionActive = true);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Calling session started! ${leads.length} leads to call'),
        backgroundColor: Colors.green,
        duration: const Duration(seconds: 2),
      ),
    );

    // Auto-dial first lead
    _makeCall(leads.first);

    // Log session start
    _logCallAttempt({'id': 'session', 'phone': ''}, 'session_start');
  }

  void _submitDailyReport() async {
    try {
      final api = ApiService();
      final res = await api.post(
        AppConstants.telecallerReportEndpoint,
        data: {
          'date': DateTime.now().toIso8601String(),
          'timestamp': DateTime.now().toIso8601String(),
        },
      );
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Report submitted successfully'),
            backgroundColor: Colors.green,
          ),
        );
        setState(() => _selectedIndex = 2);
        ref.invalidate(telecallerDashboardProvider);
      } else {
        // No fake offline success: nothing is queued, so claiming
        // submission here would lose the report silently.
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Report was not saved by the server. Please try again.'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Failed to submit report: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  @override
  void dispose() {
    _callingSessionTimer?.cancel();
    super.dispose();
  }
}
