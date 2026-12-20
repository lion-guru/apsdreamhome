import 'package:flutter/material.dart';

import '../../core/services/app_lock_service.dart';
import '../../core/theme/app_theme.dart';
import 'secure_screen.dart';

/// Overlays a full-screen lock above the app whenever [AppLockService]
/// reports the app locked (opt-in from Settings). Purely local - it never
/// talks to the server and never blocks the app when the lock is disabled.
class AppLockGate extends StatefulWidget {
  final Widget child;

  const AppLockGate({super.key, required this.child});

  @override
  State<AppLockGate> createState() => _AppLockGateState();
}

class _AppLockGateState extends State<AppLockGate> with WidgetsBindingObserver {
  final AppLockService _lock = AppLockService();

  bool _ready = false;
  bool _authenticating = false;
  String? _error;
  String _method = 'device PIN';

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _load();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  Future<void> _load() async {
    await _lock.load();
    if (!mounted) return;
    // Show the lock screen immediately - never wait on a plugin call.
    setState(() => _ready = true);
    if (!_lock.isLocked) return;
    _refreshMethod();
    // Only auto-prompt when the device can actually authenticate -
    // otherwise the button plus an honest message is the better path.
    final canPrompt = await _lock.canAuthenticate();
    if (!mounted || !canPrompt) return;
    // Prompt once on cold start; the button stays as the retry path.
    WidgetsBinding.instance.addPostFrameCallback((_) => _prompt());
  }

  /// Updates the advertised unlock method (face/fingerprint/iris/PIN) once
  /// the platform answers. Best-effort: the lock screen is already usable.
  Future<void> _refreshMethod() async {
    final biometrics = await _lock.availableBiometrics();
    if (!mounted) return;
    setState(() => _method = AppLockService.methodLabelFor(biometrics));
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused || state == AppLifecycleState.hidden) {
      _lock.lock();
      if (mounted && _lock.isLocked) setState(() {});
    }
  }

  Future<void> _prompt() async {
    if (_authenticating || !_lock.isLocked) return;
    setState(() {
      _authenticating = true;
      _error = null;
    });
    final ok = await _lock.unlock();
    if (!mounted) return;
    setState(() {
      _authenticating = false;
      _error = ok ? null : 'Authentication was cancelled or failed. Try again.';
    });
  }

  @override
  Widget build(BuildContext context) {
    final locked = _ready && _lock.isLocked;
    return Stack(
      children: [
        widget.child,
        if (locked)
          Positioned.fill(
            child: SecureScreen(
              child: _LockScreen(
                authenticating: _authenticating,
                error: _error,
                method: _method,
                onUnlock: _prompt,
              ),
            ),
          ),
      ],
    );
  }
}

class _LockScreen extends StatelessWidget {
  final bool authenticating;
  final String? error;
  final String method;
  final VoidCallback onUnlock;

  const _LockScreen({
    required this.authenticating,
    required this.error,
    required this.method,
    required this.onUnlock,
  });

  IconData get _methodIcon {
    switch (method) {
      case 'face':
        return Icons.face_retouching_natural;
      case 'fingerprint':
        return Icons.fingerprint;
      case 'iris':
        return Icons.remove_red_eye_outlined;
      case 'biometric':
        return Icons.fingerprint;
      default:
        return Icons.password;
    }
  }

  String get _hint {
    if (method == 'device PIN') {
      return 'Enter your device PIN to unlock.';
    }
    return 'Unlock with your $method - the device PIN also works.';
  }

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      child: Container(
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [Color(0xFFFDF8F0), Color(0xFFFFFFFF)],
          ),
        ),
        child: SafeArea(
          child: Center(
            child: Padding(
              padding: const EdgeInsets.all(32),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    padding: const EdgeInsets.all(22),
                    decoration: BoxDecoration(
                      color: AppTheme.primaryColor.withValues(alpha: 0.1),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.lock_outline,
                      size: 48,
                      color: AppTheme.primaryColor,
                    ),
                  ),
                  const SizedBox(height: 20),
                  Text(
                    'APS Dream Home',
                    style: Theme.of(context).textTheme.titleLarge?.copyWith(
                          fontWeight: FontWeight.w700,
                          color: AppTheme.primaryColor,
                        ),
                  ),
                  const SizedBox(height: 8),
                  const Text(
                    'App locked',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    _hint,
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 13, color: Colors.black54),
                  ),
                  if (error != null) ...[
                    const SizedBox(height: 12),
                    Text(
                      error!,
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppTheme.errorColor,
                      ),
                    ),
                  ],
                  const SizedBox(height: 24),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton.icon(
                      onPressed: authenticating ? null : onUnlock,
                      icon: authenticating
                          ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : Icon(_methodIcon),
                      label: Text(authenticating ? 'Waiting…' : 'Unlock'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primaryColor,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 14),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
