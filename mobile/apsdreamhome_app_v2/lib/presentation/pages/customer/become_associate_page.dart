import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/router/app_router.dart';
import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/auth_repository.dart';

/// Thin API wrapper so widget tests can fake it.
class BecomeAssociateApi {
  Future<Map<String, dynamic>> upgrade() => ApiService().post(
        '/user/upgrade-to-associate',
        data: {'accept_terms': true},
      );
}

/// Customer -> Associate Partner. The mutation (role, profile, Rs.500 bonus)
/// is the same AssociateUpgradeService the web referral page uses.
class BecomeAssociatePage extends ConsumerStatefulWidget {
  final BecomeAssociateApi? api;
  const BecomeAssociatePage({super.key, this.api});

  @override
  ConsumerState<BecomeAssociatePage> createState() =>
      _BecomeAssociatePageState();
}

class _BecomeAssociatePageState extends ConsumerState<BecomeAssociatePage> {
  BecomeAssociateApi get _api => widget.api ?? BecomeAssociateApi();

  bool _accepted = false;
  bool _busy = false;
  String? _error;

  static const _benefits = <(IconData, String, String)>[
    (Icons.card_giftcard, '₹500 welcome bonus', 'Upgrade hote hi wallet me credit'),
    (Icons.percent, 'Commission on every sale', 'Plot bookings par commission'),
    (Icons.groups_outlined, 'Team & network', 'Downline aur MLM rank system'),
    (Icons.emoji_events_outlined, 'Rewards & ranks', 'Mobile se luxury car tak milestones'),
    (Icons.campaign_outlined, 'Marketing support', 'Posters, flyers aur sharing tools'),
  ];

  Future<void> _submit() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final res = await _api.upgrade();
      if (!mounted) return;
      // Stop the button spinner before the dialog (an animating indicator
      // would block pumping and the next tap).
      setState(() => _busy = false);
      // Refresh the signed-in user in the background so the router guard
      // allows the associate shell; never block the success dialog on it.
      _refreshUser();
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: Text(AppLocalizations.of(context).congratulationsTitle),
          content: Text(
              res['message']?.toString() ??
                  AppLocalizations.of(context).youAreNowAssociatePartner,
              style: const TextStyle(fontSize: 13)),
          actions: [
            ElevatedButton(
              onPressed: () => Navigator.of(dialogContext).pop(),
              child: Text(AppLocalizations.of(context).openAssociateDashboard),
            ),
          ],
        ),
      );
      if (mounted) context.go('/associate/dashboard');
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = '$e';
          _busy = false;
        });
      }
    }
  }

  Future<void> _refreshUser() async {
    try {
      final user = await ref.read(authRepositoryProvider).getCurrentUser();
      AuthBridge.instance.currentUser.value = user;
    } catch (_) {
      // Best effort - the router guard falls back to the login redirect.
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).becomeAssociatePartnerTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
              ),
              borderRadius: BorderRadius.circular(16),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(AppLocalizations.of(context).apsDreamHomeAssociatePartner,
                    style: const TextStyle(
                        color: Colors.white,
                        fontSize: 16,
                        fontWeight: FontWeight.bold)),
                const SizedBox(height: 6),
                Text(
                  AppLocalizations.of(context).upgradeCustomerToAssociateBody,
                  style: const TextStyle(color: Colors.white70, fontSize: 12),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          for (final benefit in _benefits)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 18,
                    backgroundColor: AppTheme.primaryColor.withValues(alpha: 0.1),
                    child: Icon(benefit.$1,
                        size: 18, color: AppTheme.primaryColor),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(benefit.$2,
                            style: const TextStyle(
                                fontSize: 13, fontWeight: FontWeight.w600)),
                        Text(benefit.$3,
                            style: const TextStyle(
                                fontSize: 11, color: Colors.black54)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          CheckboxListTile(
            value: _accepted,
            onChanged: (v) => setState(() => _accepted = v ?? false),
            contentPadding: EdgeInsets.zero,
            controlAffinity: ListTileControlAffinity.leading,
            title: const Text(
              'Main Associate Partner terms aur commission policy accept karta hoon.',
              style: TextStyle(fontSize: 12.5),
            ),
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Text(_error!,
                  style: const TextStyle(fontSize: 12, color: Colors.red)),
            ),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _accepted && !_busy ? _submit : null,
              icon: _busy
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(
                          strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.rocket_launch_outlined, size: 18),
              label: Text(AppLocalizations.of(context).becomeAssociatePartnerTitle),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
