import 'package:flutter/material.dart';

import '../../../../core/localization/app_localizations.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../data/models/admin_module_models.dart';

/// Shared building blocks for the Admin Module Engine screens.

/// Absolute web URL for a module's relative web path ('/admin/leads').
/// The API returns paths, not URLs, and Android's canLaunchUrl rejects a
/// bare path (no scheme, no host) - so the app base URL is prefixed here.
String adminAbsoluteWebUrl(String path) {
  final clean = path.trim();
  if (clean.isEmpty) return '';
  final base = AppConstants.baseUrl.replaceAll(RegExp(r'/+$'), '');
  return '$base${clean.startsWith('/') ? clean : '/$clean'}';
}

class AdminStatusChip extends StatelessWidget {
  final String? status;
  const AdminStatusChip(this.status, {super.key});

  @override
  Widget build(BuildContext context) {
    final s = (status ?? '').trim();
    if (s.isEmpty || s == 'null') return const SizedBox.shrink();
    final (bg, fg) = adminStatusColors(s);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        s.toUpperCase().replaceAll('_', ' '),
        style: TextStyle(fontSize: 10, color: fg, fontWeight: FontWeight.w700),
      ),
    );
  }
}

class AdminModuleEmptyState extends StatelessWidget {
  final String title;
  final String message;
  final IconData icon;
  const AdminModuleEmptyState({
    super.key,
    this.title = 'Koi record nahi mila',
    this.message = 'Is filter me abhi koi data nahi hai.',
    this.icon = Icons.inbox_outlined,
  });

  @override
  Widget build(BuildContext context) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      children: [
        const SizedBox(height: 70),
        Icon(icon, size: 56, color: Colors.black26),
        const SizedBox(height: 12),
        Center(
          child: Text(
            title,
            style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 15),
          ),
        ),
        const SizedBox(height: 4),
        Center(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 32),
            child: Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.black54, fontSize: 12),
            ),
          ),
        ),
      ],
    );
  }
}

class AdminModuleErrorState extends StatelessWidget {
  final Object error;
  final VoidCallback onRetry;
  const AdminModuleErrorState({
    super.key,
    required this.error,
    required this.onRetry,
  });

  @override
  Widget build(BuildContext context) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      children: [
        const SizedBox(height: 70),
        const Icon(Icons.cloud_off_outlined, size: 56, color: Colors.black26),
        const SizedBox(height: 12),
        Center(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 32),
            child: Text(
              AppLocalizations.of(context).loadFailedWithError('$error'),
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.black54, fontSize: 12),
            ),
          ),
        ),
        const SizedBox(height: 12),
        Center(
          child: ElevatedButton.icon(
            onPressed: onRetry,
            icon: const Icon(Icons.refresh, size: 18),
            label: Text(AppLocalizations.of(context).retryLabel),
          ),
        ),
      ],
    );
  }
}

class AdminModuleFieldRow extends StatelessWidget {
  final String label;
  final String value;
  final bool emphasize;
  const AdminModuleFieldRow({
    super.key,
    required this.label,
    required this.value,
    this.emphasize = false,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 118,
            child: Text(
              label,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: TextStyle(
                fontSize: 13,
                fontWeight: emphasize ? FontWeight.w700 : FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Human-readable value for a raw API field.
String adminDisplayValue(dynamic value) {
  if (value == null) return '—';
  final s = value.toString();
  if (s.isEmpty) return '—';
  if (s == 'null') return '—';
  if (s.length == 19 && s.contains(' ')) return s; // datetime
  return s;
}

/// Small header used by module pages (title + optional web-desk button).
class AdminModuleHeader extends StatelessWidget {
  final String title;
  final String? subtitle;
  final String? webUrl;
  final VoidCallback? onBack;
  final Widget? trailing;

  const AdminModuleHeader({
    super.key,
    required this.title,
    this.subtitle,
    this.webUrl,
    this.onBack,
    this.trailing,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (onBack != null)
            IconButton(
              visualDensity: VisualDensity.compact,
              padding: EdgeInsets.zero,
              constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
              onPressed: onBack,
              icon: const Icon(Icons.arrow_back, size: 20),
            ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                if ((subtitle ?? '').isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Text(
                      subtitle!,
                      style: const TextStyle(
                        fontSize: 11,
                        color: Colors.black54,
                      ),
                    ),
                  ),
              ],
            ),
          ),
          ?trailing,
        ],
      ),
    );
  }
}

/// Primary color accent used by module tiles.
Color adminModuleAccent() => AppTheme.primaryColor;
