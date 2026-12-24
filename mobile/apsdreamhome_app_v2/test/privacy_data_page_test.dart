import 'package:apsdreamhome_app_v2/core/constants/app_constants.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/privacy_data_page.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

class _FakePrivacyApi implements PrivacyDataApi {
  final Map<String, dynamic> status;
  final Map<String, dynamic> exportPayload;
  final List<Map<String, dynamic>> posts = [];
  String? nextPostError;

  _FakePrivacyApi({required this.status, Map<String, dynamic>? exportPayload})
      : exportPayload = exportPayload ?? {'user': {'id': 1}};

  @override
  Future<Map<String, dynamic>> get(String endpoint) async {
    if (endpoint == AppConstants.privacyEndpoint) return status;
    if (endpoint == AppConstants.privacyExportEndpoint) {
      return {'success': true, 'data': exportPayload};
    }
    throw Exception('unexpected get $endpoint');
  }

  @override
  Future<Map<String, dynamic>> post(String endpoint, {dynamic data}) async {
    posts.add({'endpoint': endpoint, 'data': data});
    if (nextPostError != null) throw Exception(nextPostError);
    if (endpoint == AppConstants.privacyMarketingEndpoint) {
      final consent = (data as Map)['consent'] == 1;
      status['data'] = {
        ...(status['data'] as Map<String, dynamic>),
        'marketing_consent': consent ? 1 : 0,
      };
      return {'success': true, 'data': {'marketing_consent': consent ? 1 : 0}};
    }
    if (endpoint == AppConstants.privacyDeleteRequestEndpoint) {
      status['data'] = {
        ...(status['data'] as Map<String, dynamic>),
        'deletion_request': {'status': 'pending', 'scheduled_for': '2026-01-01'},
      };
      return {'success': true, 'message': 'Deletion request recorded.'};
    }
    if (endpoint == AppConstants.privacyDeleteCancelEndpoint) {
      status['data'] = {
        ...(status['data'] as Map<String, dynamic>),
        'deletion_request': null,
      };
      return {'success': true, 'message': 'Deletion request cancelled'};
    }
    return {'success': true};
  }
}

Widget _wrap(Widget child) => MaterialApp(home: child);

void main() {
  group('PrivacyDataPage', () {
    testWidgets('renders consent, history and no deletion request', (tester) async {
      final api = _FakePrivacyApi(status: {
        'success': true,
        'data': {
          'marketing_consent': 1,
          'consent_history': [
            {'consent_type': 'marketing', 'status': 'granted', 'source': 'mobile_app', 'created_at': '2026-12-01'}
          ],
          'deletion_request': null,
        }
      });

      await tester.pumpWidget(_wrap(PrivacyDataPage(api: api)));
      await tester.pumpAndSettle();

      expect(find.text('Privacy & Data'), findsOneWidget);
      expect(find.text('Marketing consent'), findsOneWidget);
      expect(find.text('Granted'), findsOneWidget);
      expect(find.text('Export my data'), findsOneWidget);
      expect(find.text('Request account deletion'), findsOneWidget);
      expect(find.text('Consent history'), findsOneWidget);
    });

    testWidgets('toggles marketing consent via API', (tester) async {
      final api = _FakePrivacyApi(status: {
        'success': true,
        'data': {
          'marketing_consent': 1,
          'consent_history': [],
          'deletion_request': null,
        }
      });

      await tester.pumpWidget(_wrap(PrivacyDataPage(api: api)));
      await tester.pumpAndSettle();

      await tester.tap(find.byType(Switch));
      await tester.pumpAndSettle();

      expect(api.posts.any((p) => p['endpoint'] == AppConstants.privacyMarketingEndpoint && (p['data'] as Map)['consent'] == 0), isTrue);
      expect(find.text('Withdrawn'), findsOneWidget);
    });

    testWidgets('shows export payload', (tester) async {
      final api = _FakePrivacyApi(
        status: {
          'success': true,
          'data': {'marketing_consent': 0, 'consent_history': [], 'deletion_request': null}
        },
        exportPayload: {'user': {'id': 7, 'name': 'Test User'}},
      );

      await tester.pumpWidget(_wrap(PrivacyDataPage(api: api)));
      await tester.pumpAndSettle();

      await tester.tap(find.text('Export my data'));
      await tester.pumpAndSettle();

      expect(find.text('Your data export'), findsOneWidget);
      expect(find.textContaining('Test User'), findsOneWidget);
    });

    testWidgets('requests and cancels deletion with confirmation', (tester) async {
      tester.view.physicalSize = const Size(800, 1400);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      final api = _FakePrivacyApi(status: {
        'success': true,
        'data': {'marketing_consent': 0, 'consent_history': [], 'deletion_request': null}
      });

      await tester.pumpWidget(_wrap(PrivacyDataPage(api: api)));
      await tester.pumpAndSettle();

      final requestBtn = find.widgetWithText(OutlinedButton, 'Request account deletion');
      await tester.ensureVisible(requestBtn);
      await tester.pumpAndSettle();
      await tester.tap(requestBtn);
      await tester.pumpAndSettle();
      expect(find.text('Request account deletion?'), findsOneWidget);
      await tester.tap(find.widgetWithText(FilledButton, 'Request deletion'));
      await tester.pumpAndSettle();

      expect(api.posts.any((p) => p['endpoint'] == AppConstants.privacyDeleteRequestEndpoint), isTrue);
      expect(find.text('Cancel deletion request'), findsOneWidget);

      await tester.tap(find.widgetWithText(OutlinedButton, 'Cancel deletion request'));
      await tester.pumpAndSettle();
      await tester.tap(find.widgetWithText(FilledButton, 'Cancel request'));
      await tester.pumpAndSettle();

      expect(api.posts.any((p) => p['endpoint'] == AppConstants.privacyDeleteCancelEndpoint), isTrue);
      expect(find.text('Request account deletion'), findsOneWidget);
    });
  });
}
