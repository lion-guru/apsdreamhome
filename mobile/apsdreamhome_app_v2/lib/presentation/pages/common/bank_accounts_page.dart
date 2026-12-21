import 'package:flutter/material.dart';

import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class BankAccountsApi {
  Future<Map<String, dynamic>> list() =>
      ApiService().get('/user/bank-accounts');

  Future<Map<String, dynamic>> add(Map<String, dynamic> data) =>
      ApiService().post('/user/bank-accounts', data: data);

  Future<Map<String, dynamic>> remove(int id) => ApiService().request(
        method: 'DELETE',
        endpoint: '/user/bank-accounts',
        data: {'account_id': id},
      );
}

/// Bank accounts for payouts (customer + associate). The API returns the full
/// account number - it is masked here, never rendered in full.
class BankAccountsPage extends StatefulWidget {
  final BankAccountsApi? api;
  const BankAccountsPage({super.key, this.api});

  @override
  State<BankAccountsPage> createState() => _BankAccountsPageState();
}

class _BankAccountsPageState extends State<BankAccountsPage> {
  BankAccountsApi get _api => widget.api ?? BankAccountsApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _accounts = const [];
  int? _busyId;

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
      final res = await _api.list();
      if (!mounted) return;
      if (res['success'] != true) {
        throw Exception(res['error']?.toString() ?? 'Bank accounts load nahi hue');
      }
      setState(() {
        _accounts = ((res['data'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  String _masked(String? number) {
    final n = (number ?? '').trim();
    if (n.length <= 4) return n;
    return 'XXXX XXXX ${n.substring(n.length - 4)}';
  }

  Future<void> _addAccount() async {
    final result = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      builder: (_) => const _AddBankAccountSheet(),
    );
    if (result == null || !mounted) return;
    try {
      final res = await _api.add(result);
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Bank account saved'),
            backgroundColor: Color(0xFF15803D),
          ),
        );
        await _load();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Save nahi hua'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('$e'), backgroundColor: Colors.red),
      );
    }
  }

  Future<void> _deleteAccount(Map<String, dynamic> account) async {
    final id = (account['id'] as num?)?.toInt() ?? 0;
    if (id <= 0) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Bank account hatayein?'),
        content: Text(
            '${account['bank_name'] ?? ''} ${_masked(account['account_number']?.toString())} delete ho jayega.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Nahi'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text('Delete', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _busyId = id);
    try {
      final res = await _api.remove(id);
      if (!mounted) return;
      if (res['success'] == true) {
        await _load();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Delete nahi hua'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('$e'), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Bank Accounts'),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _addAccount,
        icon: const Icon(Icons.add),
        label: const Text('Add account'),
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: _body(),
      ),
    );
  }

  Widget _body() {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          const SizedBox(height: 100),
          Center(child: Text('Error: $_error')),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(onPressed: _load, child: const Text('Retry')),
          ),
        ],
      );
    }
    if (_accounts.isEmpty) {
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: const [
          SizedBox(height: 100),
          Icon(Icons.account_balance_outlined, size: 56, color: Colors.black26),
          SizedBox(height: 12),
          Center(
            child: Text(
              'Koi bank account nahi hai.\nPayout ke liye ek account add karein.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.black54, fontSize: 12),
            ),
          ),
        ],
      );
    }
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 90),
      children: [
        const Text(
          'Payout ke liye use hone wale accounts (account number masked).',
          style: TextStyle(fontSize: 11, color: Colors.black54),
        ),
        const SizedBox(height: 10),
        for (final account in _accounts) _accountCard(account),
      ],
    );
  }

  Widget _accountCard(Map<String, dynamic> account) {
    final id = (account['id'] as num?)?.toInt() ?? 0;
    final isDefault = account['is_default'] == 1 || account['is_primary'] == 1;
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Row(
        children: [
          CircleAvatar(
            radius: 18,
            backgroundColor: AppTheme.primaryColor.withValues(alpha: 0.1),
            child: const Icon(Icons.account_balance,
                size: 18, color: AppTheme.primaryColor),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Text(
                        (account['bank_name']?.toString().isNotEmpty ?? false)
                            ? account['bank_name'].toString()
                            : 'Bank account',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                            fontSize: 13, fontWeight: FontWeight.w700),
                      ),
                    ),
                    if (isDefault)
                      Container(
                        margin: const EdgeInsets.only(left: 6),
                        padding: const EdgeInsets.symmetric(
                            horizontal: 6, vertical: 1),
                        decoration: BoxDecoration(
                          color: const Color(0xFFDCFCE7),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Text('DEFAULT',
                            style: TextStyle(
                                fontSize: 8,
                                color: Color(0xFF166534),
                                fontWeight: FontWeight.w700)),
                      ),
                  ],
                ),
                Text(_masked(account['account_number']?.toString()),
                    style: const TextStyle(fontSize: 12)),
                Text(
                  '${account['account_holder_name'] ?? ''} · IFSC ${account['ifsc_code'] ?? ''}',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 10, color: Colors.black54),
                ),
              ],
            ),
          ),
          _busyId == id
              ? const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : IconButton(
                  tooltip: 'Delete account',
                  onPressed: () => _deleteAccount(account),
                  icon: const Icon(Icons.delete_outline,
                      size: 20, color: Colors.red),
                ),
        ],
      ),
    );
  }
}

class _AddBankAccountSheet extends StatefulWidget {
  const _AddBankAccountSheet();

  @override
  State<_AddBankAccountSheet> createState() => _AddBankAccountSheetState();
}

class _AddBankAccountSheetState extends State<_AddBankAccountSheet> {
  final _holder = TextEditingController();
  final _number = TextEditingController();
  final _ifsc = TextEditingController();
  final _bank = TextEditingController();
  final _formKey = GlobalKey<FormState>();

  @override
  void dispose() {
    _holder.dispose();
    _number.dispose();
    _ifsc.dispose();
    _bank.dispose();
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
      child: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Naya Bank Account',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
            const SizedBox(height: 12),
            TextFormField(
              controller: _holder,
              decoration: const InputDecoration(
                  labelText: 'Account holder name', isDense: true, border: OutlineInputBorder()),
              validator: (v) => (v ?? '').trim().isEmpty ? 'Required' : null,
            ),
            const SizedBox(height: 10),
            TextFormField(
              controller: _number,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(
                  labelText: 'Account number', isDense: true, border: OutlineInputBorder()),
              validator: (v) {
                final t = (v ?? '').trim();
                if (t.isEmpty) return 'Required';
                if (t.length < 6 || t.length > 50) return '6-50 digits';
                return null;
              },
            ),
            const SizedBox(height: 10),
            TextFormField(
              controller: _ifsc,
              textCapitalization: TextCapitalization.characters,
              decoration: const InputDecoration(
                  labelText: 'IFSC code', isDense: true, border: OutlineInputBorder()),
              validator: (v) {
                final t = (v ?? '').trim().toUpperCase();
                if (!RegExp(r'^[A-Z]{4}0[A-Z0-9]{6}$').hasMatch(t)) {
                  return 'Valid IFSC (e.g. SBIN0001234)';
                }
                return null;
              },
            ),
            const SizedBox(height: 10),
            TextFormField(
              controller: _bank,
              decoration: const InputDecoration(
                  labelText: 'Bank name (optional)', isDense: true, border: OutlineInputBorder()),
            ),
            const SizedBox(height: 14),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () {
                  if (!(_formKey.currentState?.validate() ?? false)) return;
                  Navigator.of(context).pop({
                    'account_holder_name': _holder.text.trim(),
                    'account_number': _number.text.trim(),
                    'ifsc_code': _ifsc.text.trim().toUpperCase(),
                    if (_bank.text.trim().isNotEmpty) 'bank_name': _bank.text.trim(),
                  });
                },
                child: const Text('Save account'),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
