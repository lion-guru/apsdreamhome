import 'package:apsdreamhome_app_v2/presentation/pages/common/qr_scanner_page.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('qrRouteForValue', () {
    test('property URL maps to property detail', () {
      expect(
        qrRouteForValue('https://apsdreamhome.com/property-detail/42'),
        '/property-detail/42',
      );
      expect(
        qrRouteForValue('https://apsdreamhome.com/property/7'),
        '/property-detail/7',
      );
    });

    test('colony links map to colony detail', () {
      expect(
        qrRouteForValue('apsdreamhome://colony-detail/3'),
        '/colony-detail/3',
      );
      expect(
        qrRouteForValue('https://apsdreamhome.com/colonies/1358'),
        '/colony-detail/1358',
      );
    });

    test('booking link maps to booking route', () {
      expect(
        qrRouteForValue('https://apsdreamhome.com/booking/99'),
        '/booking/99',
      );
    });

    test('referral and unknown values do not auto-navigate', () {
      expect(
        qrRouteForValue('https://apsdreamhome.com/register?ref=ABC123'),
        isNull,
      );
      expect(qrRouteForValue('https://example.com/some/page'), isNull);
      expect(qrRouteForValue('plain text'), isNull);
      expect(qrRouteForValue('12345'), isNull);
    });
  });

  group('qrReferralCode', () {
    test('extracts ref from register link', () {
      expect(
        qrReferralCode('https://apsdreamhome.com/register?ref=APS-42'),
        'APS-42',
      );
    });

    test('null for non-referral values', () {
      expect(qrReferralCode('https://apsdreamhome.com/property/1'), isNull);
      expect(qrReferralCode('https://apsdreamhome.com/register'), isNull);
      expect(qrReferralCode('random'), isNull);
    });
  });
}
