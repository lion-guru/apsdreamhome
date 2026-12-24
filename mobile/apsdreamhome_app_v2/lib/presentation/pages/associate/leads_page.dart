import 'package:flutter/material.dart';
import '../leads/lead_details_sheet.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../data/repositories/lead_repository.dart';
import '../../../data/repositories/auth_repository.dart';
import '../../../data/models/lead_model.dart';
import '../../../data/services/lead_service.dart';
import '../../widgets/app_widgets.dart';

/// Leads Page - Connected to Repository
class LeadsPage extends ConsumerStatefulWidget {
  const LeadsPage({super.key});

  @override
  ConsumerState<LeadsPage> createState() => _LeadsPageState();
}

class _LeadsPageState extends ConsumerState<LeadsPage>
    with TickerProviderStateMixin {
  late TabController _tabController;
  final _searchController = TextEditingController();
  bool _isSearching = false;
  String _selectedStatus = 'all';
  String _selectedSource = 'all';
  String _selectedPriority = 'all';

  final List<String> _statuses = [
    'all',
    'new',
    'contacted',
    'interested',
    'visited',
    'closed',
    'lost',
  ];

  final List<String> _sources = [
    'all',
    'website',
    'phone',
    'email',
    'referral',
    'social',
    'campaign',
  ];

  final List<String> _priorities = ['all', 'high', 'medium', 'low'];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 7, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    ref.watch(currentUserProvider);
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      appBar: AppBar(
        title: _isSearching
            ? TextField(
                controller: _searchController,
                decoration: InputDecoration(
                  hintText: l10n.assocLeadSearchHint,
                  border: InputBorder.none,
                ),
                onChanged: (value) => setState(() {}),
              )
            : Text(l10n.assocLeadTitle),
        actions: [
          IconButton(
            onPressed: () {
              setState(() => _isSearching = !_isSearching);
              if (!_isSearching) {
                _searchController.clear();
              }
            },
            icon: Icon(_isSearching ? Icons.close : Icons.search),
          ),
          IconButton(
            onPressed: _showFilterOptions,
            icon: const Icon(Icons.filter_list),
          ),
          IconButton(
            onPressed: _showImportDialog,
            tooltip: l10n.assocLeadImportTooltip,
            icon: const Icon(Icons.upload_file_rounded),
          ),
          IconButton(
            onPressed: _exportLeads,
            tooltip: l10n.assocLeadExportTooltip,
            icon: const Icon(Icons.download_rounded),
          ),
        ],
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          tabs: [
            Tab(text: _statusLabel('all')),
            Tab(text: _statusLabel('new')),
            Tab(text: _statusLabel('contacted')),
            Tab(text: _statusLabel('interested')),
            Tab(text: _statusLabel('visited')),
            Tab(text: _statusLabel('closed')),
            Tab(text: _statusLabel('lost')),
          ],
        ),
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(currentUserProvider);
          await Future.delayed(const Duration(milliseconds: 500));
        },
        color: Theme.of(context).colorScheme.primary,
        child: Column(
          children: [
            // Filter Chips
            _buildFilterChips(),

            // Leads List
            Expanded(
              child: TabBarView(
                controller: _tabController,
                children: [
                  _buildLeadsList('all'),
                  _buildLeadsList('new'),
                  _buildLeadsList('contacted'),
                  _buildLeadsList('interested'),
                  _buildLeadsList('visited'),
                  _buildLeadsList('closed'),
                  _buildLeadsList('lost'),
                ],
              ),
            ),
          ],
        ),
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: () => context.push('/leads/add'),
        child: const Icon(Icons.add),
      ),
    );
  }

  Widget _buildFilterChips() {
    return Container(
      height: 60,
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: ListView.builder(
        scrollDirection: Axis.horizontal,
        itemCount: 3,
        itemBuilder: (context, index) {
          List<String> options;

          switch (index) {
            case 0:
              options = _statuses;
              break;
            case 1:
              options = _sources;
              break;
            case 2:
              options = _priorities;
              break;
            default:
              options = ['all'];
          }

          return Container(
            margin: const EdgeInsets.only(right: 8),
            child: Wrap(
              spacing: 4,
              children: options.map((option) {
                final isSelected = _getSelectedFilter(index, option);

                return FilterChip(
                  label: Text(_filterLabel(index, option).toUpperCase()),
                  selected: isSelected,
                  onSelected: (selected) {
                    setState(() {
                      _setSelectedFilter(index, option);
                    });
                  },
                  backgroundColor: Colors.grey.shade200,
                  selectedColor: Colors.blue.shade100,
                  labelStyle: TextStyle(
                    color: isSelected
                        ? Colors.blue.shade700
                        : Colors.grey.shade700,
                    fontWeight: isSelected
                        ? FontWeight.bold
                        : FontWeight.normal,
                  ),
                );
              }).toList(),
            ),
          );
        },
      ),
    );
  }

  bool _getSelectedFilter(int filterIndex, String option) {
    switch (filterIndex) {
      case 0:
        return _selectedStatus == option;
      case 1:
        return _selectedSource == option;
      case 2:
        return _selectedPriority == option;
      default:
        return false;
    }
  }

  void _setSelectedFilter(int filterIndex, String option) {
    switch (filterIndex) {
      case 0:
        _selectedStatus = option;
        break;
      case 1:
        _selectedSource = option;
        break;
      case 2:
        _selectedPriority = option;
        break;
    }
  }

  /// Display label for a filter-chip option. The option value itself stays
  /// the raw API code - only the chip text is localized.
  String _filterLabel(int filterIndex, String option) {
    switch (filterIndex) {
      case 0:
        return _statusLabel(option);
      case 1:
        return _sourceLabel(option);
      case 2:
        return _priorityLabel(option);
      default:
        return option;
    }
  }

  String _statusLabel(String status) {
    final l10n = AppLocalizations.current;
    switch (status.toLowerCase()) {
      case 'all':
        return l10n.filterAll;
      case 'new':
        return l10n.assocLeadNew;
      case 'contacted':
        return l10n.assocLeadContacted;
      case 'interested':
        return l10n.assocLeadInterested;
      case 'visited':
        return l10n.assocLeadVisited;
      case 'closed':
        return l10n.assocLeadClosed;
      case 'lost':
        return l10n.assocLeadLost;
      default:
        return status;
    }
  }

  String _sourceLabel(String source) {
    final l10n = AppLocalizations.current;
    switch (source.toLowerCase()) {
      case 'all':
        return l10n.filterAll;
      case 'website':
        return l10n.assocSourceWebsite;
      case 'phone':
        return l10n.assocSourcePhone;
      case 'email':
        return l10n.assocSourceEmail;
      case 'referral':
        return l10n.assocSourceReferral;
      case 'social':
        return l10n.assocSourceSocial;
      case 'campaign':
        return l10n.assocSourceCampaign;
      default:
        return source;
    }
  }

  String _priorityLabel(String priority) {
    final l10n = AppLocalizations.current;
    switch (priority.toLowerCase()) {
      case 'all':
        return l10n.filterAll;
      case 'high':
        return l10n.assocPriorityHigh;
      case 'medium':
        return l10n.assocPriorityMedium;
      case 'low':
        return l10n.assocPriorityLow;
      default:
        return priority;
    }
  }

  Widget _buildLeadsList(String status) {
    final filters = {
      'status': status == 'all' ? null : status,
      'source': _selectedSource == 'all' ? null : _selectedSource,
      'priority': _selectedPriority == 'all' ? null : _selectedPriority,
      'search': _searchController.text.isNotEmpty
          ? _searchController.text
          : null,
    };

    return RefreshIndicator(
      onRefresh: () async {
        ref.invalidate(myLeadsProvider(filters));
      },
      child: Consumer(
        builder: (context, ref, child) {
          final leadsAsync = ref.watch(myLeadsProvider(filters));

          return leadsAsync.when(
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (error, stack) => AppWidgets.errorWidget(
              message: error.toString(),
              onRetry: () => ref.refresh(myLeadsProvider(filters)),
            ),
            data: (leads) {
              if (leads.isEmpty) {
                final l10n = AppLocalizations.of(context);
                return Center(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(
                        Icons.people_outline,
                        size: 80,
                        color: Colors.grey.shade300,
                      ),
                      const SizedBox(height: 16),
                      Text(
                        status == 'all'
                            ? l10n.assocLeadNoLeadsYet
                            : l10n.assocLeadNoStatusLeads(status),
                        style: TextStyle(
                          fontSize: 18,
                          color: Colors.grey.shade600,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        status == 'all'
                            ? l10n.assocLeadNewAppearHere
                            : l10n.assocLeadTryAdjustFilters,
                        style: TextStyle(
                          fontSize: 14,
                          color: Colors.grey.shade500,
                        ),
                      ),
                    ],
                  ),
                );
              }

              return ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: leads.length,
                itemBuilder: (context, index) {
                  final lead = leads[index];
                  return _buildLeadCard(lead);
                },
              );
            },
          );
        },
      ),
    );
  }

  Widget _buildLeadCard(LeadModel lead) {
    final l10n = AppLocalizations.of(context);
    return Card(
      margin: const EdgeInsets.only(bottom: 16),
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: InkWell(
        onTap: () => showModalBottomSheet(context: context, isScrollControlled: true, builder: (_) => LeadDetailsSheet(lead: lead)),
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Lead Name and Status
              Row(
                children: [
                  Expanded(
                    child: Text(
                      lead.name,
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  const SizedBox(width: 8),
                  _buildStatusBadge(lead.status ?? 'new'),
                ],
              ),

              const SizedBox(height: 8),

              // Contact Info
              Row(
                children: [
                  Icon(Icons.phone, size: 16, color: Colors.grey.shade600),
                  const SizedBox(width: 4),
                  Expanded(
                    child: Text(
                      lead.phone,
                      style: TextStyle(
                        fontSize: 14,
                        color: Colors.grey.shade600,
                      ),
                    ),
                  ),
                  if ((lead.email ?? '').isNotEmpty) ...[
                    const SizedBox(width: 8),
                    Icon(Icons.email, size: 16, color: Colors.grey.shade600),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        lead.email ?? '',
                        style: TextStyle(
                          fontSize: 14,
                          color: Colors.grey.shade600,
                        ),
                      ),
                    ),
                  ],
                ],
              ),

              if ((lead.interestedIn ?? '').isNotEmpty) ...[
                const SizedBox(height: 8),
                Row(
                  children: [
                    Icon(Icons.home, size: 16, color: Colors.grey.shade600),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        l10n.assocLeadInterestedIn(lead.interestedIn ?? ''),
                        style: TextStyle(
                          fontSize: 14,
                          color: Colors.grey.shade600,
                        ),
                      ),
                    ),
                  ],
                ),
              ],

              // Budget and Priority
              const SizedBox(height: 8),
              Row(
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l10n.assocLeadBudget,
                        style: TextStyle(
                          fontSize: 12,
                          color: Colors.grey.shade500,
                        ),
                      ),
                      Text(
                        lead.displayBudget ?? l10n.assocLeadNotSpecified,
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                          color: Colors.green.shade700,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(width: 16),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l10n.priorityLabel,
                        style: TextStyle(
                          fontSize: 12,
                          color: Colors.grey.shade500,
                        ),
                      ),
                      const SizedBox(height: 4),
                      _buildPriorityBadge(lead.priority ?? 'low'),
                    ],
                  ),
                ],
              ),

              // Created Date and Actions
              const SizedBox(height: 12),
              Row(
                children: [
                  Text(
                    l10n.assocLeadCreated(_getFormattedDate(lead.createdAt)),
                    style: TextStyle(fontSize: 12, color: Colors.grey.shade500),
                  ),
                  const Spacer(),
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      IconButton(
                        onPressed: () => _callLead(lead.phone),
                        icon: const Icon(Icons.call, size: 20),
                        color: Colors.green,
                      ),
                      IconButton(
                        onPressed: () => _emailLead(lead.email ?? ''),
                        icon: const Icon(Icons.email, size: 20),
                        color: Colors.blue,
                      ),
                      IconButton(
                        onPressed: () => _showEditLeadSheet(lead),
                        icon: const Icon(Icons.edit, size: 20),
                        color: Colors.orange,
                        tooltip: l10n.assocLeadEditTooltip,
                      ),
                    ],
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildStatusBadge(String status) {
    Color color;

    switch (status.toLowerCase()) {
      case 'new':
        color = Colors.blue;
        break;
      case 'contacted':
        color = Colors.orange;
        break;
      case 'interested':
        color = Colors.purple;
        break;
      case 'visited':
        color = Colors.indigo;
        break;
      case 'closed':
        color = Colors.green;
        break;
      case 'lost':
        color = Colors.red;
        break;
      default:
        color = Colors.grey;
    }
    final text = _statusLabel(status);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Text(
        text,
        style: TextStyle(
          fontSize: 10,
          color: color,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  Widget _buildPriorityBadge(String priority) {
    Color color;

    switch (priority.toLowerCase()) {
      case 'high':
        color = Colors.red;
        break;
      case 'medium':
        color = Colors.orange;
        break;
      case 'low':
        color = Colors.yellow;
        break;
      default:
        color = Colors.grey;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Text(
        _priorityLabel(priority).toUpperCase(),
        style: TextStyle(
          fontSize: 10,
          color: color,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  String _getFormattedDate(DateTime? date) {
    final l10n = AppLocalizations.current;
    if (date == null) return l10n.timeRecently;

    final now = DateTime.now();
    final difference = now.difference(date);

    if (difference.inDays == 0) {
      return l10n.timeTodayLower;
    } else if (difference.inDays == 1) {
      return l10n.timeYesterdayLower;
    } else if (difference.inDays < 7) {
      return l10n.timeDaysAgo(difference.inDays);
    } else if (difference.inDays < 30) {
      return l10n.timeWeeksAgo((difference.inDays / 7).floor());
    } else {
      return l10n.timeMonthsAgo((difference.inDays / 30).floor());
    }
  }

  // ── Import (paste CSV: name,phone,email per line) ──
  void _showImportDialog() {
    final l10n = AppLocalizations.of(context);
    final controller = TextEditingController();
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.assocLeadImportTitle),
        content: SizedBox(
          width: double.maxFinite,
          child: TextField(
            controller: controller,
            maxLines: 8,
            decoration: InputDecoration(
              hintText: l10n.assocLeadImportHint,
              border: const OutlineInputBorder(),
              isDense: true,
            ),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(l10n.cancel),
          ),
          ElevatedButton(
            onPressed: () async {
              final text = controller.text.trim();
              Navigator.of(ctx).pop();
              if (text.isEmpty) return;
              final lines = text.split('\n').where((l) => l.trim().isNotEmpty).toList();
              int ok = 0, skip = 0;
              final svc = LeadService();
              for (final line in lines) {
                final parts = line.split(',').map((p) => p.trim()).toList();
                if (parts.length < 2 || parts[0].isEmpty || parts[1].length < 10) {
                  skip++;
                  continue;
                }
                try {
                  await svc.createLead(
                    name: parts[0],
                    phone: parts[1],
                    email: parts.length > 2 && parts[2].isNotEmpty ? parts[2] : null,
                    source: 'import',
                  );
                  ok++;
                } catch (_) {
                  skip++;
                }
              }
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content:
                        Text(l10n.assocLeadImportedSummary(ok, skip)),
                  ),
                );
                ref.invalidate(currentUserProvider);
              }
            },
            child: Text(l10n.assocLeadImportAction),
          ),
        ],
      ),
    );
  }

  // ── Export (CSV share) ──
  Future<void> _exportLeads() async {
    final l10n = AppLocalizations.of(context);
    final uid = ref.read(currentUserProvider).value?.id.toString() ?? '';
    if (uid.isEmpty) return;
    final leads = await LeadService().getLeadsForAssociate(uid);
    if (leads.isEmpty) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(l10n.assocLeadNoLeadsToExport)),
        );
      }
      return;
    }
    final buf = StringBuffer('name,phone,email,status,source\n');
    for (final l in leads) {
      buf.writeln('${_csvCell(l.name)},${_csvCell(l.phone)},${_csvCell(l.email)},${_csvCell(l.status)},${_csvCell(l.source)}');
    }
    await SharePlus.instance.share(ShareParams(
      text: buf.toString(),
      subject: l10n.assocLeadExportSubject(leads.length),
    ));
  }

  String _csvCell(dynamic v) {
    final s = (v ?? '').toString().replaceAll('"', "'").replaceAll('\n', ' ');
    return s.contains(',') ? '"$s"' : s;
  }

  void _showFilterOptions() {
    final l10n = AppLocalizations.of(context);
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) => StatefulBuilder(
        builder: (modalContext, setModalState) => DraggableScrollableSheet(
          initialChildSize: 0.7,
          maxChildSize: 0.9,
          minChildSize: 0.5,
          builder: (context, scrollController) => Container(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Handle
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: Colors.grey.shade300,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),

                const SizedBox(height: 20),

                // Title
                Text(
                  l10n.assocLeadFilterTitle,
                  style: const TextStyle(
                      fontSize: 20, fontWeight: FontWeight.bold),
                ),

                const SizedBox(height: 24),

                Expanded(
                  child: ListView(
                    controller: scrollController,
                    children: [
                      // Status Filter
                      Text(
                        l10n.statusLabel,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 8,
                        children: _statuses
                            .map(
                              (status) => FilterChip(
                                label: Text(_statusLabel(status).toUpperCase()),
                                selected: _selectedStatus == status,
                                onSelected: (selected) {
                                  if (!modalContext.mounted) return;
                                  setModalState(() {
                                    _selectedStatus = selected ? status : 'all';
                                  });
                                  if (!mounted) return;
                                  setState(() {
                                    _selectedStatus = selected ? status : 'all';
                                  });
                                },
                              ),
                            )
                            .toList(),
                      ),

                      const SizedBox(height: 24),

                      // Source Filter
                      Text(
                        l10n.assocLeadSource,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 8,
                        children: _sources
                            .map(
                              (source) => FilterChip(
                                label: Text(_sourceLabel(source).toUpperCase()),
                                selected: _selectedSource == source,
                                onSelected: (selected) {
                                  if (!modalContext.mounted) return;
                                  setModalState(() {
                                    _selectedSource = selected ? source : 'all';
                                  });
                                  if (!mounted) return;
                                  setState(() {
                                    _selectedSource = selected ? source : 'all';
                                  });
                                },
                              ),
                            )
                            .toList(),
                      ),

                      const SizedBox(height: 24),

                      // Priority Filter
                      Text(
                        l10n.priorityLabel,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 8,
                        children: _priorities
                            .map(
                              (priority) => FilterChip(
                                label: Text(_priorityLabel(priority).toUpperCase()),
                                selected: _selectedPriority == priority,
                                onSelected: (selected) {
                                  if (!modalContext.mounted) return;
                                  setModalState(() {
                                    _selectedPriority = selected
                                        ? priority
                                        : 'all';
                                  });
                                  if (!mounted) return;
                                  setState(() {
                                    _selectedPriority = selected
                                        ? priority
                                        : 'all';
                                  });
                                },
                              ),
                            )
                            .toList(),
                      ),

                      const SizedBox(height: 24),

                      // Apply Button
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          onPressed: () => Navigator.of(context).pop(),
                          style: ElevatedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(vertical: 16),
                            backgroundColor: Colors.blue,
                            foregroundColor: Colors.white,
                          ),
                          child: Text(l10n.assocLeadApplyFilters),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _callLead(String phone) {
    final number = phone.trim();
    if (number.isEmpty) {
      AppWidgets.showErrorSnackBar(
          context, AppLocalizations.of(context).assocLeadNoPhone);
      return;
    }
    launchUrl(Uri(scheme: 'tel', path: number));
  }

  void _emailLead(String email) {
    final address = email.trim();
    if (address.isEmpty) {
      AppWidgets.showErrorSnackBar(
          context, AppLocalizations.of(context).assocLeadNoEmail);
      return;
    }
    launchUrl(Uri(
      scheme: 'mailto',
      path: address,
      queryParameters: {
        'subject': AppLocalizations.of(context).assocLeadMailSubject,
      },
    ));
  }

  void _invalidateLeadLists(Lead lead) {
    // Mirror _buildLeadsList's filter construction for the two keys this
    // lead can appear under (its own status tab and the unfiltered tab).
    for (final status in {lead.status, null}) {
      ref.invalidate(myLeadsProvider({
        'status': status,
        'source': _selectedSource == 'all' ? null : _selectedSource,
        'priority': _selectedPriority == 'all' ? null : _selectedPriority,
        'search': _searchController.text.isNotEmpty ? _searchController.text : null,
      }));
    }
  }

  void _showEditLeadSheet(Lead lead) {
    final l10n = AppLocalizations.of(context);
    final nameCtrl = TextEditingController(text: lead.name);
    final phoneCtrl = TextEditingController(text: lead.phone);
    final emailCtrl = TextEditingController(text: lead.email ?? '');
    final sourceCtrl = TextEditingController(text: lead.source ?? '');
    final addressCtrl = TextEditingController(text: lead.address ?? '');
    final interestCtrl = TextEditingController(text: lead.interestedIn ?? '');
    final locationCtrl = TextEditingController(text: lead.preferredLocation ?? '');
    final budgetMinCtrl =
        TextEditingController(text: lead.budgetMin != null && lead.budgetMin! > 0 ? lead.budgetMin!.toStringAsFixed(0) : '');
    final budgetMaxCtrl =
        TextEditingController(text: lead.budgetMax != null && lead.budgetMax! > 0 ? lead.budgetMax!.toStringAsFixed(0) : '');
    final formKey = GlobalKey<FormState>();
    bool saving = false;

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (sheetCtx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            Widget field(TextEditingController c, String label, IconData icon, {TextInputType? keyboard, String? Function(String?)? validator}) {
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: TextFormField(
                  controller: c,
                  keyboardType: keyboard,
                  validator: validator,
                  decoration: InputDecoration(
                    labelText: label,
                    prefixIcon: Icon(icon),
                    border: const OutlineInputBorder(),
                    isDense: true,
                  ),
                ),
              );
            }

            Future<void> submit() async {
              if (!(formKey.currentState?.validate() ?? false)) return;
              setSheetState(() => saving = true);
              final messenger = ScaffoldMessenger.of(context);
              final navigator = Navigator.of(ctx);
              String? emptyToNull(String v) => v.trim().isEmpty ? null : v.trim();
              final data = <String, dynamic>{
                'name': nameCtrl.text.trim(),
                'phone': phoneCtrl.text.trim(),
                'email': emptyToNull(emailCtrl.text),
                'source': emptyToNull(sourceCtrl.text),
                'address': emptyToNull(addressCtrl.text),
                'interested_in': emptyToNull(interestCtrl.text),
                'preferred_location': emptyToNull(locationCtrl.text),
                'budget_min': double.tryParse(budgetMinCtrl.text.trim()),
                'budget_max': double.tryParse(budgetMaxCtrl.text.trim()),
              };
              try {
                final result = await ref.read(leadRepositoryProvider).updateLeadDetails(lead.id, data);
                navigator.pop();
                messenger.showSnackBar(SnackBar(
                  content: Text(result == 'saved'
                      ? l10n.assocLeadUpdated
                      : l10n.assocLeadSavedOffline),
                  backgroundColor: result == 'saved' ? AppTheme.successColor : AppTheme.warningColor,
                ));
                _invalidateLeadLists(lead);
                if (mounted) setState(() {});
              } catch (e) {
                setSheetState(() => saving = false);
                messenger.showSnackBar(SnackBar(
                  content: Text(l10n.assocLeadCouldNotSave('$e')),
                  backgroundColor: AppTheme.errorColor,
                ));
              }
            }

            return SafeArea(
              child: Padding(
                padding: EdgeInsets.only(
                  left: 16,
                  right: 16,
                  top: 16,
                  bottom: 16 + MediaQuery.of(ctx).viewInsets.bottom,
                ),
                child: Form(
                  key: formKey,
                  child: SingleChildScrollView(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(l10n.assocLeadEditTitle, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 16),
                        field(nameCtrl, l10n.assocLeadNameRequired, Icons.person,
                            validator: (v) => (v == null || v.trim().isEmpty) ? l10n.assocLeadNameRequiredMsg : null),
                        field(phoneCtrl, l10n.assocLeadPhoneRequired, Icons.phone,
                            keyboard: TextInputType.phone,
                            validator: (v) => (v == null || v.trim().length < 10) ? l10n.assocLeadValidPhoneMsg : null),
                        field(emailCtrl, l10n.fieldEmail, Icons.email,
                            keyboard: TextInputType.emailAddress,
                            validator: (v) => (v != null && v.trim().isNotEmpty && !v.contains('@')) ? l10n.assocLeadValidEmailMsg : null),
                        field(sourceCtrl, l10n.assocLeadSource, Icons.source),
                        field(interestCtrl, l10n.assocLeadPropertyInterest, Icons.home),
                        field(locationCtrl, l10n.assocLeadPreferredLocation, Icons.location_on),
                        field(addressCtrl, l10n.addressTitle, Icons.place),
                        field(budgetMinCtrl, l10n.assocLeadBudgetMin, Icons.currency_rupee, keyboard: TextInputType.number),
                        field(budgetMaxCtrl, l10n.assocLeadBudgetMax, Icons.currency_rupee, keyboard: TextInputType.number),
                        ElevatedButton(
                          onPressed: saving ? null : submit,
                          child: Text(saving ? l10n.assocLeadSaving : l10n.assocLeadSaveChanges),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            );
          },
        );
      },
    );
  }
}
