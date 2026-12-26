import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/models/lead_model.dart';
import '../../../core/providers/connectivity_provider.dart';
import '../../providers/lead_provider.dart';
import '../../widgets/common_widgets.dart';
import '../../widgets/status_badge.dart';
import '../../widgets/voice_lead_dialog.dart';
import '../../widgets/ai/ai_score_badge.dart';
import 'lead_details_sheet.dart';

class LeadListPage extends ConsumerStatefulWidget {
  const LeadListPage({super.key});

  @override
  ConsumerState<LeadListPage> createState() => _LeadListPageState();
}

class _LeadListPageState extends ConsumerState<LeadListPage> {
  final TextEditingController _searchController = TextEditingController();
  String _selectedStatus = 'All';

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final leadsAsync = ref.watch(leadsProvider);
    final isOnline = ref.watch(isOnlineProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).leadsTitle),
        actions: [
          IconButton(
            onPressed: () => _showVoiceAssistant(),
            icon: const Icon(Icons.mic, color: Colors.blue),
            tooltip: AppLocalizations.of(context).voiceToLeadTooltip,
          ),
          IconButton(
            onPressed: isOnline ? _addLead : null,
            icon: const Icon(Icons.add),
          ),
        ],
      ),
      body: Column(
        children: [
          // Search Bar
          Container(
            padding: const EdgeInsets.all(AppConstants.defaultPadding),
            child: TextField(
              controller: _searchController,
              decoration: InputDecoration(
                hintText: AppLocalizations.of(context).searchLeadsHint,
                prefixIcon: const Icon(Icons.search),
                suffixIcon: _searchController.text.isNotEmpty
                    ? IconButton(
                        onPressed: () {
                          _searchController.clear();
                          setState(() {});
                        },
                        icon: const Icon(Icons.clear),
                      )
                    : null,
              ),
              onChanged: (value) {
                setState(() {});
              },
            ),
          ),

          // Status Filter
          Container(
            padding: const EdgeInsets.symmetric(
                horizontal: AppConstants.defaultPadding),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _buildFilterChip('All', _selectedStatus == 'All', (value) {
                    setState(() {
                      _selectedStatus = value;
                    });
                  }),
                  const SizedBox(width: 8),
                  _buildFilterChip('New', _selectedStatus == 'New', (value) {
                    setState(() {
                      _selectedStatus = value;
                    });
                  }),
                  const SizedBox(width: 8),
                  _buildFilterChip('Contacted', _selectedStatus == 'Contacted',
                      (value) {
                    setState(() {
                      _selectedStatus = value;
                    });
                  }),
                  const SizedBox(width: 8),
                  _buildFilterChip(
                      'Interested', _selectedStatus == 'Interested', (value) {
                    setState(() {
                      _selectedStatus = value;
                    });
                  }),
                  const SizedBox(width: 8),
                  _buildFilterChip('Converted', _selectedStatus == 'Converted',
                      (value) {
                    setState(() {
                      _selectedStatus = value;
                    });
                  }),
                ],
              ),
            ),
          ),

          const SizedBox(height: 8),

          // Leads List
          Expanded(
            child: leadsAsync.when(
              data: (leads) {
                final filteredLeads = _filterLeads(leads);

                if (filteredLeads.isEmpty) {
                  return EmptyStateWidget(
                    title: AppLocalizations.of(context).noLeadsFound,
                    subtitle: AppLocalizations.of(context).tryAdjustingFiltersOrSearch,
                    action: Text(AppLocalizations.of(context).addYourFirstLeadToGetStarted),
                  );
                }

                return RefreshIndicator(
                  onRefresh: () =>
                      ref.read(leadsProvider.notifier).refreshLeads(),
                  child: ListView.builder(
                    padding: const EdgeInsets.all(AppConstants.defaultPadding),
                    itemCount: filteredLeads.length,
                    itemBuilder: (context, index) {
                      final lead = filteredLeads[index];
                      return LeadCard(
                        lead: lead,
                        onTap: () => _showLeadDetails(lead),
                        onStatusUpdate: isOnline
                            ? (newStatus) => _updateLeadStatus(lead, newStatus)
                            : null,
                      );
                    },
                  ),
                );
              },
              loading: () => const Padding(
                padding: EdgeInsets.all(AppConstants.defaultPadding),
                child: Column(
                  children: [
                    ShimmerCard(height: 120),
                    SizedBox(height: 16),
                    ShimmerCard(height: 120),
                    SizedBox(height: 16),
                    ShimmerCard(height: 120),
                  ],
                ),
              ),
              error: (error, stack) => EmptyStateWidget(
                title: AppLocalizations.of(context).errorLoadingLeads,
                subtitle: error.toString(),
                action: ElevatedButton(
                  onPressed: () =>
                      ref.read(leadsProvider.notifier).refreshLeads(),
                  child: Text(AppLocalizations.of(context).retry),
                ),
              ),
            ),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: isOnline ? _addLead : null,
        child: const Icon(Icons.add),
      ),
    );
  }

  Widget _buildFilterChip(
      String label, bool isSelected, Function(String) onSelected) {
    return FilterChip(
      label: Text(label),
      selected: isSelected,
      onSelected: (selected) {
        if (selected) {
          onSelected(label);
        }
      },
      backgroundColor: Colors.grey.shade200,
      selectedColor: AppTheme.primaryColor.withValues(alpha: 0.2),
      labelStyle: TextStyle(
        color: isSelected ? AppTheme.primaryColor : Colors.black87,
        fontWeight: isSelected ? FontWeight.w600 : FontWeight.normal,
      ),
    );
  }

  List<Lead> _filterLeads(List<Lead> leads) {
    return leads.where((lead) {
      // Search filter
      final searchQuery = _searchController.text.toLowerCase();
      final matchesSearch = searchQuery.isEmpty ||
          lead.name.toLowerCase().contains(searchQuery) ||
          lead.phone.contains(searchQuery) ||
          (lead.email?.toLowerCase().contains(searchQuery) ?? false);

      // Status filter
      final matchesStatus =
          _selectedStatus == 'All' || (lead.status ?? '') == _selectedStatus;

      return matchesSearch && matchesStatus;
    }).toList();
  }

  void _showLeadDetails(Lead lead) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (context) => LeadDetailsSheet(lead: lead),
    );
  }

  void _updateLeadStatus(Lead lead, String newStatus) async {
    try {
      await ref.read(leadsProvider.notifier).updateLeadStatus(lead, newStatus);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).leadStatusUpdated)),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).errorWithValue(e.toString()))),
        );
      }
    }
  }

  void _addLead() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (context) => AddLeadSheet(
        onLeadAdded: (lead) {
          ref.read(leadsProvider.notifier).addLead(lead);
        },
      ),
    );
  }

  void _showVoiceAssistant() async {
    final result = await showDialog<String>(
      context: context,
      builder: (context) => const VoiceLeadDialog(),
    );

    if (result != null && result.isNotEmpty) {
      _processVoiceResult(result);
    }
  }

  void _processVoiceResult(String text) async {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(AppLocalizations.of(context).processingLeadData)),
    );

    try {
      // final apiService = ref.read(apiServiceProvider); // Temporarily removed
      // In a real flow, we would call parse-lead and then fill the add lead form
      // Here we simulate the extraction for the demo

      _addLead(); // Open add lead sheet
      // Typically we'd pass the parsed data to the sheet
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).errorWithValue(e.toString()))),
      );
    }
  }
}

class LeadCard extends StatelessWidget {
  const LeadCard({
    super.key,
    required this.lead,
    required this.onTap,
    this.onStatusUpdate,
  });

  final Lead lead;
  final VoidCallback onTap;
  final Function(String)? onStatusUpdate;

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.only(bottom: 16),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Name and Status
              Row(
                children: [
                  Expanded(
                    child: Text(
                      lead.name,
                      style: Theme.of(context).textTheme.titleLarge?.copyWith(
                            fontWeight: FontWeight.bold,
                          ),
                    ),
                  ),
                  StatusBadge(
                    status: lead.status ?? '',
                    color: _getStatusColor(lead.status ?? ''),
                  ),
                  const SizedBox(width: 8),
                  AIScoreBadge(
                    score: lead.aiScore,
                    showLabel: true,
                    size: AIScoreBadgeSize.small,
                  ),
                ],
              ),

              const SizedBox(height: 8),

              // Contact Info
              Row(
                children: [
                  Icon(
                    Icons.phone_outlined,
                    size: 16,
                    color: Colors.grey.shade600,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    lead.phone,
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: Colors.grey.shade600,
                        ),
                  ),
                  if (lead.email != null) ...[
                    const SizedBox(width: 16),
                    Icon(
                      Icons.email_outlined,
                      size: 16,
                      color: Colors.grey.shade600,
                    ),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        lead.email!,
                        style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                              color: Colors.grey.shade600,
                            ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ],
              ),

              if (lead.interestedIn != null) ...[
                const SizedBox(height: 8),
                Row(
                  children: [
                    Icon(
                      Icons.apartment_outlined,
                      size: 16,
                      color: Colors.grey.shade600,
                    ),
                    const SizedBox(width: 4),
                    Text(
                      'Interested in: ${lead.interestedIn}',
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: Colors.grey.shade600,
                          ),
                    ),
                  ],
                ),
              ],

              if (lead.budgetMin != null) ...[
                const SizedBox(height: 8),
                Row(
                  children: [
                    Icon(
                      Icons.monetization_on_outlined,
                      size: 16,
                      color: Colors.grey.shade600,
                    ),
                    const SizedBox(width: 4),
                    Text(
                      'Budget: ${lead.displayBudget ?? ''}',
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: Colors.grey.shade600,
                          ),
                    ),
                  ],
                ),
              ],

              const SizedBox(height: 12),

              // Actions
              Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  IconButton(
                    onPressed: () => _callLead(lead.phone),
                    icon: Icon(Icons.call, color: Colors.green.shade600),
                  ),
                  IconButton(
                    onPressed: () => _whatsappLead(lead.phone),
                    icon: Icon(Icons.message, color: Colors.green.shade600),
                  ),
                  if (onStatusUpdate != null)
                    PopupMenuButton<String>(
                      icon: Icon(Icons.more_vert, color: Colors.grey.shade600),
                      onSelected: (newStatus) {
                        onStatusUpdate!(newStatus);
                      },
                      itemBuilder: (context) => [
                        PopupMenuItem(
                          value: 'New',
                          child: Text(AppLocalizations.of(context).markAsNew),
                        ),
                        PopupMenuItem(
                          value: 'Contacted',
                          child: Text(AppLocalizations.of(context).markAsContacted),
                        ),
                        PopupMenuItem(
                          value: 'Interested',
                          child: Text(AppLocalizations.of(context).markAsInterested),
                        ),
                        PopupMenuItem(
                          value: 'Not Interested',
                          child: Text(AppLocalizations.of(context).markAsNotInterested),
                        ),
                        PopupMenuItem(
                          value: 'Converted',
                          child: Text(AppLocalizations.of(context).markAsConverted),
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

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'new':
        return Colors.blue;
      case 'contacted':
        return Colors.orange;
      case 'interested':
        return Colors.green;
      case 'not interested':
        return Colors.red;
      case 'converted':
        return Colors.purple;
      default:
        return Colors.grey;
    }
  }

  void _callLead(String phone) async {
    final Uri phoneUri = Uri(
      scheme: 'tel',
      path: phone,
    );

    if (await canLaunchUrl(phoneUri)) {
      await launchUrl(phoneUri);
    }
  }

  void _whatsappLead(String phone) async {
    final Uri whatsappUri = Uri(
      scheme: 'https',
      host: 'wa.me',
      path: phone,
    );

    if (await canLaunchUrl(whatsappUri)) {
      await launchUrl(whatsappUri);
    }
  }
}
