import 'package:apsdreamhome_app_v2/core/services/deep_link_service.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('DeepLinkService.parseRoute https', () {
    test('public single-segment paths map through', () {
      expect(
        DeepLinkService.parseRoute('https://apsdreamhome.com/tools-hub'),
        '/tools-hub',
      );
      expect(
        DeepLinkService.parseRoute('https://apsdreamhome.com/qr-scanner'),
        '/qr-scanner',
      );
      expect(
        DeepLinkService.parseRoute(
            'https://apsdreamhome.com/stamp-duty-calculator'),
        '/stamp-duty-calculator',
      );
      expect(
        DeepLinkService.parseRoute('https://apsdreamhome.com/colonies'),
        '/colonies',
      );
      expect(
        DeepLinkService.parseRoute('https://apsdreamhome.com/colony-health'),
        '/colony-health',
      );
      expect(
        DeepLinkService.parseRoute(
            'https://www.apsdreamhome.com/property-auctions'),
        '/property-auctions',
      );
    });

    test('id paths stay strict', () {
      expect(
        DeepLinkService.parseRoute(
            'https://apsdreamhome.com/colony-detail/6'),
        '/colony-detail/6',
      );
      expect(
        DeepLinkService.parseRoute(
            'https://apsdreamhome.com/colony-detail/abc'),
        isNull,
      );
      expect(
        DeepLinkService.parseRoute(
            'https://apsdreamhome.com/booking/..%2Fevil'),
        isNull,
      );
    });

    test('untrusted hosts and unknown paths are rejected', () {
      expect(
        DeepLinkService.parseRoute('https://evil.example.com/tools-hub'),
        isNull,
      );
      expect(
        DeepLinkService.parseRoute('https://apsdreamhome.com/admin/secret'),
        isNull,
      );
      expect(
        DeepLinkService.parseRoute('https://apsdreamhome.com/nope'),
        isNull,
      );
    });

    test('verify links still map', () {
      expect(
        DeepLinkService.parseRoute(
            'https://apsdreamhome.com/verify/plot/ABC123'),
        '/public-verify/plot/ABC123',
      );
    });
  });

  group('DeepLinkService.parseRoute app scheme', () {
    test('new tool routes map', () {
      expect(
        DeepLinkService.parseRoute('apsdreamhome://qr-scanner'),
        '/qr-scanner',
      );
      expect(
        DeepLinkService.parseRoute('apsdreamhome://stamp-duty-calculator'),
        '/stamp-duty-calculator',
      );
      expect(
        DeepLinkService.parseRoute('apsdreamhome://property-auctions'),
        '/property-auctions',
      );
      expect(
        DeepLinkService.parseRoute('apsdreamhome://book-site-visit'),
        '/book-site-visit',
      );
      expect(
        DeepLinkService.parseRoute('apsdreamhome://colony-health'),
        '/colony-health',
      );
    });

    test('existing routes unchanged', () {
      expect(
        DeepLinkService.parseRoute('apsdreamhome://colony/3'),
        '/colony-detail/3',
      );
      expect(
        DeepLinkService.parseRoute('apsdreamhome://colony/3/plots'),
        '/colony-plots/3',
      );
      expect(
        DeepLinkService.parseRoute('apsdreamhome://property/42'),
        '/property-detail/42',
      );
      expect(DeepLinkService.parseRoute('apsdreamhome://unknown-thing'), isNull);
    });
  });

  group('first-party deep links added 2026-12', () {
    test('maps the new screens', () {
      expect(DeepLinkService.parseRoute('apsdreamhome://two-factor'),
          '/two-factor');
      expect(DeepLinkService.parseRoute('apsdreamhome://bank-accounts'),
          '/bank-accounts');
      expect(DeepLinkService.parseRoute('apsdreamhome://my-dues'),
          '/my-dues');
      expect(DeepLinkService.parseRoute('apsdreamhome://wallet'),
          '/wallet');
      expect(DeepLinkService.parseRoute('apsdreamhome://nominee-sheet'),
          '/nominee-sheet');
    });

    test('maps notification/support/account deep links', () {
      expect(DeepLinkService.parseRoute('apsdreamhome://notifications'),
          '/notifications');
      expect(DeepLinkService.parseRoute('apsdreamhome://notifications-center'),
          '/notifications-center');
      expect(DeepLinkService.parseRoute('apsdreamhome://support-tickets'),
          '/support-tickets');
      expect(DeepLinkService.parseRoute('apsdreamhome://support'),
          '/support-tickets');
      expect(DeepLinkService.parseRoute('apsdreamhome://kyc-status'),
          '/kyc-status');
      expect(DeepLinkService.parseRoute('apsdreamhome://kyc'),
          '/kyc-status');
      expect(DeepLinkService.parseRoute('apsdreamhome://documents'),
          '/documents');
      expect(DeepLinkService.parseRoute('apsdreamhome://emi-schedule'),
          '/emi-schedule');
      expect(DeepLinkService.parseRoute('apsdreamhome://payment-history'),
          '/payment-history');
      expect(DeepLinkService.parseRoute('apsdreamhome://profile'),
          '/profile');
      expect(DeepLinkService.parseRoute('apsdreamhome://settings'),
          '/settings');
      expect(DeepLinkService.parseRoute('apsdreamhome://about'),
          '/about');
      expect(DeepLinkService.parseRoute('apsdreamhome://contact'),
          '/contact');
      expect(DeepLinkService.parseRoute('apsdreamhome://notification-preferences'),
          '/notification-preferences');
      expect(DeepLinkService.parseRoute('apsdreamhome://saved-searches'),
          '/saved-searches');
    });

    test('still rejects paths that are not screens', () {
      expect(DeepLinkService.parseRoute('apsdreamhome://not-a-screen'), isNull);
    });
  });
}
