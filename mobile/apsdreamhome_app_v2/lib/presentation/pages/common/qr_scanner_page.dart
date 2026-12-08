import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../../core/services/deep_link_service.dart';
import '../../../core/theme/app_theme.dart';

/// Maps a scanned APS link to an in-app route, or null when the
/// value should be shown to the user instead of auto-navigated.
/// Top-level (not widget state) so the mapping is unit-testable.
String? qrRouteForValue(String raw) {
  // Referral links are handled by a dedicated dialog (code + copy),
  // never auto-navigated — check before the generic parser maps
  // /register to the plain registration page.
  if (qrReferralCode(raw) != null) return null;
  // Prefer the canonical deep-link parser (host allowlist + strict
  // ids + the full public-path map); fall back to the legacy regex
  // forms only for the app scheme / bare paths so an https link from
  // an untrusted host can never auto-navigate into the app.
  final parsed = DeepLinkService.parseRoute(raw);
  if (parsed != null) return parsed;
  final uri = Uri.tryParse(raw);
  if (uri != null && (uri.scheme == 'https' || uri.scheme == 'http')) {
    return null;
  }
  var path = raw;
  if (uri != null && uri.scheme.isNotEmpty) {
    // Custom-scheme links (apsdreamhome://colony-detail/3) put the
    // section in the host; fold host+path so one regex set covers
    // both https://host/section/id and scheme://section/id forms.
    path = uri.hasAuthority ? '/${uri.host}${uri.path}' : uri.path;
  }
  final property =
      RegExp(r'/(?:property-detail|property)/(\d+)').firstMatch(path);
  if (property != null) return '/property-detail/${property.group(1)}';
  final colony =
      RegExp(r'/(?:colony-detail|colony|colonies)/(\d+)').firstMatch(path);
  if (colony != null) return '/colony-detail/${colony.group(1)}';
  final booking = RegExp(r'/booking/(\d+)').firstMatch(path);
  if (booking != null) return '/booking/${booking.group(1)}';
  return null;
}

/// Extracts a referral code from a scanned registration link, if any.
String? qrReferralCode(String raw) {
  if (!raw.contains('/register')) return null;
  final ref = Uri.tryParse(raw)?.queryParameters['ref'];
  return (ref != null && ref.isNotEmpty) ? ref : null;
}

/// QR scanner for printed APS QR codes (property posters, receipts,
/// referral cards).
///
/// Honesty rules for scanned values:
/// - APS property/colony/booking links open the matching in-app page.
/// - Referral links (`/register?ref=CODE`) show the code with Copy +
///   Open-registration actions — the register page does not accept a
///   prefilled ref today, so we never pretend it does.
/// - Anything else (plain text, external URLs) is shown verbatim with
///   a Copy button; external links are never auto-opened.
class QrScannerPage extends StatefulWidget {
  const QrScannerPage({super.key});

  @override
  State<QrScannerPage> createState() => _QrScannerPageState();
}

class _QrScannerPageState extends State<QrScannerPage> {
  final MobileScannerController _controller = MobileScannerController(
    detectionSpeed: DetectionSpeed.normal,
    formats: const [BarcodeFormat.qrCode],
  );

  bool _handled = false;
  bool _torchOn = false;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _onDetect(BarcodeCapture capture) {
    if (_handled) return;
    final raw = capture.barcodes.isEmpty
        ? null
        : capture.barcodes.first.rawValue;
    if (raw == null || raw.trim().isEmpty) return;
    _handled = true;
    _handleValue(raw.trim());
  }

  Future<void> _handleValue(String raw) async {
    final uri = Uri.tryParse(raw);
    final ref = qrReferralCode(raw);

    if (ref != null) {
      await _showReferralDialog(ref);
    } else {
      final route = qrRouteForValue(raw);
      if (route != null) {
        await context.push(route);
      } else {
        await _showRawDialog(raw, uri);
      }
    }
    if (mounted) {
      setState(() => _handled = false);
    }
  }

  Future<void> _showReferralDialog(String code) {
    return showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Referral Code'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
                'This QR code carries a referral code. The registration '
                'page does not prefill it automatically — copy the code '
                'and enter it while registering.'),
            const SizedBox(height: 12),
            SelectableText(
              code,
              style: const TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
                letterSpacing: 1.2,
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () async {
              await Clipboard.setData(ClipboardData(text: code));
              if (ctx.mounted) Navigator.pop(ctx);
            },
            child: const Text('Copy Code'),
          ),
          FilledButton(
            onPressed: () {
              Navigator.pop(ctx);
              context.push('/register');
            },
            child: const Text('Open Registration'),
          ),
        ],
      ),
    );
  }

  Future<void> _showRawDialog(String raw, Uri? uri) {
    final isNumeric = int.tryParse(raw) != null;
    final isExternal = uri != null &&
        uri.scheme.isNotEmpty &&
        !uri.scheme.startsWith('aps') &&
        uri.host.isNotEmpty &&
        !uri.host.contains('apsdreamhome');
    return showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Scanned Code'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (isExternal)
              const Padding(
                padding: EdgeInsets.only(bottom: 8),
                child: Text(
                  'This is an external link. It was not opened '
                  'automatically — copy it to open it yourself.',
                  style: TextStyle(fontSize: 12),
                ),
              ),
            SelectableText(
              raw,
              style: const TextStyle(fontSize: 14),
              maxLines: 6,
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () async {
              await Clipboard.setData(ClipboardData(text: raw));
              if (ctx.mounted) Navigator.pop(ctx);
            },
            child: const Text('Copy'),
          ),
          if (isNumeric)
            FilledButton(
              onPressed: () {
                Navigator.pop(ctx);
                context.push('/property-detail/$raw');
              },
              child: const Text('Open as Property'),
            )
          else
            FilledButton(
              onPressed: () => Navigator.pop(ctx),
              child: const Text('Done'),
            ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        title: const Text('Scan QR Code'),
        actions: [
          IconButton(
            icon: Icon(_torchOn ? Icons.flash_on : Icons.flash_off),
            tooltip: 'Torch',
            onPressed: () async {
              await _controller.toggleTorch();
              if (mounted) setState(() => _torchOn = !_torchOn);
            },
          ),
          IconButton(
            icon: const Icon(Icons.cameraswitch),
            tooltip: 'Switch camera',
            onPressed: () => _controller.switchCamera(),
          ),
        ],
      ),
      body: Stack(
        children: [
          MobileScanner(
            controller: _controller,
            onDetect: _onDetect,
            errorBuilder: (context, error) {
              final denied =
                  error.errorCode == MobileScannerErrorCode.permissionDenied;
              return Center(
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        denied ? Icons.camera_alt_outlined : Icons.error_outline,
                        size: 56,
                        color: AppTheme.primaryColor,
                      ),
                      const SizedBox(height: 16),
                      Text(
                        denied
                            ? 'Camera permission is needed to scan QR codes. '
                                'Please allow camera access in your device settings, then try again.'
                            : 'Could not start the camera (${error.toString()}). Please try again.',
                        textAlign: TextAlign.center,
                      ),
                      const SizedBox(height: 16),
                      FilledButton(
                        onPressed: () => _controller.start(),
                        child: const Text('Try Again'),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
          Center(
            child: Container(
              width: 250,
              height: 250,
              decoration: BoxDecoration(
                border: Border.all(color: Colors.white, width: 3),
                borderRadius: BorderRadius.circular(16),
              ),
            ),
          ),
          Positioned(
            left: 0,
            right: 0,
            bottom: 48,
            child: Text(
              'Point the camera at an APS property or referral QR code',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: Colors.white,
                fontSize: 14,
                shadows: [
                  Shadow(
                    color: Colors.black.withValues(alpha: 0.6),
                    blurRadius: 6,
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
