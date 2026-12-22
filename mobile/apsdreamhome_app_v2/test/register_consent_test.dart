import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/auth/register_page.dart';

void main() {
  testWidgets('registration requires explicit consent', (tester) async {
    await tester.pumpWidget(
      const ProviderScope(child: MaterialApp(home: RegisterPage())),
    );
    await tester.pump();

    ElevatedButton button() => tester.widget<ElevatedButton>(
      find.widgetWithText(ElevatedButton, 'Create Account'),
    );

    // Unchecked by default -> the account cannot be created.
    expect(button().onPressed, isNull);

    // Ticking the consent checkbox enables it (it sits below the fold on
    // the default test surface, so scroll it into view first).
    final checkbox = find.byType(Checkbox).first;
    await tester.ensureVisible(checkbox);
    await tester.pump();
    await tester.tap(checkbox);
    await tester.pump();
    expect(button().onPressed, isNotNull);
  });
}
