import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class AssociateRewardsApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/associate/rewards');

  Future<Map<String, dynamic>> claim(int rewardId, Map<String, dynamic> data) =>
      ApiService().post('/associate/rewards/$rewardId/claim', data: data);
}

/// Career rank rewards: catalogue with progress, claim workflow for eligible
/// rewards (same CareerRewardService as the web desk).
class AssociateRewardsPage extends StatefulWidget {
  final AssociateRewardsApi? api;
  const AssociateRewardsPage({super.key, this.api});

  @override
  State<AssociateRewardsPage> createState() => _AssociateRewardsPageState();
}

class _AssociateRewardsPageState extends State<AssociateRewardsPage> {
  AssociateRewardsApi get _api => widget.api ?? AssociateRewardsApi();

  bool _loading = true;
  Object? _error;
  Map<String, dynamic> _stats = const {};
  List<Map<String, dynamic>> _rewards = const [];
  int? _claiming;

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
      final res = await _api.load();
      if (!mounted) return;
      if (res['success'] != true || res['data'] is! Map) {
        throw Exception(res['error']?.toString() ??
            AppLocalizations.current.assocRewardsLoadFailedFallback);
      }
      final data = Map<String, dynamic>.from(res['data'] as Map);
      setState(() {
        _stats = (data['stats'] as Map?)?.cast<String, dynamic>() ?? const {};
        _rewards = ((data['rewards'] as List?) ?? const [])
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

  Map<String, dynamic> _record(Map<String, dynamic> reward) {
    final raw = reward['db_record'];
    return raw is Map ? Map<String, dynamic>.from(raw) : const {};
  }

  bool _claimable(Map<String, dynamic> reward) {
    final record = _record(reward);
    return reward['is_eligible'] == true &&
        record['id'] != null &&
        record['claimed_at'] == null &&
        (record['claim_status']?.toString() ?? 'eligible') == 'eligible';
  }

  Future<void> _claim(Map<String, dynamic> reward) async {
    final l10n = AppLocalizations.current;
    final record = _record(reward);
    final id = (record['id'] as num?)?.toInt() ?? 0;
    if (id <= 0) return;
    final payload = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _ClaimSheet(
        rewardName:
            reward['reward_name']?.toString() ?? l10n.assocRewardsRewardFallback,
        defaultPhone: '',
      ),
    );
    if (payload == null || !mounted) return;
    setState(() => _claiming = id);
    try {
      final res = await _api.claim(id, payload);
      if (!mounted) return;
      final ok = res['success'] == true;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ??
              (ok
                  ? l10n.assocRewardsClaimSubmitted
                  : l10n.assocRewardsClaimFailed)),
          backgroundColor: ok ? const Color(0xFF15803D) : Colors.red,
        ),
      );
      if (ok) await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('$e'), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _claiming = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).assocRewardsTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: _body(),
      ),
    );
  }

  Widget _body() {
    final l10n = AppLocalizations.of(context);
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          Center(child: Text(l10n.errorWith('$_error'))),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(onPressed: _load, child: Text(l10n.retry)),
          ),
        ],
      );
    }
    if (_rewards.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.emoji_events_outlined,
              size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(
              l10n.assocRewardsEmpty,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.black54, fontSize: 12),
            ),
          ),
        ],
      );
    }
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        _statsCard(),
        const SizedBox(height: 12),
        Text(l10n.assocRewardsMilestones,
            style: const TextStyle(
                fontSize: 15, fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        for (final reward in _rewards) _rewardCard(reward),
      ],
    );
  }

  Widget _statsCard() {
    final l10n = AppLocalizations.of(context);
    Widget cell(String label, String value, Color color) => Expanded(
          child: Column(
            children: [
              Text(value,
                  style: TextStyle(
                      fontSize: 20, fontWeight: FontWeight.bold, color: color)),
              Text(label,
                  style: const TextStyle(fontSize: 10, color: Colors.white70)),
            ],
          ),
        );
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.assocRewardsOverview,
              style: const TextStyle(
                  color: Colors.white,
                  fontSize: 13,
                  fontWeight: FontWeight.w700)),
          const SizedBox(height: 12),
          Row(
            children: [
              cell(l10n.assocAchievedLabel,
                  '${_stats['total_achieved'] ?? 0}', Colors.white),
              cell(l10n.assocRewardsClaimed,
                  '${_stats['total_claimed'] ?? 0}', Colors.white),
              cell(l10n.assocRewardsDelivered,
                  '${_stats['total_delivered'] ?? 0}', Colors.white),
            ],
          ),
          if ((_stats['next_reward']?.toString() ?? '').isNotEmpty) ...[
            const SizedBox(height: 10),
            Text(l10n.assocRewardsNext('${_stats['next_reward']}'),
                style: const TextStyle(color: Colors.white70, fontSize: 11)),
          ],
        ],
      ),
    );
  }

  Widget _rewardCard(Map<String, dynamic> reward) {
    final l10n = AppLocalizations.of(context);
    final record = _record(reward);
    final status = (record['status'] ?? reward['status'] ?? 'locked').toString();
    final progress =
        ((reward['vol_progress'] as num?)?.toDouble() ?? 0).clamp(0, 100) / 100;
    final claimable = _claimable(reward);
    final busy = _claiming == (record['id'] as num?)?.toInt();
    final (bg, fg) = status == 'delivered' || status == 'claimed'
        ? (const Color(0xFFDCFCE7), const Color(0xFF166534))
        : claimable
            ? (const Color(0xFFFEF3C7), const Color(0xFF92400E))
            : (const Color(0xFFF1F5F9), const Color(0xFF475569));
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  reward['reward_name']?.toString() ??
                      l10n.assocRewardsRewardFallback,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 14, fontWeight: FontWeight.w700),
                ),
              ),
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                    color: bg, borderRadius: BorderRadius.circular(10)),
                child: Text(statusLabel(AppLocalizations.of(context), status),
                    style: TextStyle(
                        fontSize: 8, color: fg, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            '${reward['rank_title'] ?? ''} · ${reward['description'] ?? ''}',
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(fontSize: 11, color: Colors.black54),
          ),
          const SizedBox(height: 8),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: progress.toDouble(),
              minHeight: 6,
              backgroundColor: const Color(0xFFE2E8F0),
            ),
          ),
          const SizedBox(height: 6),
          Row(
            children: [
              Expanded(
                child: Text(
                  l10n.assocRewardsValueTarget(
                    (reward['reward_value'] as num?)?.toStringAsFixed(0) ??
                        '0',
                    (reward['volume_target'] ?? 0).toString(),
                  ),
                  style: const TextStyle(fontSize: 10, color: Colors.black45),
                ),
              ),
              if (claimable)
                ElevatedButton(
                  onPressed: busy ? null : () => _claim(reward),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFB45309),
                    foregroundColor: Colors.white,
                    padding:
                        const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                    minimumSize: const Size(0, 30),
                  ),
                  child: busy
                      ? const SizedBox(
                          width: 14,
                          height: 14,
                          child: CircularProgressIndicator(
                              strokeWidth: 2, color: Colors.white),
                        )
                      : Text(l10n.assocRewardsClaimAction,
                          style: const TextStyle(fontSize: 11)),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

class _ClaimSheet extends StatefulWidget {
  final String rewardName;
  final String defaultPhone;
  const _ClaimSheet({required this.rewardName, required this.defaultPhone});

  @override
  State<_ClaimSheet> createState() => _ClaimSheetState();
}

class _ClaimSheetState extends State<_ClaimSheet> {
  String _delivery = 'physical_handover';
  final _address = TextEditingController();
  final _phone = TextEditingController();
  final _notes = TextEditingController();

  @override
  void initState() {
    super.initState();
    _phone.text = widget.defaultPhone;
  }

  @override
  void dispose() {
    _address.dispose();
    _phone.dispose();
    _notes.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final needsAddress = _delivery == 'courier';
    return Padding(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 16,
        bottom: MediaQuery.of(context).viewInsets.bottom + 16,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.assocRewardsClaimTitle(widget.rewardName),
              style:
                  const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
          const SizedBox(height: 12),
          DropdownButtonFormField<String>(
            initialValue: _delivery,
            isExpanded: true,
            decoration:
                InputDecoration(labelText: l10n.assocRewardsDeliveryLabel, isDense: true, border: const OutlineInputBorder()),
            items: [
              DropdownMenuItem(
                  value: 'physical_handover',
                  child: Text(l10n.assocRewardsDeliveryOffice)),
              DropdownMenuItem(
                  value: 'courier',
                  child: Text(l10n.assocRewardsDeliveryCourier)),
            ],
            onChanged: (v) => setState(() => _delivery = v ?? 'physical_handover'),
          ),
          const SizedBox(height: 10),
          TextField(
            controller: _phone,
            keyboardType: TextInputType.phone,
            decoration: InputDecoration(
                labelText: l10n.assocRewardsContactPhone, isDense: true, border: const OutlineInputBorder()),
          ),
          if (needsAddress) ...[
            const SizedBox(height: 10),
            TextField(
              controller: _address,
              maxLines: 2,
              decoration: InputDecoration(
                  labelText: l10n.assocRewardsShippingAddress, isDense: true, border: const OutlineInputBorder()),
            ),
          ],
          const SizedBox(height: 10),
          TextField(
            controller: _notes,
            maxLines: 2,
            decoration: InputDecoration(
                labelText: l10n.notesOptional, isDense: true, border: const OutlineInputBorder()),
          ),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: () {
                if (needsAddress && _address.text.trim().isEmpty) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                        content:
                            Text(l10n.assocRewardsCourierAddressRequired),
                        backgroundColor: Colors.red),
                  );
                  return;
                }
                Navigator.of(context).pop({
                  'delivery_type': _delivery,
                  'shipping_address': _address.text.trim(),
                  'contact_phone': _phone.text.trim(),
                  'notes': _notes.text.trim(),
                });
              },
              child: Text(l10n.assocRewardsSubmitClaim),
            ),
          ),
        ],
      ),
    );
  }
}

