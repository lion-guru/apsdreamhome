import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/widgets/common/custom_button.dart';
import 'package:apsdreamhome_app_v2/widgets/common/loading_widget.dart';

void main() {
  testWidgets('loading widget exposes a semantics label', (tester) async {
    final handle = tester.ensureSemantics();
    await tester.pumpWidget(
      const MaterialApp(home: Scaffold(body: LoadingWidget())),
    );
    expect(find.bySemanticsLabel('Loading'), findsOneWidget);
    handle.dispose();
  });

  testWidgets('loading widget uses its message as the label', (tester) async {
    final handle = tester.ensureSemantics();
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(body: LoadingWidget(message: 'Saving payment')),
      ),
    );
    expect(find.bySemanticsLabel('Saving payment'), findsOneWidget);
    handle.dispose();
  });

  testWidgets('loading button is announced as Loading', (tester) async {
    final handle = tester.ensureSemantics();
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: CustomButton(
            text: 'Pay now',
            isLoading: true,
            onPressed: () {},
          ),
        ),
      ),
    );
    expect(find.bySemanticsLabel('Loading'), findsOneWidget);
    handle.dispose();
  });
}
