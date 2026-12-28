import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart' show debugPrint;

import '../constants/app_constants.dart';

/// Picks the API base URL at startup (local PC vs ngrok/production).
///
/// When the app is on the same LAN as the dev PC running XAMPP, requests go
/// straight to `http://<pc>/apsdreamhome` — zero ngrok free-tier quota.
/// Otherwise the build-time URL (ngrok / production) is kept.
///
/// Rules:
///  - Probe only runs when the build passed `LOCAL_API_BASE_URL`
///    (Play Store / CI builds pass nothing → probe disabled, zero change).
///  - Any HTTP reply from the local server counts as reachable (our API
///    answers 200 or 401 without a token — both prove it is our XAMPP).
///  - 1.5s worst-case timeout; the caller runs this in parallel with
///    Firebase init so cold start does not pay the delay twice.
///  - Cleartext to the LAN PC is explicitly allowed by
///    `network_security_config.xml`; everything public stays HTTPS-only.
class BaseUrlResolver {
  BaseUrlResolver._();

  static bool _resolved = false;

  /// Resolves [AppConstants.baseUrl] at most once per isolate.
  /// Safe to call from the UI isolate and from workmanager background
  /// isolates (each isolate probes for itself).
  static Future<void> resolve() async {
    if (_resolved) return;
    _resolved = true;

    // Existing safety clamp (release builds: https or private LAN only).
    AppConstants.initBaseUrl();

    const local = AppConstants.localApiBaseUrl;
    // Disabled (Play Store build) or already pointing at local — nothing to do.
    if (local.isEmpty || AppConstants.baseUrl == local) return;

    try {
      final probe = Dio(
        BaseOptions(
          connectTimeout: const Duration(milliseconds: 1500),
          receiveTimeout: const Duration(milliseconds: 1500),
          // Any HTTP status means a server answered on that address.
          validateStatus: (_) => true,
        ),
      );
      final res = await probe.get(
        '$local/api/v2/mobile/properties/browse?limit=1',
      );
      if (res.statusCode == 200 || res.statusCode == 401) {
        AppConstants.baseUrl = local;
        AppConstants.usingLocalApi = true;
        debugPrint('BaseUrlResolver: local server OK (${res.statusCode}) → $local');
      } else {
        debugPrint(
          'BaseUrlResolver: local answered ${res.statusCode} (not our API) → build URL',
        );
      }
    } catch (e) {
      debugPrint('BaseUrlResolver: local unreachable (${e.runtimeType}) → build URL');
    }
  }
}
