import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Sponsor (upline) change — request-based only, never self-service.
///
/// Registration without a sponsor code attaches the member to the company
/// sponsor (APS0001) and activates instantly. Moving to a real mentor
/// afterwards requires a category + written reason here; an admin approves
/// before anything changes, and the member's whole team moves with them.
/// Server rules (SponsorChangeService): one pending request at a time,
/// 30-day cooldown after rejection, 90-day gap after an approved change,
/// no switching under your own descendant (cycle). Errors from the server
/// are shown verbatim — nothing is faked client-side.
final sponsorChangeProvider = FutureProvider<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();

  final currentRes = await api.get('/api/v2/mobile/sponsor-change/current');
  if (currentRes['success'] != true) {
    throw Exception(
        currentRes['error']?.toString() ?? 'Sponsor details load nahi hui.');
  }
  final current = currentRes['data'] is Map
      ? Map<String, dynamic>.from(currentRes['data'] as Map)
      : <String, dynamic>{};

  final listRes = await api.get('/api/v2/mobile/sponsor-change/requests');
  final requests = <Map<String, dynamic>>[];
  if (listRes['success'] == true && listRes['data'] is List) {
    for (final item in listRes['data'] as List) {
      if (item is Map) requests.add(Map<String, dynamic>.from(item));
    }
  }

  return {'current': current, 'requests': requests};
});

const _fallbackCategories = <String, String>{
  'wrong_code_at_registration': 'Galat code lag gaya tha (registration correction)',
  'mentor_left_company': 'Sponsor company chhod chuka hai',
  'mentor_inactive_no_support': 'Sponsor inactive hai / support nahi milta',
  'mentor_unavailable': 'Sponsor lambe samay se unavailable hai',
  'project_city_change': 'Kaam ka project / sheher badal gaya',
  'company_reassignment': 'Company / admin ne reassignment kiya',
  'other': 'Other (reason me detail likhein)',
};

class ChangeSponsorPage extends ConsumerStatefulWidget {
  const ChangeSponsorPage({super.key});

  @override
  ConsumerState<ChangeSponsorPage> createState() => _ChangeSponsorPageState();
}

class _ChangeSponsorPageState extends ConsumerState<ChangeSponsorPage> {
  final _codeController = TextEditingController();
  final _reasonController = TextEditingController();
  String? _category;
  bool _submitting = false;
  bool _cancelling = false;

  // Live sponsor-name lookup (same existing endpoint as registration):
  // shows who the typed code belongs to before the request is submitted,
  // so a typo'd code is caught here instead of at admin review.
  Timer? _sponsorLookupTimer;
  String? _sponsorName;
  String? _sponsorMeta;
  bool _sponsorInvalid = false;
  bool _sponsorLooking = false;

  void _onSponsorCodeChanged(String value) {
    final code = value.trim().toUpperCase();
    _sponsorLookupTimer?.cancel();
    if (code.length < 4) {
      if (_sponsorName != null || _sponsorInvalid || _sponsorLooking) {
        setState(() {
          _sponsorName = null;
          _sponsorMeta = null;
          _sponsorInvalid = false;
          _sponsorLooking = false;
        });
      }
      return;
    }
    setState(() => _sponsorLooking = true);
    _sponsorLookupTimer =
        Timer(const Duration(milliseconds: 500), () => _resolveSponsor(code));
  }

  Future<void> _resolveSponsor(String code) async {
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api
          .get('/api/user/resolve-sponsor?ref=${Uri.encodeComponent(code)}');
      if (!mounted) return;
      if (_codeController.text.trim().toUpperCase() != code) return;
      final name = res['name']?.toString() ?? '';
      if (res['success'] == true && name.isNotEmpty) {
        final meta = [res['role']?.toString(), res['masked_phone']?.toString()]
            .where((e) => e != null && e.isNotEmpty)
            .join(' • ');
        setState(() {
          _sponsorName = name;
          _sponsorMeta = meta.isEmpty ? null : meta;
          _sponsorInvalid = false;
          _sponsorLooking = false;
        });
      } else {
        setState(() {
          _sponsorName = null;
          _sponsorMeta = null;
          _sponsorInvalid = true;
          _sponsorLooking = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _sponsorName = null;
          _sponsorInvalid = false;
          _sponsorLooking = false;
        });
      }
    }
  }

  Widget? _sponsorLookupLine() {
    if (_codeController.text.trim().length < 4) return null;
    if (_sponsorLooking) {
      return const Padding(
        padding: EdgeInsets.only(top: 8),
        child: Row(
          children: [
            SizedBox(
              width: 14,
              height: 14,
              child: CircularProgressIndicator(strokeWidth: 2),
            ),
            SizedBox(width: 8),
            Text('Sponsor code check ho raha hai...',
                style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
          ],
        ),
      );
    }
    if (_sponsorName != null) {
      return Padding(
        padding: const EdgeInsets.only(top: 8),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Icon(Icons.verified, color: Color(0xFF15803D), size: 16),
            const SizedBox(width: 6),
            Expanded(
              child: Text(
                'Ye code inka hai: $_sponsorName${_sponsorMeta != null ? ' ($_sponsorMeta)' : ''}',
                style: const TextStyle(
                    fontSize: 12,
                    color: Color(0xFF15803D),
                    fontWeight: FontWeight.w600),
              ),
            ),
          ],
        ),
      );
    }
    if (_sponsorInvalid) {
      return const Padding(
        padding: EdgeInsets.only(top: 8),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(Icons.error_outline, color: Color(0xFFB91C1C), size: 16),
            SizedBox(width: 6),
            Expanded(
              child: Text(
                'Ye code kisi active sponsor ka nahi mila — code check karke sahi code daalein.',
                style: TextStyle(
                    fontSize: 12,
                    color: Color(0xFFB91C1C),
                    fontWeight: FontWeight.w600),
              ),
            ),
          ],
        ),
      );
    }
    return null;
  }

  @override
  void dispose() {
    _sponsorLookupTimer?.cancel();
    _codeController.dispose();
    _reasonController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final code = _codeController.text.trim().toUpperCase();
    final reason = _reasonController.text.trim();
    if (code.isEmpty) {
      _snack('Naya sponsor code daalein', red: true);
      return;
    }
    if (_category == null) {
      _snack('Category select karein', red: true);
      return;
    }
    if (reason.length < 20) {
      _snack('Reason kam se kam 20 characters likhein', red: true);
      return;
    }
    setState(() => _submitting = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/api/v2/mobile/sponsor-change/request', data: {
        'sponsor_code': code,
        'category': _category,
        'reason': reason,
      });
      if (!mounted) return;
      if (res['success'] == true) {
        _snack('Request submit ho gayi — admin approval ke baad hi sponsor badlega');
        _codeController.clear();
        _reasonController.clear();
        ref.invalidate(sponsorChangeProvider);
      } else {
        _snack(res['error']?.toString() ?? 'Request submit nahi hui', red: true);
      }
    } catch (e) {
      if (mounted) _snack('Request submit nahi hui: $e', red: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _cancel(int id) async {
    setState(() => _cancelling = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res =
          await api.post('/api/v2/mobile/sponsor-change/requests/$id/cancel');
      if (!mounted) return;
      if (res['success'] == true) {
        _snack('Request cancel ho gayi');
        ref.invalidate(sponsorChangeProvider);
      } else {
        _snack(res['error']?.toString() ?? 'Cancel nahi hua', red: true);
      }
    } catch (e) {
      if (mounted) _snack('Cancel nahi hua: $e', red: true);
    } finally {
      if (mounted) setState(() => _cancelling = false);
    }
  }

  void _snack(String msg, {bool red = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(msg), backgroundColor: red ? Colors.red : Colors.green),
    );
  }

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(sponsorChangeProvider);
    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: const Text('Change Sponsor',
            style: TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
      ),
      body: async.when(
        data: (data) => _buildBody(data),
        loading: () => const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text('$e', textAlign: TextAlign.center),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: () => ref.invalidate(sponsorChangeProvider),
                  child: const Text('Retry'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildBody(Map<String, dynamic> data) {
    final current = (data['current'] as Map?)?.cast<String, dynamic>() ?? {};
    final sponsor = current['current_sponsor'] is Map
        ? (current['current_sponsor'] as Map).cast<String, dynamic>()
        : null;
    final pending = current['pending_request'] is Map
        ? (current['pending_request'] as Map).cast<String, dynamic>()
        : null;
    final requests = (data['requests'] as List?)?.cast<Map<String, dynamic>>() ?? [];
    final serverCategories = current['category_options'] is Map
        ? (current['category_options'] as Map).cast<String, dynamic>()
        : null;
    final categories = (serverCategories != null && serverCategories.isNotEmpty)
        ? serverCategories.map((k, v) => MapEntry(k, v.toString()))
        : _fallbackCategories;
    _category ??= categories.containsKey('wrong_code_at_registration')
        ? 'wrong_code_at_registration'
        : categories.keys.first;
    final minChars = (current['min_reason_chars'] as num?)?.toInt() ?? 20;

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        _currentSponsorCard(sponsor),
        const SizedBox(height: 12),
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: const Color(0xFFEFF6FF),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: const Color(0xFFBFDBFE)),
          ),
          child: const Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.info_outline, color: Color(0xFF2563EB), size: 20),
              SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Sponsor khud se nahi badalta. Reason ke saath request bhejo — admin approve karega tabhi change hoga, aur tumhari poori team saath move hogi. Dusro ki team todne ke liye ye rasta band hai.',
                  style: TextStyle(fontSize: 13, color: Color(0xFF1E3A5F)),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        const Padding(
          padding: EdgeInsets.only(bottom: 12),
          child: Text(
            'Kamayi ka rule: transfer approve hone ke baad tumhari team ke future commissions naye sponsor ke under calculate honge. Pehle ke earned commissions aur calculations waise hi rahenge — history kabhi nahi badalta.',
            style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
          ),
        ),
        if (pending != null) _pendingCard(pending) else _requestForm(categories, minChars),
        const SizedBox(height: 20),
        const Text('Request History',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        const SizedBox(height: 8),
        if (requests.isEmpty)
          const Text('Abhi tak koi sponsor change request nahi hai.',
              style: TextStyle(color: Colors.black54))
        else
          ...requests.map(_historyTile),
      ],
    );
  }

  Widget _currentSponsorCard(Map<String, dynamic>? sponsor) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE5E7EB)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('TUMHARA SPONSOR',
              style: TextStyle(fontSize: 11, letterSpacing: 1.1, color: Colors.black54, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          if (sponsor == null)
            const Text('Abhi koi sponsor assign nahi hai.',
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w600))
          else ...[
            Row(
              children: [
                const Icon(Icons.person_outline, color: Color(0xFF0B194C)),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(sponsor['name']?.toString() ?? '',
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                ),
                if (sponsor['is_company_root'] == true)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0B194C),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: const Text('COMPANY SPONSOR',
                        style: TextStyle(fontSize: 10, color: Colors.white, fontWeight: FontWeight.w700)),
                  ),
              ],
            ),
            const SizedBox(height: 4),
            Text('Code: ${sponsor['code']?.toString() ?? '-'}',
                style: const TextStyle(color: Colors.black54)),
            if ((sponsor['status']?.toString() ?? '') != '' &&
                sponsor['status']?.toString() != 'active') ...[
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: const Color(0xFFFEF2F2),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: const Color(0xFFFECACA)),
                ),
                child: const Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(Icons.warning_amber,
                        color: Color(0xFFB91C1C), size: 18),
                    SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        'Aapke sponsor ka account ab active nahi hai. Neeche naye sponsor ka code daal kar transfer request bhejein — admin approve karega to aap naye sponsor ke under aa jayenge.',
                        style: TextStyle(
                            fontSize: 12,
                            color: Color(0xFF991B1B),
                            fontWeight: FontWeight.w600),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ],
        ],
      ),
    );
  }

  Widget _pendingCard(Map<String, dynamic> pending) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFFFFBEB),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFFDE68A)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Row(
            children: [
              Icon(Icons.hourglass_top, color: Color(0xFFB45309), size: 20),
              SizedBox(width: 8),
              Text('Request pending hai',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF92400E))),
            ],
          ),
          const SizedBox(height: 8),
          Text('Naya sponsor code: ${pending['to_sponsor_code']?.toString() ?? '-'}'),
          Text('Category: ${pending['category_label']?.toString() ?? pending['category']?.toString() ?? ''}'),
          Text('Reason: ${pending['reason']?.toString() ?? ''}'),
          Text('Submitted: ${_shortDate(pending['created_at'])}',
              style: const TextStyle(color: Colors.black54)),
          const SizedBox(height: 10),
          OutlinedButton.icon(
            onPressed: _cancelling ? null : () => _cancel((pending['id'] as num?)?.toInt() ?? 0),
            icon: const Icon(Icons.close, size: 18),
            label: Text(_cancelling ? 'Cancel ho raha hai...' : 'Request Cancel Karein'),
          ),
        ],
      ),
    );
  }

  Widget _requestForm(Map<String, String> categories, int minChars) {
    final reasonLen = _reasonController.text.trim().length;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE5E7EB)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Nayi Request',
              style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
          const SizedBox(height: 12),
          TextField(
            controller: _codeController,
            textCapitalization: TextCapitalization.characters,
            onChanged: _onSponsorCodeChanged,
            decoration: const InputDecoration(
              labelText: 'Naya Sponsor Code *',
              hintText: 'Jis sponsor ke under jana hai uska code',
              prefixIcon: Icon(Icons.card_giftcard_outlined),
              border: OutlineInputBorder(),
            ),
          ),
          if (_sponsorLookupLine() != null) _sponsorLookupLine()!,
          const SizedBox(height: 12),
          DropdownButtonFormField<String>(
            initialValue: _category,
            isExpanded: true,
            decoration: const InputDecoration(
              labelText: 'Category *',
              prefixIcon: Icon(Icons.category_outlined),
              border: OutlineInputBorder(),
            ),
            hint: const Text(
              'Category select karein',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            items: categories.entries
                .map((e) => DropdownMenuItem<String>(
                      value: e.key,
                      child: Text(
                        e.value,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ))
                .toList(),
            onChanged: (v) => setState(() => _category = v),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _reasonController,
            maxLines: 4,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(
              labelText: 'Reason *',
              hintText: 'Saaf likhein sponsor kyun badalna hai (kam se kam $minChars characters)',
              alignLabelWithHint: true,
              prefixIcon: const Icon(Icons.edit_note_outlined),
              border: const OutlineInputBorder(),
              helperText: reasonLen < minChars
                  ? '$reasonLen / $minChars characters — aur $minChars - $reasonLen characters aur likhein'
                  : '$reasonLen characters — theek hai',
            ),
          ),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _submitting ? null : _submit,
              icon: const Icon(Icons.swap_horiz, color: Colors.white),
              label: Text(_submitting ? 'Bhej raha hai...' : 'Change Request Bhejein',
                  style: const TextStyle(color: Colors.white)),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF0B194C),
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _historyTile(Map<String, dynamic> r) {
    final status = r['status']?.toString() ?? '';
    final (Color bg, Color fg) = switch (status) {
      'approved' => (const Color(0xFFDCFCE7), const Color(0xFF166534)),
      'rejected' => (const Color(0xFFFEE2E2), const Color(0xFF991B1B)),
      'cancelled' => (const Color(0xFFE5E7EB), const Color(0xFF374151)),
      _ => (const Color(0xFFFEF3C7), const Color(0xFF92400E)),
    };
    final note = r['review_note']?.toString() ?? '';
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE5E7EB)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  '${r['from_sponsor_code']?.toString() ?? '—'} → ${r['to_sponsor_code']?.toString() ?? '-'}',
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
                child: Text(status.toUpperCase(),
                    style: TextStyle(fontSize: 10, color: fg, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(r['category_label']?.toString() ?? r['category']?.toString() ?? '',
              style: const TextStyle(fontSize: 12, color: Colors.black54)),
          Text(_shortDate(r['created_at']), style: const TextStyle(fontSize: 12, color: Colors.black54)),
          if (note.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text('Admin note: $note', style: const TextStyle(fontSize: 12)),
            ),
        ],
      ),
    );
  }
}
