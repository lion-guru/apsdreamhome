import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/services/api_service.dart';
import '../../../core/utils/logger.dart';
import '../../../core/localization/app_localizations.dart';

final _usersProvider = FutureProvider.autoDispose<Map<String, dynamic>>((
  ref,
) async {
  try {
    final api = ApiService();
    final response = await api.get('/admin/users?all=1');
    if (response['success'] == true && response['data'] is List) {
      final users = (response['data'] as List)
          .where((e) => e is Map)
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
      final totalRaw = response['pagination'] is Map
          ? (response['pagination']['total'] ?? response['pagination']['total_records'])
          : null;
      final total = int.tryParse('${totalRaw ?? users.length}') ?? users.length;
      return {'users': users, 'total': total};
    }
    if (response['data'] is List) {
      final users = (response['data'] as List)
          .where((e) => e is Map)
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
      return {'users': users, 'total': users.length};
    }
    return {'users': <Map<String, dynamic>>[], 'total': 0};
  } catch (e) {
    AppLogger.error('Error fetching users', e);
    return {'users': <Map<String, dynamic>>[], 'total': 0};
  }
});

class UserManagementPage extends ConsumerStatefulWidget {
  final String? initialRole;
  const UserManagementPage({super.key, this.initialRole});

  @override
  ConsumerState<UserManagementPage> createState() => _UserManagementPageState();
}

class _UserManagementPageState extends ConsumerState<UserManagementPage> {
  late String _filterRole;
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _filterRole = widget.initialRole ?? 'all';
  }

  @override
  Widget build(BuildContext context) {
    final usersAsync = ref.watch(_usersProvider);

    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(_usersProvider),
      child: Column(
        children: [
          _buildHeader(),
          _buildStatsRow(usersAsync),
          _buildSearchAndFilters(),
          Expanded(
            child: usersAsync.when(
              data: (result) {
                final users = result['users'] as List<Map<String, dynamic>>;
                var filtered = users;
                if (_filterRole != 'all') {
                  filtered = filtered
                      .where(
                        (u) =>
                            (u['role']?.toString() ??
                                u['user_type']?.toString()) ==
                            _filterRole,
                      )
                      .toList();
                }
                if (_searchQuery.isNotEmpty) {
                  final q = _searchQuery.toLowerCase();
                  filtered = filtered
                      .where(
                        (u) =>
                            (u['name']?.toString().toLowerCase().contains(q) ??
                                false) ||
                            (u['email']?.toString().toLowerCase().contains(q) ??
                                false) ||
                            (u['phone']?.toString().contains(q) ?? false),
                      )
                      .toList();
                }
                if (filtered.isEmpty) return _buildEmptyState();
                return _buildUsersList(filtered);
              },
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (e, _) => Center(child: Text('${AppLocalizations.of(context).errorLabel}: $e')),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHeader() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 16, 20, 8),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  AppLocalizations.of(context).userManagementTitle,
                  style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  AppLocalizations.of(context).userManagementSubtitle,
                  style: Theme.of(
                    context,
                  ).textTheme.bodyMedium?.copyWith(color: Colors.grey[600]),
                ),
              ],
            ),
          ),
          IconButton(
            tooltip: (AppLocalizations.of(context).languageCode == 'hi') ? 'नया यूज़र' : 'Add user',
            icon: const Icon(Icons.person_add_alt_1_rounded),
            onPressed: _showCreateUserSheet,
          ),
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(_usersProvider),
            tooltip: AppLocalizations.of(context).refreshLabel,
          ),
        ],
      ),
    );
  }

  Widget _buildStatsRow(AsyncValue<Map<String, dynamic>> usersAsync) {
    return usersAsync.when(
      data: (result) {
        final users = result['users'] as List<Map<String, dynamic>>;
        final total = result['total'] as int? ?? users.length;
        final customers = users
            .where(
              (u) =>
                  (u['role']?.toString() ?? u['user_type']?.toString()) ==
                  'customer',
            )
            .length;
        final associates = users
            .where(
              (u) =>
                  (u['role']?.toString() ?? u['user_type']?.toString()) ==
                  'associate',
            )
            .length;
        final agents = users
            .where(
              (u) =>
                  (u['role']?.toString() ?? u['user_type']?.toString()) ==
                  'agent',
            )
            .length;
        final employees = users
            .where(
              (u) =>
                  (u['role']?.toString() ?? u['user_type']?.toString()) ==
                  'employee',
            )
            .length;
        return Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          child: Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              _buildStatCard(AppLocalizations.of(context).totalLabel, '$total', Colors.blue),
              _buildStatCard(AppLocalizations.of(context).customersLabel, '$customers', Colors.green),
              _buildStatCard(AppLocalizations.of(context).agentsLabel, '$agents', Colors.orange),
              _buildStatCard(
                AppLocalizations.of(context).staffLabel,
                '${associates + employees}',
                Colors.purple,
              ),
            ],
          ),
        );
      },
      loading: () => const SizedBox.shrink(),
      error: (_, _) => const SizedBox.shrink(),
    );
  }

  Widget _buildStatCard(String label, String value, Color color) {
    return Container(
      width: 100,
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: color.withValues(alpha: 0.2)),
      ),
      child: Column(
        children: [
          FittedBox(
            child: Text(
              value,
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
                color: color,
              ),
            ),
          ),
          const SizedBox(height: 2),
          Text(
            label,
            style: TextStyle(fontSize: 10, color: color.withValues(alpha: 0.7)),
          ),
        ],
      ),
    );
  }

  Widget _buildSearchAndFilters() {
    final roles = [
      'all',
      'customer',
      'associate',
      'agent',
      'employee',
      'admin',
    ];
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 4),
          child: TextField(
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context).searchUsersHint,
              prefixIcon: const Icon(Icons.search, size: 20),
              suffixIcon: _searchQuery.isNotEmpty
                  ? IconButton(
                      icon: const Icon(Icons.clear, size: 18),
                      onPressed: () => setState(() => _searchQuery = ''),
                    )
                  : null,
              contentPadding: const EdgeInsets.symmetric(
                horizontal: 16,
                vertical: 10,
              ),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(10),
              ),
              filled: true,
              fillColor: Colors.grey[50],
            ),
            onChanged: (v) => setState(() => _searchQuery = v),
          ),
        ),
        SizedBox(
          height: 44,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 6),
            itemCount: roles.length,
            separatorBuilder: (_, _) => const SizedBox(width: 8),
            itemBuilder: (ctx, i) {
              final r = roles[i];
              final selected = _filterRole == r;
              final label = AppLocalizations.of(context).roleLabel(r);
              return FilterChip(
                label: Text(
                  label,
                  style: TextStyle(
                    fontSize: 12,
                    color: selected ? Colors.white : Colors.grey[700],
                  ),
                ),
                selected: selected,
                onSelected: (_) => setState(() => _filterRole = r),
                selectedColor: Colors.blue,
                backgroundColor: Colors.grey[100],
                materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                visualDensity: VisualDensity.compact,
              );
            },
          ),
        ),
      ],
    );
  }

  Widget _buildEmptyState() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.people_outline, size: 64, color: Colors.grey[400]),
          const SizedBox(height: 16),
          Text(
            AppLocalizations.of(context).noUsersFound,
            style: TextStyle(fontSize: 16, color: Colors.grey[600]),
          ),
          const SizedBox(height: 8),
          Text(
            AppLocalizations.of(context).tryAdjustingFilters,
            style: TextStyle(fontSize: 13, color: Colors.grey[500]),
          ),
        ],
      ),
    );
  }

  Widget _buildUsersList(List<Map<String, dynamic>> users) {
    return ListView.builder(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      itemCount: users.length,
      itemBuilder: (ctx, i) => _buildUserCard(users[i]),
    );
  }

  Widget _buildUserCard(Map<String, dynamic> user) {
    final role =
        user['role']?.toString() ?? user['user_type']?.toString() ?? 'customer';
    final roleColor = _roleColor(role);
    final name = user['name']?.toString() ?? 'N/A';
    final email = user['email']?.toString() ?? '';
    final phone = user['phone']?.toString() ?? '';
    final joined = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((w) => w.isNotEmpty)
        .map((w) => w[0].toUpperCase())
        .join();
    final initials = joined.isEmpty
        ? '?'
        : joined.substring(0, joined.length < 2 ? joined.length : 2);

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      elevation: 1,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () => _showUserDetail(user),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
          children: [
            CircleAvatar(
              radius: 22,
              backgroundColor: roleColor.withValues(alpha: 0.15),
              child: Text(
                initials,
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  color: roleColor,
                  fontSize: 14,
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          name,
                          style: const TextStyle(
                            fontWeight: FontWeight.w600,
                            fontSize: 15,
                          ),
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: roleColor.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(15),
                          border: Border.all(
                            color: roleColor.withValues(alpha: 0.3),
                          ),
                        ),
                        child: Text(
                          AppLocalizations.of(context).roleLabel(role),
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                            color: roleColor,
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (email.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        Icon(
                          Icons.email_outlined,
                          size: 14,
                          color: Colors.grey[500],
                        ),
                        const SizedBox(width: 6),
                        Expanded(
                          child: Text(
                            email,
                            style: TextStyle(
                              fontSize: 12,
                              color: Colors.grey[600],
                            ),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ],
                    ),
                  ],
                  if (phone.isNotEmpty) ...[
                    const SizedBox(height: 2),
                    Row(
                      children: [
                        Icon(
                          Icons.phone_outlined,
                          size: 14,
                          color: Colors.grey[500],
                        ),
                        const SizedBox(width: 6),
                        Text(
                          phone,
                          style: TextStyle(
                            fontSize: 12,
                            color: Colors.grey[600],
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
      ),
    );
  }

  Future<void> _showUserDetail(Map<String, dynamic> user) async {
    Map<String, dynamic> u = Map<String, dynamic>.from(user);
    final id = u['id']?.toString() ?? '';
    // Best-effort enrich from generic module detail (shows full record fields).
    try {
      final res = await ApiService().get('/admin/module/users/$id');
      if (res['success'] == true && res['data'] is Map) {
        u = {...u, ...Map<String, dynamic>.from(res['data'] as Map)};
      }
    } catch (_) {}
    if (!mounted) return;
    final name = u['name']?.toString() ?? 'N/A';
    final email = u['email']?.toString() ?? '';
    final phone = u['phone']?.toString() ?? '';
    final role = (u['role']?.toString() ?? u['user_type']?.toString() ?? 'customer').toLowerCase();
    final status = (u['status']?.toString() ?? 'active').toLowerCase();
    final created = u['created_at']?.toString() ?? '';
    final city = (u['city'] ?? '').toString();
    final lastLogin = (u['last_login_at'] ?? '').toString();
    final referral = (u['referral_code'] ?? '').toString();
    final roleColor = _roleColor(role);
    final l10n = AppLocalizations.of(context);

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (ctx) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    CircleAvatar(
                      radius: 24,
                      backgroundColor: roleColor.withValues(alpha: 0.15),
                      child: Text(
                        name.isNotEmpty ? name[0].toUpperCase() : '?',
                        style: TextStyle(fontWeight: FontWeight.bold, color: roleColor),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                          const SizedBox(height: 2),
                          Text('${l10n.roleLabel(role)} • ${_statusLabel(status)}',
                              style: TextStyle(color: Colors.grey[700], fontSize: 13)),
                        ],
                      ),
                    ),
                    Text('#$id', style: TextStyle(color: Colors.grey[500], fontSize: 12)),
                  ],
                ),
                const SizedBox(height: 16),
                if (email.isNotEmpty) _detailRow(Icons.email_outlined, email),
                if (phone.isNotEmpty) _detailRow(Icons.phone_outlined, phone),
                if (city.trim().isNotEmpty) _detailRow(Icons.location_on_outlined, city),
                if (referral.trim().isNotEmpty) _detailRow(Icons.card_giftcard_outlined, '${(l10n.languageCode == 'hi') ? 'रेफरल' : 'Referral'}: $referral'),
                if (lastLogin.trim().isNotEmpty) _detailRow(Icons.login_outlined, '${(l10n.languageCode == 'hi') ? 'आखिरी लॉगिन' : 'Last login'}: $lastLogin'),
                if (created.isNotEmpty) _detailRow(Icons.calendar_today_outlined, created),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    if (phone.isNotEmpty)
                      ActionChip(
                        avatar: const Icon(Icons.call, size: 18),
                        label: Text((l10n.languageCode == 'hi') ? 'कॉल' : 'Call'),
                        onPressed: () => _launchUri(Uri.parse('tel:$phone')),
                      ),
                    if (phone.isNotEmpty)
                      ActionChip(
                        avatar: const Icon(Icons.chat, size: 18),
                        label: const Text('WhatsApp'),
                        onPressed: () {
                          final digits = phone.replaceAll(RegExp(r'[^0-9]'), '');
                          final wa = digits.length == 10 ? '91$digits' : digits;
                          _launchUri(Uri.parse('https://wa.me/$wa'));
                        },
                      ),
                    if (email.isNotEmpty)
                      ActionChip(
                        avatar: const Icon(Icons.mail_outline, size: 18),
                        label: Text((l10n.languageCode == 'hi') ? 'ईमेल' : 'Email'),
                        onPressed: () => _launchUri(Uri.parse('mailto:$email')),
                      ),
                    ActionChip(
                      avatar: const Icon(Icons.copy, size: 18),
                      label: Text((l10n.languageCode == 'hi') ? 'ID कॉपी' : 'Copy ID'),
                      onPressed: () async {
                        await Clipboard.setData(ClipboardData(text: id));
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text((l10n.languageCode == 'hi') ? 'कॉपी हो गया' : 'Copied')),
                          );
                        }
                      },
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Text((l10n.languageCode == 'hi') ? 'एक्शन' : 'Actions', style: const TextStyle(fontWeight: FontWeight.w600)),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () async {
                          Navigator.pop(ctx);
                          await _updateUser(u, {
                            'status': status == 'active' ? 'inactive' : 'active',
                          });
                        },
                        icon: Icon(status == 'active' ? Icons.block : Icons.check_circle_outline),
                        label: Text(status == 'active'
                            ? ((l10n.languageCode == 'hi') ? 'निष्क्रिय करें' : 'Deactivate')
                            : ((l10n.languageCode == 'hi') ? 'सक्रिय करें' : 'Activate')),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () async {
                          Navigator.pop(ctx);
                          await _showRolePicker(u);
                        },
                        icon: const Icon(Icons.manage_accounts_outlined),
                        label: Text((l10n.languageCode == 'hi') ? 'रोल बदलें' : 'Change role'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () async { Navigator.pop(ctx); await _showEditUserSheet(u); },
                        icon: const Icon(Icons.edit_outlined),
                        label: Text((l10n.languageCode == 'hi') ? 'एडिट' : 'Edit'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () async { Navigator.pop(ctx); await _showResetPasswordDialog(u); },
                        icon: const Icon(Icons.lock_reset_outlined),
                        label: Text((l10n.languageCode == 'hi') ? 'पासवर्ड रीसेट' : 'Reset password'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                SizedBox(
                  width: double.infinity,
                  child: TextButton.icon(
                    onPressed: () {
                      Navigator.pop(ctx);
                      context.push('/admin/modules/users/$id');
                    },
                    icon: const Icon(Icons.open_in_new, size: 18),
                    label: Text((l10n.languageCode == 'hi') ? 'पूरा रिकॉर्ड खोलें' : 'Open full record'),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _detailRow(IconData icon, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          Icon(icon, size: 18, color: Colors.grey[600]),
          const SizedBox(width: 10),
          Expanded(child: Text(value, style: const TextStyle(fontSize: 14))),
        ],
      ),
    );
  }

  String _statusLabel(String status) {
    final l10n = AppLocalizations.of(context);
    switch (status) {
      case 'active':
        return (l10n.languageCode == 'hi') ? 'सक्रिय' : 'Active';
      case 'inactive':
        return (l10n.languageCode == 'hi') ? 'निष्क्रिय' : 'Inactive';
      case 'suspended':
        return (l10n.languageCode == 'hi') ? 'निलंबित' : 'Suspended';
      case 'pending':
        return (l10n.languageCode == 'hi') ? 'लंबित' : 'Pending';
      default:
        return status;
    }
  }

  Future<void> _launchUri(Uri uri) async {
    try {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text((AppLocalizations.of(context).languageCode == 'hi') ? 'खोल नहीं पाया' : 'Could not open')),
      );
    }
  }

  Future<void> _updateUser(Map<String, dynamic> user, Map<String, dynamic> payload) async {
    final id = user['id'];
    try {
      final res = await ApiService().post('/admin/users/$id', data: payload);
      if (!mounted) return;
      if (res['success'] == true) {
        ref.invalidate(_usersProvider);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text((AppLocalizations.of(context).languageCode == 'hi') ? 'यूज़र अपडेट हो गया' : 'User updated')),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text((res['error'] ?? res['message'] ?? 'Update failed').toString())),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
    }
  }


  Future<void> _showEditUserSheet(Map<String, dynamic> user) async {
    final l10n = AppLocalizations.of(context);
    final nameCtrl = TextEditingController(text: (user['name'] ?? '').toString());
    final phoneCtrl = TextEditingController(text: (user['phone'] ?? '').toString());
    final cityCtrl = TextEditingController(text: (user['city'] ?? '').toString());
    final formKey = GlobalKey<FormState>();
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (ctx) => Padding(
        padding: EdgeInsets.fromLTRB(16, 0, 16, MediaQuery.of(ctx).viewInsets.bottom + 16),
        child: Form(
          key: formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text((l10n.languageCode == 'hi') ? 'यूज़र एडिट करें' : 'Edit user', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
              const SizedBox(height: 12),
              TextFormField(controller: nameCtrl, decoration: InputDecoration(labelText: (l10n.languageCode == 'hi') ? 'नाम' : 'Name', border: const OutlineInputBorder()), validator: (v)=> (v==null||v.trim().isEmpty)?'Required':null),
              const SizedBox(height: 10),
              TextFormField(controller: phoneCtrl, decoration: InputDecoration(labelText: (l10n.languageCode == 'hi') ? 'फ़ोन' : 'Phone', border: const OutlineInputBorder())),
              const SizedBox(height: 10),
              TextFormField(controller: cityCtrl, decoration: InputDecoration(labelText: (l10n.languageCode == 'hi') ? 'शहर' : 'City', border: const OutlineInputBorder())),
              const SizedBox(height: 14),
              SizedBox(width: double.infinity, child: FilledButton(onPressed: () async {
                if (!formKey.currentState!.validate()) return;
                try {
                  final res = await ApiService().post('/admin/users/${user['id']}', data: {'name': nameCtrl.text.trim(), 'phone': phoneCtrl.text.trim(), 'city': cityCtrl.text.trim()});
                  if (res['success'] == true) { if (ctx.mounted) Navigator.pop(ctx, true); }
                  else { if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text((res['error'] ?? res['message'] ?? 'Failed').toString()))); }
                } catch (e) { if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text('Error: $e'))); }
              }, child: Text((l10n.languageCode == 'hi') ? 'सेव करें' : 'Save'))),
            ],
          ),
        ),
      ),
    );
    if (saved == true && mounted) {
      ref.invalidate(_usersProvider);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text((l10n.languageCode == 'hi') ? 'यूज़र अपडेट हो गया' : 'User updated')));
    }
  }

  Future<void> _showResetPasswordDialog(Map<String, dynamic> user) async {
    final l10n = AppLocalizations.of(context);
    final passCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text((l10n.languageCode == 'hi') ? 'पासवर्ड रीसेट' : 'Reset password'),
        content: Form(
          key: formKey,
          child: TextFormField(
            controller: passCtrl,
            obscureText: true,
            decoration: InputDecoration(labelText: (l10n.languageCode == 'hi') ? 'नया पासवर्ड' : 'New password', border: const OutlineInputBorder()),
            validator: (v) => (v == null || v.length < 6) ? ((l10n.languageCode == 'hi') ? 'कम से कम 6 अक्षर' : 'Min 6 chars') : null,
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text((l10n.languageCode == 'hi') ? 'रद्द करें' : 'Cancel')),
          FilledButton(onPressed: () async {
            if (!formKey.currentState!.validate()) return;
            try {
              final res = await ApiService().post('/admin/users/${user['id']}', data: {'password': passCtrl.text});
              if (res['success'] == true) { if (ctx.mounted) Navigator.pop(ctx, true); }
              else { if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text((res['error'] ?? res['message'] ?? 'Failed').toString()))); }
            } catch (e) { if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text('Error: $e'))); }
          }, child: Text((l10n.languageCode == 'hi') ? 'रीसेट' : 'Reset')),
        ],
      ),
    );
    if (ok == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text((l10n.languageCode == 'hi') ? 'पासवर्ड अपडेट हो गया' : 'Password updated')));
    }
  }
  Future<void> _showRolePicker(Map<String, dynamic> user) async {
    final l10n = AppLocalizations.of(context);
    final roles = <String>[
      'customer', 'associate', 'agent', 'employee', 'manager', 'sales_manager', 'team_lead', 'telecaller'
    ];
    final selected = await showModalBottomSheet<String>(
      context: context,
      showDragHandle: true,
      builder: (ctx) => SafeArea(
        child: ListView(
          shrinkWrap: true,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
              child: Text((l10n.languageCode == 'hi') ? 'रोल चुनें' : 'Select role',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
            ),
            ...roles.map((r) => ListTile(
                  leading: const Icon(Icons.badge_outlined),
                  title: Text(l10n.roleLabel(r)),
                  subtitle: Text(r),
                  onTap: () => Navigator.pop(ctx, r),
                )),
          ],
        ),
      ),
    );
    if (selected != null) {
      await _updateUser(user, {'role': selected});
    }
  }

  Future<void> _showCreateUserSheet() async {
    final l10n = AppLocalizations.of(context);
    final nameCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final passCtrl = TextEditingController();
    String role = 'customer';
    final formKey = GlobalKey<FormState>();

    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (ctx) {
        return StatefulBuilder(builder: (ctx, setModalState) {
          return Padding(
            padding: EdgeInsets.fromLTRB(16, 0, 16, MediaQuery.of(ctx).viewInsets.bottom + 16),
            child: Form(
              key: formKey,
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text((l10n.languageCode == 'hi') ? 'नया यूज़र बनाएं' : 'Create new user',
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: nameCtrl,
                      decoration: InputDecoration(labelText: (l10n.languageCode == 'hi') ? 'नाम' : 'Name', border: const OutlineInputBorder()),
                      validator: (v) => (v == null || v.trim().isEmpty) ? ((l10n.languageCode == 'hi') ? 'नाम जरूरी है' : 'Name required') : null,
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: emailCtrl,
                      decoration: InputDecoration(labelText: (l10n.languageCode == 'hi') ? 'ईमेल' : 'Email', border: const OutlineInputBorder()),
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: phoneCtrl,
                      decoration: InputDecoration(labelText: (l10n.languageCode == 'hi') ? 'फ़ोन' : 'Phone', border: const OutlineInputBorder()),
                    ),
                    const SizedBox(height: 10),
                    DropdownButtonFormField<String>(
                      value: role,
                      decoration: InputDecoration(labelText: (l10n.languageCode == 'hi') ? 'रोल' : 'Role', border: const OutlineInputBorder()),
                      items: const [
                        DropdownMenuItem(value: 'customer', child: Text('Customer')),
                        DropdownMenuItem(value: 'associate', child: Text('Associate')),
                        DropdownMenuItem(value: 'agent', child: Text('Agent')),
                        DropdownMenuItem(value: 'employee', child: Text('Employee')),
                      ],
                      onChanged: (v) => setModalState(() => role = v ?? 'customer'),
                    ),
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: passCtrl,
                      obscureText: true,
                      decoration: InputDecoration(labelText: (l10n.languageCode == 'hi') ? 'पासवर्ड' : 'Password', border: const OutlineInputBorder()),
                      validator: (v) => (v == null || v.length < 6) ? ((l10n.languageCode == 'hi') ? 'कम से कम 6 अक्षर' : 'Min 6 chars') : null,
                    ),
                    const SizedBox(height: 14),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton(
                        onPressed: () async {
                          if (!formKey.currentState!.validate()) return;
                          try {
                            final res = await ApiService().post('/admin/users', data: {
                              'name': nameCtrl.text.trim(),
                              'email': emailCtrl.text.trim(),
                              'phone': phoneCtrl.text.trim(),
                              'password': passCtrl.text,
                              'role': role,
                            });
                            if (res['success'] == true) {
                              if (ctx.mounted) Navigator.pop(ctx, true);
                            } else {
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(
                                  content: Text((res['error'] ?? res['message'] ?? 'Failed').toString()),
                                ));
                              }
                            }
                          } catch (e) {
                            if (ctx.mounted) {
                              ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text('Error: $e')));
                            }
                          }
                        },
                        child: Text((l10n.languageCode == 'hi') ? 'बनाएं' : 'Create'),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        });
      },
    );

    if (created == true && mounted) {
      ref.invalidate(_usersProvider);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text((l10n.languageCode == 'hi') ? 'यूज़र बन गया' : 'User created')),
      );
    }
  }

  Color _roleColor(String role) {
    switch (role) {
      case 'admin':
        return Colors.red;
      case 'agent':
        return Colors.blue;
      case 'associate':
        return Colors.orange;
      case 'employee':
        return Colors.purple;
      case 'customer':
        return Colors.green;
      default:
        return Colors.grey;
    }
  }
}
