import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../../core/services/api_service.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/localization/app_localizations.dart';

/// Thin wrapper around [ApiService] for the employee self-service screens.
///
/// Pages take an optional [SelfServiceApi] so widget tests can inject a fake
/// by extending this class and overriding [get]/[post] (the same
/// "extend and override" pattern used for `AdminModuleService`).
class SelfServiceApi {
  SelfServiceApi([ApiService? api]) : _api = api ?? ApiService();

  final ApiService _api;

  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, dynamic>? queryParameters,
  }) {
    return _api.get(endpoint, queryParameters: queryParameters);
  }

  Future<Map<String, dynamic>> post(String endpoint, {dynamic data}) {
    return _api.post(endpoint, data: data);
  }
}

/// Normalises the list shapes the mobile API returns: `[...]`,
/// `{data: [...]}` or `{data: {advances: [...]}}` (known wrapper keys only).
List<Map<String, dynamic>> asMapList(dynamic value) {
  if (value is List) {
    return value
        .whereType<Map<dynamic, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
  }
  if (value is Map) {
    for (final key in const [
      'data',
      'items',
      'list',
      'records',
      'requests',
      'tickets',
      'courses',
      'advances',
      'payslips',
      'comments',
    ]) {
      final inner = value[key];
      if (inner is List) return asMapList(inner);
      if (inner is Map && key == 'data') return asMapList(inner);
    }
  }
  return const [];
}

Map<String, dynamic> asMap(dynamic value) {
  if (value is Map<dynamic, dynamic>) return Map<String, dynamic>.from(value);
  return <String, dynamic>{};
}

/// First non-empty value among [keys] of [row], as a trimmed string.
String firstValue(
  Map<String, dynamic> row,
  List<String> keys, {
  String fallback = '',
}) {
  for (final key in keys) {
    final value = row[key];
    if (value != null && '$value'.trim().isNotEmpty) return '$value'.trim();
  }
  return fallback;
}

bool isTruthy(dynamic value) {
  if (value == null) return false;
  if (value is bool) return value;
  final text = '$value'.toLowerCase().trim();
  return text == '1' || text == 'true' || text == 'yes';
}

/// Indian-format currency, e.g. ₹1,25,000.
String moneyInr(dynamic value) {
  final amount = double.tryParse('${value ?? ''}') ?? 0;
  return '₹${NumberFormat.decimalPattern('en_IN').format(amount)}';
}

/// `2026-12-19 10:30:00` → `19 Dec 2026` (raw text when unparseable).
String formatDay(dynamic value) {
  final raw = '${value ?? ''}'.trim();
  if (raw.isEmpty) return '';
  final parsed = DateTime.tryParse(raw);
  return parsed == null ? raw : DateFormat('d MMM yyyy').format(parsed);
}

String formatDateTime(dynamic value) {
  final raw = '${value ?? ''}'.trim();
  if (raw.isEmpty) return '';
  final parsed = DateTime.tryParse(raw);
  return parsed == null ? raw : DateFormat('d MMM yyyy, h:mm a').format(parsed);
}

String titleCase(String raw) {
  final trimmed = raw.trim();
  if (trimmed.isEmpty) return '';
  return trimmed
      .split(RegExp(r'[_\s-]+'))
      .where((word) => word.isNotEmpty)
      .map((word) =>
          '${word[0].toUpperCase()}${word.substring(1).toLowerCase()}')
      .join(' ');
}

Color statusColor(String status) {
  final s = status.toLowerCase().trim();
  if (s.isEmpty) return AppTheme.textSecondaryLight;
  if (const {
    'approved',
    'completed',
    'paid',
    'active',
    'resolved',
    'accepted',
  }.contains(s)) {
    return AppTheme.successColor;
  }
  if (const {
    'rejected',
    'cancelled',
    'failed',
    'overdue',
    'escalated',
  }.contains(s)) {
    return AppTheme.errorColor;
  }
  return const Color(0xFFB45309);
}

class StatusChip extends StatelessWidget {
  const StatusChip({super.key, required this.status});

  final String status;

  @override
  Widget build(BuildContext context) {
    final raw = status.trim();
    final label = raw.isEmpty ? AppLocalizations.current.pendingStatus : raw;
    final color = statusColor(raw.isEmpty ? 'pending' : raw);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        label.toUpperCase(),
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }
}

/// White rounded card used by every self-service list row.
class SelfServiceCard extends StatelessWidget {
  const SelfServiceCard({
    super.key,
    required this.child,
    this.onTap,
    this.margin = const EdgeInsets.only(bottom: 10),
  });

  final Widget child;
  final VoidCallback? onTap;
  final EdgeInsetsGeometry margin;

  @override
  Widget build(BuildContext context) {
    final card = Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE8DFD0)),
      ),
      child: child,
    );
    return Container(
      margin: margin,
      child: onTap == null
          ? card
          : InkWell(
              borderRadius: BorderRadius.circular(12),
              onTap: onTap,
              child: card,
            ),
    );
  }
}

class SelfServiceErrorView extends StatelessWidget {
  const SelfServiceErrorView({
    super.key,
    required this.message,
    required this.onRetry,
  });

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Icon(Icons.error_outline, size: 48, color: AppTheme.errorColor),
          const SizedBox(height: 12),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 24),
            child: Text(message, textAlign: TextAlign.center),
          ),
          const SizedBox(height: 12),
          ElevatedButton(onPressed: onRetry, child: Text(AppLocalizations.current.retry)),
        ],
      ),
    );
  }
}

class SelfServiceEmptyView extends StatelessWidget {
  const SelfServiceEmptyView({
    super.key,
    required this.icon,
    required this.title,
    required this.message,
  });

  final IconData icon;
  final String title;
  final String message;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 56, color: const Color(0xFFBDBDBD)),
          const SizedBox(height: 12),
          Text(
            title,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            message,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 13,
              color: AppTheme.textSecondaryLight,
            ),
          ),
        ],
      ),
    );
  }
}

/// Empty state that still supports pull-to-refresh.
Widget refreshableEmptyState({
  required Future<void> Function() onRefresh,
  required IconData icon,
  required String title,
  required String message,
}) {
  return RefreshIndicator(
    onRefresh: onRefresh,
    child: ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      children: [
        const SizedBox(height: 80),
        SelfServiceEmptyView(icon: icon, title: title, message: message),
      ],
    ),
  );
}

void showSelfServiceSnack(
  BuildContext context,
  String message, {
  bool success = true,
}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: success ? AppTheme.successColor : AppTheme.errorColor,
      ),
    );
}

Future<bool> confirmSelfServiceAction(
  BuildContext context, {
  required String title,
  required String message,
  String? confirmLabel,
}) async {
  final resolvedConfirmLabel = confirmLabel ?? AppLocalizations.current.confirmAction;
  final result = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(title),
      content: Text(message),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(ctx).pop(false),
          child: Text(AppLocalizations.current.cancel),
        ),
        FilledButton(
          onPressed: () => Navigator.of(ctx).pop(true),
          child: Text(resolvedConfirmLabel),
        ),
      ],
    ),
  );
  return result ?? false;
}

/// Bottom sheet used for both detail views and apply/request forms.
Future<void> showSelfServiceSheet(
  BuildContext context, {
  required String title,
  required WidgetBuilder builder,
}) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (ctx) {
      return Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
        child: ConstrainedBox(
          constraints: BoxConstraints(
            maxHeight: MediaQuery.of(ctx).size.height * 0.85,
          ),
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
                const SizedBox(height: 12),
                builder(ctx),
              ],
            ),
          ),
        ),
      );
    },
  );
}

class DetailRow extends StatelessWidget {
  const DetailRow({super.key, required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    if (value.trim().isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 130,
            child: Text(
              label,
              style: const TextStyle(
                fontSize: 12,
                color: AppTheme.textSecondaryLight,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: AppTheme.textPrimaryLight,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

InputDecoration selfServiceFieldDecoration(String label) {
  return InputDecoration(
    labelText: label,
    border: const OutlineInputBorder(),
    isDense: true,
  );
}
