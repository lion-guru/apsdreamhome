import 'package:flutter/material.dart';

import '../../../core/theme/app_theme.dart';
import '../../../data/models/crm_models.dart';
import '../../../data/services/crm_service.dart';

/// Agent lead detail (route /agent/leads/:id).
///
/// Previously the follow-ups page pushed this route, but no route or
/// page existed for it (dead tap). Loads the lead through the same
/// CRMService the CRM board uses; honest loading/error/empty states.
class AgentLeadDetailPage extends StatefulWidget {
  final int leadId;

  const AgentLeadDetailPage({super.key, required this.leadId});

  @override
  State<AgentLeadDetailPage> createState() => _AgentLeadDetailPageState();
}

class _AgentLeadDetailPageState extends State<AgentLeadDetailPage> {
  final CRMService _crm = CRMService();
  late Future<CRMLead?> _future;

  @override
  void initState() {
    super.initState();
    _future = _crm.getLeadDetail(widget.leadId);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Lead Details'),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: FutureBuilder<CRMLead?>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.error_outline, size: 48, color: Colors.red),
                    const SizedBox(height: 12),
                    Text('Could not load this lead. ${snapshot.error}'),
                    const SizedBox(height: 12),
                    ElevatedButton(
                      onPressed: () {
                        setState(() {
                          _future = _crm.getLeadDetail(widget.leadId);
                        });
                      },
                      child: const Text('Retry'),
                    ),
                  ],
                ),
              ),
            );
          }
          final lead = snapshot.data;
          if (lead == null) {
            return const Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Text('Lead not found or no longer accessible.'),
              ),
            );
          }
          return _buildDetail(lead);
        },
      ),
    );
  }

  Widget _buildDetail(CRMLead lead) {
    String fmtDate(DateTime? d) =>
        d == null ? '—' : '${d.day}/${d.month}/${d.year}';
    final rows = <MapEntry<String, String>>[
      MapEntry('Status', lead.status ?? '—'),
      MapEntry('Source', lead.source ?? '—'),
      MapEntry('Priority', lead.priority ?? '—'),
      MapEntry('Phone', (lead.phone != null && lead.phone!.isNotEmpty) ? lead.phone! : '—'),
      MapEntry('Email', (lead.email != null && lead.email!.isNotEmpty) ? lead.email! : '—'),
      MapEntry('Budget', lead.budgetRange ?? '—'),
      MapEntry('Location interest', lead.locationPreference ?? '—'),
      MapEntry('Property interest', lead.propertyInterest ?? '—'),
      MapEntry('Lead score', lead.leadScore != null ? '${lead.leadScore}' : '—'),
      MapEntry('Assigned to', lead.assignedToName ?? '—'),
      MapEntry('Next follow-up', fmtDate(lead.nextFollowupDate)),
      MapEntry('Created', fmtDate(lead.createdAt)),
    ];
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text(
          lead.name,
          style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold),
        ),
        if (lead.leadNumber != null && lead.leadNumber!.isNotEmpty)
          Text(lead.leadNumber!, style: TextStyle(color: Colors.grey[600])),
        const SizedBox(height: 16),
        ...rows.map(
          (r) => Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: 140,
                  child: Text(r.key,
                      style: TextStyle(
                          color: Colors.grey[600], fontWeight: FontWeight.w600)),
                ),
                Expanded(child: Text(r.value)),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
