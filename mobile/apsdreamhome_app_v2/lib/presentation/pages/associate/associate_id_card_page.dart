import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

final associateIdCardProvider = FutureProvider<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  // Errors propagate to the page error widget. Previously any failure
  // rendered a fully fabricated official-looking ID card (fake name,
  // code, phone, validity) — a credential nobody should be shown.
  final res = await api.get('/api/v2/mobile/associate/id-card');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ??
      AppLocalizations.current.assocIdLoadFailed);
});

class AssociateIdCardPage extends ConsumerStatefulWidget {
  const AssociateIdCardPage({super.key});

  @override
  ConsumerState<AssociateIdCardPage> createState() => _AssociateIdCardPageState();
}

class _AssociateIdCardPageState extends ConsumerState<AssociateIdCardPage> {
  bool _showBack = false;
  bool _activatingCode = false;

  Future<void> _activateCode() async {
    if (_activatingCode) return;
    setState(() => _activatingCode = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/api/v2/mobile/user/referral/activate-code');
      if (!mounted) return;
      final l10n = AppLocalizations.of(context);
      if (res['success'] == true) {
        final code = ((res['data'] as Map?)?['referral_code'] ?? '').toString();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(l10n.assocIdCodeReady(code)), backgroundColor: Colors.green),
        );
        ref.invalidate(associateIdCardProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res['error']?.toString() ?? l10n.assocIdCreateCodeFallback), backgroundColor: Colors.red),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).assocIdCreateCodeFailed('$e')), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _activatingCode = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final cardAsync = ref.watch(associateIdCardProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(l10n.assocIdTitle, style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            icon: const Icon(Icons.flip),
            tooltip: l10n.assocIdFlipTooltip,
            onPressed: () => setState(() => _showBack = !_showBack),
          ),
        ],
      ),
      body: cardAsync.when(
        data: (data) => _buildBody(context, data),
        loading: () => const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => Center(child: Text(l10n.errorWith('$e'))),
      ),
    );
  }

  Widget _buildBody(BuildContext context, Map<String, dynamic> data) {
    final l10n = AppLocalizations.of(context);
    // No invented defaults: missing server fields render blank/dash,
    // never a fabricated identity.
    final name = (data['associate_name'] ?? data['name'])?.toString() ?? '';
    final code = (data['associate_code'] ?? data['referral_code'])?.toString() ?? '';
    final codeIssued = data['code_issued'] == true && code.isNotEmpty;
    final rank = data['rank']?.toString() ?? '';
    final designation = data['designation']?.toString() ?? '';
    final phone = data['phone']?.toString() ?? '';
    final validTill = data['valid_till']?.toString() ?? '';
    final sponsorName = data['sponsor_name']?.toString() ?? '';
    final sponsorCode = data['sponsor_code']?.toString() ?? '';
    final joined = data['joined_date']?.toString() ?? '';
    final qrUrl = data['qr_code_url']?.toString() ?? '';

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        Center(
          child: InkWell(
            onTap: () => setState(() => _showBack = !_showBack),
            child: AnimatedSwitcher(
              duration: const Duration(milliseconds: 400),
              child: _showBack
                  ? _buildCardBack(data, qrUrl, code)
                  : _buildCardFront(name, code, rank, designation, phone, validTill, joined, sponsorName, sponsorCode),
            ),
          ),
        ),
        const SizedBox(height: 16),
        Center(
          child: TextButton.icon(
            icon: const Icon(Icons.touch_app, size: 16, color: Color(0xFF0B194C)),
            label: Text(_showBack ? l10n.assocIdTapFront : l10n.assocIdTapBack, style: const TextStyle(color: Color(0xFF0B194C), fontSize: 13, fontWeight: FontWeight.w600)),
            onPressed: () => setState(() => _showBack = !_showBack),
          ),
        ),
        const SizedBox(height: 20),

        // Action Buttons
        Row(
          children: [
            Expanded(
              child: ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF25D366),
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                icon: const Icon(Icons.share),
                label: Text(l10n.netShareOnWhatsapp, style: const TextStyle(fontWeight: FontWeight.w700)),
                onPressed: codeIssued ? () async {
                  final text = l10n.assocIdShareMessage(
                    name,
                    code,
                    rank,
                    phone,
                    'https://apsdreamhome.com/ref/$code',
                  );
                  final uri = Uri.parse('https://wa.me/?text=${Uri.encodeComponent(text)}');
                  if (await canLaunchUrl(uri)) await launchUrl(uri, mode: LaunchMode.externalApplication);
                } : null,
              ),
            ),
          ],
        ),
        if (!codeIssued) ...[
          const SizedBox(height: 4),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF0B194C),
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
              icon: _activatingCode
                  ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                  : const Icon(Icons.verified),
              label: Text(_activatingCode ? l10n.assocIdActivating : l10n.assocIdActivateAction, style: const TextStyle(fontWeight: FontWeight.w700)),
              onPressed: _activatingCode ? null : _activateCode,
            ),
          ),
        ],
        const SizedBox(height: 20),

        // Verification & Authenticity Notice
        GlassCard(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.verified, color: Colors.green, size: 20),
                  const SizedBox(width: 8),
                  Text(l10n.assocIdCertificateTitle, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Color(0xFF0B194C))),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                codeIssued
                    ? l10n.assocIdCertificateBody(name, code)
                    : l10n.assocIdCertificateBodyPending,
                style: TextStyle(color: Colors.grey.shade600, fontSize: 12),
              ),
            ],
          ),
        )
      ],
    );
  }

  Widget _buildCardFront(String name, String code, String rank, String designation, String phone, String validTill, String joined, String sponsorName, String sponsorCode) {
    final l10n = AppLocalizations.current;
    return Container(
      key: const ValueKey('front'),
      width: 340,
      height: 480,
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF0B194C), Color(0xFF13256B)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFD4AF37), width: 2),
        boxShadow: [
          BoxShadow(color: Colors.black.withValues(alpha: 0.2), blurRadius: 15, offset: const Offset(0, 8)),
        ],
      ),
      child: Stack(
        children: [
          // Background Gold Accents
          Positioned(
            top: -30,
            right: -30,
            child: Container(
              width: 120,
              height: 120,
              decoration: BoxDecoration(shape: BoxShape.circle, color: const Color(0xFFD4AF37).withValues(alpha: 0.15)),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              children: [
                // Header Brand
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('APS DREAM HOME', style: TextStyle(fontWeight: FontWeight.w900, color: Color(0xFFD4AF37), fontSize: 15, letterSpacing: 1.2)),
                        Text('DEVELOPERS PVT. LTD.', style: TextStyle(fontWeight: FontWeight.w600, color: Colors.white70, fontSize: 9, letterSpacing: 1.0)),
                      ],
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(color: const Color(0xFFD4AF37), borderRadius: BorderRadius.circular(6)),
                      child: Text(l10n.assocIdOfficialBadge, style: const TextStyle(color: Color(0xFF0B194C), fontWeight: FontWeight.w900, fontSize: 9)),
                    ),
                  ],
                ),
                const SizedBox(height: 20),

                // Avatar / Photo
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: const BoxDecoration(shape: BoxShape.circle, color: Color(0xFFD4AF37)),
                  child: CircleAvatar(
                    radius: 46,
                    backgroundColor: Colors.white,
                    child: Text(name.isNotEmpty ? name[0] : 'A', style: const TextStyle(fontSize: 36, fontWeight: FontWeight.w800, color: Color(0xFF0B194C))),
                  ),
                ),
                const SizedBox(height: 14),

                // Associate Name & Designation
                Text(name, textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w800, color: Colors.white, fontSize: 18)),
                const SizedBox(height: 4),
                if (designation.isNotEmpty)
                  Text(designation, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFFD4AF37), fontWeight: FontWeight.w600, fontSize: 12)),
                const SizedBox(height: 6),
                if (rank.isNotEmpty)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                    decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.1), borderRadius: BorderRadius.circular(12)),
                    child: Text('🌟 $rank', style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w600)),
                  ),
                const Spacer(),

                // Bottom Meta
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.08), borderRadius: BorderRadius.circular(12)),
                  child: Column(
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(l10n.assocIdAssociateCodeLabel, style: const TextStyle(color: Colors.white70, fontSize: 11)),
                          Text(code.isNotEmpty ? code : l10n.assocIdNotIssuedYet, style: const TextStyle(color: Color(0xFFD4AF37), fontWeight: FontWeight.w800, fontSize: 12)),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(l10n.assocIdMobileLabel, style: const TextStyle(color: Colors.white70, fontSize: 11)),
                          Text(phone, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 11)),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(l10n.assocIdValidTillLabel, style: const TextStyle(color: Colors.white70, fontSize: 11)),
                          Text(validTill.isNotEmpty ? validTill : '—', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 11)),
                        ],
                      ),
                      if (sponsorName.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(l10n.assocIdSponsorLabel, style: const TextStyle(color: Colors.white70, fontSize: 11)),
                            Flexible(
                              child: Text(
                                sponsorCode.isNotEmpty ? '$sponsorName ($sponsorCode)' : sponsorName,
                                textAlign: TextAlign.end,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 11),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                )
              ],
            ),
          )
        ],
      ),
    );
  }

  Widget _buildCardBack(Map<String, dynamic> data, String qrUrl, String code) {
    final l10n = AppLocalizations.current;
    return Container(
      key: const ValueKey('back'),
      width: 340,
      height: 480,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFD4AF37), width: 2),
        boxShadow: [
          BoxShadow(color: Colors.black.withValues(alpha: 0.2), blurRadius: 15, offset: const Offset(0, 8)),
        ],
      ),
      padding: const EdgeInsets.all(20),
      child: Column(
        children: [
          Text(l10n.assocIdVerificationQr, style: const TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF0B194C), fontSize: 13, letterSpacing: 1.0)),
          const SizedBox(height: 4),
          Text(l10n.assocIdScanToVerify, style: const TextStyle(color: Colors.grey, fontSize: 11)),
          const SizedBox(height: 16),

          // QR Code
          if (qrUrl.isNotEmpty)
            Image.network(qrUrl, width: 140, height: 140, errorBuilder: (_, _, _) => const Icon(Icons.qr_code_2, size: 120, color: Color(0xFF0B194C)))
          else
            const Icon(Icons.qr_code_2, size: 120, color: Color(0xFF0B194C)),
          if (qrUrl.isEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(l10n.assocIdQrPending, textAlign: TextAlign.center, style: const TextStyle(color: Colors.grey, fontSize: 11)),
            ),
          const SizedBox(height: 8),
          Text(l10n.assocIdCodeLine(code.isNotEmpty ? code : l10n.assocIdNotIssuedYet), style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C), fontSize: 13)),
          const Divider(height: 24),

          // Office Address & Terms
          const Text('APS DREAM HOME DEVELOPERS PVT. LTD.', textAlign: TextAlign.center, style: TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C), fontSize: 11)),
          const SizedBox(height: 4),
          const Text('Medical College Road, Mohaddipur, Gorakhpur, UP - 273008', textAlign: TextAlign.center, style: TextStyle(color: Colors.grey, fontSize: 10)),
          const SizedBox(height: 4),
          const Text('Helpline: +91 92771 21112 | info@apsdreamhome.com', textAlign: TextAlign.center, style: TextStyle(color: Colors.grey, fontSize: 10)),
          const Spacer(),
          Text(l10n.assocIdNonTransferable, textAlign: TextAlign.center, style: const TextStyle(color: Colors.redAccent, fontSize: 9, fontStyle: FontStyle.italic)),
        ],
      ),
    );
  }
}
