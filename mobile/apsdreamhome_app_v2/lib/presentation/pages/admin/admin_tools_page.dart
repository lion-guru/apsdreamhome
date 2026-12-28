import 'dart:convert';
import '../../../core/localization/app_localizations.dart';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/database_helper.dart';
import '../../../core/services/sync_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/providers/connectivity_provider.dart';
import '../../providers/property_providers.dart';
import '../../widgets/glass_card.dart';

class AdminToolsPage extends ConsumerWidget {
  const AdminToolsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isOnline = ref.watch(isOnlineProvider);

    return SingleChildScrollView(
        padding: const EdgeInsets.all(AppConstants.defaultPadding),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Admin Header
            GlassCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(
                        Icons.admin_panel_settings,
                        size: 32,
                        color: Colors.red,
                      ),
                      const SizedBox(width: 16),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Admin Control Panel',
                              style: Theme.of(context)
                                  .textTheme
                                  .titleLarge
                                  ?.copyWith(
                                    fontWeight: FontWeight.bold,
                                    color: Colors.red,
                                  ),
                            ),
                            Text(
                              'Manage properties and system settings',
                              style: Theme.of(context)
                                  .textTheme
                                  .bodyMedium
                                  ?.copyWith(
                                    color: Colors.grey.shade600,
                                  ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),

            const SizedBox(height: 24),

            // Quick Stats
            _buildQuickStats(context, ref),

            const SizedBox(height: 24),

            // Plot Management Tools
            Text(
              'Plot Management',
              style: Theme.of(context).textTheme.titleLarge?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
            const SizedBox(height: 16),

            GridView.count(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              crossAxisCount: 2,
              crossAxisSpacing: 12,
              mainAxisSpacing: 12,
              childAspectRatio: 1.2,
              children: [
                _buildAdminToolCard(
                  context,
                  'Update Status',
                  'Change plot status',
                  Icons.edit,
                  Colors.blue,
                  isOnline
                      ? () => _showStatusUpdateDialog(context)
                      : null,
                ),
                _buildAdminToolCard(
                  context,
                  'Bulk Update',
                  'Update multiple plots',
                  Icons.batch_prediction,
                  Colors.green,
                  isOnline
                      ? () => _showBulkUpdateDialog(context)
                      : null,
                ),
                _buildAdminToolCard(
                  context,
                  'Add Property',
                  'Add new property',
                  Icons.add_circle,
                  AppTheme.primaryColor,
                  isOnline
                      ? () => _showAddPropertyDialog(context)
                      : null,
                ),
                _buildAdminToolCard(
                  context,
                  'Delete Property',
                  'Remove property',
                  Icons.delete,
                  Colors.red,
                  isOnline
                      ? () => _showDeletePropertyDialog(context)
                      : null,
                ),
              ],
            ),

            const SizedBox(height: 24),

            // System Tools
            Text(
              'System Tools',
              style: Theme.of(context).textTheme.titleLarge?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
            const SizedBox(height: 16),

            GlassCard(
              child: Column(
                children: [
                  _buildSystemTool(
                    context,
                    'Force Sync All',
                    'Synchronize all pending data',
                    Icons.sync,
                    Colors.blue,
                    isOnline
                        ? () => _forceSyncAll(context)
                        : null,
                  ),
                  const Divider(height: 1),
                  _buildSystemTool(
                    context,
                    'Clear Sync Queue',
                    'Remove all pending sync items',
                    Icons.clear_all,
                    Colors.orange,
                    () => _clearSyncQueue(context),
                  ),
                  const Divider(height: 1),
                  _buildSystemTool(
                    context,
                    'Export Data',
                    'Export database to CSV',
                    Icons.download,
                    Colors.green,
                    () => _exportData(context),
                  ),
                  const Divider(height: 1),
                  _buildSystemTool(
                    context,
                    'System Health',
                    'Check system status',
                    Icons.health_and_safety,
                    Colors.purple,
                    () => _showSystemHealth(context),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 20),
          ],
        ),
    );
  }

  Widget _buildQuickStats(BuildContext context, WidgetRef ref) {
    final propertiesAsync = ref.watch(propertiesProvider(null));

    return GlassCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Quick Statistics',
            style: Theme.of(context).textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.bold,
                ),
          ),
          const SizedBox(height: 16),
          propertiesAsync.when(
            data: (properties) {
              final available = properties.where((p) => p.isAvailable).length;
              final booked = properties.where((p) => p.isBooked).length;
              final sold = properties.where((p) => p.isSold).length;
              final onHold = properties.where((p) => p.isOnHold).length;

              return Row(
                children: [
                  Expanded(
                    child: _buildStatItem('Available', available, Colors.green),
                  ),
                  Expanded(
                    child: _buildStatItem('Booked', booked, Colors.orange),
                  ),
                  Expanded(
                    child: _buildStatItem('Sold', sold, Colors.red),
                  ),
                  Expanded(
                    child: _buildStatItem('On Hold', onHold, Colors.grey),
                  ),
                ],
              );
            },
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (error, stack) => Text(AppLocalizations.of(context).genericErrorWithDetails(error.toString())),
          ),
        ],
      ),
    );
  }

  Widget _buildStatItem(String label, int count, Color color) {
    return Column(
      children: [
        Container(
          width: 40,
          height: 40,
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(20),
          ),
          child: Center(
            child: Text(
              count.toString(),
              style: TextStyle(
                color: color,
                fontWeight: FontWeight.bold,
                fontSize: 16,
              ),
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          label,
          style: TextStyle(
            fontSize: 12,
            color: Colors.grey.shade600,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }

  Widget _buildAdminToolCard(
    BuildContext context,
    String title,
    String subtitle,
    IconData icon,
    Color color,
    VoidCallback? onTap,
  ) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: GlassCard(
        padding: const EdgeInsets.all(16),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(
                icon,
                size: 28,
                color: onTap != null ? color : Colors.grey,
              ),
            ),
            const SizedBox(height: 12),
            Text(
              title,
              style: Theme.of(context).textTheme.titleSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                    color: onTap != null ? null : Colors.grey,
                  ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 4),
            Text(
              subtitle,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: Colors.grey.shade600,
                  ),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSystemTool(
    BuildContext context,
    String title,
    String subtitle,
    IconData icon,
    Color color,
    VoidCallback? onTap,
  ) {
    return ListTile(
      leading: Container(
        padding: const EdgeInsets.all(8),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Icon(icon, color: onTap != null ? color : Colors.grey),
      ),
      title: Text(title),
      subtitle: Text(subtitle),
      trailing: onTap != null
          ? Icon(Icons.arrow_forward_ios, color: Colors.grey.shade400)
          : null,
      onTap: onTap,
    );
  }

  void _showStatusUpdateDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(AppLocalizations.of(context).updatePropertyStatus),
        content: const Text(
          'Status updates are managed from the APS Dream Home ERP admin '
          'web panel. The mobile admin console is in development - use '
          'Properties there to change a property status.',
        ),
        actions: [
          ElevatedButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(AppLocalizations.of(context).gotItLabel),
          ),
        ],
      ),
    );
  }

  void _showBulkUpdateDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(AppLocalizations.of(context).bulkUpdateProperties),
        content: const Text(
          'Bulk updates are managed from the APS Dream Home ERP admin web '
          'panel (Properties → Bulk Actions). The mobile bulk-update '
          'console is in development.',
        ),
        actions: [
          ElevatedButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(AppLocalizations.of(context).gotItLabel),
          ),
        ],
      ),
    );
  }

  void _showAddPropertyDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(AppLocalizations.of(context).addNewProperty),
        content: Text(AppLocalizations.of(context).addNewPropertyDesc),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.of(context).pop();
              context.push('/post-property');
            },
            child: Text(AppLocalizations.of(context).addProperty),
          ),
        ],
      ),
    );
  }

  void _showDeletePropertyDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(AppLocalizations.of(context).deleteProperty),
        content: const Text(
          'Property deletion is managed from the APS Dream Home ERP admin '
          'web panel (Properties → Delete). The mobile admin console '
          'deliberately cannot delete live listings.',
        ),
        actions: [
          ElevatedButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(AppLocalizations.of(context).gotItLabel),
          ),
        ],
      ),
    );
  }

  void _forceSyncAll(BuildContext context) async {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(AppLocalizations.of(context).forceSyncStarted)),
    );
    try {
      final result = await SyncService().performSync();
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(result.message)),
      );
    } catch (e) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).syncFailedWithError('$e'))),
      );
    }
  }

  void _clearSyncQueue(BuildContext context) async {
    try {
      final pending = await SyncService().getPendingSyncItems();
      await SyncService().clearSyncQueue();
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Sync queue cleared (${pending.length} pending change(s) removed)',
          ),
        ),
      );
    } catch (e) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).clearSyncQueueFailedWithError('$e'))),
      );
    }
  }

  void _exportData(BuildContext context) async {
    try {
      final pending = await SyncService().getPendingSyncItems();
      final properties = await DatabaseHelper.query(AppConstants.propertiesTable);
      final leads = await DatabaseHelper.query(AppConstants.leadsTable);
      final version = await PackageInfo.fromPlatform();
      final export = <String, dynamic>{
        'exported_at': DateTime.now().toIso8601String(),
        'app_version': '${version.version}+${version.buildNumber}',
        'property_count': properties.length,
        'lead_count': leads.length,
        'pending_sync_items': pending.length,
        'properties': properties,
        'leads': leads,
        'sync_queue': pending,
      };

      const encoder = JsonEncoder.withIndent('  ');
      final json = encoder.convert(export);
      final dir = await getTemporaryDirectory();
      final stamp = DateTime.now()
          .toIso8601String()
          .replaceAll(':', '-')
          .split('.')
          .first;
      final file = File('${dir.path}/apsdreamhome-export-$stamp.json');
      await file.writeAsString(json);

      if (!context.mounted) return;
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile(file.path)],
          subject: 'APS Dream Home export',
        ),
      );
    } catch (e) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).exportFailedWithError('$e'))),
      );
    }
  }

  Future<void> _showSystemHealth(BuildContext context) async {
    final pending = await SyncService().getPendingSyncItems();
    final properties = await DatabaseHelper.query(AppConstants.propertiesTable);
    final version = await PackageInfo.fromPlatform();
    if (!context.mounted) return;

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(AppLocalizations.of(context).systemHealth),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildHealthItem('Database', '${properties.length} cached properties', Colors.green),
            _buildHealthItem('Offline Changes', '${pending.length} pending sync item(s)',
                pending.isEmpty ? Colors.green : Colors.orange),
            _buildHealthItem('App Version', '${version.version}+${version.buildNumber}', Colors.blue),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(AppLocalizations.of(context).closeLabel),
          ),
        ],
      ),
    );
  }

  Widget _buildHealthItem(String label, String status, Color color) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          Icon(
            Icons.circle,
            size: 12,
            color: color,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Text(label),
          ),
          Text(
            status,
            style: TextStyle(
              color: color,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}
