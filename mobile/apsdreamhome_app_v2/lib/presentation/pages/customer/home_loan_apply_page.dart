import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/providers/auth_provider.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/parse_helpers.dart';

/// Home-loan application: customer submits amount/income/tenure; the
/// lead lands in loan_applications (same desk the web loan flow uses).
class HomeLoanApplyPage extends ConsumerStatefulWidget {
  const HomeLoanApplyPage({super.key});

  @override
  ConsumerState<HomeLoanApplyPage> createState() => _HomeLoanApplyPageState();
}

class _HomeLoanApplyPageState extends ConsumerState<HomeLoanApplyPage> {
  final _formKey = GlobalKey<FormState>();
  final _amountCtrl = TextEditingController();
  final _incomeCtrl = TextEditingController();
  final _bankCtrl = TextEditingController();
  final _propertyCtrl = TextEditingController();
  int _tenureYears = 20;
  bool _submitting = false;
  List<Map<String, dynamic>> _myApplications = [];
  bool _loadingApps = true;

  @override
  void initState() {
    super.initState();
    _loadMine();
  }

  @override
  void dispose() {
    _amountCtrl.dispose();
    _incomeCtrl.dispose();
    _bankCtrl.dispose();
    _propertyCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadMine() async {
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/api/v2/mobile/home-loan/my-applications');
      if (!mounted) return;
      if (res['success'] == true) {
        final data = (res['data'] as List?) ?? const [];
        setState(() {
          _myApplications = data
              .whereType<Map<dynamic, dynamic>>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _loadingApps = false;
        });
        return;
      }
    } catch (_) {}
    if (mounted) setState(() => _loadingApps = false);
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _submitting = true);
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.post('/api/v2/mobile/home-loan/apply', data: {
        'loan_amount': double.tryParse(_amountCtrl.text.trim()) ?? 0,
        'monthly_income':
            double.tryParse(_incomeCtrl.text.trim()) ?? 0,
        'tenure_years': _tenureYears,
        'bank_preference': _bankCtrl.text.trim(),
        'property_ref': _propertyCtrl.text.trim(),
      });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ??
                'Application submitted. Our team will call you.'),
            backgroundColor: Colors.green,
          ),
        );
        _amountCtrl.clear();
        _incomeCtrl.clear();
        _bankCtrl.clear();
        _propertyCtrl.clear();
        _loadMine();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content:
                Text(res['error']?.toString() ?? 'Could not submit application'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Could not submit: $e'), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  String _statusLabel(String s) => switch (s.toLowerCase()) {
        'pending' => 'Submitted — team review karegi',
        'under_review' => 'Under review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        _ => s,
      };

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(authProvider);
    return Scaffold(
      backgroundColor: AppTheme.surfaceColor,
      appBar: AppBar(
        title: const Text('Home Loan Apply'),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          const Text(
            'Apne dream plot ke liye home loan apply karein. Hamari team verification karke bank process aage badhayegi.',
            style: TextStyle(fontSize: 13.5, color: Colors.black54, height: 1.4),
          ),
          const SizedBox(height: 16),
          Form(
            key: _formKey,
            child: Column(
              children: [
                TextFormField(
                  controller: _amountCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'Kitna loan chahiye? (₹) *',
                    prefixText: '₹ ',
                    border: OutlineInputBorder(),
                  ),
                  validator: (v) {
                    final n = double.tryParse((v ?? '').trim());
                    if (n == null || n <= 0) return 'Valid loan amount daalein';
                    return null;
                  },
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _incomeCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'Monthly income (₹)',
                    prefixText: '₹ ',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<int>(
                  initialValue: _tenureYears,
                  decoration: const InputDecoration(
                    labelText: 'Tenure (years)',
                    border: OutlineInputBorder(),
                  ),
                  items: [5, 10, 15, 20, 25, 30]
                      .map((y) => DropdownMenuItem(value: y, child: Text('$y years')))
                      .toList(),
                  onChanged: (v) {
                    if (v != null) setState(() => _tenureYears = v);
                  },
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _bankCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Preferred bank (optional)',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _propertyCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Kis plot ke liye? (optional)',
                    hintText: 'e.g. Braj Radha Nagri, Plot B-12',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'Contact number: ${user?.phone ?? 'profile se liya jayega'} — team isi par call karegi.',
                  style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                ),
                const SizedBox(height: 18),
                SizedBox(
                  width: double.infinity,
                  height: 52,
                  child: ElevatedButton.icon(
                    onPressed: _submitting ? null : _submit,
                    icon: _submitting
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                                color: Colors.white, strokeWidth: 2))
                        : const Icon(Icons.send_rounded),
                    label: const Text('Submit Application'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.primaryColor,
                      foregroundColor: Colors.white,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 28),
          const Text('Meri Applications',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 10),
          if (_loadingApps)
            const Center(child: CircularProgressIndicator())
          else if (_myApplications.isEmpty)
            Text('Abhi koi application nahi hai.',
                style: TextStyle(color: Colors.grey.shade600))
          else
            ..._myApplications.map((a) {
              final status = (a['status'] ?? '').toString();
              return Card(
                margin: const EdgeInsets.only(bottom: 10),
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                  side: BorderSide(color: Colors.grey.shade200),
                ),
                child: ListTile(
                  leading: const Icon(Icons.account_balance_rounded,
                      color: AppTheme.primaryColor),
                  title: Text(
                      '₹${parseDouble(a['loan_amount']).toStringAsFixed(0)} · ${a['tenure_years']} years'),
                  subtitle: Text(
                    '${_statusLabel(status)} · ${(a['created_at'] ?? '').toString().split(' ').first}',
                  ),
                  trailing: Chip(
                    label: Text(status.toUpperCase(),
                        style: const TextStyle(fontSize: 10)),
                  ),
                ),
              );
            }),
          const SizedBox(height: 24),
        ],
      ),
    );
  }
}
