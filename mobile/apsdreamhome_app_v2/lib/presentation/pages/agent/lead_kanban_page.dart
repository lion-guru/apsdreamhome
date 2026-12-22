import 'package:flutter/material.dart';
import '../leads/lead_details_sheet.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/lead_repository.dart';
import '../../../data/models/lead_model_extended.dart';
import '../../widgets/app_widgets.dart';

/// Lead Kanban Board - drag-and-drop lead stages
class LeadKanbanPage extends ConsumerStatefulWidget {
  const LeadKanbanPage({super.key});

  @override
  ConsumerState<LeadKanbanPage> createState() => _LeadKanbanPageState();
}

class _LeadKanbanPageState extends ConsumerState<LeadKanbanPage>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;

  static const _stages = [
    {'key': 'new', 'icon': Icons.fiber_new, 'color': AppTheme.infoColor},
    {'key': 'contacted', 'icon': Icons.phone, 'color': AppTheme.warningColor},
    {'key': 'qualified', 'icon': Icons.verified, 'color': AppTheme.primaryColor},
    {'key': 'viewing', 'icon': Icons.visibility, 'color': Colors.purple},
    {'key': 'negotiation', 'icon': Icons.handshake, 'color': AppTheme.accentColor},
    {'key': 'converted', 'icon': Icons.check_circle, 'color': AppTheme.successColor},
  ];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: _stages.length, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.agentDashLeadBoard),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          indicatorColor: Colors.white,
          indicatorWeight: 3,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white60,
          tabs: _stages.map((stage) {
            return Tab(
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(stage['icon'] as IconData, size: 16),
                  const SizedBox(width: 6),
                  Text(l10n.kanbanStageLabel(stage['key'] as String), style: const TextStyle(fontSize: 12)),
                ],
              ),
            );
          }).toList(),
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: _stages.map((stage) {
          return _buildStageView(stage['key'] as String, stage['color'] as Color);
        }).toList(),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('/agent/leads/create'),
        backgroundColor: AppTheme.primaryColor,
        icon: const Icon(Icons.person_add, color: Colors.white),
        label: Text(l10n.agentDashAddLead,
            style: const TextStyle(color: Colors.white)),
      ),
    );
  }

  Widget _buildStageView(String stage, Color stageColor) {
    final l10n = AppLocalizations.of(context);
    final leadRepo = ref.watch(leadRepositoryProvider);

    return FutureBuilder<List<LeadModel>>(
      future: leadRepo.getMyLeads(status: stage),
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return Center(
            child: AppWidgets.shimmerLoading(
              child: Column(
                children: List.generate(4, (i) => Container(
                  height: 80,
                  margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                  ),
                )),
              ),
            ),
          );
        }

        if (snapshot.hasError) {
          return AppWidgets.errorWidget(
            message: snapshot.error.toString(),
            onRetry: () => setState(() {}),
          );
        }

        final leads = snapshot.data ?? [];

        if (leads.isEmpty) {
          return AppWidgets.emptyState(
            title: l10n.kanbanEmptyTitle,
            subtitle: l10n.kanbanEmptyHint,
            icon: stageColor == AppTheme.successColor
                ? Icons.celebration
                : Icons.inbox_outlined,
          );
        }

        return Column(
          children: [
            // Stage summary
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
              color: stageColor.withValues(alpha: 0.05),
              child: Row(
                children: [
                  Container(
                    width: 8,
                    height: 8,
                    decoration: BoxDecoration(
                      color: stageColor,
                      shape: BoxShape.circle,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    l10n.kanbanLeadCount(leads.length),
                    style: TextStyle(
                      fontWeight: FontWeight.w600,
                      color: stageColor,
                    ),
                  ),
                  const Spacer(),
                  Text(
                    l10n.kanbanDragToReorder,
                    style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                  ),
                ],
              ),
            ),

            // Lead list
            Expanded(
              child: ReorderableListView.builder(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                itemCount: leads.length,
                onReorderItem: (oldIndex, newIndex) {
                  // Reorder within stage (visual only for now)
                },
                itemBuilder: (context, index) {
                  final lead = leads[index];
                  return _buildKanbanCard(context, lead, stageColor);
                },
              ),
            ),
          ],
        );
      },
    );
  }

  Widget _buildKanbanCard(BuildContext context, LeadModel lead, Color stageColor) {
    final priorityColor = _getPriorityColor(lead.priority);
    final createdAt = lead.createdAt;

    return Card(
      key: ValueKey(lead.id),
      margin: const EdgeInsets.symmetric(horizontal: 4, vertical: 4),
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () => _showLeadDetail(context, lead),
        onLongPress: () => _showLeadActions(context, lead),
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Name + Priority
              Row(
                children: [
                  CircleAvatar(
                    radius: 16,
                    backgroundColor: stageColor.withValues(alpha: 0.1),
                    child: Text(
                      lead.name.isNotEmpty ? lead.name[0].toUpperCase() : '?',
                      style: TextStyle(
                        color: stageColor,
                        fontWeight: FontWeight.bold,
                        fontSize: 14,
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          lead.name,
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 14,
                          ),
                          overflow: TextOverflow.ellipsis,
                        ),
                        Text(
                          lead.phone,
                          style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                      color: priorityColor.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      (lead.priority ?? 'M').toUpperCase(),
                      style: TextStyle(
                        fontSize: 9,
                        fontWeight: FontWeight.bold,
                        color: priorityColor,
                      ),
                    ),
                  ),
                ],
              ),

              const SizedBox(height: 8),

              // Details chips
              Wrap(
                spacing: 6,
                runSpacing: 4,
                children: [
                  if (lead.source != null)
                    _chip(Icons.source, lead.source!, Colors.grey),
                  if (lead.preferredLocation != null)
                    _chip(Icons.location_on, lead.preferredLocation!, AppTheme.infoColor),
                  if (lead.budgetMax != null && lead.budgetMax! > 0)
                    _chip(Icons.currency_rupee, _formatBudget(lead.budgetMin, lead.budgetMax), AppTheme.successColor),
                ],
              ),

              // Follow-up note
              if (lead.followUpNotes != null && lead.followUpNotes!.isNotEmpty) ...[
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade50,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    children: [
                      Icon(Icons.notes, size: 14, color: Colors.grey.shade500),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          lead.followUpNotes!,
                          style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ],
                  ),
                ),
              ],

              // Bottom: created date
              if (createdAt != null) ...[
                const SizedBox(height: 8),
                Row(
                  children: [
                    Icon(Icons.access_time, size: 12, color: Colors.grey.shade400),
                    const SizedBox(width: 4),
                    Text(
                      _timeAgo(createdAt),
                      style: TextStyle(fontSize: 10, color: Colors.grey.shade400),
                    ),
                  ],
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _chip(IconData icon, String text, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(6),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 10, color: color),
          const SizedBox(width: 3),
          Text(
            text,
            style: TextStyle(fontSize: 10, color: color, fontWeight: FontWeight.w500),
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }

  void _showLeadDetail(BuildContext context, LeadModel lead) {
    showModalBottomSheet(context: context, isScrollControlled: true, builder: (_) => LeadDetailsSheet(lead: lead));
  }

  void _showLeadActions(BuildContext context, LeadModel lead) {
    final l10n = AppLocalizations.of(context);
    showModalBottomSheet(
      context: context,
      builder: (context) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.edit),
              title: Text(l10n.kanbanEditLead),
              onTap: () {
                Navigator.pop(context);
                _showEditLeadSheet(context, lead);
              },
            ),
            ListTile(
              leading: const Icon(Icons.phone),
              title: Text(l10n.kanbanCallLead),
              onTap: () {
                Navigator.pop(context);
                _callLead(context, lead);
              },
            ),
            ListTile(
              leading: const Icon(Icons.message),
              title: Text(l10n.kanbanSendMessage),
              onTap: () {
                Navigator.pop(context);
                _smsLead(context, lead);
              },
            ),
            ListTile(
              leading: const Icon(Icons.arrow_forward, color: AppTheme.successColor),
              title: Text(l10n.kanbanAdvanceStage, style: const TextStyle(color: AppTheme.successColor)),
              onTap: () {
                Navigator.pop(context);
                _showAdvanceStageDialog(context, lead);
              },
            ),
            ListTile(
              leading: const Icon(Icons.close, color: AppTheme.errorColor),
              title: Text(l10n.kanbanMarkAsLost, style: const TextStyle(color: AppTheme.errorColor)),
              onTap: () {
                Navigator.pop(context);
                _confirmMarkLost(context, lead);
              },
            ),
          ],
        ),
      ),
    );
  }

  void _showAdvanceStageDialog(BuildContext context, LeadModel lead) {
    final l10n = AppLocalizations.of(context);
    final stages = ['new', 'contacted', 'qualified', 'viewing', 'negotiation', 'converted'];
    final currentIndex = stages.indexOf(lead.status ?? 'new');

    if (currentIndex >= stages.length - 1) {
      AppWidgets.showSuccessSnackBar(context, l10n.kanbanAlreadyFinalStage);
      return;
    }

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(l10n.kanbanAdvanceTitle),
        content: Text(
          l10n.kanbanMoveConfirm(
            lead.name,
            l10n.kanbanStageLabel(stages[currentIndex]),
            l10n.kanbanStageLabel(stages[currentIndex + 1]),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text(l10n.cancel),
          ),
          ElevatedButton(
            onPressed: () async {
              Navigator.pop(context);
              try {
                await ref.read(leadRepositoryProvider).updateLeadStatus(
                      lead.id,
                      stages[currentIndex + 1],
                    );
                if (!context.mounted) return;
                AppWidgets.showSuccessSnackBar(
                  context,
                  l10n.kanbanAdvancedTo(
                      l10n.kanbanStageLabel(stages[currentIndex + 1])),
                );
                setState(() {});
              } catch (e) {
                if (!context.mounted) return;
                AppWidgets.showErrorSnackBar(context, l10n.kanbanFailed('$e'));
              }
            },
            child: Text(l10n.kanbanAdvance),
          ),
        ],
      ),
    );
  }

  void _callLead(BuildContext context, LeadModel lead) {
    final phone = lead.phone.trim();
    if (phone.isEmpty) {
      AppWidgets.showErrorSnackBar(
          context, AppLocalizations.of(context).kanbanNoPhone);
      return;
    }
    launchUrl(Uri(scheme: 'tel', path: phone));
  }

  void _smsLead(BuildContext context, LeadModel lead) {
    final phone = lead.phone.trim();
    if (phone.isEmpty) {
      AppWidgets.showErrorSnackBar(
          context, AppLocalizations.of(context).kanbanNoPhone);
      return;
    }
    launchUrl(Uri(scheme: 'sms', path: phone));
  }

  void _confirmMarkLost(BuildContext context, LeadModel lead) {
    final l10n = AppLocalizations.of(context);
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.kanbanMarkLostTitle),
        content: Text(l10n.kanbanMarkLostBody(lead.name)),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(l10n.cancel),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppTheme.errorColor),
            onPressed: () async {
              Navigator.of(ctx).pop();
              try {
                await ref.read(leadRepositoryProvider).updateLeadStatus(lead.id, 'lost');
                if (!context.mounted) return;
                AppWidgets.showSuccessSnackBar(context, l10n.kanbanLeadMarkedLost);
                setState(() {});
              } catch (e) {
                if (!context.mounted) return;
                AppWidgets.showErrorSnackBar(context, l10n.kanbanFailed('$e'));
              }
            },
            child: Text(l10n.kanbanMarkLost),
          ),
        ],
      ),
    );
  }

  void _showEditLeadSheet(BuildContext context, LeadModel lead) {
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
            final l10n = AppLocalizations.of(ctx);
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
                      ? l10n.kanbanLeadUpdated
                      : l10n.kanbanSavedOnDevice),
                  backgroundColor: result == 'saved' ? AppTheme.successColor : AppTheme.warningColor,
                ));
                setState(() {});
              } catch (e) {
                setSheetState(() => saving = false);
                messenger.showSnackBar(SnackBar(
                  content: Text(l10n.kanbanCouldNotSave('$e')),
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
                        Text(l10n.kanbanEditLead, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 16),
                        field(nameCtrl, l10n.kanbanFieldName, Icons.person,
                            validator: (v) => (v == null || v.trim().isEmpty) ? l10n.kanbanNameRequired : null),
                        field(phoneCtrl, l10n.kanbanFieldPhone, Icons.phone,
                            keyboard: TextInputType.phone,
                            validator: (v) => (v == null || v.trim().length < 10) ? l10n.kanbanValidPhone : null),
                        field(emailCtrl, l10n.kanbanFieldEmail, Icons.email,
                            keyboard: TextInputType.emailAddress,
                            validator: (v) => (v != null && v.trim().isNotEmpty && !v.contains('@')) ? l10n.kanbanValidEmail : null),
                        field(sourceCtrl, l10n.kanbanFieldSource, Icons.source),
                        field(interestCtrl, l10n.kanbanFieldInterest, Icons.home),
                        field(locationCtrl, l10n.kanbanFieldLocation, Icons.location_on),
                        field(addressCtrl, l10n.kanbanFieldAddress, Icons.place),
                        field(budgetMinCtrl, l10n.kanbanFieldBudgetMin, Icons.currency_rupee, keyboard: TextInputType.number),
                        field(budgetMaxCtrl, l10n.kanbanFieldBudgetMax, Icons.currency_rupee, keyboard: TextInputType.number),
                        ElevatedButton(
                          onPressed: saving ? null : submit,
                          child: Text(saving ? l10n.kanbanSaving : l10n.kanbanSaveChanges),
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

  String _formatBudget(double? min, double? max) {
    if (max == null || max <= 0) return '';
    final formatted = max >= 10000000
        ? '${(max / 10000000).toStringAsFixed(1)} Cr'
        : max >= 100000
            ? '${(max / 100000).toStringAsFixed(1)} L'
            : '${(max / 1000).toStringAsFixed(0)} K';
    if (min != null && min > 0) {
      final minFormatted = min >= 100000
          ? '${(min / 100000).toStringAsFixed(1)} L'
          : '${(min / 1000).toStringAsFixed(0)} K';
      return '$minFormatted - $formatted';
    }
    return AppLocalizations.current.kanbanUpTo(formatted);
  }

  String _timeAgo(DateTime dateTime) {
    final l10n = AppLocalizations.current;
    final diff = DateTime.now().difference(dateTime);
    if (diff.inMinutes < 60) return l10n.minutesAgoShort(diff.inMinutes);
    if (diff.inHours < 24) return l10n.hoursAgoShort(diff.inHours);
    if (diff.inDays < 7) return l10n.daysAgoShort(diff.inDays);
    return l10n.weeksAgoShort((diff.inDays / 7).floor());
  }

  Color _getPriorityColor(String? priority) {
    switch (priority?.toLowerCase()) {
      case 'high':
        return AppTheme.errorColor;
      case 'medium':
        return AppTheme.warningColor;
      case 'low':
        return AppTheme.successColor;
      default:
        return Colors.grey;
    }
  }
}
