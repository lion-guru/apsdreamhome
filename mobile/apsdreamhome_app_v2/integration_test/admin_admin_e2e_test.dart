// Admin E2E on a real device/emulator.
//
// Run (device online, local web server running; the app should already be
// logged in as an admin - the test logs in through the debug test accounts
// only if the login screen is shown):
//   flutter test integration_test/admin_admin_e2e_test.dart -d emulator-5554 ^
//     --dart-define=API_BASE_URL=http://10.0.2.2/apsdreamhome
//
// It boots the real app widget tree directly (main()'s crash/notification
// bootstrapping is skipped on purpose - it is not what this test proves),
// then proves: admin dashboard with live counters -> DB-synced drawer ->
// drawer search -> native module list screen (no browser redirect).

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:integration_test/integration_test.dart';

import 'package:apsdreamhome_app_v2/app.dart';
import 'package:apsdreamhome_app_v2/core/constants/app_constants.dart';
import 'package:apsdreamhome_app_v2/core/services/api_service.dart';
import 'package:apsdreamhome_app_v2/core/services/database_helper.dart';
import 'package:apsdreamhome_app_v2/data/repositories/auth_repository.dart';
import 'package:apsdreamhome_app_v2/data/repositories/property_repository.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_module_list_page.dart';
import 'package:apsdreamhome_app_v2/presentation/providers/property_providers.dart';
import 'package:apsdreamhome_app_v2/presentation/widgets/auth_bridge_widget.dart';

Future<void> pumpUntil(
  WidgetTester tester,
  Finder finder, {
  int tries = 60,
  Duration step = const Duration(milliseconds: 500),
}) async {
  for (var i = 0; i < tries; i++) {
    await tester.pump(step);
    if (finder.evaluate().isNotEmpty) return;
  }
  throw TestFailure(
      'Timed out waiting for: $finder. Visible: ${_visibleTexts(tester)}');
}

String _visibleTexts(WidgetTester tester) => tester
    .widgetList<Text>(find.byType(Text))
    .map((t) => t.data ?? '')
    .where((s) => s.trim().isNotEmpty)
    .take(40)
    .join(' | ');

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('admin: dashboard -> drawer search -> native module screen',
      (tester) async {
    AppConstants.initBaseUrl();
    final apiService = ApiService();
    final dbHelper = DatabaseHelper();
    await apiService.initialize();
    await dbHelper.database;
    const secureStorage = FlutterSecureStorage();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          propertyRepositoryProvider.overrideWith(
            (ref) => PropertyRepository(apiService, dbHelper),
          ),
          authRepositoryProvider.overrideWith(
            (ref) => AuthRepository(apiService, dbHelper, secureStorage),
          ),
        ],
        child: const AuthBridgeWidget(child: APSDreamHomeApp()),
      ),
    );
    await tester.pump();

    // The app lands on the admin dashboard when a session is restored, else on
    // the public home (the test app has no saved session).
    for (var i = 0; i < 40; i++) {
      await tester.pump(const Duration(milliseconds: 500));
      if (find.text('Total Users').evaluate().isNotEmpty ||
          find.text('Explore Now').evaluate().isNotEmpty) {
        break;
      }
    }
    debugPrint('E2E after boot: ${_visibleTexts(tester)}');

    if (find.text('Total Users').evaluate().isEmpty) {
      // Drive the real router to the login screen (same as a deep link).
      final ctx = tester.element(find.byType(Navigator).first);
      GoRouter.of(ctx).go('/login');
      await pumpUntil(tester, find.text('Sign In'));
    }

    // If the login screen is showing, use the debug test-account autofill.
    if (find.text('Sign In').evaluate().isNotEmpty) {
      await tester.tap(find.text('Admin').first);
      await tester.pump(const Duration(milliseconds: 300));
      await tester.tap(find.text('Sign In'));
    }
    debugPrint('E2E after login step: ${_visibleTexts(tester)}');

    // Admin dashboard with live counters.
    await pumpUntil(tester, find.text('Total Users'));

    // Open the drawer and search the synced menu.
    await tester.tap(find.byIcon(Icons.menu).first);
    await tester.pump(const Duration(seconds: 1));
    final searchField = find.byType(TextField).first;
    await tester.enterText(searchField, 'FAQs');
    await tester.pump(const Duration(seconds: 1));

    // Open the FAQs Manager entry -> native module list screen.
    await tester.tap(find.text('FAQs Manager').first);
    await pumpUntil(tester, find.byType(AdminModuleListPage));
    // Wait for the module payload (header + live count), not just the shell.
    await pumpUntil(tester, find.textContaining('record(s)'));

    expect(find.text('FAQs Manager'), findsWidgets);
  });
}
