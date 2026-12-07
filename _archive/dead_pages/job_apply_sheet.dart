import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/providers/auth_provider.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Shared "Apply Now" sheet for Careers list + detail pages.
/// Posts to POST /careers/apply (auth required, inserts into
/// career_applications). Guests get sent to login — the endpoint
/// rejects anonymous applications by design.
Future<void> showJobApplySheet(
  BuildContext context, {
  required String jobId,
  required String jobTitle,
}) {
  final id = int.tryParse(jobId);
  if (id == null || id <= 0) {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('This job listing is incomplete. Please try another opening or contact HR.'),
        backgroundColor: AppTheme.errorColor,
      ),
    );
    return Future.value();
  }
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (_) => JobApplySheet(jobId: id, jobTitle: jobTitle),
  );
}

class JobApplySheet extends ConsumerStatefulWidget {
  final int jobId;
  final String jobTitle;

  const JobApplySheet({super.key, required this.jobId, required this.jobTitle});

  @override
  ConsumerState<JobApplySheet> createState() => _JobApplySheetState();
}

class _JobApplySheetState extends ConsumerState<JobApplySheet> {
  final _formKey = GlobalKey<FormState>();
  final _nameCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _experienceCtrl = TextEditingController();
  final _companyCtrl = TextEditingController();
  final _coverCtrl = TextEditingController();
  bool _saving = false;
  bool _prefilled = false;

  @override
  void dispose() {
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _experienceCtrl.dispose();
    _companyCtrl.dispose();
    _coverCtrl.dispose();
    super.dispose();
  }

  void _prefillFromUser(dynamic user) {
    if (_prefilled || user == null) return;
    _prefilled = true;
    try {
      String field(String key, String prop) {
        if (user is Map) return (user[key] ?? '').toString();
        final v = switch (prop) {
          'name' => user.name,
          'email' => user.email,
          'phone' => user.phone,
          _ => null,
        };
        return (v ?? '').toString();
      }

      _nameCtrl.text = field('name', 'name');
      _emailCtrl.text = field('email', 'email');
      _phoneCtrl.text = field('phone', 'phone');
    } catch (_) {
      // Prefill is best-effort only.
    }
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    final messenger = ScaffoldMessenger.of(context);
    final navigator = Navigator.of(context);
    String? emptyToNull(String v) => v.trim().isEmpty ? null : v.trim();
    try {
      final api = ApiService();
      final response = await api.post('/careers/apply', data: {
        'job_id': widget.jobId,
        'name': _nameCtrl.text.trim(),
        'email': _emailCtrl.text.trim(),
        'phone': _phoneCtrl.text.trim(),
        'cover_letter': emptyToNull(_coverCtrl.text),
        'experience': int.tryParse(_experienceCtrl.text.trim()) ?? 0,
        'current_company': emptyToNull(_companyCtrl.text),
      });
      navigator.pop();
      if (response['success'] == true) {
        messenger.showSnackBar(const SnackBar(
          content: Text('Application submitted successfully. Our HR team will contact you.'),
          backgroundColor: AppTheme.successColor,
        ));
      } else {
        messenger.showSnackBar(SnackBar(
          content: Text((response['message'] ?? response['error'] ?? 'Application failed').toString()),
          backgroundColor: AppTheme.errorColor,
        ));
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      final err = e.toString();
      if (err.contains('401') || err.toLowerCase().contains('auth')) {
        messenger.showSnackBar(const SnackBar(
          content: Text('Please login to apply for this job.'),
          backgroundColor: AppTheme.warningColor,
        ));
        navigator.pop();
        if (mounted) context.push('/login');
      } else {
        messenger.showSnackBar(SnackBar(
          content: Text('Could not submit application: $err'),
          backgroundColor: AppTheme.errorColor,
        ));
      }
    }
  }

  Widget _field(
    TextEditingController c,
    String label,
    IconData icon, {
    TextInputType? keyboard,
    int maxLines = 1,
    String? Function(String?)? validator,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: TextFormField(
        controller: c,
        keyboardType: keyboard,
        maxLines: maxLines,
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

  @override
  Widget build(BuildContext context) {
    final userAsync = ref.watch(currentUserDataProvider);
    userAsync.whenData(_prefillFromUser);

    return SafeArea(
      child: Padding(
        padding: EdgeInsets.only(
          left: 16,
          right: 16,
          top: 16,
          bottom: 16 + MediaQuery.of(context).viewInsets.bottom,
        ),
        child: Form(
          key: _formKey,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  'Apply — ${widget.jobTitle}',
                  style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 16),
                _field(_nameCtrl, 'Full name *', Icons.person,
                    validator: (v) => (v == null || v.trim().isEmpty) ? 'Required' : null),
                _field(_emailCtrl, 'Email *', Icons.email,
                    keyboard: TextInputType.emailAddress,
                    validator: (v) {
                      final t = v?.trim() ?? '';
                      if (t.isEmpty) return 'Required';
                      if (!t.contains('@')) return 'Enter a valid email';
                      return null;
                    }),
                _field(_phoneCtrl, 'Phone *', Icons.phone,
                    keyboard: TextInputType.phone,
                    validator: (v) => (v == null || v.trim().length < 10) ? 'Enter a valid phone number' : null),
                _field(_experienceCtrl, 'Experience (years)', Icons.work_outline,
                    keyboard: TextInputType.number),
                _field(_companyCtrl, 'Current company', Icons.business),
                _field(_coverCtrl, 'Cover letter', Icons.description, maxLines: 4),
                ElevatedButton(
                  onPressed: _saving ? null : _submit,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primaryColor,
                    foregroundColor: Colors.white,
                  ),
                  child: Text(_saving ? 'Submitting…' : 'Submit Application'),
                ),
                const SizedBox(height: 4),
                Text(
                  'Login is required to apply. Your details go directly to our HR team.',
                  style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                  textAlign: TextAlign.center,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
