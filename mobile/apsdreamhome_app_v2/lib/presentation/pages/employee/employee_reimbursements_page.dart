import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';

import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

/// Reimbursements — expense claims for the signed-in employee.
/// APIs: GET/POST /self-service/reimbursement (claim created with optional
/// receipt photo via multipart). Existing backend, new mobile page.
class EmployeeReimbursementsPage extends ConsumerStatefulWidget {
  const EmployeeReimbursementsPage({super.key});

  @override
  ConsumerState<EmployeeReimbursementsPage> createState() =>
      _EmployeeReimbursementsPageState();
}

class _EmployeeReimbursementsPageState
    extends ConsumerState<EmployeeReimbursementsPage> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _claims = [];
  Map<String, String> _claimTypes = {};

  static const _fallbackTypes = <String, String>{
    'medical': 'Medical Reimbursement',
    'lta': 'Leave Travel Allowance (LTA)',
    'fuel': 'Fuel / Conveyance',
    'phone': 'Phone / Mobile',
    'internet': 'Internet / Broadband',
    'books': 'Books & Periodicals',
    'training': 'Training & Development',
    'other': 'Other',
  };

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
      final api = ref.read(apiServiceProvider);
      final res = await api.getReimbursements();
      List<Map<String, dynamic>> claims = [];
      Map<String, String> types = Map<String, String>.from(_fallbackTypes);
      final data = res['data'];
      if (data is List) {
        claims = data
            .whereType<Map<dynamic, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
      }
      final ct = res['claim_types'];
      if (ct is Map) {
        types = ct.map((k, v) => MapEntry(k.toString(), v.toString()));
      }
      if (!mounted) return;
      setState(() {
        _claims = claims;
        _claimTypes = types;
        _loading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = 'Could not load reimbursements. Please retry.';
          _loading = false;
        });
      }
    }
  }

  String _money(dynamic v) {
    final n = double.tryParse('${v ?? ''}') ?? 0;
    return '₹${NumberFormat.decimalPattern('en_IN').format(n)}';
  }

  Color _statusColor(String s) {
    switch (s.toLowerCase()) {
      case 'approved':
      case 'paid':
      case 'settled':
        return AppTheme.successColor;
      case 'rejected':
        return AppTheme.errorColor;
      default:
        return const Color(0xFFB45309);
    }
  }

  Future<void> _openApplySheet() async {
    final api = ref.read(apiServiceProvider);
    String selectedType =
        _claimTypes.isNotEmpty ? _claimTypes.keys.first : 'other';
    DateTime expenseDate = DateTime.now();
    final amountCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    String? receiptPath;
    bool submitting = false;

    Future<void> pickReceipt(StateSetter setSheetState) async {
      try {
        final picked = await ImagePicker().pickImage(
          source: ImageSource.gallery,
          maxWidth: 1200,
          maxHeight: 1200,
          imageQuality: 75,
        );
        if (picked != null) {
          setSheetState(() => receiptPath = picked.path);
        }
      } catch (_) {
        // Picker unavailable/cancelled — receipt stays optional.
      }
    }

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (sheetCtx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            Future<void> pickDate() async {
              final picked = await showDatePicker(
                context: ctx,
                initialDate: expenseDate,
                firstDate: DateTime(2020),
                lastDate: DateTime.now(),
              );
              if (picked != null) {
                setSheetState(() => expenseDate = picked);
              }
            }

            Future<void> submit() async {
              if (!(formKey.currentState?.validate() ?? false)) return;
              final amount = double.tryParse(amountCtrl.text.trim());
              if (amount == null || amount <= 0) {
                ScaffoldMessenger.of(ctx).showSnackBar(
                  const SnackBar(
                      content: Text('Enter a valid amount')),
                );
                return;
              }
              setSheetState(() => submitting = true);
              final messenger = ScaffoldMessenger.of(context);
              final navigator = Navigator.of(ctx);
              try {
                final res = await api.submitReimbursement(
                  claimType: selectedType,
                  amount: amount,
                  expenseDate:
                      DateFormat('yyyy-MM-dd').format(expenseDate),
                  description: descCtrl.text.trim(),
                  filePath: receiptPath,
                );
                if (!mounted) return;
                if (res['success'] == true) {
                  navigator.pop();
                  messenger.showSnackBar(
                    const SnackBar(
                      content: Text('Reimbursement claim submitted'),
                      backgroundColor: AppTheme.successColor,
                    ),
                  );
                  _load();
                } else {
                  setSheetState(() => submitting = false);
                  messenger.showSnackBar(
                    SnackBar(
                      content: Text(
                          '${res['error'] ?? res['message'] ?? 'Failed to submit claim. Please try again.'}'),
                      backgroundColor: AppTheme.errorColor,
                    ),
                  );
                }
              } catch (e) {
                if (!mounted) return;
                setSheetState(() => submitting = false);
                messenger.showSnackBar(
                  const SnackBar(
                    content:
                        Text('Failed to submit claim. Please try again.'),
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
                        'New Reimbursement Claim',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                      const SizedBox(height: 16),
                      DropdownButtonFormField<String>(
                        initialValue: selectedType,
                        decoration: const InputDecoration(
                          labelText: 'Claim Type',
                          border: OutlineInputBorder(),
                        ),
                        items: _claimTypes.entries.map((e) {
                          return DropdownMenuItem<String>(
                            value: e.key,
                            child: Text(e.value),
                          );
                        }).toList(),
                        onChanged: (v) {
                          if (v != null) {
                            setSheetState(() => selectedType = v);
                          }
                        },
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: amountCtrl,
                        keyboardType:
                            const TextInputType.numberWithOptions(
                                decimal: true),
                        decoration: const InputDecoration(
                          labelText: 'Amount (₹) *',
                          border: OutlineInputBorder(),
                        ),
                        validator: (v) {
                          final n = double.tryParse(v ?? '');
                          return (n == null || n <= 0)
                              ? 'Enter a valid amount'
                              : null;
                        },
                      ),
                      const SizedBox(height: 12),
                      InkWell(
                        onTap: pickDate,
                        child: InputDecorator(
                          decoration: const InputDecoration(
                            labelText: 'Expense Date',
                            border: OutlineInputBorder(),
                          ),
                          child: Text(
                              DateFormat('d MMM yyyy').format(expenseDate)),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: descCtrl,
                        maxLines: 3,
                        decoration: const InputDecoration(
                          labelText: 'Description *',
                          border: OutlineInputBorder(),
                        ),
                        validator: (v) => (v == null || v.trim().isEmpty)
                            ? 'Description is required'
                            : null,
                      ),
                      const SizedBox(height: 12),
                      OutlinedButton.icon(
                        onPressed: () => pickReceipt(setSheetState),
                        icon: const Icon(Icons.attach_file, size: 18),
                        label: Text(receiptPath == null
                            ? 'Attach Receipt Photo (optional)'
                            : 'Receipt Attached — Change'),
                      ),
                      const SizedBox(height: 16),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          onPressed: submitting ? null : submit,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppTheme.primaryColor,
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 14),
                          ),
                          child: submitting
                              ? const SizedBox(
                                  height: 18,
                                  width: 18,
                                  child: CircularProgressIndicator(
                                      strokeWidth: 2, color: Colors.white),
                                )
                              : const Text('Submit Claim'),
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

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.error_outline,
                size: 48, color: AppTheme.errorColor),
            const SizedBox(height: 12),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24),
              child: Text(_error!, textAlign: TextAlign.center),
            ),
            const SizedBox(height: 12),
            ElevatedButton(onPressed: _load, child: const Text('Retry')),
          ],
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _openApplySheet,
              icon: const Icon(Icons.add_circle_outline, size: 18),
              label: const Text('New Reimbursement Claim'),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 16),
          const Text(
            'My Claims',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 10),
          if (_claims.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 12),
              child: Text(
                'No reimbursement claims yet. Tap “New Reimbursement Claim” to submit your first expense.',
                style: TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ..._claims.map((c) {
              final status = (c['status'] ?? 'pending').toString();
              final color = _statusColor(status);
              final typeKey = (c['claim_type'] ?? '').toString();
              final typeLabel = _claimTypes[typeKey] ?? typeKey;
              final amount = c['amount'] ?? c['claimed_amount'] ?? c['total'];
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE8DFD0)),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            typeLabel.isNotEmpty ? typeLabel : 'Claim',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryLight,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            [
                              if ((c['expense_date']?.toString() ?? '')
                                  .isNotEmpty)
                                c['expense_date'].toString(),
                              if ((c['description']?.toString() ?? '')
                                  .isNotEmpty)
                                c['description'].toString(),
                            ].join(' · '),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                                fontSize: 12,
                                color: AppTheme.textSecondaryLight),
                          ),
                        ],
                      ),
                    ),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Text(
                          _money(amount),
                          style: const TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.textPrimaryLight,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: color.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            status.toUpperCase(),
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w700,
                              color: color,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }
}
