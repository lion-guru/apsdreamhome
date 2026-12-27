import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';
import '../../../core/localization/app_localizations.dart';

class ARPlotOverlayPage extends ConsumerWidget {
  const ARPlotOverlayPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).arPlotPreviewTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: Container(
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [
              Colors.blue.shade50,
              Colors.green.shade50,
            ],
          ),
        ),
        child: Stack(
          children: [
            // AR Camera View (Simulated)
            _buildARCameraView(context),

            // AR Controls Overlay
            _buildARControls(context, ref),

            // Plot Information Overlay
            _buildPlotInfoOverlay(context),

            // Bottom Controls
            _buildBottomControls(context),
          ],
        ),
      ),
    );
  }

  Widget _buildARCameraView(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      height: double.infinity,
      child: Stack(
        children: [
          // Simulated camera view with AR overlay
          Container(
            decoration: BoxDecoration(
              gradient: RadialGradient(
                center: Alignment.center,
                radius: 1.0,
                colors: [
                  Colors.green.withValues(alpha: 0.3),
                  Colors.blue.withValues(alpha: 0.2),
                ],
              ),
            ),
          ),

          // AR Grid Lines
          CustomPaint(
            size: Size.infinite,
            painter: ARGridPainter(),
          ),

          // Virtual Plot Boundaries
          ...List.generate(5, (index) => _buildVirtualPlot(index)),

                    // AR Instructions
          Positioned(
            top: 100,
            left: 20,
            right: 20,
            child: GlassCard(
              child: Row(
                children: [
                  const Icon(
                    Icons.info_outline,
                    color: AppTheme.primaryColor,
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      AppLocalizations.of(context).arPreviewDisclaimer,
                      style: const TextStyle(
                        color: AppTheme.primaryColor,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildVirtualPlot(int index) {
    final positions = [
      const Offset(100, 200),
      const Offset(250, 180),
      const Offset(400, 220),
      const Offset(150, 350),
      const Offset(350, 380),
    ];

    // Illustrative preview markers only - not real plots or statuses.
    final l10n = AppLocalizations.current;
    final plotNames = [
      '${l10n.previewLabel} 1',
      '${l10n.previewLabel} 2',
      '${l10n.previewLabel} 3',
      '${l10n.previewLabel} 4',
      '${l10n.previewLabel} 5'
    ];
    final statuses = [
      l10n.previewLabel,
      l10n.previewLabel,
      l10n.previewLabel,
      l10n.previewLabel,
      l10n.previewLabel,
    ];

    final colors = [
      Colors.green,
      Colors.orange,
      Colors.red,
      Colors.green,
      Colors.grey,
    ];

    return Positioned(
      left: positions[index].dx,
      top: positions[index].dy,
      child: Column(
        children: [
          // Virtual Plot Boundary
          Container(
            width: 80,
            height: 80,
            decoration: BoxDecoration(
              border: Border.all(
                color: colors[index],
                width: 3,
              ),
              borderRadius: BorderRadius.circular(8),
              color: colors[index].withValues(alpha: 0.1),
            ),
            child: Center(
              child: Icon(
                Icons.apartment,
                size: 32,
                color: colors[index],
              ),
            ),
          ),

          const SizedBox(height: 4),

          // Plot Label
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: colors[index].withValues(alpha: 0.9),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  plotNames[index],
                  style: const TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.bold,
                    fontSize: 10,
                  ),
                ),
                Text(
                  statuses[index],
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 8,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildARControls(BuildContext context, WidgetRef ref) {
    return Positioned(
      top: 50,
      right: 20,
      child: Column(
        children: [
          // AR Toggle
          GlassCard(
            padding: const EdgeInsets.all(12),
            child: Column(
              children: [
                const Icon(
                  Icons.view_in_ar,
                  size: 24,
                  color: AppTheme.primaryColor,
                ),
                const SizedBox(height: 4),
                Text(
                  AppLocalizations.of(context).arOffLabel,
                  style: const TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF757575),
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 12),

          // Grid Toggle
          GlassCard(
            padding: const EdgeInsets.all(12),
            child: Column(
              children: [
                Icon(
                  Icons.grid_on,
                  size: 24,
                  color: Colors.grey.shade600,
                ),
                const SizedBox(height: 4),
                Text(
                  AppLocalizations.of(context).gridLabel,
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: Colors.grey.shade600,
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 12),

          // Distance Measure
          GlassCard(
            padding: const EdgeInsets.all(12),
            child: Column(
              children: [
                const Icon(
                  Icons.straighten,
                  size: 24,
                  color: Colors.blue,
                ),
                const SizedBox(height: 4),
                Text(
                  AppLocalizations.of(context).measureLabel,
                  style: const TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: Colors.blue,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPlotInfoOverlay(BuildContext context) {
    // Honest preview state: no plot is selected and no camera is active
    // in this build, so no invented plot facts are shown.
    return Positioned(
      bottom: 160,
      left: 20,
      right: 20,
      child: GlassCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(
                  Icons.view_in_ar_outlined,
                  color: AppTheme.primaryColor,
                ),
                const SizedBox(width: 8),
                Text(
                  AppLocalizations.of(context).noPlotSelectedLabel,
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                        fontWeight: FontWeight.bold,
                        color: AppTheme.primaryColor,
                      ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              AppLocalizations.of(context).arPreviewSurfaceNote,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed: () => context.go('/colonies'),
                icon: const Icon(Icons.apartment_rounded),
                label: Text(AppLocalizations.of(context).arBrowseColonies),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primaryColor,
                  foregroundColor: Colors.white,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showPreviewNotice(BuildContext context) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(AppLocalizations.of(context).arPreviewComingSoonNotice),
      ),
    );
  }

  Widget _buildBottomControls(BuildContext context) {
    return Positioned(
      bottom: 20,
      left: 20,
      right: 20,
      child: Row(
        children: [
          Expanded(
            child: GlassCard(
              child: InkWell(
                onTap: () => _showPreviewNotice(context),
                borderRadius: BorderRadius.circular(12),
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    children: [
                      const Icon(
                        Icons.camera_alt,
                        size: 24,
                        color: AppTheme.primaryColor,
                      ),
                      const SizedBox(height: 4),
                      Text(
                        AppLocalizations.of(context).captureLabel,
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.primaryColor,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: GlassCard(
              child: InkWell(
                onTap: () => _showPreviewNotice(context),
                borderRadius: BorderRadius.circular(12),
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    children: [
                      const Icon(
                        Icons.share,
                        size: 24,
                        color: Colors.green,
                      ),
                      const SizedBox(height: 4),
                      Text(
                        AppLocalizations.of(context).shareLabel,
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: Colors.green,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: GlassCard(
              child: InkWell(
                onTap: () => _showPreviewNotice(context),
                borderRadius: BorderRadius.circular(12),
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    children: [
                      const Icon(
                        Icons.directions,
                        size: 24,
                        color: Colors.blue,
                      ),
                      const SizedBox(height: 4),
                      Text(
                        AppLocalizations.of(context).navigateLabel,
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: Colors.blue,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class ARGridPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = Colors.white.withValues(alpha: 0.3)
      ..strokeWidth = 1;

    const spacing = 50.0;

    // Draw vertical lines
    for (double x = 0; x < size.width; x += spacing) {
      canvas.drawLine(
        Offset(x, 0),
        Offset(x, size.height),
        paint,
      );
    }

    // Draw horizontal lines
    for (double y = 0; y < size.height; y += spacing) {
      canvas.drawLine(
        Offset(0, y),
        Offset(size.width, y),
        paint,
      );
    }

    // Draw center crosshair
    final centerPaint = Paint()
      ..color = Colors.red.withValues(alpha: 0.5)
      ..strokeWidth = 2;

    canvas.drawLine(
      Offset(size.width / 2 - 20, size.height / 2),
      Offset(size.width / 2 + 20, size.height / 2),
      centerPaint,
    );

    canvas.drawLine(
      Offset(size.width / 2, size.height / 2 - 20),
      Offset(size.width / 2, size.height / 2 + 20),
      centerPaint,
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
