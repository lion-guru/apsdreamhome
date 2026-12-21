import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_rewards_page.dart';

class FakeRewardsApi extends AssociateRewardsApi {
  Map<String, dynamic> response = {
    'success': true,
    'data': {'stats': {}, 'rewards': []},
  };
  Object? error;
  final List<(int, Map<String, dynamic>)> claims = [];

  @override
  Future<Map<String, dynamic>> load() async {
    if (error != null) throw error!;
    return response;
  }

  @override
  Future<Map<String, dynamic>> claim(
      int rewardId, Map<String, dynamic> data) async {
    claims.add((rewardId, data));
    return {'success': true, 'message': 'Claim submitted'};
  }
}

Map<String, dynamic> _reward({
  required String name,
  required int id,
  required bool eligible,
  String status = 'pending',
  String? claimedAt,
}) =>
    {
      'reward_name': name,
      'rank_title': 'Associate',
      'description': 'Milestone reward',
      'reward_value': 15000,
      'volume_target': 100000,
      'vol_progress': eligible ? 100 : 40,
      'status': eligible ? 'eligible' : 'locked',
      'is_eligible': eligible,
      'db_record': {
        'id': id,
        'status': status,
        'claim_status': eligible ? 'eligible' : 'locked',
        'claimed_at': claimedAt,
      },
    };

void main() {
  testWidgets('renders stats and only eligible rewards are claimable',
      (tester) async {
    final fake = FakeRewardsApi()
      ..response = {
        'success': true,
        'data': {
          'stats': {
            'total_achieved': 3,
            'total_claimed': 1,
            'total_delivered': 0,
            'next_reward': 'Domestic Tour',
          },
          'rewards': [
            _reward(name: 'Mobile Phone', id: 214, eligible: true),
            _reward(name: 'Bike', id: 215, eligible: false),
          ],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateRewardsPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Rewards Overview'), findsOneWidget);
    expect(find.text('Mobile Phone'), findsOneWidget);
    expect(find.text('Bike'), findsOneWidget);
    expect(find.text('Next: Domestic Tour'), findsOneWidget);
    expect(find.text('Claim'), findsOneWidget); // only the eligible one
  });

  testWidgets('claiming courier posts the reward id and delivery payload',
      (tester) async {
    final fake = FakeRewardsApi()
      ..response = {
        'success': true,
        'data': {
          'stats': {},
          'rewards': [_reward(name: 'Mobile Phone', id: 214, eligible: true)],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateRewardsPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Claim'));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Office handover'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Courier').last);
    await tester.pumpAndSettle();

    await tester.enterText(
        find.widgetWithText(TextField, 'Shipping address *'), '12 MG Road');
    await tester.enterText(
        find.widgetWithText(TextField, 'Contact phone'), '9876500000');
    await tester.tap(find.text('Submit claim'));
    await tester.pumpAndSettle();

    expect(fake.claims, hasLength(1));
    expect(fake.claims.single.$1, 214);
    expect(fake.claims.single.$2['delivery_type'], 'courier');
    expect(fake.claims.single.$2['shipping_address'], '12 MG Road');
  });

  testWidgets('already claimed rewards show no claim button', (tester) async {
    final fake = FakeRewardsApi()
      ..response = {
        'success': true,
        'data': {
          'stats': {},
          'rewards': [
            _reward(
                name: 'Mobile Phone',
                id: 214,
                eligible: true,
                status: 'claimed',
                claimedAt: '2026-12-01 10:00:00'),
          ],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateRewardsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.text('Claim'), findsNothing);
    expect(find.text('CLAIMED'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeRewardsApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AssociateRewardsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Error:'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });
}
