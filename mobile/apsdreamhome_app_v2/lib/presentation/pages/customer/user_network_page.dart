import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/logger.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';
import '../../../core/utils/parse_helpers.dart';

class UserNetworkPage extends ConsumerStatefulWidget {
  const UserNetworkPage({super.key});

  @override
  ConsumerState<UserNetworkPage> createState() => _UserNetworkPageState();
}

class _UserNetworkPageState extends ConsumerState<UserNetworkPage> {
  Map<String, dynamic>? _networkData;
  List<Map<String, dynamic>> _directReferrals = [];
  bool _isLoading = true;
  bool _creatingCode = false;
  int _currentTab = 0;

  @override
  void initState() {
    super.initState();
    _fetchNetworkData();
  }

  Future<void> _fetchNetworkData() async {
    setState(() => _isLoading = true);
    try {
      final api = ApiService();
      final results = await Future.wait([
        api.get('/api/v2/mobile/user/network-summary'),
        api.get('/api/v2/mobile/user/direct-referrals'),
      ]);

      if (results[0]['success'] == true) {
        setState(() {
          _networkData = results[0]['data'] as Map<String, dynamic>?;
        });
      }

      if (results[1]['success'] == true) {
        final data = results[1]['data'] as List? ?? [];
        setState(() {
          _directReferrals = data.cast<Map<String, dynamic>>();
          _isLoading = false;
        });
      } else {
        setState(() {
          _networkData = null;
          _directReferrals = [];
          _isLoading = false;
        });
      }
    } catch (e) {
      AppLogger.error('Error fetching network data', e);
      setState(() {
        _networkData = null;
        _directReferrals = [];
        _isLoading = false;
      });
    }
  }
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: MeshGradientBackground(
        colors: const [Color(0xFF0B194C), Color(0xFF1B2A6B), Color(0xFF2A1A5E), Color(0xFF0B194C)],
        child: SafeArea(
          child: _isLoading
              ? const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor))
              : Column(
                  children: [
                    _buildHeader(),
                    _buildTabBar(),
                    Expanded(
                      child: _currentTab == 0 ? _buildOverviewTab() : _buildReferralsTab(),
                    ),
                  ],
                ),
        ),
      ),
    );
  }

  Widget _buildHeader() {
    final l10n = AppLocalizations.of(context);
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 10),
      child: Row(
        children: [
          GestureDetector(
            onTap: () => Navigator.pop(context),
            child: Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(Icons.arrow_back, color: Colors.white, size: 22),
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: ShaderMask(
              shaderCallback: (bounds) => const LinearGradient(
                colors: [Colors.white, Color(0xFFE1BEE7)],
              ).createShader(bounds),
              child: Text(
                l10n.netTitle,
                style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTabBar() {
    final l10n = AppLocalizations.of(context);
    return Container(
      height: 50,
      margin: const EdgeInsets.symmetric(horizontal: 20),
      child: Row(
        children: [
          Expanded(
            child: GestureDetector(
              onTap: () => setState(() => _currentTab = 0),
              child: Container(
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: _currentTab == 0 ? AppTheme.accentColor.withValues(alpha: 0.3) : Colors.black.withValues(alpha: 0.05),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: _currentTab == 0 ? AppTheme.accentColor : Colors.black.withValues(alpha: 0.12),
                  ),
                ),
                padding: const EdgeInsets.symmetric(vertical: 10),
                child: Text(
                  l10n.netOverview,
                  style: TextStyle(
                    color: _currentTab == 0 ? AppTheme.accentColor : AppTheme.textSecondaryLight,
                    fontWeight: _currentTab == 0 ? FontWeight.w600 : FontWeight.normal,
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: GestureDetector(
              onTap: () => setState(() => _currentTab = 1),
              child: Container(
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: _currentTab == 1 ? AppTheme.accentColor.withValues(alpha: 0.3) : Colors.black.withValues(alpha: 0.05),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: _currentTab == 1 ? AppTheme.accentColor : Colors.black.withValues(alpha: 0.12),
                  ),
                ),
                padding: const EdgeInsets.symmetric(vertical: 10),
                child: Text(
                  l10n.netDirectReferrals,
                  style: TextStyle(
                    color: _currentTab == 1 ? AppTheme.accentColor : AppTheme.textSecondaryLight,
                    fontWeight: _currentTab == 1 ? FontWeight.w600 : FontWeight.normal,
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildOverviewTab() {
    final isCustomer = (_networkData!['role']?.toString() ?? '') == 'customer';
    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 10, 20, 20),
      child: Column(
        children: [
          _buildReferralCodeCard(),
          const SizedBox(height: 20),
          // Rank/team progression is an associate program surface; pure
          // customers were shown a default "Associate" rank, which read
          // as broken. Team stats below still apply to everyone.
          if (!isCustomer) ...[
            _buildRankCard(),
            const SizedBox(height: 20),
          ],
          _buildStatsGrid(),
          const SizedBox(height: 20),
          _buildTeamVolumeCard(),
        ],
      ),
    );
  }

  Widget _buildReferralCodeCard() {
    final l10n = AppLocalizations.of(context);
    final code = (_networkData!['referral_code'] ?? '').toString().trim();
    final hasCode = code.isNotEmpty;
    return GlassCard(
      padding: const EdgeInsets.all(20),
      opacity: 0.15,
      blur: 12,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: AppTheme.successColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.card_giftcard_rounded,
                    color: AppTheme.successColor, size: 24),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.netYourReferralCode,
                        style: const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w700,
                            fontSize: 15)),
                    Text(l10n.netReferralCodeHint,
                        style: const TextStyle(
                            color: Colors.white54, fontSize: 12)),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          if (hasCode) ...[
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
              decoration: BoxDecoration(
                color: Colors.black.withValues(alpha: 0.25),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.white.withValues(alpha: 0.15)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Text(code,
                        style: const TextStyle(
                            color: Colors.white,
                            fontSize: 18,
                            fontWeight: FontWeight.w800,
                            letterSpacing: 2)),
                  ),
                  IconButton(
                    tooltip: l10n.netCopyCode,
                    onPressed: () async {
                      await Clipboard.setData(ClipboardData(text: code));
                      if (mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(l10n.netReferralCodeCopied)),
                        );
                      }
                    },
                    icon: const Icon(Icons.copy_rounded, color: Colors.white70),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed: () async {
                  final text =
                      Uri.encodeComponent(l10n.netShareMessage(code));
                  final uri = Uri.parse('https://wa.me/?text=$text');
                  if (await canLaunchUrl(uri)) {
                    await launchUrl(uri, mode: LaunchMode.externalApplication);
                  }
                },
                icon: const Icon(Icons.share_rounded),
                label: Text(l10n.netShareOnWhatsapp),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF25D366),
                  foregroundColor: Colors.white,
                ),
              ),
            ),
          ] else ...[
            Text(
              l10n.netNoCodeYet,
              style: const TextStyle(
                  color: Colors.white70, fontSize: 13, height: 1.4),
            ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed: _creatingCode
                    ? null
                    : () async {
                        setState(() => _creatingCode = true);
                        try {
                          final api = ApiService();
                          final res = await api.post(
                              '/api/v2/mobile/user/referral/activate-code');
                          if (!mounted) return;
                          if (res['success'] == true) {
                            final code =
                                ((res['data'] as Map?)?['referral_code'] ?? '')
                                    .toString();
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(l10n.netCodeReady(code)),
                                backgroundColor: Colors.green,
                              ),
                            );
                            _fetchNetworkData();
                          } else {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(res['error']?.toString() ??
                                    l10n.netCreateCodeFailed),
                                backgroundColor: Colors.red,
                              ),
                            );
                          }
                        } catch (e) {
                          if (mounted) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                  content:
                                      Text(l10n.netCreateCodeError(e.toString())),
                                  backgroundColor: Colors.red),
                            );
                          }
                        } finally {
                          if (mounted) {
                            setState(() => _creatingCode = false);
                          }
                        }
                      },
                icon: _creatingCode
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                            color: Colors.white, strokeWidth: 2))
                    : const Icon(Icons.card_giftcard_rounded),
                label: Text(_creatingCode ? l10n.netCreating : l10n.netCreateMyCode),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF25D366),
                  foregroundColor: Colors.white,
                ),
              ),
            ),
            const SizedBox(height: 6),
            Center(
              child: TextButton(
                onPressed: () async {
                  final uri = Uri.parse(
                      'https://wa.me/91${AppConstants.supportPhone}?text=${Uri.encodeComponent(l10n.netWhatsappQuestion)}');
                  if (await canLaunchUrl(uri)) {
                    await launchUrl(uri, mode: LaunchMode.externalApplication);
                  }
                },
                child: Text(l10n.netAskOnWhatsapp,
                    style: const TextStyle(color: Colors.white54)),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildRankCard() {
    final l10n = AppLocalizations.of(context);
    final rank = _networkData!['my_rank']?.toString() ?? 'Associate';
    final nextRank = _networkData!['next_rank']?.toString() ?? 'Sr. Associate';
    final progress = parseDouble(_networkData!['rank_progress']);

    return GlassCard(
      padding: const EdgeInsets.all(20),
      opacity: 0.15,
      blur: 12,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: BoxDecoration(
                  gradient: const LinearGradient(colors: [AppTheme.accentColor, Color(0xFFFFD700)]),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: const Icon(Icons.emoji_events_rounded, color: Colors.white, size: 28),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      l10n.netCurrentRank,
                      style: TextStyle(color: Colors.white.withValues(alpha: 0.6), fontSize: 12),
                    ),
                    Text(
                      rank,
                      style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 24),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                decoration: BoxDecoration(
                  color: AppTheme.accentColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  l10n.netNextRank(nextRank),
                  style: const TextStyle(color: AppTheme.accentColor, fontWeight: FontWeight.w600, fontSize: 12),
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          Text(
            l10n.netProgressToRank(nextRank),
            style: TextStyle(color: Colors.white.withValues(alpha: 0.7), fontSize: 13),
          ),
          const SizedBox(height: 8),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 8,
              backgroundColor: Colors.white.withValues(alpha: 0.1),
              valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.accentColor),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            l10n.netPercentComplete('${(progress * 100).toInt()}'),
            style: const TextStyle(color: AppTheme.accentColor, fontWeight: FontWeight.w600, fontSize: 12),
          ),
        ],
      ),
    );
  }

  Widget _buildStatsGrid() {
    final l10n = AppLocalizations.of(context);
    final stats = [
      {'label': l10n.netTotalTeam, 'value': _networkData!['total_team']?.toString() ?? '0', 'icon': Icons.people_rounded, 'color': const Color(0xFF2196F3)},
      {'label': l10n.netDirectReferrals, 'value': _networkData!['direct_referrals']?.toString() ?? '0', 'icon': Icons.person_add_rounded, 'color': const Color(0xFF4CAF50)},
      {'label': l10n.netActiveMembers, 'value': _networkData!['active_members']?.toString() ?? '0', 'icon': Icons.check_circle_rounded, 'color': const Color(0xFF66BB6A)},
      {'label': l10n.netTeamBusiness, 'value': _formatCurrency(parseNum(_networkData!['team_business_volume'])), 'icon': Icons.trending_up_rounded, 'color': const Color(0xFFFF9800)},
    ];

    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        childAspectRatio: 1.2,
        crossAxisSpacing: 14,
        mainAxisSpacing: 14,
      ),
      itemCount: stats.length,
      itemBuilder: (context, index) {
        final stat = stats[index];
        final color = stat['color'] as Color;
        return GlassCard(
          padding: const EdgeInsets.all(16),
          opacity: 0.1,
          blur: 8,
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Icon(stat['icon'] as IconData, color: color, size: 24),
              ),
              const SizedBox(height: 12),
              Text(
                stat['value'] as String,
                style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w700, fontSize: 18),
              ),
              const SizedBox(height: 4),
              Text(
                stat['label'] as String,
                style: TextStyle(color: Colors.black.withValues(alpha: 0.6), fontSize: 11),
                textAlign: TextAlign.center,
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildTeamVolumeCard() {
    final l10n = AppLocalizations.of(context);
    final volume = parseNum(_networkData!['team_business_volume']);
    return GlassCard(
      padding: const EdgeInsets.all(20),
      opacity: 0.1,
      blur: 8,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: const Color(0xFFFF9800).withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.attach_money_rounded, color: Color(0xFFFF9800), size: 22),
              ),
              const SizedBox(width: 12),
              Text(
                l10n.netTeamBusinessVolume,
                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 15),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Text(
            _formatCurrency(volume),
            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 28),
          ),
          const SizedBox(height: 4),
          Text(
            l10n.netDownlineHint,
            style: TextStyle(color: Colors.white.withValues(alpha: 0.6), fontSize: 12),
          ),
        ],
      ),
    );
  }

  Widget _buildReferralsTab() {
    final l10n = AppLocalizations.of(context);
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 10, 20, 0),
          child: Row(
            children: [
              Text(
                l10n.netDirectReferralsCount(_directReferrals.length),
                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 16),
              ),
              const Spacer(),
              Text(
                l10n.netActiveCount(_directReferrals.where((r) => r['status'] == 'active').length),
                style: const TextStyle(color: AppTheme.successColor, fontWeight: FontWeight.w500, fontSize: 13),
              ),
            ],
          ),
        ),
        Expanded(
          child: _directReferrals.isEmpty
              ? Center(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(Icons.people_outline_rounded, size: 64, color: Colors.grey.shade400),
                      const SizedBox(height: 16),
                      Text(
                        l10n.netNoReferralsYet,
                        style: TextStyle(color: Colors.grey.shade400, fontSize: 18, fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        l10n.netShareCodeToBuild,
                        style: TextStyle(color: Colors.grey.shade600, fontSize: 14),
                      ),
                    ],
                  ),
                )
              : ListView.builder(
                  padding: const EdgeInsets.fromLTRB(20, 10, 20, 20),
                  itemCount: _directReferrals.length,
                  itemBuilder: (context, index) {
                    final ref = _directReferrals[index];
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: _buildReferralCard(ref),
                    );
                  },
                ),
        ),
      ],
    );
  }

  Widget _buildReferralCard(Map<String, dynamic> ref) {
    final l10n = AppLocalizations.of(context);
    final name = ref['name']?.toString() ?? '';
    final rank = ref['rank']?.toString() ?? 'Associate';
    final joinDate = ref['join_date']?.toString() ?? '';
    final business = parseNum(ref['business']);
    final status = ref['status']?.toString() ?? 'inactive';

    final statusColor = status == 'active' ? AppTheme.successColor : Colors.grey;
    final statusIcon = status == 'active' ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded;

    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.1,
      blur: 8,
      child: Row(
        children: [
          CircleAvatar(
            radius: 24,
            backgroundColor: AppTheme.accentColor.withValues(alpha: 0.2),
            child: Text(
              name.isNotEmpty ? name[0].toUpperCase() : '?',
              style: const TextStyle(color: AppTheme.accentColor, fontWeight: FontWeight.w600, fontSize: 18),
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 14),
                ),
                const SizedBox(height: 4),
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        rank,
                        style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w500),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Text(
                      l10n.netJoined(_formatDate(joinDate)),
                      style: TextStyle(color: Colors.white.withValues(alpha: 0.5), fontSize: 10),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                _formatCurrency(business),
                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 13),
              ),
              const SizedBox(height: 4),
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(statusIcon, size: 12, color: statusColor),
                  const SizedBox(width: 4),
                  Text(
                    statusLabel(AppLocalizations.of(context), status),
                    style: TextStyle(color: statusColor, fontSize: 10, fontWeight: FontWeight.w600),
                  ),
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }

  String _formatCurrency(num value) {
    if (value >= 10000000) {
      return '₹${(value / 10000000).toStringAsFixed(1)} Cr';
    } else if (value >= 100000) {
      return '₹${(value / 100000).toStringAsFixed(1)} L';
    }
    return '₹${value.toString()}';
  }

  String _formatDate(String dateStr) {
    try {
      final dt = DateTime.parse(dateStr);
      const months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
      return '${dt.day} ${months[dt.month]} ${dt.year}';
    } catch (_) {
      return dateStr;
    }
  }
}

