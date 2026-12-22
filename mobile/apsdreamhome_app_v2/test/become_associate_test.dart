import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/become_associate_page.dart';

class FakeBecomeApi extends BecomeAssociateApi {
  Map<String, dynamic> response = {
    'success': true,
    'message': 'Associate ban gaye - bonus credited',
    'bonus_credited': true,
  };
  Object? error;
  int calls = 0;

  @override
  Future<Map<String, dynamic>> upgrade() async {
    calls++;
    if (error != null) throw error!;
    return response;
  }
}

Widget wrap(Widget child) =>
    ProviderScope(child: MaterialApp(home: child));

void main() {
  testWidgets('renders benefits and keeps the button disabled until accepted',
      (tester) async {
    final fake = FakeBecomeApi();
    await tester.pumpWidget(wrap(BecomeAssociatePage(api: fake)));

    expect(find.text('₹500 welcome bonus'), findsOneWidget);
    expect(find.text('Commission on every sale'), findsOneWidget);

    final button = find.widgetWithText(ElevatedButton, 'Become Associate Partner');
    expect(tester.widget<ElevatedButton>(button).onPressed, isNull);

    await tester.tap(find.byType(Checkbox));
    await tester.pump();
    expect(tester.widget<ElevatedButton>(button).onPressed, isNotNull);
  });

  testWidgets('submitting calls the API and shows the server message',
      (tester) async {
    final fake = FakeBecomeApi();
    await tester.pumpWidget(wrap(BecomeAssociatePage(api: fake)));

    await tester.tap(find.byType(Checkbox));
    await tester.pump();
    await tester.tap(find.widgetWithText(ElevatedButton, 'Become Associate Partner'));
    await tester.pumpAndSettle();

    expect(fake.calls, 1);
    expect(find.text('Congratulations!'), findsOneWidget);
    expect(find.text('Associate ban gaye - bonus credited'), findsOneWidget);
  });

  testWidgets('a failure is shown and no dialog appears', (tester) async {
    final fake = FakeBecomeApi()..error = Exception('server down');
    await tester.pumpWidget(wrap(BecomeAssociatePage(api: fake)));

    await tester.tap(find.byType(Checkbox));
    await tester.pump();
    await tester.tap(find.widgetWithText(ElevatedButton, 'Become Associate Partner'));
    await tester.pumpAndSettle();

    expect(find.textContaining('server down'), findsOneWidget);
    expect(find.text('Congratulations!'), findsNothing);
  });
}
