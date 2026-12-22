import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../../data/repositories/mlm_repository.dart';
import '../../widgets/app_widgets.dart';

/// Genealogy Page - Connected to MlmRepository
class GenealogyPage extends ConsumerStatefulWidget {
  const GenealogyPage({super.key});

  @override
  ConsumerState<GenealogyPage> createState() => _GenealogyPageState();
}

class _GenealogyPageState extends ConsumerState<GenealogyPage> {
  int? _selectedDepth;
  bool _inviting = false;

  /// Invite = share the member's real referral link. The code comes from
  /// the same endpoints the Referral page uses (`/user/referral/dashboard`,
  /// falling back to `/user/profile`) — never an invented placeholder.
  /// If no code is issued yet we say so honestly instead of sharing junk.
  Future<void> _inviteMembers() async {
    if (_inviting) return;
    setState(() => _inviting = true);
    String code = '';
    try {
      final api = ref.read(apiServiceProvider);
      try {
        final dash = await api.get('/user/referral/dashboard');
        final data = dash['data'];
        if (data is Map<String, dynamic>) {
          code = data['referral_code']?.toString() ?? '';
        }
      } catch (_) {
        // Dashboard unavailable — profile endpoint is the fallback below.
      }
      if (code.isEmpty) {
        final profile = await api.get('/user/profile');
        final data = profile['data'];
        if (data is Map<String, dynamic>) {
          code = data['referral_code']?.toString() ?? '';
        }
      }
      if (code.isEmpty) {
        // Last resort: code already carried on the signed-in user.
        code = ref.read(authProvider)?.referralCode ?? '';
      }
    } catch (_) {
      code = '';
    }
    if (!mounted) return;
    setState(() => _inviting = false);
    final l10n = AppLocalizations.of(context);
    if (code.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.assocDashReferralNotIssuedMsg),
        ),
      );
      return;
    }
    final message = l10n.assocGenInviteMessage(code);
    try {
      await SharePlus.instance.share(ShareParams(text: message));
      final api = ref.read(apiServiceProvider);
      await api.post('/user/referral/share', data: {'channel': 'share'});
    } catch (_) {
      // Share sheet dismissed/failed — tracking is best-effort only.
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final genealogyAsync = ref.watch(genealogyTreeProvider(_selectedDepth));

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.assocTeamTitle),
        actions: [
          IconButton(
            onPressed: _inviting ? null : _inviteMembers,
            icon: const Icon(Icons.person_add_alt_1),
            tooltip: l10n.assocGenInviteTooltip,
          ),
          IconButton(
            onPressed: () => ref.refresh(genealogyTreeProvider(_selectedDepth)),
            icon: const Icon(Icons.refresh),
          ),
          PopupMenuButton<int?>(
            onSelected: (value) {
              setState(() => _selectedDepth = value);
              ref.invalidate(genealogyTreeProvider);
            },
            itemBuilder: (context) => [
              PopupMenuItem(
                value: null,
                child: Text(l10n.assocGenShowAllLevels),
              ),
              PopupMenuItem(
                value: 3,
                child: Text(l10n.assocGenShowLevels(3)),
              ),
              PopupMenuItem(
                value: 5,
                child: Text(l10n.assocGenShowLevels(5)),
              ),
              PopupMenuItem(
                value: 7,
                child: Text(l10n.assocGenShowLevels(7)),
              ),
            ],
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    _selectedDepth == null ? l10n.filterAll : '$_selectedDepth',
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w500),
                  ),
                  const Icon(Icons.arrow_drop_down),
                ],
              ),
            ),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(genealogyTreeProvider(_selectedDepth));
        },
        child: genealogyAsync.when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (error, stack) => AppWidgets.errorWidget(
            message: error.toString(),
            onRetry: () async {
            ref.invalidate(genealogyTreeProvider(_selectedDepth));
          },
          ),
          data: (genealogy) {
            final nodes = genealogy.nodes;
            if (nodes.isEmpty) {
              return Center(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.people_outline, size: 80, color: Colors.grey.shade300),
                    const SizedBox(height: 16),
                    Text(
                      l10n.assocTeamNoMembersYet,
                      style: TextStyle(
                        fontSize: 18,
                        color: Colors.grey.shade600,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      l10n.assocGenStartNetwork,
                      style: TextStyle(
                        fontSize: 14,
                        color: Colors.grey.shade500,
                      ),
                    ),
                    const SizedBox(height: 24),
                    ElevatedButton(
                      onPressed: _inviting ? null : _inviteMembers,
                      child: Text(_inviting
                          ? l10n.assocGenPreparingInvite
                          : l10n.assocGenInviteMembers),
                    ),
                  ],
                ),
              );
            }

            return ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: nodes.length,
              itemBuilder: (context, index) {
                final member = nodes[index];
                return _buildMemberCard(member);
              },
            );
          },
        ),
      ),
    );
  }

  Widget _buildMemberCard(GenealogyNode member) {
    final l10n = AppLocalizations.of(context);
    return Card(
      margin: const EdgeInsets.only(bottom: 16),
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Member Info
            Row(
              children: [
                // Avatar
                CircleAvatar(
                  radius: 30,
                  backgroundColor: Colors.blue.shade100,
                  child: Text(
                    member.name.isNotEmpty
                        ? member.name[0].toUpperCase()
                        : '?',
                    style: const TextStyle(
                      color: Colors.blue,
                      fontWeight: FontWeight.bold,
                      fontSize: 20,
                    ),
                  ),
                ),
                
                const SizedBox(width: 16),
                
                // Name and Rank
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        member.name,
                        style: const TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        member.rank,
                        style: TextStyle(
                          fontSize: 14,
                          color: Colors.grey.shade600,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            
            const SizedBox(height: 12),
            
            // Stats
            Row(
              children: [
                Expanded(
                  child: _buildStatCard(
                    l10n.assocGenDirectMembers,
                    member.directCount.toString(),
                    Icons.people,
                    Colors.blue,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildStatCard(
                    l10n.assocTeamTotalTeam,
                    member.totalCount.toString(),
                    Icons.groups,
                    Colors.green,
                  ),
                ),
              ],
            ),
            
            const SizedBox(height: 12),
            
            // Commission Info
            Row(
              children: [
                Expanded(
                  child: _buildStatCard(
                    l10n.assocGenTotalCommission,
                    '₹${member.totalCommission.toStringAsFixed(2)}',
                    Icons.trending_up,
                    Colors.purple,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildStatCard(
                    l10n.thisMonth,
                    '₹${member.monthlyCommission.toStringAsFixed(2)}',
                    Icons.show_chart,
                    Colors.orange,
                  ),
                ),
              ],
            ),
            
            if (member.joinedAt != null) ...[
              const SizedBox(height: 12),
              Text(
                l10n.assocGenJoinedOn(_getFormattedDate(member.joinedAt)),
                style: TextStyle(
                  fontSize: 12,
                  color: Colors.grey.shade500,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildStatCard(String title, String value, IconData icon, Color color) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 16, color: color),
              const SizedBox(width: 8),
              Text(
                title,
                style: TextStyle(
                  fontSize: 12,
                  color: Colors.grey.shade700,
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: color,
            ),
          ),
        ],
      ),
    );
  }

  String _getFormattedDate(DateTime? date) {
    final l10n = AppLocalizations.of(context);
    if (date == null) return l10n.timeRecently;
    
    final now = DateTime.now();
    final difference = now.difference(date);
    
    if (difference.inDays == 0) {
      return l10n.timeTodayLower;
    } else if (difference.inDays == 1) {
      return l10n.timeYesterdayLower;
    } else if (difference.inDays < 7) {
      return l10n.timeDaysAgo(difference.inDays);
    } else if (difference.inDays < 30) {
      return l10n.timeWeeksAgo((difference.inDays / 7).floor());
    } else {
      return l10n.timeMonthsAgo((difference.inDays / 30).floor());
    }
  }
}