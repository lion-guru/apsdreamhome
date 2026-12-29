import 'dart:async';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Job Applications (web Recruitment ATS over
/// job_applications via RecruitmentService): applications queue with
/// status/search filters, detail sheet with status update, interview
/// scheduling/feedback, and offer create/send/accept. Mirrors web
/// gates: Schedule at applied/screening/shortlisted, Create Offer at
/// interviewed, Send from draft, Accept from sent. Send/Accept are
/// pure DB status flips in the service (no external send happens).
/// The legacy JobsAdminController desk (per-job list hardcoded empty,
/// no-op status POST) is intentionally not mirrored.
final jobApplicationsProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, key) async {
  final parts = key.split('|');
  final status = parts.isNotEmpty ? parts[0] : 'all';
  final search = parts.length > 1 ? parts.sublist(1).join('|') : '';
  final api = ApiService();
  AppConstants.initBaseUrl();
  final url =
      '/admin/job-applications?status=$status&search=${Uri.encodeComponent(search)}';
  final res = await api.get(url);
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(
      res['error']?.toString() ?? 'Job applications load nahi hui');
});

final jobApplicationDetailProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, int>(
        (ref, id) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/job-applications/$id');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(
      res['error']?.toString() ?? 'Application detail load nahi hua');
});

const _statusLabels = <String, String>{
  'all': 'All',
  'applied': 'Applied',
  'screening': 'Screening',
  'shortlisted': 'Shortlisted',
  'interview_scheduled': 'Interview Scheduled',
  'interviewed': 'Interviewed',
  'offer_extended': 'Offer Extended',
  'offer_accepted': 'Offer Accepted',
  'hired': 'Hired',
  'rejected': 'Rejected',
};

String _prettyStatus(String s) =>
    _statusLabels[s] ?? s.replaceAll('_', ' ');

(Color, Color) _statusColors(String s) {
  if (s == 'hired' || s == 'offer_accepted') {
    return (const Color(0xFFDCFCE7), const Color(0xFF166534));
  }
  if (s == 'offer_extended') {
    return (const Color(0xFFEFF6FF), const Color(0xFF1E40AF));
  }
  if (s == 'interviewed') return (const Color(0xFFEFF6FF), const Color(0xFF1D4ED8));
  if (s == 'interview_scheduled') {
    return (const Color(0xFFFEF3C7), const Color(0xFF92400E));
  }
  if (s == 'shortlisted') return (const Color(0xFFE0E7FF), const Color(0xFF3730A3));
  if (s == 'screening') return (const Color(0xFFEFF6FF), const Color(0xFF0369A1));
  if (s == 'rejected') return (const Color(0xFFFEE2E2), const Color(0xFF991B1B));
  return (const Color(0xFFF1F5F9), const Color(0xFF475569));
}

class JobApplicationsAdminPage extends ConsumerStatefulWidget {
  const JobApplicationsAdminPage({super.key});

  @override
  ConsumerState<JobApplicationsAdminPage> createState() =>
      _JobApplicationsAdminPageState();
}

class _JobApplicationsAdminPageState
    extends ConsumerState<JobApplicationsAdminPage> {
  String _status = 'all';
  final _searchController = TextEditingController();
  Timer? _debounce;
  String _query = '';

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  String get _key => '$_status|$_query';

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  void _onSearchChanged(String v) {
    _debounce?.cancel();
    final q = v.trim();
    _debounce = Timer(const Duration(milliseconds: 500), () {
      if (mounted) setState(() => _query = q);
    });
  }

  void _openDetail(int id) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _JobApplicationSheet(applicationId: id),
    );
  }

  Widget _statusChip(String status) {
    final (bg, fg) = _statusColors(status);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration:
          BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
      child: Text(_prettyStatus(status).toUpperCase(),
          style:
              TextStyle(fontSize: 10, color: fg, fontWeight: FontWeight.w700)),
    );
  }

  Widget _countCard(String label, int count, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(
          color: Theme.of(context).cardColor,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: Theme.of(context).dividerColor),
        ),
        child: Column(
          children: [
            Text(count.toString(),
                style: TextStyle(
                    fontSize: 20, fontWeight: FontWeight.w800, color: color)),
            const SizedBox(height: 2),
            Text(label,
                style: const TextStyle(fontSize: 11, color: Colors.black54)),
          ],
        ),
      ),
    );
  }

  Widget _applicationCard(Map<String, dynamic> r) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final candidate = (r['candidate_name']?.toString() ?? '').isNotEmpty
        ? r['candidate_name'].toString()
        : (r['name']?.toString() ?? 'Candidate');
    final number = r['application_number']?.toString() ?? '';
    final jobTitle = r['job_title']?.toString() ?? '';
    final status = r['status']?.toString() ?? 'applied';
    final email = r['email']?.toString() ?? '';
    final phone = r['phone']?.toString() ?? '';
    final subline = jobTitle.isNotEmpty
        ? '$jobTitle · ${_shortDate(r['applied_at'] ?? r['created_at'])}'
        : _shortDate(r['applied_at'] ?? r['created_at']);
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: () => _openDetail(id),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(candidate,
                            style: const TextStyle(
                                fontSize: 15, fontWeight: FontWeight.w700)),
                        Text(
                          number.isNotEmpty ? '$number · $subline' : subline,
                          style: const TextStyle(
                              fontSize: 12, color: Colors.black54),
                        ),
                        if (email.isNotEmpty || phone.isNotEmpty)
                          Text(
                            [email, phone].where((e) => e.isNotEmpty).join(' · '),
                            style: const TextStyle(
                                fontSize: 12, color: Colors.black54),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 8),
                  _statusChip(status),
                ],
              ),
              const SizedBox(height: 6),
              Text(AppLocalizations.of(context).jobApplicationsDetailHint,
                  style: const TextStyle(fontSize: 11, color: Color(0xFF0B194C))),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(jobApplicationsProvider(_key));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(jobApplicationsProvider(_key)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Job Applications',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'ATS applications queue. Card tap karke detail, status, interviews aur offer actions dekhein.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final applications =
                    (data['applications'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final jobs =
                    (data['jobs'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final stats = (data['stats'] as Map?) ?? const {};
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 4, 16, 10),
                      child: Row(
                        children: [
                          _countCard(
                              'Total Applications',
                              (stats['total_applications'] as num?)?.toInt() ?? 0,
                              const Color(0xFF155E75)),
                          const SizedBox(width: 8),
                          _countCard(
                              'Active Interviews',
                              (stats['active_interviews'] as num?)?.toInt() ?? 0,
                              const Color(0xFF92400E)),
                        ],
                      ),
                    ),
                    if (jobs.isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                        child: Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: jobs
                              .map((j) => Container(
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 8, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFF1F5F9),
                                      borderRadius: BorderRadius.circular(16),
                                    ),
                                    child: Text(
                                      '${j['title']?.toString() ?? ''} (${j['applications_count'] ?? 0})',
                                      style: const TextStyle(fontSize: 11),
                                    ),
                                  ))
                              .toList(),
                        ),
                      ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                      child: TextField(
                        controller: _searchController,
                        decoration: InputDecoration(
                          hintText: AppLocalizations.of(context).candidateSearchHint,
                          prefixIcon: const Icon(Icons.search),
                          border: const OutlineInputBorder(),
                          isDense: true,
                        ),
                        onChanged: _onSearchChanged,
                      ),
                    ),
                    SizedBox(
                      height: 40,
                      child: ListView(
                        scrollDirection: Axis.horizontal,
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        children: _statusLabels.entries
                            .map(
                              (e) => Padding(
                                padding: const EdgeInsets.only(right: 8),
                                child: ChoiceChip(
                                  label: Text(e.value),
                                  selected: _status == e.key,
                                  selectedColor: AppTheme.primaryColor,
                                  labelStyle: TextStyle(
                                    color: _status == e.key
                                        ? Colors.white
                                        : Colors.black87,
                                    fontWeight: FontWeight.w600,
                                  ),
                                  onSelected: (_) =>
                                      setState(() => _status = e.key),
                                ),
                              ),
                            )
                            .toList(),
                      ),
                    ),
                    Expanded(
                      child: applications.isEmpty
                          ? ListView(
                              physics:
                                  const AlwaysScrollableScrollPhysics(),
                              children: [
                                const SizedBox(height: 80),
                                const Icon(Icons.work_outline,
                                    size: 56, color: Colors.black38),
                                const SizedBox(height: 12),
                                const Center(
                                  child: Text(
                                    'Is filter me koi application nahi hai.',
                                    style:
                                        TextStyle(color: Colors.black54),
                                  ),
                                ),
                              ],
                            )
                          : ListView.builder(
                              physics:
                                  const AlwaysScrollableScrollPhysics(),
                              padding:
                                  const EdgeInsets.fromLTRB(16, 12, 16, 24),
                              itemCount: applications.length,
                              itemBuilder: (context, i) =>
                                  _applicationCard(applications[i]),
                            ),
                    ),
                  ],
                );
              },
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (e, _) => ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  const SizedBox(height: 80),
                  Center(child: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: () =>
                          ref.invalidate(jobApplicationsProvider(_key)),
                      child: Text(AppLocalizations.of(context).retryLabel),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _JobApplicationSheet extends ConsumerStatefulWidget {
  final int applicationId;
  const _JobApplicationSheet({required this.applicationId});

  @override
  ConsumerState<_JobApplicationSheet> createState() =>
      _JobApplicationSheetState();
}

class _JobApplicationSheetState extends ConsumerState<_JobApplicationSheet> {
  String? _selectedStatus;
  bool _busy = false;

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  String _shortDateTime(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 16 ? s.substring(0, 16) : s;
  }

  Widget _metaRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 130,
            child: Text(label,
                style: const TextStyle(fontSize: 12, color: Colors.black54)),
          ),
          Expanded(
            child: Text(value,
                style: const TextStyle(
                    fontSize: 13, fontWeight: FontWeight.w600)),
          ),
        ],
      ),
    );
  }

  void _snack(String msg, {required bool ok}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: ok ? const Color(0xFF15803D) : Colors.red,
      ),
    );
  }

  void _refreshAll() {
    ref.invalidate(jobApplicationDetailProvider(widget.applicationId));
    ref.invalidate(jobApplicationsProvider);
  }

  Future<void> _updateStatus() async {
    final status = _selectedStatus;
    if (status == null) return;
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/job-applications/${widget.applicationId}/status',
          data: {'status': status});
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Status updated', ok: true);
        _refreshAll();
      } else {
        _snack(res['error']?.toString() ?? 'Status update nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Job application status failed', e);
      _snack('Status update nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _scheduleDialog(
      List<Map<String, dynamic>> interviewers, int roundDefault) async {
    var roundType = 'technical';
    var interviewType = 'phone';
    int? interviewerId;
    final roundController =
        TextEditingController(text: roundDefault.toString());
    final atController = TextEditingController();
    final durationController = TextEditingController();
    final linkController = TextEditingController();
    final locationController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).scheduleInterview),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TextField(
                controller: roundController,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).roundNumber,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              DropdownButtonFormField<String>(
                initialValue: roundType,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).roundType,
                  border: const OutlineInputBorder(),
                ),
                items: ['technical', 'hr', 'managerial', 'other']
                    .map((v) => DropdownMenuItem<String>(
                        value: v,
                        child: Text(v[0].toUpperCase() + v.substring(1))))
                    .toList(),
                onChanged: (v) {
                  if (v != null) roundType = v;
                },
              ),
              const SizedBox(height: 10),
              DropdownButtonFormField<int>(
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).interviewerLabel,
                  border: const OutlineInputBorder(),
                ),
                items: interviewers
                    .map((u) => DropdownMenuItem<int>(
                          value: (u['id'] as num?)?.toInt() ?? 0,
                          child: Text(u['name']?.toString() ?? '',
                              overflow: TextOverflow.ellipsis),
                        ))
                    .toList(),
                onChanged: (v) => interviewerId = v,
              ),
              const SizedBox(height: 10),
              DropdownButtonFormField<String>(
                initialValue: interviewType,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).interviewType,
                  border: const OutlineInputBorder(),
                ),
                items: ['phone', 'video', 'in-person', 'panel']
                    .map((v) => DropdownMenuItem<String>(
                        value: v,
                        child: Text(v[0].toUpperCase() + v.substring(1))))
                    .toList(),
                onChanged: (v) {
                  if (v != null) interviewType = v;
                },
              ),
              const SizedBox(height: 10),
              TextField(
                controller: atController,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).scheduledAtLabel,
                  hintText: 'YYYY-MM-DD HH:MM',
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: durationController,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).durationMinutes,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: linkController,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).meetingLinkLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: locationController,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).locationLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () {
              if (interviewerId == null || interviewerId == 0) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).interviewerRequired),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              if (atController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).scheduledAtRequired),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).scheduleLabel),
          ),
        ],
      ),
    );
    void disposeAll() {
      roundController.dispose();
      atController.dispose();
      durationController.dispose();
      linkController.dispose();
      locationController.dispose();
    }

    if (confirmed != true || !mounted) {
      disposeAll();
      return;
    }
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/job-applications/${widget.applicationId}/schedule',
          data: {
            'round_number': int.tryParse(roundController.text.trim()) ?? 0,
            'round_type': roundType,
            'interviewer_id': interviewerId,
            'interview_type': interviewType,
            'scheduled_at': atController.text.trim(),
            'duration_minutes': durationController.text.trim().isEmpty
                ? null
                : int.tryParse(durationController.text.trim()),
            'meeting_link': linkController.text.trim(),
            'location': locationController.text.trim(),
          });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Interview scheduled', ok: true);
        _refreshAll();
      } else {
        _snack(res['error']?.toString() ?? 'Schedule nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Job interview schedule failed', e);
      _snack('Schedule nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
      disposeAll();
    }
  }

  Future<void> _feedbackDialog(Map<String, dynamic> interview) async {
    final interviewId = (interview['id'] as num?)?.toInt() ?? 0;
    int? rating;
    var recommendation = '';
    final feedbackController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).interviewFeedback),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              DropdownButtonFormField<int?>(
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).ratingLabel,
                  border: const OutlineInputBorder(),
                ),
                items: [
                  const DropdownMenuItem<int?>(
                      value: null, child: Text('—')),
                  for (var i = 1; i <= 5; i++)
                    DropdownMenuItem<int?>(value: i, child: Text('$i / 5')),
                ],
                onChanged: (v) => rating = v,
              ),
              const SizedBox(height: 10),
              DropdownButtonFormField<String>(
                initialValue: '',
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).recommendationLabel,
                  border: const OutlineInputBorder(),
                ),
                items: [
                  const DropdownMenuItem<String>(value: '', child: Text('—')),
                  DropdownMenuItem<String>(
                      value: 'strong_hire', child: Text(AppLocalizations.of(context).strongHire)),
                  DropdownMenuItem<String>(value: 'hire', child: Text(AppLocalizations.of(context).hireLabel)),
                  DropdownMenuItem<String>(
                      value: 'no_hire', child: Text(AppLocalizations.of(context).noHire)),
                ],
                onChanged: (v) => recommendation = v ?? '',
              ),
              const SizedBox(height: 10),
              TextField(
                controller: feedbackController,
                minLines: 3,
                maxLines: 6,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).feedbackLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(AppLocalizations.of(context).submitFeedback),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      feedbackController.dispose();
      return;
    }
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/job-applications/interviews/$interviewId/feedback',
          data: {
            'feedback': feedbackController.text.trim(),
            'rating': rating,
            'recommendation': recommendation,
          });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Feedback submitted', ok: true);
        _refreshAll();
      } else {
        _snack(res['error']?.toString() ?? 'Feedback save nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Job interview feedback failed', e);
      _snack('Feedback save nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
      feedbackController.dispose();
    }
  }

  Future<void> _offerDialog(Map<String, dynamic> application,
      Map<String, dynamic>? job) async {
    final candidate = (application['candidate_name']?.toString() ?? '').isNotEmpty
        ? application['candidate_name'].toString()
        : (application['name']?.toString() ?? '');
    final nameController = TextEditingController(text: candidate);
    final emailController =
        TextEditingController(text: application['email']?.toString() ?? '');
    final jobTitleController =
        TextEditingController(text: job?['title']?.toString() ?? '');
    final deptController =
        TextEditingController(text: job?['department']?.toString() ?? '');
    final annualController = TextEditingController();
    final monthlyController = TextEditingController();
    final joiningController = TextEditingController();
    void disposeAll() {
      nameController.dispose();
      emailController.dispose();
      jobTitleController.dispose();
      deptController.dispose();
      annualController.dispose();
      monthlyController.dispose();
      joiningController.dispose();
    }

    Widget field(TextEditingController c, String label,
        {TextInputType? kb, String? hint}) {
      return Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: TextField(
          controller: c,
          keyboardType: kb,
          decoration: InputDecoration(
            labelText: label,
            hintText: hint,
            border: const OutlineInputBorder(),
          ),
        ),
      );
    }

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).createOfferDraft),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              field(nameController, 'Candidate Name *'),
              field(emailController, 'Email *',
                  kb: TextInputType.emailAddress),
              field(jobTitleController, 'Job Title *'),
              field(deptController, 'Department'),
              field(annualController, 'CTC Annual (₹) *',
                  kb: const TextInputType.numberWithOptions(decimal: true)),
              field(monthlyController, 'CTC Monthly (₹) *',
                  kb: const TextInputType.numberWithOptions(decimal: true)),
              field(joiningController, 'Joining Date',
                  hint: 'YYYY-MM-DD'),
              const Text(
                  'Ye draft offer banega. Bhejna alag step hai — offer card se Send karein.',
                  style: TextStyle(fontSize: 12, color: Colors.black54)),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () {
              if (nameController.text.trim().isEmpty ||
                  emailController.text.trim().isEmpty ||
                  jobTitleController.text.trim().isEmpty ||
                  annualController.text.trim().isEmpty ||
                  monthlyController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).requiredFieldsFill),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).createDraftOffer),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      disposeAll();
      return;
    }
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/job-applications/offers', data: {
        'application_id': widget.applicationId,
        'candidate_name': nameController.text.trim(),
        'email': emailController.text.trim(),
        'job_title': jobTitleController.text.trim(),
        'department': deptController.text.trim(),
        'ctc_annual': double.tryParse(annualController.text.trim()),
        'ctc_monthly': double.tryParse(monthlyController.text.trim()),
        'joining_date': joiningController.text.trim(),
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Offer created', ok: true);
        _refreshAll();
      } else {
        _snack(res['error']?.toString() ?? 'Offer nahi bana', ok: false);
      }
    } catch (e) {
      AppLogger.error('Job offer create failed', e);
      _snack('Offer nahi bana: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
      disposeAll();
    }
  }

  Future<void> _offerAction(int offerId, String action) async {
    final isSend = action == 'send';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(isSend ? 'Offer bhejein?' : 'Offer accept karein?'),
        content: Text(isSend
            ? 'Draft offer sent mark hoga. Candidate ko is app se koi external email nahi jata — ye sirf status hai, jaise web par hai.'
            : 'Offer accepted mark hoga. Ye sirf internal status hai.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(isSend ? 'Send Offer' : 'Accept Offer'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/job-applications/offers/$offerId/$action',
          data: <String, dynamic>{});
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Done', ok: true);
        _refreshAll();
      } else {
        _snack(res['error']?.toString() ?? 'Action nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Job offer action failed', e);
      _snack('Action nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final async =
        ref.watch(jobApplicationDetailProvider(widget.applicationId));
    return DraggableScrollableSheet(
      initialChildSize: 0.92,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      expand: false,
      builder: (context, scrollController) {
        return Material(
          color: Theme.of(context).scaffoldBackgroundColor,
          child: async.when(
            data: (data) {
              final application =
                  Map<String, dynamic>.from(data['application'] as Map);
              final jobRaw = data['job'];
              final job = jobRaw is Map
                  ? Map<String, dynamic>.from(jobRaw)
                  : null;
              final interviews =
                  (data['interviews'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final offerRaw = data['offer'];
              final offer = offerRaw is Map
                  ? Map<String, dynamic>.from(offerRaw)
                  : null;
              final interviewers =
                  (data['interviewers'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final status = application['status']?.toString() ?? 'applied';
              _selectedStatus ??= status;
              final candidate =
                  (application['candidate_name']?.toString() ?? '').isNotEmpty
                      ? application['candidate_name'].toString()
                      : (application['name']?.toString() ?? 'Candidate');
              final canSchedule = status == 'applied' ||
                  status == 'screening' ||
                  status == 'shortlisted';
              final offerStatus = offer?['status']?.toString() ?? '';
              String money(dynamic v) {
                final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
                final s = n.toStringAsFixed(0);
                return '₹$s';
              }

              return ListView(
                controller: scrollController,
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(candidate,
                                style: const TextStyle(
                                    fontSize: 18, fontWeight: FontWeight.w800)),
                            Text(
                              [
                                application['application_number']?.toString() ?? '',
                                job?['title']?.toString() ?? '',
                              ].where((e) => e.isNotEmpty).join(' · '),
                              style: const TextStyle(
                                  fontSize: 12, color: Colors.black54),
                            ),
                          ],
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: _statusColors(status).$1,
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Text(_prettyStatus(status).toUpperCase(),
                            style: TextStyle(
                                fontSize: 10,
                                color: _statusColors(status).$2,
                                fontWeight: FontWeight.w700)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  _metaRow('Email', application['email']?.toString() ?? '-'),
                  _metaRow('Phone', application['phone']?.toString() ?? '-'),
                  if ((application['current_location']?.toString() ?? '').isNotEmpty)
                    _metaRow('Location',
                        application['current_location'].toString()),
                  if ((application['highest_qualification']?.toString() ?? '')
                      .isNotEmpty)
                    _metaRow('Qualification',
                        application['highest_qualification'].toString()),
                  _metaRow(
                      'Experience',
                      '${application['total_experience_years'] ?? 0} yrs total · ${application['relevant_experience_years'] ?? 0} yrs relevant'),
                  if ((application['current_ctc']?.toString() ?? '').isNotEmpty)
                    _metaRow('Current CTC',
                        money(application['current_ctc'])),
                  if ((application['expected_ctc']?.toString() ?? '').isNotEmpty)
                    _metaRow('Expected CTC',
                        money(application['expected_ctc'])),
                  if ((application['screened_by_name']?.toString() ?? '')
                      .isNotEmpty)
                    _metaRow('Screened By',
                        application['screened_by_name'].toString()),
                  _metaRow('Applied',
                      _shortDate(application['applied_at'] ?? application['created_at'])),
                  if ((application['message']?.toString() ?? '').isNotEmpty) ...[
                    const SizedBox(height: 8),
                    Text(AppLocalizations.of(context).messageLabel,
                        style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: Colors.black54)),
                    const SizedBox(height: 4),
                    Text(application['message'].toString(),
                        style: const TextStyle(fontSize: 14)),
                  ],
                  if ((application['cover_letter']?.toString() ?? '')
                      .isNotEmpty) ...[
                    const SizedBox(height: 8),
                    Text(AppLocalizations.of(context).coverLetterLabel,
                        style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: Colors.black54)),
                    const SizedBox(height: 4),
                    Text(application['cover_letter'].toString(),
                        style: const TextStyle(fontSize: 14)),
                  ],
                  const SizedBox(height: 16),
                  Text(AppLocalizations.of(context).updateStatus,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _statusLabels.entries
                        .where((e) => e.key != 'all')
                        .map((e) => ChoiceChip(
                              label: Text(e.value),
                              selected: _selectedStatus == e.key,
                              selectedColor: AppTheme.primaryColor,
                              labelStyle: TextStyle(
                                color: _selectedStatus == e.key
                                    ? Colors.white
                                    : Colors.black87,
                                fontWeight: FontWeight.w600,
                              ),
                              onSelected: (_) =>
                                  setState(() => _selectedStatus = e.key),
                            ))
                        .toList(),
                  ),
                  const SizedBox(height: 8),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: _busy ? null : _updateStatus,
                      child: _busy
                          ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(
                                  strokeWidth: 2, color: Colors.white),
                            )
                          : Text(AppLocalizations.of(context).updateStatus),
                    ),
                  ),
                  const SizedBox(height: 20),
                  Row(
                    children: [
                      Expanded(
                        child: Text(AppLocalizations.of(context).interviewsLabel,
                            style: const TextStyle(
                                fontSize: 15, fontWeight: FontWeight.w800)),
                      ),
                      if (canSchedule)
                        ElevatedButton.icon(
                          onPressed: _busy
                              ? null
                              : () => _scheduleDialog(
                                  interviewers, interviews.length + 1),
                          icon: const Icon(Icons.calendar_month_outlined,
                              size: 18),
                          label: Text(AppLocalizations.of(context).scheduleLabel),
                        ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  if (interviews.isEmpty)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      child: Center(
                        child: Text(AppLocalizations.of(context).noInterviewsScheduled,
                            style: const TextStyle(color: Colors.black54)),
                      ),
                    )
                  else
                    for (final iv in interviews)
                      Container(
                        margin: const EdgeInsets.only(bottom: 10),
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: Theme.of(context).cardColor,
                          borderRadius: BorderRadius.circular(10),
                          border:
                              Border.all(color: Theme.of(context).dividerColor),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Round ${iv['round_number'] ?? '-'} · ${iv['round_type']?.toString() ?? ''} · ${iv['interview_type']?.toString() ?? ''}',
                              style: const TextStyle(
                                  fontSize: 13, fontWeight: FontWeight.w700),
                            ),
                            Text(
                              '${iv['interviewer_name']?.toString() ?? ''} · ${_shortDateTime(iv['scheduled_at'])}${(iv['location']?.toString() ?? '').isNotEmpty ? ' · ${iv['location']}' : ''}',
                              style: const TextStyle(
                                  fontSize: 12, color: Colors.black54),
                            ),
                            const SizedBox(height: 4),
                            Row(
                              children: [
                                Text('Status: ${iv['status']?.toString() ?? ''}',
                                    style: const TextStyle(fontSize: 12)),
                                const SizedBox(width: 8),
                                if ((iv['recommendation']?.toString() ?? '')
                                    .isNotEmpty)
                                  Text(
                                      '· ${_prettyStatus(iv['recommendation'].toString())}',
                                      style: const TextStyle(
                                          fontSize: 12,
                                          fontWeight: FontWeight.w600)),
                                if (iv['rating'] != null)
                                  Text(' · ★${iv['rating']}',
                                      style: const TextStyle(fontSize: 12)),
                              ],
                            ),
                            if ((iv['feedback']?.toString() ?? '').isNotEmpty)
                              Padding(
                                padding: const EdgeInsets.only(top: 4),
                                child: Text(iv['feedback'].toString(),
                                    style: const TextStyle(fontSize: 13)),
                              ),
                            if (iv['status']?.toString() == 'scheduled')
                              Padding(
                                padding: const EdgeInsets.only(top: 6),
                                child: OutlinedButton.icon(
                                  onPressed:
                                      _busy ? null : () => _feedbackDialog(iv),
                                  icon: const Icon(Icons.comment_outlined,
                                      size: 16),
                                  label: Text(AppLocalizations.of(context).feedbackLabel),
                                ),
                              ),
                          ],
                        ),
                      ),
                  const SizedBox(height: 12),
                  Text(AppLocalizations.of(context).offerLetterLabel,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  if (offer != null)
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Theme.of(context).cardColor,
                        borderRadius: BorderRadius.circular(12),
                        border:
                            Border.all(color: Theme.of(context).dividerColor),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _metaRow('Offer #',
                              offer['offer_number']?.toString() ?? '-'),
                          _metaRow('CTC Annual',
                              money(offer['ctc_annual'])),
                          _metaRow('Status',
                              offerStatus.toUpperCase()),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              if (offerStatus == 'draft')
                                Expanded(
                                  child: ElevatedButton.icon(
                                    onPressed: _busy
                                        ? null
                                        : () => _offerAction(
                                            (offer['id'] as num?)?.toInt() ?? 0,
                                            'send'),
                                    icon: const Icon(Icons.send, size: 18),
                                    label: Text(AppLocalizations.of(context).sendOffer),
                                  ),
                                ),
                              if (offerStatus == 'sent') ...[
                                Expanded(
                                  child: ElevatedButton.icon(
                                    onPressed: _busy
                                        ? null
                                        : () => _offerAction(
                                            (offer['id'] as num?)?.toInt() ?? 0,
                                            'accept'),
                                    icon: const Icon(Icons.check, size: 18),
                                    label: Text(AppLocalizations.of(context).acceptOffer),
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor:
                                          const Color(0xFF15803D),
                                    ),
                                  ),
                                ),
                              ],
                              if (offerStatus == 'accepted')
                                Text(AppLocalizations.of(context).offerAccepted,
                                    style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w700,
                                        color: Color(0xFF166534))),
                            ],
                          ),
                        ],
                      ),
                    )
                  else if (status == 'interviewed')
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed:
                            _busy ? null : () => _offerDialog(application, job),
                        icon: const Icon(Icons.description_outlined, size: 18),
                        label: Text(AppLocalizations.of(context).createOffer),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF15803D),
                        ),
                      ),
                    )
                  else
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 8),
                      child: Text(
                          'Offer tabhi banta hai jab application interviewed ho (web gate).',
                          style: TextStyle(color: Colors.black54)),
                    ),
                ],
              );
            },
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (e, _) => ListView(
              controller: scrollController,
              children: [
                const SizedBox(height: 80),
                Center(child: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
              ],
            ),
          ),
        );
      },
    );
  }
}

