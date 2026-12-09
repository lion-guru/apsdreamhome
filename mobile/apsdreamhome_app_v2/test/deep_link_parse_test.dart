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
}
