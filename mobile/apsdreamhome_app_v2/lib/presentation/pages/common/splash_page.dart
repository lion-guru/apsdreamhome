import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../core/router/app_router.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../data/models/user_model.dart' show User;
import '../../../data/services/auth_service.dart';
import '../../widgets/glass_card.dart';

class SplashPage extends ConsumerStatefulWidget {
  const SplashPage({super.key});

  @override
  ConsumerState<SplashPage> createState() => _SplashPageState();
}

class _SplashPageState extends ConsumerState<SplashPage>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _fadeAnimation;
  late Animation<double> _scaleAnimation;
  bool _navigated = false;
  Timer? _escapeTimer;
  ProviderSubscription? _authSub;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1500),
    );
    _fadeAnimation = CurvedAnimation(parent: _controller, curve: Curves.easeIn);
    _scaleAnimation = Tween<double>(
      begin: 0.6,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.elasticOut));
    _controller.forward();

    // React to the Riverpod auth state as soon as it resolves: previously
    // the splash waited a fixed 3s, then raced secure-storage reads and a
    // 10s escape that dumped *signed-in* users on the guest '/home' page
    // (shell-less guest UI) whenever storage was slow (emulators) — the
    // session token itself was fine. Now: navigate the moment a user is
    // known, otherwise fall back after a bounded repository check.
    _authSub = ref.listenManual(authProvider, (prev, next) {
      final resolvedUser = next as User?;
      if (resolvedUser != null) {
        AuthBridge.instance.currentUser.value = resolvedUser;
        _navigate(defaultRouteForRole(resolvedUser));
      }
    });

    // Guaranteed escape hatch: the splash must never be visible for long,
    // even if every storage read or network call hangs (e.g. secure-storage
    // wedge on emulators). Before falling back to '/home', honour any
    // user the auth provider/bridge has already resolved.
    _escapeTimer = Timer(const Duration(seconds: 10), () {
      final bridgeUser = AuthBridge.instance.currentUser.value;
      if (bridgeUser != null) {
        _navigate(defaultRouteForRole(bridgeUser));
      } else {
        _navigate('/home');
      }
    });

    _checkAuthAndNavigate();
  }

  void _navigate(String route) {
    if (!mounted || _navigated) return;
    _navigated = true;
    _escapeTimer?.cancel();
    _authSub?.close();
    context.go(route);
  }

  Future<void> _checkAuthAndNavigate() async {
    final stopwatch = Stopwatch()..start();
    try {
      final authService = AuthService();
      final userData = await authService.getCurrentUserData().timeout(
        const Duration(seconds: 6),
        onTimeout: () => null,
      );
      // Already routed by the auth listener?
      if (_navigated) return;
      // Keep the branding animation visible briefly on fast loads.
      final elapsed = stopwatch.elapsed.inMilliseconds;
      if (elapsed < 1400) {
        await Future.delayed(Duration(milliseconds: 1400 - elapsed));
      }
      if (_navigated || !mounted) return;
      if (userData != null) {
        AuthBridge.instance.currentUser.value = userData;
        _navigate(defaultRouteForRole(userData));
      } else {
        // Repository says guest — but the provider may still be loading.
        // Give it one short grace window before the guest landing.
        final providerUser = ref.read(authProvider);
        if (providerUser != null) {
          AuthBridge.instance.currentUser.value = providerUser;
          _navigate(defaultRouteForRole(providerUser));
        } else {
          _navigate('/home');
        }
      }
    } catch (_) {
      if (!_navigated) _navigate('/home');
    }
  }

  @override
  void dispose() {
    _authSub?.close();
    _controller.dispose();
    _escapeTimer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: MeshGradientBackground(
        child: FadeTransition(
          opacity: _fadeAnimation,
          child: Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                ScaleTransition(
                  scale: _scaleAnimation,
                  child: Container(
                    width: 130,
                    height: 130,
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Colors.white, Color(0xFFE8EAF6)],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius: BorderRadius.circular(32),
                      boxShadow: [
                        BoxShadow(
                          color: AppTheme.accentColor.withValues(alpha: 0.3),
                          blurRadius: 30,
                          offset: const Offset(0, 10),
                        ),
                      ],
                    ),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(32),
                      child: Image.asset(
                        'assets/images/aps_logo.webp',
                        fit: BoxFit.contain,
                        errorBuilder: (_, _, _) => const Icon(
                          Icons.home_rounded,
                          size: 70,
                          color: AppTheme.primaryColor,
                        ),
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 36),
                ShaderMask(
                  shaderCallback: (bounds) => const LinearGradient(
                    colors: [AppTheme.primaryColor, AppTheme.accentColor],
                  ).createShader(bounds),
                  child: Text(
                    AppConstants.appName,
                    style: AppTheme.displayLarge.copyWith(
                      color: AppTheme.primaryColor,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 1.5,
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  AppLocalizations.of(context).splashTagline,
                  style: AppTheme.titleLarge.copyWith(
                    color: AppTheme.textSecondaryLight,
                    letterSpacing: 2,
                  ),
                ),
                const SizedBox(height: 80),
                SizedBox(
                  width: 32,
                  height: 32,
                  child: CircularProgressIndicator(
                    valueColor: AlwaysStoppedAnimation<Color>(
                      AppTheme.accentColor.withValues(alpha: 0.7),
                    ),
                    strokeWidth: 2.5,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
