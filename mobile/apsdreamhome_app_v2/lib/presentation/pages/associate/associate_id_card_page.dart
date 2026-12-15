import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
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
  throw Exception(
      res['error']?.toString() ?? 'Could not load ID card. Please retry.');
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
      if (res['success'] == true) {
        final code = ((res['data'] as Map?)?['referral_code'] ?? '').toString();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Your referral code is ready: $code'), backgroundColor: Colors.green),
        );
        ref.invalidate(associateIdCardProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res['error']?.toString() ?? 'Could not create code. Try again.'), backgroundColor: Colors.red),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Could not create code: $e'), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _activatingCode = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final cardAsync = ref.watch(associateIdCardProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: const Text('Official Associate ID Card', style: TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            icon: const Icon(Icons.flip),
            tooltip: 'Flip Card',
            onPressed: () => setState(() => _showBack = !_showBack),
          ),
        ],
      ),
      body: cardAsync.when(
        data: (data) => _buildBody(context, data),
        loading: () => const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => Center(child: Text('Error: $e')),
      ),
    );
  }

  Widget _buildBody(BuildContext context, Map<String, dynamic> data) {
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
            label: Text(_showBack ? 'Tap to view Front side' : 'Tap card to flip to QR / Back side', style: const TextStyle(color: Color(0xFF0B194C), fontSize: 13, fontWeight: FontWeight.w600)),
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
                label: const Text('Share on WhatsApp', style: TextStyle(fontWeight: FontWeight.w700)),
                onPressed: codeIssued ? () async {
                  final text = '👋 Hello! I am *$name*, authorized real estate channel partner at *APS Dream Home Developers Gorakhpur*.\n\n🆔 Associate Code: *$code*\n🌟 Rank: *$rank*\n📞 Call/WhatsApp: $phone\n\nExplore APS Dream Home townships: https://apsdreamhome.com/ref/$code';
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
              label: Text(_activatingCode ? 'Code activate ho raha hai…' : 'Activate My Referral Code', style: const TextStyle(fontWeight: FontWeight.w700)),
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
              const Row(
                children: [
                  Icon(Icons.verified, color: Colors.green, size: 20),
                  SizedBox(width: 8),
                  Text('Authorized Representation Certificate', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Color(0xFF0B194C))),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                codeIssued
                    ? 'This digital identity card confirms that $name ($code) is an authorized representative of APS Dream Home Developers Pvt. Ltd. Clients can verify authenticity by scanning the QR code on the reverse.'
                    : 'Ye card referral code activate hone ke baad official verification ke liye valid hoga. Upar "Activate My Referral Code" dabayein.',
                style: TextStyle(color: Colors.grey.shade600, fontSize: 12),
              ),
            ],
          ),
        )
      ],
    );
  }

  Widget _buildCardFront(String name, String code, String rank, String designation, String phone, String validTill, String joined, String sponsorName, String sponsorCode) {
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
                      child: const Text('OFFICIAL ID', style: TextStyle(color: Color(0xFF0B194C), fontWeight: FontWeight.w900, fontSize: 9)),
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
                          const Text('Associate Code:', style: TextStyle(color: Colors.white70, fontSize: 11)),
                          Text(code.isNotEmpty ? code : 'Not issued yet', style: const TextStyle(color: Color(0xFFD4AF37), fontWeight: FontWeight.w800, fontSize: 12)),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Mobile:', style: TextStyle(color: Colors.white70, fontSize: 11)),
                          Text(phone, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 11)),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Valid Till:', style: TextStyle(color: Colors.white70, fontSize: 11)),
                          Text(validTill.isNotEmpty ? validTill : '—', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 11)),
                        ],
                      ),
                      if (sponsorName.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('Sponsor:', style: TextStyle(color: Colors.white70, fontSize: 11)),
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
          const Text('OFFICIAL VERIFICATION QR', style: TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF0B194C), fontSize: 13, letterSpacing: 1.0)),
          const SizedBox(height: 4),
          const Text('Scan to verify authorization & view inventory', style: TextStyle(color: Colors.grey, fontSize: 11)),
          const SizedBox(height: 16),

          // QR Code
          if (qrUrl.isNotEmpty)
            Image.network(qrUrl, width: 140, height: 140, errorBuilder: (_, _, _) => const Icon(Icons.qr_code_2, size: 120, color: Color(0xFF0B194C)))
          else
            const Icon(Icons.qr_code_2, size: 120, color: Color(0xFF0B194C)),
          if (qrUrl.isEmpty)
            const Padding(
              padding: EdgeInsets.only(top: 8),
              child: Text('Referral code activate hone par QR milega', textAlign: TextAlign.center, style: TextStyle(color: Colors.grey, fontSize: 11)),
            ),
          const SizedBox(height: 8),
          Text(code.isNotEmpty ? 'Code: $code' : 'Code: Not issued yet', style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C), fontSize: 13)),
          const Divider(height: 24),

          // Office Address & Terms
          const Text('APS DREAM HOME DEVELOPERS PVT. LTD.', textAlign: TextAlign.center, style: TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C), fontSize: 11)),
          const SizedBox(height: 4),
          const Text('Medical College Road, Mohaddipur, Gorakhpur, UP - 273008', textAlign: TextAlign.center, style: TextStyle(color: Colors.grey, fontSize: 10)),
          const SizedBox(height: 4),
          const Text('Helpline: +91 92771 21112 | info@apsdreamhome.com', textAlign: TextAlign.center, style: TextStyle(color: Colors.grey, fontSize: 10)),
          const Spacer(),
          const Text('Strictly non-transferable. Misuse is a punishable legal offense.', textAlign: TextAlign.center, style: TextStyle(color: Colors.redAccent, fontSize: 9, fontStyle: FontStyle.italic)),
        ],
      ),
    );
  }
}
