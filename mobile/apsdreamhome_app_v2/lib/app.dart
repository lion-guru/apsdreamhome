import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import 'core/localization/app_localizations.dart';
import 'core/localization/locale_controller.dart';
import 'core/router/app_router.dart';
import 'core/services/notification_service.dart';
import 'core/services/deep_link_service.dart';
import 'core/theme/app_theme.dart';
import 'presentation/widgets/ai/ai_chatbot_widget.dart';
import 'presentation/widgets/app_lock_gate.dart';
import 'presentation/widgets/secure_route_guard.dart';

/// Global navigator key for deep-link navigation from notifications
final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();

/// Timestamp of last back press for double-tap-to-exit
DateTime? _lastBackPress;

class APSDreamHomeApp extends ConsumerStatefulWidget {
  const APSDreamHomeApp({super.key});

  @override
  ConsumerState<APSDreamHomeApp> createState() => _APSDreamHomeAppState();
}

class _APSDreamHomeAppState extends ConsumerState<APSDreamHomeApp> {
  @override
  void initState() {
    super.initState();
    setNavigatorKey(navigatorKey);
    // Register apsdreamhome:// deep-link routing (cold start + warm taps)
    DeepLinkService().initialize();
    // Restore the saved interface language (English on first run).
    LocaleController.instance.load();
  }

  @override
  void dispose() {
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<Locale>(
      valueListenable: LocaleController.instance,
      builder: (context, locale, _) => MaterialApp.router(
      key: navigatorKey,
      title: 'APS Dream Home',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      darkTheme: AppTheme.darkTheme,
      locale: locale,
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      // Dark mode is temporarily forced off: most pages hardcode light
      // (cream/white) surfaces while the dark theme supplies white text,
      // which made content invisible (owner-reported across Contact,
      // Insurance, NACH, E-Sign, Projects, How-It-Works, Leadership).
      // Re-enable from themeModeProvider only after a page-by-page audit.
      themeMode: ThemeMode.light,
      routerConfig: getRouter(),
      builder: (context, child) {
        return SecureRouteGuard(
          child: AppLockGate(
            child: PopScope(
          canPop: false,
          onPopInvokedWithResult: (didPop, result) {
            if (didPop) return;

            final router = getRouter();
            final currentRoute = router.routerDelegate.currentConfiguration.uri
                .toString();

            // If on /home or /splash or /login, double-tap to exit
            if (currentRoute == '/home' ||
                currentRoute == '/splash' ||
                currentRoute == '/login') {
              final now = DateTime.now();
              if (_lastBackPress != null &&
                  now.difference(_lastBackPress!) <
                      const Duration(seconds: 2)) {
                SystemNavigator.pop();
              } else {
                _lastBackPress = now;
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text('Press back again to exit'),
                    duration: Duration(seconds: 1),
                  ),
                );
              }
            } else {
              // Navigate back using GoRouter
              context.pop();
            }
          },
          child: Overlay(
            initialEntries: [
              OverlayEntry(
                builder: (overlayContext) => Material(
                  type: MaterialType.transparency,
                  child: Stack(
                  children: [
                    child ?? const SizedBox.shrink(),
                    // Floating AI Chatbot Widget (needs an Overlay ancestor
                    // so its tooltips don't crash with RawTooltip errors).
                    // Hidden when a dialog/bottom sheet, the keyboard, or a
                    // route with its own support FAB (/home) is active.
                    ValueListenableBuilder<int>(
                      valueListenable: fabRouteTick,
                      builder: (context, _, child) {
                        final media = MediaQuery.of(context);
                        final routePath =
                            getRouter().routerDelegate.currentConfiguration.uri.path;
                        final hideButton = fabRouteObserver.popupCount > 0 ||
                            media.viewInsets.bottom > 0 ||
                            routePath == '/home' ||
                            routePath == '/ai-chat' ||
                            routePath == '/ai-chatbot' ||
                            routePath == '/live-chat' ||
                            routePath == '/post-property' ||
                            routePath == '/my-listings' ||
                            routePath.contains('support') ||
                            routePath.endsWith('/messages');
                        return Positioned(
                          right: 16 + media.padding.right,
                          bottom: kBottomNavigationBarHeight +
                              16 +
                              media.padding.bottom +
                              36,
                          child: Material(
                            type: MaterialType.transparency,
                            child: AIChatbotWidget(
                              isMini: true,
                              hideFloatingButton: hideButton,
                            ),
                          ),
                        );
                      },
                    ),
                  ],
                  ),
                ),
              ),
            ],
          ),
        )));
      },
    ),
    );
  }
}

