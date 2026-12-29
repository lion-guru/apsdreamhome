import 'dart:developer' as developer;
import 'package:flutter/services.dart';

import '../router/app_router.dart';

/// Deep Linking Service
/// Receives `apsdreamhome://...` links from the Android launch intent or a
/// warm (onNewIntent) tap and routes them into the GoRouter.
///
/// Native side lives in MainActivity.kt on the channel `apsdreamhome/deeplinks`:
///   - `getInitialLink` -> String? (the URL that cold-started the app)
///   - `onLink`         -> method channel event with String arguments
///
/// Links are published by the APS Dream Home ecosystem, e.g.:
///   apsdreamhome://property/123      -> /property-detail/123
///   apsdreamhome://colony/3          -> /colony-detail/3
///   apsdreamhome://colony/3/plots    -> /colony-plots/3
///   apsdreamhome://booking/55        -> /booking/55
///   apsdreamhome://offers            -> /offers
///   apsdreamhome://offers?promo=CODE -> /booking/... not linked to a plot -> /offers
class DeepLinkService {
  static final DeepLinkService _instance = DeepLinkService._internal();
  factory DeepLinkService() => _instance;
  DeepLinkService._internal();

  static const MethodChannel _channel = MethodChannel('apsdreamhome/deeplinks');

  bool _initialized = false;

  /// Initialize deep link handling. Safe to call exactly once at app start.
  Future<void> initialize() async {
    if (_initialized) return;
    _initialized = true;
    try {
      _channel.setMethodCallHandler(_handleNativeCall);
      final initial = await _channel.invokeMethod<String>('getInitialLink');
      if (initial != null && initial.isNotEmpty) {
        await _route(initial);
      }
    } catch (e) {
      developer.log('Deep link init failed: $e', name: 'DeepLinkService');
    }
  }

  Future<dynamic> _handleNativeCall(MethodCall call) async {
    if (call.method == 'onLink' && call.arguments is String) {
      await _route(call.arguments as String);
    }
    return null;
  }

  Future<void> _route(String link) async {
    final route = parseRoute(link);
    if (route == null) {
      developer.log('Unmapped deep link: $link', name: 'DeepLinkService');
      return;
    }
    developer.log('Deep link $link -> $route', name: 'DeepLinkService');
    try {
      getRouter().go(route);
    } catch (e) {
      developer.log('Deep link navigation failed: $e', name: 'DeepLinkService');
    }
  }

  // Supported link forms:
  //   apsdreamhome://property/123          -> /property-detail/123
  //   https://<host>/verify/{type}/{ref}   -> /public-verify/{type}/{ref}
  //
  // Manifest tunnels both schemes into this parser (sibling added the
  // android:autoVerify="true" https filter on <activity>).
  static String? parseRoute(String link) {
    final uri = Uri.tryParse(link);
    if (uri == null) return null;

    // Strict id sanitizer: positive integers only, never raw segments
    // (the old digit-run fallback let '..' / separator junk through).
    String? strictId(String s) {
      final v = int.tryParse(s.trim());
      return (v != null && v > 0) ? '$v' : null;
    }

    final safeSeg = RegExp(r'^[A-Za-z0-9_-]{1,64}$');

    final isAppScheme = uri.scheme == 'apsdreamhome';
    final isHttps = uri.scheme == 'https';
    if (!isAppScheme && !isHttps) return null;

    // For HTTPS links, only accept links hosted by an APS Dream Home domain.
    if (isHttps) {
      final host = uri.host.toLowerCase();
      final trusted = host == 'apsdreamhome.com'
          || host == 'www.apsdreamhome.com'
          || host.endsWith('.apsdreamhome.com');
      if (!trusted) return null;
      final segs = uri.pathSegments.where((s) => s.isNotEmpty).toList();
      if (segs.length >= 3 && segs[0] == 'verify') {
        if (!safeSeg.hasMatch(segs[1]) || !safeSeg.hasMatch(segs[2])) {
          return null;
        }
        return '/public-verify/${segs[1]}/${segs[2]}';
      }
      if (segs.length >= 2 && segs[0] == 'colony-plots') {
        final id = strictId(segs[1]);
        return id == null ? null : '/colony-plots/$id';
      }
      if (segs.length >= 2 && segs[0] == 'property') {
        final id = strictId(segs[1]);
        return id == null ? null : '/property-detail/$id';
      }
      // Generic public paths (printed QR/poster links): allowlisted
      // first segment only, id segments strict-checked above via
      // colony-plots/property cases. Everything else stays unmapped.
      const publicSingles = {
        'home', 'colonies', 'colony-health', 'properties', 'tools-hub',
        'qr-scanner',
        'stamp-duty-calculator', 'emi-calculator', 'property-auctions',
        'offers', 'login', 'register', 'site-visit', 'book-site-visit',
        'testimonials', 'plot-converter',
      };
      if (segs.length == 1 && publicSingles.contains(segs[0])) {
        return '/${segs[0]}';
      }
      if (segs.length >= 2 &&
          (segs[0] == 'colony-detail' || segs[0] == 'colony' || segs[0] == 'colonies')) {
        final id = strictId(segs[1]);
        return id == null ? null : '/colony-detail/$id';
      }
      if (segs.length >= 2 && segs[0] == 'booking') {
        final id = strictId(segs[1]);
        return id == null ? null : '/booking/$id';
      }
      if (segs.length >= 2 && segs[0] == 'property-detail') {
        final id = strictId(segs[1]);
        return id == null ? null : '/property-detail/$id';
      }
      return null;
    }

    final host = uri.host.toLowerCase();
    final segs = [
      if (host.isNotEmpty) host,
      ...uri.pathSegments.where((s) => s.isNotEmpty),
    ];
    if (segs.isEmpty) return null;

    switch (segs[0]) {
      case 'property':
      case 'property-detail':
        if (segs.length >= 2) {
          final id = strictId(segs[1]);
          return id == null ? null : '/property-detail/$id';
        }
        return null;
      case 'colony':
      case 'colony-detail':
        if (segs.length >= 2) {
          final id = strictId(segs[1]);
          if (id == null) return null;
          if (segs.length >= 3 && segs[2] == 'plots') {
            return '/colony-plots/$id';
          }
          return '/colony-detail/$id';
        }
        return null;
      case 'colony-plots':
        if (segs.length >= 2) {
          final id = strictId(segs[1]);
          return id == null ? null : '/colony-plots/$id';
        }
        return null;
      case 'booking':
        if (segs.length >= 2) {
          final id = strictId(segs[1]);
          return id == null ? null : '/booking/$id';
        }
        return null;
      case 'offers':
        return '/offers';
      case 'my-bookings':
        return '/my-bookings';
      case 'my-listings':
        return '/my-listings';
      case 'home':
        return '/home';
      case 'tools':
      case 'tools-hub':
        return '/tools-hub';
      case 'qr-scanner':
        return '/qr-scanner';
      case 'stamp-duty-calculator':
        return '/stamp-duty-calculator';
      case 'property-auctions':
        return '/property-auctions';
      case 'site-visit':
        return '/site-visit';
      case 'site-visits':
      case 'my-site-visits':
        return '/site-visits';
      case 'book-site-visit':
        return '/book-site-visit';
      case 'testimonials':
        return '/testimonials';
      case 'emi-calculator':
        return '/emi-calculator';
      case 'plot-converter':
        return '/plot-converter';
      case 'construction-cost':
      case 'construction-cost-estimator':
        return '/construction-cost-estimator';
      case 'rent':
        return '/rent';
      case 'properties':
        return '/properties';
      case 'colonies':
        return '/colonies';
      case 'colony-health':
        return '/colony-health';
      case 'login':
        return '/login';
      case 'register':
        return '/register';
      case 'customer-dashboard':
        return '/customer-dashboard';
      case 'associate-dashboard':
        return '/associate/dashboard';
      case 'employee-dashboard':
        return '/employee/dashboard';
      case 'marketing-hub':
        return '/associate/marketing-hub';
      case 'careers':
        if (segs.length >= 2) {
          final id = strictId(segs[1]);
          return id == null ? '/careers' : '/careers/$id';
        }
        return '/careers';
      // First-party screens added 2026-12: deep-linkable for testing/support.
      // The router guards still decide what a role may actually open.
      case 'two-factor':
        return '/two-factor';
      case 'my-dues':
        return '/my-dues';
      case 'bank-accounts':
        return '/bank-accounts';
      case 'transactions':
        return '/transactions';
      case 'nominee-sheet':
        return '/nominee-sheet';
      case 'insurance-claims':
        return '/insurance-claims';
      case 'construction-track':
        return '/construction-track';
      case 'snagging':
        return '/snagging';
      case 'pmay-checker':
        return '/pmay-checker';
      case 'prepayment-calculator':
        return '/prepayment-calculator';
      case 'wallet':
        return '/wallet';
      case 'become-associate':
        return '/become-associate';
      case 'notifications':
        return '/notifications';
      case 'notifications-center':
        return '/notifications-center';
      case 'support-tickets':
      case 'support':
        return '/support-tickets';
      case 'kyc-status':
      case 'kyc':
        return '/kyc-status';
      case 'documents':
        return '/documents';
      case 'emi-schedule':
        return '/emi-schedule';
      case 'payment-history':
        return '/payment-history';
      case 'profile':
        return '/profile';
      case 'settings':
        return '/settings';
      case 'about':
        return '/about';
      case 'contact':
        return '/contact';
      case 'notification-preferences':
        return '/notification-preferences';
      case 'saved-searches':
        return '/saved-searches';
      default:
        return null;
    }
  }
}
