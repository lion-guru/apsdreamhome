import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Admin Site Visit Dispatch — upcoming visits with no executive yet
/// (manager gate server-side). Assigning notifies the executive and
/// creates their visit task; the customer WhatsApp goes out as a
/// click-to-chat link unless templates are configured server-side.
///
/// Data: GET /site-visits/pending + GET /site-visits/executives,
/// POST /site-visits/{id}/assign (ApiService.assignSiteVisitExecutive).
class AdminSiteVisitsPage extends ConsumerStatefulWidget {
  const AdminSiteVisitsPage({super.key});

  @override
  ConsumerState<AdminSiteVisitsPage> createState() => _AdminSiteVisitsPageState();
}

class _AdminSiteVisitsPageState extends ConsumerState<AdminSiteVisitsPage> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _visits = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final api = ApiService();
      final response = await api.get('site-visits/pending');
      if (!mounted) return;
      if (response['success'] == true && response['data'] is List) {
        setState(() {
          _visits = (response['data'] as List)
              .whereType<Map<String, dynamic>>()
              .toList();
          _loading = false;
        });
      } else {
        setState(() {
          _error = response['error']?.toString() ??
              response['message']?.toString() ??
              AppLocalizations.current.failedToLoadPendingVisits;
          _loading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = AppLocalizations.current.failedToLoadPendingVisitsWithError('$e');
        _loading = false;
      });
    }
  }

  String _whenLabel(Map<String, dynamic> v) {
    final date = DateTime.tryParse('${v['visit_date'] ?? ''}');
    final time = '${v['visit_time'] ?? ''}'.trim();
    final timeShort = time.length >= 5 ? time.substring(0, 5) : time;
    final dateStr =
        date != null ? DateFormat('EEE, d MMM').format(date) : '${v['visit_date'] ?? ''}';
    return [dateStr, if (timeShort.isNotEmpty) timeShort].join(' · ');
  }

  Future<void> _showAssignSheet(Map<String, dynamic> visit) async {
    final visitId = visit['id']?.toString() ?? '';
    if (visitId.isEmpty) return;
    final cabCtrl = TextEditingController();
    final pickupCtrl = TextEditingController();
    String? selectedExecId;
    List<Map<String, dynamic>> executives = [];
    String? execError;
    var loadingExecs = true;
    var submitting = false;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) {
          if (loadingExecs) {
            // Kick off the executives fetch once (first build only).
            loadingExecs = false;
            () async {
              try {
                final res = await ApiService().get('site-visits/executives');
                if (res['success'] == true && res['data'] is List) {
                  executives = (res['data'] as List)
                      .whereType<Map<String, dynamic>>()
                      .toList();
                } else {
                  execError = res['error']?.toString() ?? 'Executives unavailable';
                }
              } catch (e) {
                execError = '$e';
              }
              if (ctx.mounted) setSheet(() {});
            }();
            return const Padding(
              padding: EdgeInsets.all(48),
              child: Center(child: CircularProgressIndicator()),
            );
          }
          return Padding(
            padding: EdgeInsets.only(
              bottom: MediaQuery.of(ctx).viewInsets.bottom,
              left: 16,
              right: 16,
              top: 16,
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Assign Executive',
                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 4),
                Text(
                  '${visit['visitor_name'] ?? AppLocalizations.of(context).visitorFallback} • ${_whenLabel(visit)}',
                  style: TextStyle(color: Colors.grey[600], fontSize: 13),
                ),
                const SizedBox(height: 16),
                if (execError != null)
                  Text(
                    AppLocalizations.of(context).executivesCouldNotBeLoaded,
                    style: TextStyle(color: Colors.red[600]),
                  )
                else if (executives.isEmpty)
                  Text(AppLocalizations.of(context).noActiveExecutivesAvailable)
                else
                  DropdownButtonFormField<String>(
                    initialValue: selectedExecId,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context).executiveLabel,
                      border: const OutlineInputBorder(),
                    ),
                    items: executives.map((e) {
                      final id = e['id']?.toString() ?? '';
                      final name = (e['name'] ?? 'Executive').toString();
                      final role = (e['role'] ?? '').toString();
                      return DropdownMenuItem(
                        value: id,
                        child: Text(role.isEmpty ? name : '$name ($role)'),
                      );
                    }).toList(),
                    onChanged: submitting
                        ? null
                        : (v) => setSheet(() => selectedExecId = v),
                  ),
                const SizedBox(height: 12),
                TextField(
                  controller: cabCtrl,
                  decoration: InputDecoration(
                    labelText: AppLocalizations.of(context).cabDetailsOptional,
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: pickupCtrl,
                  decoration: InputDecoration(
                    labelText: AppLocalizations.of(context).pickupTimeOptional,
                    border: const OutlineInputBorder(),
                    hintText: AppLocalizations.of(context).pickupTimeHintExample,
                  ),
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: (submitting ||
                            selectedExecId == null ||
                            execError != null)
                        ? null
                        : () async {
                            setSheet(() => submitting = true);
                            try {
                              final res = await ApiService()
                                  .assignSiteVisitExecutive(
                                    visitId: visitId,
                                    executiveId: selectedExecId!,
                                    cabAssigned: cabCtrl.text.trim().isEmpty
                                        ? null
                                        : cabCtrl.text.trim(),
                                    pickupTime: pickupCtrl.text.trim().isEmpty
                                        ? null
                                        : pickupCtrl.text.trim(),
                                  );
                              if (!ctx.mounted) return;
                              Navigator.pop(ctx);
                              if (!mounted) return;
                              final ok = res['success'] == true;
                              final apiStatus = res['api_status']?.toString() ?? '';
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(
                                    ok
                                        ? '${res['message']?.toString() ?? AppLocalizations.of(context).executiveAssignedSuccess}'
                                            '${apiStatus.isNotEmpty && apiStatus != 'WhatsApp template sent' ? '\n$apiStatus' : ''}'
                                        : (res['error']?.toString() ??
                                            AppLocalizations.of(context).assignmentFailed),
                                  ),
                                  backgroundColor:
                                      ok ? Colors.green : Colors.red,
                                ),
                              );
                              if (ok) _load();
                            } catch (e) {
                              if (ctx.mounted) setSheet(() => submitting = false);
                              if (!mounted) return;
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(AppLocalizations.of(context).assignmentFailedWithError('$e')),
                                  backgroundColor: Colors.red,
                                ),
                              );
                            }
                          },
                    child: submitting
                        ? const CircularProgressIndicator(strokeWidth: 2)
                        : Text(AppLocalizations.of(context).assignVisit),
                  ),
                ),
                const SizedBox(height: 16),
              ],
            ),
          );
        },
      ),
    );
    cabCtrl.dispose();
    pickupCtrl.dispose();
  }

  Widget _buildVisitCard(Map<String, dynamic> visit) {
    final visitor = (visit['visitor_name'] ?? AppLocalizations.current.empVisitValuedVisitor).toString();
    final colony = (visit['colony_name'] ?? '').toString();
    final plot = (visit['plot_number'] ?? '').toString();
    final phone = (visit['visitor_phone'] ?? '').toString();
    final id = visit['id']?.toString() ?? '';

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: Colors.grey.shade200),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    visitor,
                    style: const TextStyle(
                      fontFamily: 'Inter',
                      fontWeight: FontWeight.w600,
                      fontSize: 15,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: AppTheme.warningColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    AppLocalizations.of(context).unassignedLabel.toUpperCase(),
                    style: const TextStyle(
                      color: AppTheme.warningColor,
                      fontWeight: FontWeight.w600,
                      fontSize: 11,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                Icon(Icons.place_outlined, size: 15, color: Colors.grey[600]),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    [colony, if (plot.isNotEmpty) AppLocalizations.of(context).plotPrefix(plot)]
                        .where((s) => s.isNotEmpty)
                        .join(' · '),
                    style: TextStyle(fontFamily: 'Inter', color: Colors.grey[700], fontSize: 13),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                Icon(Icons.schedule, size: 15, color: Colors.grey[600]),
                const SizedBox(width: 4),
                Text(
                  _whenLabel(visit),
                  style: TextStyle(fontFamily: 'Inter', color: Colors.grey[700], fontSize: 13),
                ),
              ],
            ),
            if (phone.isNotEmpty) ...[
              const SizedBox(height: 4),
              Row(
                children: [
                  Icon(Icons.phone_outlined, size: 15, color: Colors.grey[600]),
                  const SizedBox(width: 6),
                  Text(
                    phone,
                    style: TextStyle(fontFamily: 'Inter', color: Colors.grey[700], fontSize: 13),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed: id.isEmpty ? null : () => _showAssignSheet(visit),
                icon: const Icon(Icons.assignment_ind_outlined, size: 16),
                label: Text(AppLocalizations.of(context).assignExecutiveTitle),
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).siteVisitDispatchTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(32),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.error_outline, size: 48, color: Colors.grey[400]),
                        const SizedBox(height: 12),
                        Text(
                          _error!,
                          textAlign: TextAlign.center,
                          style: TextStyle(fontFamily: 'Inter', color: Colors.grey[700]),
                        ),
                        const SizedBox(height: 16),
                        ElevatedButton(onPressed: _load, child: Text(AppLocalizations.of(context).retryLabel)),
                      ],
                    ),
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _load,
                  color: AppTheme.primaryColor,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
                    children: [
                      Text(
                        AppLocalizations.of(context).pendingDispatchTitle,
                        style: const TextStyle(
                          fontFamily: 'Inter',
                          fontSize: 20,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        AppLocalizations.of(context).pendingDispatchHint,
                        style: TextStyle(fontFamily: 'Inter', color: Colors.grey[600], fontSize: 13),
                      ),
                      const SizedBox(height: 16),
                      if (_visits.isEmpty)
                        Padding(
                          padding: const EdgeInsets.only(top: 64),
                          child: Column(
                            children: [
                              Icon(Icons.fact_check_outlined, size: 56, color: Colors.grey[400]),
                              const SizedBox(height: 12),
                              Text(
                                AppLocalizations.of(context).noPendingVisits,
                                style: const TextStyle(
                                  fontFamily: 'Inter',
                                  fontWeight: FontWeight.w600,
                                  fontSize: 16,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                AppLocalizations.of(context).noPendingVisitsHint,
                                textAlign: TextAlign.center,
                                style: TextStyle(fontFamily: 'Inter', color: Colors.grey[600], fontSize: 13),
                              ),
                            ],
                          ),
                        )
                      else
                        for (final v in _visits) _buildVisitCard(v),
                    ],
                  ),
                ),
    );
  }
}
