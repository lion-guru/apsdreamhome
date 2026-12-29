import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/models/crm_models.dart';
import '../../../data/services/crm_service.dart';
import '../../../core/utils/parse_helpers.dart';

class CRMPage extends ConsumerStatefulWidget {
  const CRMPage({super.key});

  @override
  ConsumerState<CRMPage> createState() => _CRMPageState();
}

class _CRMPageState extends ConsumerState<CRMPage>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  final CRMService _crm = CRMService();
  bool _isLoading = true;
  String? _error;
  CRMDashboardStats _stats = const CRMDashboardStats();
  List<CRMPipelineStage> _stages = [];
  Map<String, List<CRMLead>> _pipelineBoard = {};
  List<CRMTask> _tasks = [];
  int _selectedStageIdx = 0;
  String _searchQuery = '';
  String? _filterSource;
  String? _filterPriority;
  String? _filterCategory;
  int _currentPage = 1;
  bool _hasMore = true;
  List<CRMLead> _leadsList = [];
  bool _loadingLeads = false;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 4, vsync: this);
    _loadData();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() { _isLoading = true; _error = null; });
    try {
      final dashboard = await _crm.getDashboard();
      final pipeline = await _crm.getPipeline();
      final tasks = await _crm.getMyTasks();
      setState(() {
        final statsMap = Map<String, dynamic>.from(
          (dashboard['stats'] is Map ? dashboard['stats'] : dashboard) as Map,
        );
        final byStatus = <String, int>{};
        for (final e in (statsMap['by_status'] as List? ?? const [])) {
          if (e is Map) {
            byStatus[(e['status'] ?? '').toString()] = CRMLead.parseInt(e['cnt']);
          }
        }
        _stats = CRMDashboardStats(
          totalLeads: CRMLead.parseInt(statsMap['total_leads']),
          newLeads: byStatus['new'] ?? 0,
          contactedLeads: byStatus['contacted'] ?? 0,
          qualifiedLeads: byStatus['qualified'] ?? 0,
          wonLeads: byStatus['closed_won'] ?? 0,
          lostLeads: byStatus['closed_lost'] ?? 0,
          pendingTasks: CRMLead.parseInt(statsMap['pending_tasks']),
          overdueTasks: CRMLead.parseInt(statsMap['overdue_tasks']),
          conversionRate: (statsMap['conversion_rate'] is num)
              ? parseDouble(statsMap['conversion_rate'])
              : double.tryParse(statsMap['conversion_rate']?.toString() ?? '') ?? 0,
          bySource: {
            for (final e in (statsMap['by_source'] as List? ?? const []))
            if (e is Map && e['source'] != null)
              (e['source']).toString(): CRMLead.parseInt(e['cnt']),
          },
        );
        final stagesList = <CRMPipelineStage>[];
        final boardBoard = <String, List<CRMLead>>{};
        var idx = 0;
        for (final entry in (pipeline['board'] as List? ?? const [])) {
          if (entry is Map && entry['stage'] is Map) {
            final stage = Map<String, dynamic>.from(entry['stage'] as Map);
            final leads = (entry['leads'] as List? ?? const [])
                .whereType<Map<dynamic, dynamic>>()
                .map((j) => CRMLead.fromJson(Map<String, dynamic>.from(j)))
                .toList();
            final slug = stage['slug']?.toString() ?? 'new';
            stagesList.add(CRMPipelineStage(
              status: slug,
              label: stage['name']?.toString() ?? slug,
              count: leads.length,
              sortOrder: idx,
            ));
            boardBoard[slug] = leads;
            idx++;
          }
        }
        _stages = stagesList;
        _pipelineBoard = boardBoard;
        _tasks = tasks;
        _isLoading = false;
      });
      _loadLeads();
    } catch (e) {
      setState(() { _error = e.toString(); _isLoading = false; });
    }
  }

  Future<void> _loadLeads({bool append = false}) async {
    setState(() { _loadingLeads = true; });
    try {
      final res = await _crm.getLeads(
        search: _searchQuery.isNotEmpty ? _searchQuery : null,
        source: _filterSource,
        priority: _filterPriority,
        category: _filterCategory,
        page: _currentPage,
        perPage: 25,
      );
      final leads = (res['leads'] as List?)
          ?.map((j) => CRMLead.fromJson(j as Map<String, dynamic>))
          .toList() ?? [];
      final total = int.tryParse('${res['total'] ?? ''}') ?? 0;
      setState(() {
        _leadsList = append ? [..._leadsList, ...leads] : leads;
        _hasMore = _leadsList.length < total;
        _loadingLeads = false;
      });
    } catch (e) {
      setState(() { _loadingLeads = false; });
    }
  }

  /// Create a lead from the app (the CRM page was read/act-only before).
  Future<void> _createLead() async {
    final payload = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      builder: (_) => const _NewLeadSheet(),
    );
    if (payload == null || !mounted) return;
    final lead = await _crm.createLead(payload);
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(lead == null
            ? 'Lead create nahi hua'
            : 'Lead create ho gaya: ${payload['name']}'),
        backgroundColor: lead == null ? Colors.red : const Color(0xFF15803D),
      ),
    );
    if (lead != null) await _loadLeads();
  }

  /// One-tap assignment of unassigned leads (CRMService.autoAssign).
  Future<void> _autoAssign() async {
    final assigned = await _crm.autoAssign();
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(assigned > 0
            ? '$assigned lead(s) assign ho gaye'
            : 'Koi unassigned lead nahi mila'),
        backgroundColor:
            assigned > 0 ? const Color(0xFF15803D) : null,
      ),
    );
    if (assigned > 0) await _loadLeads();
  }

  Future<void> _moveLead(int leadId, String newStage) async {
    final ok = await _crm.moveLeadToStage(leadId, newStage);
    if (!mounted) return;
    if (ok) {
      _loadData();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).leadMovedToStage(newStage.replaceAll('_', ' ').toUpperCase())), backgroundColor: AppTheme.successColor),
      );
    } else {
      // Previously silent: the swiped card vanished with no sign the move
      // actually failed. Surface it so the admin can retry.
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).couldNotMoveLeadRetry), backgroundColor: AppTheme.errorColor),
      );
      _loadData();
    }
  }

  /// The loaded pipeline's lost-stage slug ('lost' or 'closed_lost'
  /// depending on how crm_pipeline_stages is seeded) — resolved at
  /// runtime so Mark Lost always lands in a real board column.
  String? get _lostStageSlug {
    for (final s in _stages) {
      if (s.status.toLowerCase().contains('lost')) return s.status;
    }
    return null;
  }

  Future<void> _confirmMarkLost(CRMLead lead) async {
    final slug = _lostStageSlug;
    if (slug == null) return;
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(AppLocalizations.of(context).markLeadAsLostTitle),
        content: Text(AppLocalizations.of(context).markLeadAsLostBody(lead.name)),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: Text(AppLocalizations.of(context).cancelLabel)),
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: FilledButton.styleFrom(backgroundColor: Colors.red.shade600),
            child: Text(AppLocalizations.of(context).markLostAction),
          ),
        ],
      ),
    );
    if (confirm == true) {
      _moveLead(lead.id, slug);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.error_outline, size: 48, color: Colors.red),
            const SizedBox(height: 12),
            Text(_error!, style: const TextStyle(color: Colors.red)),
            const SizedBox(height: 12),
            ElevatedButton.icon(
              onPressed: _loadData,
              icon: const Icon(Icons.refresh),
              label: Text(AppLocalizations.of(context).retryLabel),
            ),
          ],
        ),
      );
    }

    return Column(
      children: [
        _buildHeader(),
        _buildStatCards(),
        _buildTabBar(),
        Expanded(
          child: TabBarView(
            controller: _tabController,
            children: [
              _buildPipelineTab(),
              _buildLeadsListTab(),
              _buildTasksTab(),
              _buildAnalyticsTab(),
            ],
          ),
        ),
      ],
    );
  }

  // ─── Header ───────────────────────────────────────────────────────

  Widget _buildHeader() {
    return Container(
      padding: const EdgeInsets.all(16),
      child: Row(
        children: [
          const Icon(Icons.hub, color: AppTheme.primaryColor, size: 28),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(AppLocalizations.of(context).crmPipeline, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
                Text(AppLocalizations.of(context).leadManagementFollowUps, style: const TextStyle(fontSize: 12, color: Colors.grey)),
              ],
            ),
          ),
          IconButton(
            onPressed: _showCrmModulesSheet,
            icon: const Icon(Icons.apps_rounded),
            tooltip: AppLocalizations.of(context).languageCode == 'hi' ? 'सभी CRM मॉड्यूल' : 'All CRM modules',
          ),
          IconButton(
            onPressed: _loadData,
            icon: const Icon(Icons.refresh),
            tooltip: AppLocalizations.of(context).refreshLabel,
          ),
          const SizedBox(width: 8),
          ElevatedButton.icon(
            onPressed: _showCreateLeadDialog,
            icon: const Icon(Icons.add, size: 18),
            label: Text(AppLocalizations.of(context).newLead),
            style: ElevatedButton.styleFrom(backgroundColor: AppTheme.primaryColor),
          ),
        ],
      ),
    );
  }

  // ─── Stat Cards ───────────────────────────────────────────────────


  void _showCrmModulesSheet() {
    final isHi = AppLocalizations.of(context).languageCode == 'hi';
    final modules = <Map<String, String>>[
      {'slug': 'leads', 'label': isHi ? 'लीड्स मैनेजर' : 'Leads Manager'},
      {'slug': 'inquiries', 'label': isHi ? 'पूछताछ' : 'Enquiries'},
      {'slug': 'deals', 'label': isHi ? 'डील्स बोर्ड' : 'Deals Board'},
      {'slug': 'site-visits', 'label': isHi ? 'साइट विज़िट' : 'Site Visits'},
      {'slug': 'crm-tasks', 'label': isHi ? 'CRM टास्क' : 'CRM Tasks'},
      {'slug': 'crm-followups', 'label': isHi ? 'फॉलो-अप' : 'Follow-ups'},
      {'slug': 'crm-followup-schedules', 'label': isHi ? 'फॉलो-अप शेड्यूल' : 'Follow-up Schedules'},
      {'slug': 'crm-meetings', 'label': isHi ? 'मीटिंग' : 'Meetings'},
      {'slug': 'call-logs', 'label': isHi ? 'कॉल लॉग' : 'Call Logs'},
      {'slug': 'crm-call-recordings', 'label': isHi ? 'कॉल रिकॉर्डिंग' : 'Call Recordings'},
      {'slug': 'crm-voice-calls', 'label': isHi ? 'वॉइस CRM कॉल' : 'Voice CRM Calls'},
      {'slug': 'crm-messages', 'label': isHi ? 'मैसेज' : 'Messages'},
      {'slug': 'crm-live-chat', 'label': isHi ? 'लाइव चैट' : 'Live Chat Sessions'},
      {'slug': 'whatsapp-templates', 'label': isHi ? 'WhatsApp टेम्पलेट' : 'WhatsApp Templates'},
      {'slug': 'whatsapp-messages', 'label': isHi ? 'WhatsApp मैसेज' : 'WhatsApp Messages'},
      {'slug': 'whatsapp-campaigns', 'label': isHi ? 'WhatsApp कैंपेन' : 'WhatsApp Campaigns'},
      {'slug': 'sms-templates', 'label': isHi ? 'SMS टेम्पलेट' : 'SMS Templates'},
      {'slug': 'sms-logs', 'label': isHi ? 'SMS लॉग' : 'SMS Logs'},
      {'slug': 'sms-queue', 'label': isHi ? 'SMS क्यू' : 'SMS Queue'},
      {'slug': 'support-tickets', 'label': isHi ? 'सपोर्ट टिकट' : 'Support Tickets'},
      {'slug': 'crm-feedback-inbox', 'label': isHi ? 'फीडबैक इनबॉक्स' : 'Feedback Pipeline'},
      {'slug': 'crm-campaigns', 'label': isHi ? 'कैंपेन' : 'Campaigns'},
      {'slug': 'crm-drip-campaigns', 'label': isHi ? 'ड्रिप कैंपेन' : 'Drip Campaigns'},
      {'slug': 'crm-email-templates', 'label': isHi ? 'ईमेल टेम्पलेट' : 'Email Templates'},
      {'slug': 'email-logs', 'label': isHi ? 'ईमेल लॉग' : 'Email Logs'},
      {'slug': 'drip-email-log', 'label': isHi ? 'ड्रिप ईमेल लॉग' : 'Drip Email Log'},
      {'slug': 'lead-sources', 'label': isHi ? 'लीड सोर्स' : 'Lead Sources'},
      {'slug': 'crm-lead-sources-extended', 'label': isHi ? 'लीड सोर्स (UTM)' : 'Lead Source Attribution (UTM)'},
      {'slug': 'crm-lead-segments', 'label': isHi ? 'लीड सेगमेंट' : 'Lead Segments'},
      {'slug': 'crm-lead-forms', 'label': isHi ? 'लीड फॉर्म' : 'Lead Forms'},
      {'slug': 'crm-lead-scoring', 'label': isHi ? 'लीड स्कोरिंग' : 'Lead Scoring'},
      {'slug': 'crm-lead-pipeline', 'label': isHi ? 'लीड पाइपलाइन' : 'Lead Kanban'},
      {'slug': 'lead-activities', 'label': isHi ? 'लीड एक्टिविटी टाइमलाइन' : 'Lead Activity Timeline'},
      {'slug': 'lead-notes', 'label': isHi ? 'लीड नोट्स' : 'Lead Notes'},
      {'slug': 'lead-assignment-log', 'label': isHi ? 'असाइनमेंट लॉग' : 'Lead Assignment Log'},
      {'slug': 'crm-assignment-approvals', 'label': isHi ? 'असाइनमेंट अप्रूवल' : 'Assignment Approvals'},
      {'slug': 'crm-custom-fields', 'label': isHi ? 'CRM कस्टम फ़ील्ड' : 'CRM Custom Fields'},
      {'slug': 'crm-sla-rules', 'label': isHi ? 'SLA नियम' : 'CRM SLA Rules'},
      {'slug': 'crm-sla-escalations', 'label': isHi ? 'SLA एस्केलेशन' : 'SLA Escalations'},
      {'slug': 'crm-nps-surveys', 'label': isHi ? 'NPS सर्वे' : 'NPS Surveys'},
      {'slug': 'registry-appointments', 'label': isHi ? 'रजिस्ट्री अपॉइंटमेंट' : 'Registry Appointments'},
      {'slug': 'crm-referrals', 'label': isHi ? 'रेफरल' : 'Customer Referrals'},
      {'slug': 'kyc-requests', 'label': isHi ? 'KYC वेरिफिकेशन' : 'KYC Verification'},
    ];
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (ctx) => SafeArea(
        child: SizedBox(
          height: MediaQuery.of(ctx).size.height * 0.75,
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                child: Row(
                  children: [
                    const Icon(Icons.apps_rounded, color: AppTheme.primaryColor),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        isHi ? 'सभी CRM मॉड्यूल (${modules.length})' : 'All CRM modules (${modules.length})',
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
                ),
              ),
              const Divider(height: 1),
              Expanded(
                child: ListView.separated(
                  itemCount: modules.length,
                  separatorBuilder: (_, __) => const Divider(height: 1),
                  itemBuilder: (_, i) {
                    final m = modules[i];
                    return ListTile(
                      leading: const Icon(Icons.chevron_right),
                      title: Text(m['label'] ?? m['slug'] ?? ''),
                      subtitle: Text(m['slug'] ?? ''),
                      onTap: () {
                        Navigator.pop(ctx);
                        context.push('/admin/modules/${m['slug']}');
                      },
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
  Widget _buildStatCards() {
    final cards = [
      _StatCardData('Total Leads', _stats.totalLeads.toString(), Icons.people, AppTheme.primaryColor),
      _StatCardData('New', _stats.newLeads.toString(), Icons.fiber_new, Colors.blue),
      _StatCardData('Qualified', _stats.qualifiedLeads.toString(), Icons.verified, Colors.cyan),
      _StatCardData('Won', _stats.wonLeads.toString(), Icons.check_circle, AppTheme.successColor),
      _StatCardData('Tasks', '${_stats.pendingTasks}', Icons.task_alt, Colors.orange),
      _StatCardData('Overdue', '${_stats.overdueTasks}', Icons.warning, Colors.red),
    ];

    return SizedBox(
      height: 90,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 16),
        itemCount: cards.length,
        separatorBuilder: (_, _) => const SizedBox(width: 10),
        itemBuilder: (ctx, i) {
          final c = cards[i];
          return Container(
            width: 120,
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: c.color.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: c.color.withValues(alpha: 0.15)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(c.icon, color: c.color, size: 18),
                const SizedBox(height: 6),
                Text(c.value, style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: c.color)),
                const SizedBox(height: 2),
                Text(c.label, style: const TextStyle(fontSize: 10, color: Colors.grey), maxLines: 1, overflow: TextOverflow.ellipsis),
              ],
            ),
          );
        },
      ),
    );
  }

  // ─── Tab Bar ──────────────────────────────────────────────────────

  Widget _buildTabBar() {
    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.grey.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
      ),
      child: TabBar(
        controller: _tabController,
        indicator: BoxDecoration(
          color: AppTheme.primaryColor,
          borderRadius: BorderRadius.circular(10),
        ),
        labelColor: Colors.white,
        unselectedLabelColor: Colors.grey.shade600,
        labelStyle: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
        unselectedLabelStyle: const TextStyle(fontSize: 12),
        dividerColor: Colors.transparent,
        tabs: [
          Tab(text: AppLocalizations.of(context).pipelineLabel),
          Tab(text: AppLocalizations.of(context).leadsLabel),
          Tab(text: AppLocalizations.of(context).navTasksLabel),
          Tab(text: AppLocalizations.of(context).analyticsLabel),
        ],
      ),
    );
  }

  // ─── Pipeline Tab (Horizontal Kanban) ─────────────────────────────

  Widget _buildPipelineTab() {
    if (_stages.isEmpty) {
      return Center(child: Text(AppLocalizations.of(context).noPipelineStagesConfigured));
    }

    return Column(
      children: [
        // Stage selector chips
        SizedBox(
          height: 42,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            itemCount: _stages.length,
            separatorBuilder: (_, _) => const SizedBox(width: 6),
            itemBuilder: (ctx, i) {
              final stage = _stages[i];
              final isSelected = _selectedStageIdx == i;
              return FilterChip(
                label: Text('${stage.label} (${stage.count})', style: TextStyle(fontSize: 12, color: isSelected ? Colors.white : Colors.black)),
                selected: isSelected,
                selectedColor: AppTheme.primaryColor,
                backgroundColor: Colors.grey.withValues(alpha: 0.1),
                onSelected: (_) => setState(() => _selectedStageIdx = i),
                visualDensity: VisualDensity.compact,
              );
            },
          ),
        ),

        // Kanban cards
        Expanded(
          child: _buildKanbanColumn(_stages[_selectedStageIdx]),
        ),
      ],
    );
  }

  Widget _buildKanbanColumn(CRMPipelineStage stage) {
    final leads = _pipelineBoard[stage.status] ?? [];
    final statusColor = _statusColor(stage.status);

    return Column(
      children: [
        // Column header
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            children: [
              Container(width: 4, height: 16, decoration: BoxDecoration(color: statusColor, borderRadius: BorderRadius.circular(2))),
              const SizedBox(width: 8),
              Text(stage.label, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
              const Spacer(),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(color: statusColor.withValues(alpha: 0.15), borderRadius: BorderRadius.circular(8)),
                child: Text('${leads.length}', style: TextStyle(color: statusColor, fontSize: 12, fontWeight: FontWeight.w600)),
              ),
              const SizedBox(width: 8),
              Text('₹${_formatAmount(stage.totalValue)}', style: const TextStyle(fontSize: 11, color: Colors.grey)),
            ],
          ),
        ),

        // Lead cards
        Expanded(
          child: leads.isEmpty
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.inbox, size: 48, color: Colors.grey.withValues(alpha: 0.3)),
                      const SizedBox(height: 8),
                      Text(AppLocalizations.of(context).noLeadsInStage(stage.label), style: TextStyle(color: Colors.grey.shade500, fontSize: 13)),
                    ],
                  ),
                )
              : ListView.separated(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  itemCount: leads.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 8),
                  itemBuilder: (ctx, i) => _buildLeadCard(leads[i], stage.status),
                ),
        ),
      ],
    );
  }

  Widget _buildLeadCard(CRMLead lead, String currentStage) {
    return Dismissible(
      key: ValueKey('lead_${lead.id}'),
      direction: DismissDirection.horizontal,
      onDismissed: (dir) {
        if (dir == DismissDirection.endToStart) {
          _moveLead(lead.id, _nextStage(currentStage));
        } else {
          _moveLead(lead.id, _prevStage(currentStage));
        }
      },
      background: Container(
        alignment: Alignment.centerLeft,
        padding: const EdgeInsets.only(left: 20),
        decoration: BoxDecoration(color: Colors.green, borderRadius: BorderRadius.circular(12)),
        child: const Icon(Icons.arrow_back, color: Colors.white),
      ),
      secondaryBackground: Container(
        alignment: Alignment.centerRight,
        padding: const EdgeInsets.only(right: 20),
        decoration: BoxDecoration(color: Colors.blue, borderRadius: BorderRadius.circular(12)),
        child: const Icon(Icons.arrow_forward, color: Colors.white),
      ),
      child: GestureDetector(
        onTap: () => _showLeadDetail(lead),
        child: Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Colors.grey.withValues(alpha: 0.15)),
            boxShadow: [
              BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 6, offset: const Offset(0, 2)),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  CircleAvatar(
                    radius: 16,
                    backgroundColor: lead.categoryColor.withValues(alpha: 0.15),
                    child: Text(lead.name.isNotEmpty ? lead.name[0].toUpperCase() : '?',
                        style: TextStyle(color: lead.categoryColor, fontWeight: FontWeight.bold, fontSize: 13)),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(lead.name, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13), maxLines: 1, overflow: TextOverflow.ellipsis),
                        Text(lead.phone ?? 'No phone', style: const TextStyle(fontSize: 11, color: Colors.grey)),
                      ],
                    ),
                  ),
                  _buildScoreBadge(lead.leadScore ?? 0),
                ],
              ),
              if (lead.propertyInterest != null || lead.budgetRange != null) ...[
                const SizedBox(height: 8),
                Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  children: [
                    if (lead.propertyInterest != null)
                      _tag(lead.propertyInterest!, Colors.blue),
                    if (lead.budgetRange != null)
                      _tag('₹${lead.budgetRange}', Colors.green),
                    if (lead.source != null)
                      _tag(lead.source!, Colors.purple),
                  ],
                ),
              ],
              const SizedBox(height: 8),
              Row(
                children: [
                  if (lead.nextFollowupDate != null) ...[
                    Icon(Icons.schedule, size: 12, color: lead.nextFollowupDate!.isBefore(DateTime.now()) ? Colors.red : Colors.orange),
                    const SizedBox(width: 4),
                    Text(_formatDate(lead.nextFollowupDate!),
                        style: TextStyle(fontSize: 10, color: lead.nextFollowupDate!.isBefore(DateTime.now()) ? Colors.red : Colors.orange)),
                  ],
                  const Spacer(),
                  if (lead.assignedToName != null)
                    Text(lead.assignedToName!, style: const TextStyle(fontSize: 10, color: Colors.grey)),
                ],
              ),
              // Quick actions (same intents as the detail sheet):
              // call/message without opening the lead, and Mark Lost.
              const SizedBox(height: 8),
              Row(
                children: [
                  if ((lead.phone ?? '').trim().isNotEmpty) ...[
                    _quickAction(Icons.call, 'Call', Colors.green, () {
                      launchUrl(Uri(scheme: 'tel', path: lead.phone));
                    }),
                    const SizedBox(width: 6),
                    _quickAction(Icons.sms, 'SMS', Colors.blue, () {
                      launchUrl(Uri(scheme: 'sms', path: lead.phone));
                    }),
                    const SizedBox(width: 6),
                    _quickAction(Icons.chat, 'WhatsApp', Colors.teal, () {
                      final digits = lead.phone!.replaceAll(RegExp(r'[^0-9]'), '');
                      if (digits.isNotEmpty) {
                        final waNumber = digits.length == 10 ? '91$digits' : digits;
                        launchUrl(Uri.parse('https://wa.me/$waNumber'));
                      }
                    }),
                    const SizedBox(width: 6),
                  ],
                  const Spacer(),
                  if (_lostStageSlug != null &&
                      currentStage.toLowerCase() != _lostStageSlug!.toLowerCase())
                    _quickAction(Icons.cancel_outlined, 'Mark Lost', Colors.red.shade600,
                        () => _confirmMarkLost(lead)),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _quickAction(IconData icon, String label, Color color, VoidCallback onTap) {
    return OutlinedButton.icon(
      onPressed: onTap,
      icon: Icon(icon, size: 14),
      label: Text(label, style: const TextStyle(fontSize: 11)),
      style: OutlinedButton.styleFrom(
        foregroundColor: color,
        side: BorderSide(color: color.withValues(alpha: 0.5)),
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
        minimumSize: Size.zero,
        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      ),
    );
  }

  Widget _buildScoreBadge(int score) {
    Color color;
    if (score >= 80) {
      color = Colors.green;
    } else if (score >= 60) {
      color = Colors.orange;
    } else if (score >= 40) {
      color = Colors.blue;
    } else {
      color = Colors.grey;
    }
    return Container(
      width: 32, height: 32,
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        shape: BoxShape.circle,
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Center(
        child: Text('$score', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: color)),
      ),
    );
  }

  Widget _tag(String text, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(4),
      ),
      child: Text(text, style: TextStyle(fontSize: 10, color: color)),
    );
  }

  // ─── Leads List Tab ───────────────────────────────────────────────

  Widget _buildLeadsListTab() {
    return Column(
      children: [
        // Search + filters
        Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            children: [
              Expanded(
                child: TextField(
                  decoration: InputDecoration(
                    hintText: AppLocalizations.of(context).searchLeads,
                    prefixIcon: const Icon(Icons.search, size: 20),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                    contentPadding: const EdgeInsets.symmetric(vertical: 0, horizontal: 12),
                    isDense: true,
                  ),
                  onChanged: (v) { _searchQuery = v; _currentPage = 1; _loadLeads(); },
                ),
              ),
              const SizedBox(width: 8),
              IconButton(
                tooltip: AppLocalizations.of(context).newLead,
                onPressed: _createLead,
                icon: const Icon(Icons.person_add_alt_1),
              ),
              IconButton(
                tooltip: AppLocalizations.of(context).autoAssignUnassignedLeads,
                onPressed: _autoAssign,
                icon: const Icon(Icons.auto_fix_high),
              ),
              PopupMenuButton<String>(
                icon: Badge(
                  isLabelVisible: _filterSource != null || _filterPriority != null || _filterCategory != null,
                  child: const Icon(Icons.filter_list),
                ),
                onSelected: (v) {
                  if (v == 'clear') {
                    setState(() { _filterSource = null; _filterPriority = null; _filterCategory = null; });
                  } else if (v.startsWith('source:')) {
                    setState(() { _filterSource = v.substring(7); });
                  } else if (v.startsWith('priority:')) {
                    setState(() { _filterPriority = v.substring(9); });
                  } else if (v.startsWith('cat:')) {
                    setState(() { _filterCategory = v.substring(4); });
                  }
                  _currentPage = 1;
                  _loadLeads();
                },
                itemBuilder: (_) => [
                  PopupMenuItem(value: 'clear', child: Text(AppLocalizations.of(context).clearAll)),
                  const PopupMenuDivider(),
                  PopupMenuItem(value: 'source:website', child: Text(AppLocalizations.of(context).sourceWebsite)),
                  PopupMenuItem(value: 'source:whatsapp', child: Text(AppLocalizations.of(context).sourceWhatsApp)),
                  PopupMenuItem(value: 'source:walk-in', child: Text(AppLocalizations.of(context).sourceWalkIn)),
                  const PopupMenuDivider(),
                  PopupMenuItem(value: 'priority:high', child: Text(AppLocalizations.of(context).priorityHigh)),
                  PopupMenuItem(value: 'priority:medium', child: Text(AppLocalizations.of(context).priorityMedium)),
                  const PopupMenuDivider(),
                  PopupMenuItem(value: 'cat:hot', child: Text(AppLocalizations.of(context).hotLeads)),
                  PopupMenuItem(value: 'cat:warm', child: Text(AppLocalizations.of(context).warmLeads)),
                  PopupMenuItem(value: 'cat:cold', child: Text(AppLocalizations.of(context).coldLeads)),
                ],
              ),
            ],
          ),
        ),

        // Leads list
        Expanded(
          child: _loadingLeads && _leadsList.isEmpty
              ? const Center(child: CircularProgressIndicator())
              : _leadsList.isEmpty
                  ? Center(child: Text(AppLocalizations.of(context).noLeadsFound))
                  : RefreshIndicator(
                      onRefresh: () async { _currentPage = 1; await _loadLeads(); },
                      child: ListView.separated(
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        itemCount: _leadsList.length + (_hasMore ? 1 : 0),
                        separatorBuilder: (_, _) => const SizedBox(height: 8),
                        itemBuilder: (ctx, i) {
                          if (i == _leadsList.length) {
                            _currentPage++;
                            _loadLeads(append: true);
                            return const Padding(
                              padding: EdgeInsets.all(16),
                              child: Center(child: CircularProgressIndicator()),
                            );
                          }
                          return _buildLeadListItem(_leadsList[i]);
                        },
                      ),
                    ),
        ),
      ],
    );
  }

  Widget _buildLeadListItem(CRMLead lead) {
    return GestureDetector(
      onTap: () => _showLeadDetail(lead),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: Colors.grey.withValues(alpha: 0.12)),
        ),
        child: Row(
          children: [
            CircleAvatar(
              radius: 20,
              backgroundColor: lead.statusColor.withValues(alpha: 0.15),
              child: Text(lead.name.isNotEmpty ? lead.name[0].toUpperCase() : '?',
                  style: TextStyle(color: lead.statusColor, fontWeight: FontWeight.bold)),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(lead.name, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
                            maxLines: 1, overflow: TextOverflow.ellipsis),
                      ),
                      _buildScoreBadge(lead.leadScore ?? 0),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      if (lead.phone != null) ...[
                        const Icon(Icons.phone, size: 12, color: Colors.grey),
                        const SizedBox(width: 4),
                        Text(lead.phone!, style: const TextStyle(fontSize: 12, color: Colors.grey)),
                        const SizedBox(width: 8),
                      ],
                      if (lead.source != null)
                        _tag(lead.source!, Colors.purple),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                        decoration: BoxDecoration(
                          color: lead.statusColor.withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(4),
                        ),
                        child: Text(_statusLabel(lead.status), style: TextStyle(fontSize: 10, color: lead.statusColor, fontWeight: FontWeight.w600)),
                      ),
                      const SizedBox(width: 6),
                      if (lead.leadCategory != null)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(
                            color: lead.categoryColor.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(4),
                          ),
                          child: Text(lead.leadCategory!.toUpperCase(),
                              style: TextStyle(fontSize: 10, color: lead.categoryColor, fontWeight: FontWeight.w600)),
                        ),
                      const Spacer(),
                      if (lead.assignedToName != null)
                        Text(lead.assignedToName!, style: const TextStyle(fontSize: 10, color: Colors.grey)),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            const Icon(Icons.chevron_right, color: Colors.grey, size: 20),
          ],
        ),
      ),
    );
  }

  // ─── Tasks Tab ────────────────────────────────────────────────────

  Widget _buildTasksTab() {
    if (_tasks.isEmpty) {
      return RefreshIndicator(
        onRefresh: _loadData,
        child: ListView(
          children: [
            SizedBox(height: MediaQuery.of(context).size.height * 0.15),
            Icon(Icons.task_alt, size: 64, color: Colors.grey.withValues(alpha: 0.3)),
            const SizedBox(height: 12),
            Center(child: Text(AppLocalizations.of(context).noPendingTasks, style: const TextStyle(color: Colors.grey))),
            const SizedBox(height: 8),
            Center(child: Text(AppLocalizations.of(context).createFollowUpsFromLeadDetail, style: const TextStyle(color: Colors.grey, fontSize: 12))),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _loadData,
      child: ListView.separated(
        padding: const EdgeInsets.all(12),
        itemCount: _tasks.length,
        separatorBuilder: (_, _) => const SizedBox(height: 8),
        itemBuilder: (ctx, i) => _buildTaskCard(_tasks[i]),
      ),
    );
  }

  Widget _buildTaskCard(CRMTask task) {
    final isOverdue = task.isOverdue;
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: isOverdue ? Colors.red.withValues(alpha: 0.3) : Colors.grey.withValues(alpha: 0.12)),
      ),
      child: Row(
        children: [
          GestureDetector(
            onTap: () async {
              await _crm.completeTask(task.id);
              _loadData();
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(content: Text(AppLocalizations.of(context).taskCompleted), backgroundColor: Colors.green),
                );
              }
            },
            child: Icon(
              task.status == 'completed' ? Icons.check_circle : Icons.radio_button_unchecked,
              color: task.status == 'completed' ? Colors.green : Colors.grey,
              size: 24,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(task.title, style: TextStyle(
                  fontWeight: FontWeight.w600, fontSize: 13,
                  decoration: task.status == 'completed' ? TextDecoration.lineThrough : null,
                )),
                const SizedBox(height: 4),
                Row(
                  children: [
                    _tag(task.taskType, Colors.blue),
                    const SizedBox(width: 6),
                    _tag(task.priority, task.priority == 'high' ? Colors.red : Colors.orange),
                    if (isOverdue) ...[
                      const SizedBox(width: 6),
                      _tag('OVERDUE', Colors.red),
                    ],
                  ],
                ),
                if (task.dueDate != null) ...[
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Icon(Icons.schedule, size: 12, color: isOverdue ? Colors.red : Colors.grey),
                      const SizedBox(width: 4),
                      Text('${_formatDate(task.dueDate!)}${task.dueTime != null ? ' ${task.dueTime}' : ''}',
                          style: TextStyle(fontSize: 11, color: isOverdue ? Colors.red : Colors.grey)),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ─── Analytics Tab ────────────────────────────────────────────────

  Widget _buildAnalyticsTab() {
    return RefreshIndicator(
      onRefresh: _loadData,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _analyticsCard('Conversion Rate', '${_stats.conversionRate.toStringAsFixed(1)}%', Icons.trending_up, AppTheme.successColor),
          const SizedBox(height: 12),
          _analyticsCard('Total Pipeline Value', '₹${_formatAmount(_stats.totalValue)}', Icons.monetization_on, Colors.amber),
          const SizedBox(height: 16),
          Text(AppLocalizations.of(context).bySource, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
          const SizedBox(height: 8),
          ..._stats.bySource.entries.map((e) => _barRow(e.key, e.value, _stats.totalLeads)),
          const SizedBox(height: 16),
          Text(AppLocalizations.of(context).byPriority, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
          const SizedBox(height: 8),
          ..._stats.byPriority.entries.map((e) => _barRow(e.key, e.value, _stats.totalLeads)),
          const SizedBox(height: 16),
          Text(AppLocalizations.of(context).pipelineOverview, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
          const SizedBox(height: 8),
          ..._stages.map((s) => _barRow(s.label, s.count, _stats.totalLeads)),
        ],
      ),
    );
  }

  Widget _analyticsCard(String label, String value, IconData icon, Color color) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.15)),
      ),
      child: Row(
        children: [
          Icon(icon, color: color, size: 28),
          const SizedBox(width: 12),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(value, style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: color)),
              Text(label, style: const TextStyle(fontSize: 12, color: Colors.grey)),
            ],
          ),
        ],
      ),
    );
  }

  Widget _barRow(String label, int value, int total) {
    final pct = total > 0 ? value / total : 0.0;
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          SizedBox(width: 100, child: Text(label, style: const TextStyle(fontSize: 12), maxLines: 1, overflow: TextOverflow.ellipsis)),
          const SizedBox(width: 8),
          Expanded(
            child: ClipRRect(
              borderRadius: BorderRadius.circular(4),
              child: LinearProgressIndicator(
                value: pct,
                backgroundColor: Colors.grey.withValues(alpha: 0.15),
                valueColor: AlwaysStoppedAnimation<Color>(AppTheme.primaryColor.withValues(alpha: 0.7)),
                minHeight: 8,
              ),
            ),
          ),
          const SizedBox(width: 8),
          SizedBox(width: 30, child: Text('$value', style: const TextStyle(fontSize: 11), textAlign: TextAlign.right)),
        ],
      ),
    );
  }

  // ─── Dialogs ──────────────────────────────────────────────────────

  void _showEditLead(CRMLead lead) {
    final nameCtrl = TextEditingController(text: lead.name);
    final phoneCtrl = TextEditingController(text: lead.phone ?? '');
    final emailCtrl = TextEditingController(text: lead.email ?? '');
    final sourceCtrl = TextEditingController(text: lead.source ?? '');
    final budgetCtrl = TextEditingController(text: lead.budgetRange ?? '');
    final interestCtrl =
        TextEditingController(text: lead.propertyInterest ?? '');
    final locationCtrl =
        TextEditingController(text: lead.locationPreference ?? '');
    final formKey = GlobalKey<FormState>();
    bool saving = false;

    final statusOptions = _stages.isNotEmpty
        ? _stages.map((s) => MapEntry(s.status, s.label)).toList()
        : const [
            MapEntry('new', 'New'),
            MapEntry('contacted', 'Contacted'),
            MapEntry('qualified', 'Qualified'),
            MapEntry('site_visit', 'Site Visit'),
            MapEntry('closed_won', 'Closed Won'),
            MapEntry('closed_lost', 'Closed Lost'),
          ];
    String status = statusOptions.any((o) => o.key == lead.status)
        ? lead.status!
        : statusOptions.first.key;
    const priorityOptions = ['low', 'medium', 'high'];
    String priority = priorityOptions.contains(lead.priority)
        ? lead.priority!
        : 'medium';

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (sheetCtx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            Future<void> submit() async {
              if (!(formKey.currentState?.validate() ?? false)) return;
              setSheetState(() => saving = true);
              final messenger = ScaffoldMessenger.of(context);
              final navigator = Navigator.of(ctx);
              final data = <String, dynamic>{
                'name': nameCtrl.text.trim(),
                'phone': phoneCtrl.text.trim(),
                'status': status,
                'priority': priority,
              };
              void put(String key, TextEditingController c) {
                final v = c.text.trim();
                if (v.isNotEmpty) data[key] = v;
              }

              put('email', emailCtrl);
              put('source', sourceCtrl);
              put('budget_range', budgetCtrl);
              put('property_interest', interestCtrl);
              put('location_preference', locationCtrl);
              try {
                final ok = await _crm.updateLead(lead.id, data);
                if (!mounted) return;
                if (ok) {
                  navigator.pop();
                  if (context.mounted) Navigator.of(context).pop();
                  messenger.showSnackBar(
                    SnackBar(
                      content: Text(AppLocalizations.of(context).leadUpdated),
                      backgroundColor: AppTheme.successColor,
                    ),
                  );
                  _loadData();
                  _loadLeads();
                } else {
                  setSheetState(() => saving = false);
                  messenger.showSnackBar(
                    SnackBar(
                      content: Text(AppLocalizations.of(context).failedToUpdateLeadTryAgain),
                      backgroundColor: AppTheme.errorColor,
                    ),
                  );
                }
              } catch (e) {
                if (!mounted) return;
                setSheetState(() => saving = false);
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).failedToUpdateLeadTryAgain),
                    backgroundColor: AppTheme.errorColor,
                  ),
                );
              }
            }

            return Padding(
              padding: EdgeInsets.fromLTRB(
                20,
                20,
                20,
                MediaQuery.of(ctx).viewInsets.bottom + 20,
              ),
              child: Form(
                key: formKey,
                child: SingleChildScrollView(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Edit Lead',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                      const SizedBox(height: 16),
                      TextFormField(
                        controller: nameCtrl,
                        decoration: InputDecoration(
                          labelText: AppLocalizations.of(context).nameRequiredLabel,
                          border: const OutlineInputBorder(),
                        ),
                        validator: (v) =>
                            (v == null || v.trim().isEmpty)
                                ? 'Name is required'
                                : null,
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: phoneCtrl,
                        keyboardType: TextInputType.phone,
                        decoration: InputDecoration(
                          labelText: AppLocalizations.of(context).phoneRequiredLabel,
                          border: const OutlineInputBorder(),
                        ),
                        validator: (v) =>
                            (v == null || v.trim().isEmpty)
                                ? 'Phone is required'
                                : null,
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: emailCtrl,
                        keyboardType: TextInputType.emailAddress,
                        decoration: InputDecoration(
                          labelText: AppLocalizations.of(context).emailLabel,
                          border: const OutlineInputBorder(),
                        ),
                      ),
                      const SizedBox(height: 12),
                      Row(
                        children: [
                          Expanded(
                            child: DropdownButtonFormField<String>(
                              initialValue: status,
                              decoration: InputDecoration(
                                labelText: AppLocalizations.of(context).statusLabel,
                                border: const OutlineInputBorder(),
                              ),
                              items: statusOptions.map((o) {
                                return DropdownMenuItem<String>(
                                  value: o.key,
                                  child: Text(o.value),
                                );
                              }).toList(),
                              onChanged: (v) {
                                if (v != null) {
                                  setSheetState(() => status = v);
                                }
                              },
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: DropdownButtonFormField<String>(
                              initialValue: priority,
                              decoration: InputDecoration(
                                labelText: AppLocalizations.of(context).priorityLabel,
                                border: const OutlineInputBorder(),
                              ),
                              items: priorityOptions.map((p) {
                                return DropdownMenuItem<String>(
                                  value: p,
                                  child: Text(
                                      '${p[0].toUpperCase()}${p.substring(1)}'),
                                );
                              }).toList(),
                              onChanged: (v) {
                                if (v != null) {
                                  setSheetState(() => priority = v);
                                }
                              },
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: sourceCtrl,
                        decoration: InputDecoration(
                          labelText: AppLocalizations.of(context).sourceLabel,
                          border: const OutlineInputBorder(),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: budgetCtrl,
                        decoration: InputDecoration(
                          labelText: AppLocalizations.of(context).budgetRangeExample,
                          border: const OutlineInputBorder(),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: interestCtrl,
                        decoration: InputDecoration(
                          labelText: AppLocalizations.of(context).propertyInterestLabel,
                          border: const OutlineInputBorder(),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: locationCtrl,
                        decoration: InputDecoration(
                          labelText: AppLocalizations.of(context).locationPreferenceLabel,
                          border: const OutlineInputBorder(),
                        ),
                      ),
                      const SizedBox(height: 16),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          onPressed: saving ? null : submit,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppTheme.primaryColor,
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 14),
                          ),
                          child: saving
                              ? const SizedBox(
                                  height: 18,
                                  width: 18,
                                  child: CircularProgressIndicator(
                                      strokeWidth: 2, color: Colors.white),
                                )
                              : Text(AppLocalizations.of(context).saveChanges),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            );
          },
        );
      },
    );
  }

  void _showLeadDetail(CRMLead lead) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => DraggableScrollableSheet(
        initialChildSize: 0.7,
        maxChildSize: 0.95,
        minChildSize: 0.4,
        expand: false,
        builder: (ctx, scrollCtrl) => _LeadDetailSheet(
            lead: lead,
            crm: _crm,
            onRefresh: _loadData,
            onEdit: () => _showEditLead(lead)),
      ),
    );
  }

  void _showCreateLeadDialog() {
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final sourceCtrl = TextEditingController(text: 'website');
    final propertyCtrl = TextEditingController();
    final budgetCtrl = TextEditingController();
    String selectedPriority = 'medium';
    String selectedCategory = 'warm';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
        child: Container(
          padding: const EdgeInsets.all(20),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(AppLocalizations.of(context).newLead, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                const SizedBox(height: 16),
                TextField(controller: nameCtrl, decoration: InputDecoration(labelText: AppLocalizations.of(context).nameRequiredLabel, border: const OutlineInputBorder())),
                const SizedBox(height: 12),
                TextField(controller: phoneCtrl, decoration: InputDecoration(labelText: AppLocalizations.of(context).phoneRequiredLabel, border: const OutlineInputBorder()), keyboardType: TextInputType.phone),
                const SizedBox(height: 12),
                TextField(controller: emailCtrl, decoration: InputDecoration(labelText: AppLocalizations.of(context).emailLabel, border: const OutlineInputBorder()), keyboardType: TextInputType.emailAddress),
                const SizedBox(height: 12),
                TextField(controller: sourceCtrl, decoration: InputDecoration(labelText: AppLocalizations.of(context).sourceLabel, border: const OutlineInputBorder())),
                const SizedBox(height: 12),
                TextField(controller: propertyCtrl, decoration: InputDecoration(labelText: AppLocalizations.of(context).propertyInterestLabel, border: const OutlineInputBorder())),
                const SizedBox(height: 12),
                TextField(controller: budgetCtrl, decoration: InputDecoration(labelText: AppLocalizations.of(context).budgetRangeLabel, border: const OutlineInputBorder()), keyboardType: TextInputType.number),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: selectedPriority,
                        decoration: InputDecoration(labelText: AppLocalizations.of(context).priorityLabel, border: const OutlineInputBorder()),
                        items: ['low', 'medium', 'high'].map((p) => DropdownMenuItem(value: p, child: Text(p.toUpperCase()))).toList(),
                        onChanged: (v) => setState(() => selectedPriority = v ?? 'medium'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: selectedCategory,
                        decoration: InputDecoration(labelText: AppLocalizations.of(context).categoryLabel, border: const OutlineInputBorder()),
                        items: ['cold', 'lukewarm', 'warm', 'hot'].map((c) => DropdownMenuItem(value: c, child: Text(c.toUpperCase()))).toList(),
                        onChanged: (v) => setState(() => selectedCategory = v ?? 'warm'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 20),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: () async {
                      if (nameCtrl.text.isEmpty || phoneCtrl.text.isEmpty) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(AppLocalizations.of(context).nameAndPhoneRequired)),
                        );
                        return;
                      }
                      final lead = await _crm.createLead({
                        'name': nameCtrl.text,
                        'phone': phoneCtrl.text,
                        'email': emailCtrl.text.isNotEmpty ? emailCtrl.text : null,
                        'source': sourceCtrl.text,
                        'property_interest': propertyCtrl.text.isNotEmpty ? propertyCtrl.text : null,
                        'budget_range': budgetCtrl.text.isNotEmpty ? budgetCtrl.text : null,
                        'priority': selectedPriority,
                        'lead_category': selectedCategory,
                      });
                      if (ctx.mounted) Navigator.pop(ctx);
                      if (lead != null) {
                        _loadData();
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text(AppLocalizations.of(context).leadCreatedMessage(lead.name)), backgroundColor: AppTheme.successColor),
                          );
                        }
                      }
                    },
                    style: ElevatedButton.styleFrom(backgroundColor: AppTheme.primaryColor),
                    child: Text(AppLocalizations.of(context).createLead),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // ─── Helpers ──────────────────────────────────────────────────────

  Color _statusColor(String status) {
    switch (status) {
      case 'new': return Colors.blue;
      case 'contacted': return Colors.purple;
      case 'qualified': return Colors.cyan;
      case 'site_visit': return Colors.orange;
      case 'proposal': return Colors.deepOrange;
      case 'negotiation': return Colors.pink;
      case 'booking': return Colors.indigo;
      case 'won': return Colors.green;
      case 'lost': return Colors.red;
      case 'nurture': return Colors.teal;
      default: return Colors.grey;
    }
  }

  String _statusLabel(String? status) {
    return (status ?? 'unknown').replaceAll('_', ' ').toUpperCase();
  }

  String _nextStage(String current) {
    final order = ['new', 'contacted', 'qualified', 'site_visit', 'proposal', 'negotiation', 'booking', 'won'];
    final idx = order.indexOf(current);
    if (idx < 0 || idx >= order.length - 1) return current;
    return order[idx + 1];
  }

  String _prevStage(String current) {
    final order = ['new', 'contacted', 'qualified', 'site_visit', 'proposal', 'negotiation', 'booking', 'won'];
    final idx = order.indexOf(current);
    if (idx <= 0) return current;
    return order[idx - 1];
  }

  String _formatAmount(double amount) {
    if (amount >= 10000000) return '${(amount / 10000000).toStringAsFixed(1)}Cr';
    if (amount >= 100000) return '${(amount / 100000).toStringAsFixed(1)}L';
    if (amount >= 1000) return '${(amount / 1000).toStringAsFixed(1)}K';
    return amount.toStringAsFixed(0);
  }

  String _formatDate(DateTime dt) {
    final now = DateTime.now();
    final diff = dt.difference(now).inDays;
    if (diff == 0) return 'Today';
    if (diff == 1) return 'Tomorrow';
    if (diff == -1) return 'Yesterday';
    return DateFormat('dd MMM').format(dt);
  }
}

class _StatCardData {
  final String label;
  final String value;
  final IconData icon;
  final Color color;
  _StatCardData(this.label, this.value, this.icon, this.color);
}

// ─── Lead Detail Bottom Sheet ────────────────────────────────────────

class _LeadDetailSheet extends StatefulWidget {
  final CRMLead lead;
  final CRMService crm;
  final VoidCallback onRefresh;
  final VoidCallback? onEdit;

  const _LeadDetailSheet(
      {required this.lead,
      required this.crm,
      required this.onRefresh,
      this.onEdit});

  @override
  State<_LeadDetailSheet> createState() => _LeadDetailSheetState();
}

class _LeadDetailSheetState extends State<_LeadDetailSheet> {
  List<CRMInteraction> _interactions = [];
  bool _loadingInteractions = true;

  /// Manual assignment: pick an employee, then assignLead (same endpoint as
  /// the web CRM). The list comes from getAdminEmployees.
  Future<void> _showAssign() async {
    final data = await widget.crm.getAdminEmployees(limit: 100);
    final raw = data['employees'] ?? data['data'] ?? data['users'] ?? data['results'];
    final employees = (raw is List ? raw : const [])
        .whereType<Map<String, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    if (!mounted) return;
    final picked = await showDialog<int>(
      context: context,
      builder: (dialogContext) => SimpleDialog(
        title: Text(AppLocalizations.of(context).leadAssignTitle),
        children: [
          if (employees.isEmpty)
            Padding(
              padding: const EdgeInsets.all(16),
              child: Text(AppLocalizations.of(context).noEmployeeFound,
                  style: const TextStyle(fontSize: 12, color: Colors.black54)),
            ),
          for (final employee in employees.take(30))
            SimpleDialogOption(
              onPressed: () =>
                  Navigator.of(dialogContext).pop((employee['id'] as num?)?.toInt()),
              child: Text(
                '${employee['name'] ?? employee['email'] ?? employee['id']}'
                '${employee['role'] != null ? ' · ${employee['role']}' : ''}',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
        ],
      ),
    );
    if (picked == null || !mounted) return;
    final ok = await widget.crm.assignLead(widget.lead.id, picked);
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(ok ? 'Lead assign ho gaya' : 'Assign nahi hua'),
        backgroundColor: ok ? AppTheme.successColor : AppTheme.errorColor,
      ),
    );
    if (ok) widget.onRefresh();
  }

  @override
  void initState() {
    super.initState();
    _loadInteractions();
  }

  Future<void> _loadInteractions() async {
    final interactions = await widget.crm.getInteractions(widget.lead.id);
    setState(() { _interactions = interactions; _loadingInteractions = false; });
  }

  @override
  Widget build(BuildContext context) {
    final lead = widget.lead;
    return Container(
      padding: const EdgeInsets.all(20),
      child: Column(
        children: [
          // Handle
          Container(width: 40, height: 4, decoration: BoxDecoration(color: Colors.grey.withValues(alpha: 0.3), borderRadius: BorderRadius.circular(2))),
          const SizedBox(height: 16),

          // Lead header
          Row(
            children: [
              CircleAvatar(
                radius: 24,
                backgroundColor: lead.statusColor.withValues(alpha: 0.15),
                child: Text(lead.name.isNotEmpty ? lead.name[0].toUpperCase() : '?',
                    style: TextStyle(color: lead.statusColor, fontWeight: FontWeight.bold, fontSize: 18)),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(lead.name, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                    Text(lead.phone ?? '', style: const TextStyle(color: Colors.grey)),
                    if (lead.email != null) Text(lead.email!, style: const TextStyle(color: Colors.grey, fontSize: 12)),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: lead.statusColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(_statusLabel(lead.status), style: TextStyle(color: lead.statusColor, fontSize: 11, fontWeight: FontWeight.w600)),
              ),
            ],
          ),

          const SizedBox(height: 16),

          // Info row
          Wrap(
            spacing: 8,
            runSpacing: 6,
            children: [
              if (lead.source != null) _infoChip(Icons.source, lead.source!),
              if (lead.leadCategory != null) _infoChip(Icons.category, lead.leadCategory!.toUpperCase()),
              if (lead.propertyInterest != null) _infoChip(Icons.home, lead.propertyInterest!),
              if (lead.budgetRange != null) _infoChip(Icons.currency_rupee, '₹${lead.budgetRange}'),
              if (lead.assignedToName != null) _infoChip(Icons.person, lead.assignedToName!),
            ],
          ),

          const SizedBox(height: 16),

          // Quick actions (Wrap: 7 buttons must never overflow on narrow phones)
          Wrap(
            spacing: 14,
            runSpacing: 8,
            alignment: WrapAlignment.center,
            children: [
              _actionBtn(Icons.call, 'Call', Colors.green, () {
                if (lead.phone != null) {
                  launchUrl(Uri(scheme: 'tel', path: lead.phone));
                }
              }),
              _actionBtn(Icons.sms, 'SMS', Colors.blue, () { if (lead.phone != null) { launchUrl(Uri(scheme: 'sms', path: lead.phone)); } }),
              _actionBtn(Icons.chat, 'WhatsApp', Colors.teal, () { final phone = lead.phone; if (phone != null) { final digits = phone.replaceAll(RegExp(r'[^0-9]'), ''); if (digits.isNotEmpty) { final waNumber = digits.length == 10 ? '91$digits' : digits; launchUrl(Uri.parse('https://wa.me/$waNumber')); } } }),
              _actionBtn(Icons.edit, 'Edit', AppTheme.primaryColor, () {
                final cb = widget.onEdit;
                if (cb != null) cb();
              }),
              _actionBtn(Icons.person_add_alt, 'Assign', Colors.indigo, _showAssign),
              _actionBtn(Icons.note_add, 'Note', Colors.orange, () => _showAddInteraction('note')),
              _actionBtn(Icons.calendar_today, 'Follow-up', Colors.purple, () => _showAddInteraction('follow_up')),
            ],
          ),

          const SizedBox(height: 16),

          // Interactions timeline
          Align(alignment: Alignment.centerLeft, child: Text(AppLocalizations.of(context).timelineLabel, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14))),
          const SizedBox(height: 8),

          Expanded(
            child: _loadingInteractions
                ? const Center(child: CircularProgressIndicator())
                : _interactions.isEmpty
                    ? Center(child: Text(AppLocalizations.of(context).noInteractionsYet, style: const TextStyle(color: Colors.grey)))
                    : ListView.separated(
                        itemCount: _interactions.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 8),
                        itemBuilder: (ctx, i) => _buildInteractionItem(_interactions[i]),
                      ),
          ),
        ],
      ),
    );
  }

  Widget _infoChip(IconData icon, String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: Colors.grey.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(6),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 12, color: Colors.grey),
          const SizedBox(width: 4),
          Text(text, style: const TextStyle(fontSize: 11, color: Colors.grey)),
        ],
      ),
    );
  }

  Widget _actionBtn(IconData icon, String label, Color color, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: Column(
        children: [
          Container(
            width: 40, height: 40,
            decoration: BoxDecoration(color: color.withValues(alpha: 0.12), shape: BoxShape.circle),
            child: Icon(icon, color: color, size: 20),
          ),
          const SizedBox(height: 4),
          Text(label, style: TextStyle(fontSize: 10, color: color)),
        ],
      ),
    );
  }

  Widget _buildInteractionItem(CRMInteraction interaction) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: Column(
            children: [
              Container(
                width: 32, height: 32,
                decoration: BoxDecoration(
                  color: Colors.blue.withValues(alpha: 0.12),
                  shape: BoxShape.circle,
                ),
                child: Icon(interaction.icon, size: 16, color: Colors.blue),
              ),
            ],
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.grey.withValues(alpha: 0.05),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(interaction.interactionType.toUpperCase(),
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Colors.blue)),
                    const Spacer(),
                    Text(_formatTime(interaction.createdAt), style: const TextStyle(fontSize: 10, color: Colors.grey)),
                  ],
                ),
                if (interaction.subject != null) ...[
                  const SizedBox(height: 4),
                  Text(interaction.subject!, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500)),
                ],
                if (interaction.body != null) ...[
                  const SizedBox(height: 2),
                  Text(interaction.body!, style: const TextStyle(fontSize: 12, color: Colors.grey)),
                ],
                if (interaction.outcome != null) ...[
                  const SizedBox(height: 4),
                  _tag(interaction.outcome!, Colors.green),
                ],
              ],
            ),
          ),
        ),
      ],
    );
  }

  void _showAddInteraction(String type) {
    final bodyCtrl = TextEditingController();
    final subjectCtrl = TextEditingController();
    String direction = 'outbound';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
        child: Container(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(AppLocalizations.of(context).addInteractionType(type.replaceAll('_', ' ').toUpperCase()),
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
              const SizedBox(height: 16),
              TextField(controller: subjectCtrl, decoration: InputDecoration(labelText: AppLocalizations.of(context).subjectLabel, border: const OutlineInputBorder())),
              const SizedBox(height: 12),
              TextField(controller: bodyCtrl, decoration: InputDecoration(labelText: AppLocalizations.of(context).notesLabel, border: const OutlineInputBorder()), maxLines: 3),
              const SizedBox(height: 12),
              SegmentedButton<String>(
                segments: [
                  ButtonSegment(value: 'outbound', label: Text(AppLocalizations.of(context).outboundLabel)),
                  ButtonSegment(value: 'inbound', label: Text(AppLocalizations.of(context).inboundLabel)),
                ],
                selected: {direction},
                onSelectionChanged: (v) => setState(() => direction = v.first),
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: () async {
                    await widget.crm.addInteraction(widget.lead.id, {
                      'type': type,
                      'direction': direction,
                      'subject': subjectCtrl.text.isNotEmpty ? subjectCtrl.text : null,
                      'body': bodyCtrl.text.isNotEmpty ? bodyCtrl.text : null,
                    });
                    if (ctx.mounted) Navigator.pop(ctx);
                    widget.onRefresh();
                    _loadInteractions();
                    if (mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(content: Text(AppLocalizations.of(context).interactionAdded), backgroundColor: Colors.green),
                      );
                    }
                  },
                  style: ElevatedButton.styleFrom(backgroundColor: AppTheme.primaryColor),
                  child: Text(AppLocalizations.of(context).saveLabel),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  String _formatTime(DateTime dt) {
    final now = DateTime.now();
    final diff = now.difference(dt);
    if (diff.inMinutes < 1) return 'Now';
    if (diff.inHours < 1) return '${diff.inMinutes}m ago';
    if (diff.inDays < 1) return '${diff.inHours}h ago';
    return '${diff.inDays}d ago';
  }

  String _statusLabel(String? status) => (status ?? 'unknown').replaceAll('_', ' ').toUpperCase();

  Widget _tag(String text, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(color: color.withValues(alpha: 0.1), borderRadius: BorderRadius.circular(4)),
      child: Text(text, style: TextStyle(fontSize: 10, color: color)),
    );
  }
}

/// New-lead form. Owns its controllers so they are disposed only after the
/// sheet route is gone.
class _NewLeadSheet extends StatefulWidget {
  const _NewLeadSheet();

  @override
  State<_NewLeadSheet> createState() => _NewLeadSheetState();
}

class _NewLeadSheetState extends State<_NewLeadSheet> {
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _email = TextEditingController();
  final _notes = TextEditingController();
  String _source = 'mobile_app';

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    _email.dispose();
    _notes.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 16,
        bottom: MediaQuery.of(context).viewInsets.bottom + 16,
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(AppLocalizations.of(context).newLead,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
            const SizedBox(height: 12),
            TextField(
              controller: _name,
              decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).nameRequiredLabel, isDense: true, border: const OutlineInputBorder()),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _phone,
              keyboardType: TextInputType.phone,
              decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).phoneLabel, isDense: true, border: const OutlineInputBorder()),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).emailLabel, isDense: true, border: const OutlineInputBorder()),
            ),
            const SizedBox(height: 10),
            DropdownButtonFormField<String>(
              initialValue: _source,
              isExpanded: true,
              decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).sourceLabel, isDense: true, border: const OutlineInputBorder()),
              items: [
                DropdownMenuItem(value: 'mobile_app', child: Text(AppLocalizations.of(context).mobileAppLabel)),
                DropdownMenuItem(value: 'website', child: Text(AppLocalizations.of(context).websiteLabel)),
                const DropdownMenuItem(value: 'whatsapp', child: Text('WhatsApp')),
                DropdownMenuItem(value: 'call', child: Text(AppLocalizations.of(context).callLabel)),
                DropdownMenuItem(value: 'walk_in', child: Text(AppLocalizations.of(context).walkInLabel)),
                DropdownMenuItem(value: 'reference', child: Text(AppLocalizations.of(context).referenceLabel)),
              ],
              onChanged: (v) => setState(() => _source = v ?? 'mobile_app'),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _notes,
              maxLines: 2,
              decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).notesLabel, isDense: true, border: const OutlineInputBorder()),
            ),
            const SizedBox(height: 14),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () {
                  if (_name.text.trim().isEmpty) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                          content: Text(AppLocalizations.of(context).nameRequiredShort),
                          backgroundColor: Colors.red),
                    );
                    return;
                  }
                  Navigator.of(context).pop(<String, dynamic>{
                    'name': _name.text.trim(),
                    'source': _source,
                    if (_phone.text.trim().isNotEmpty) 'phone': _phone.text.trim(),
                    if (_email.text.trim().isNotEmpty) 'email': _email.text.trim(),
                    if (_notes.text.trim().isNotEmpty) 'notes': _notes.text.trim(),
                  });
                },
                child: Text(AppLocalizations.of(context).createLead),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
