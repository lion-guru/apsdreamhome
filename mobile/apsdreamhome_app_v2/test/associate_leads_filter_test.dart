import 'package:apsdreamhome_app_v2/data/models/lead_model.dart';
import 'package:apsdreamhome_app_v2/data/repositories/auth_repository.dart';
import 'package:apsdreamhome_app_v2/data/repositories/lead_repository.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/leads_page.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

Widget _wrap() => ProviderScope(
      overrides: [
        currentUserProvider.overrideWith((ref) async => null),
        myLeadsProvider.overrideWith((ref, filters) async => <LeadModel>[]),
      ],
      child: const MaterialApp(home: LeadsPage()),
    );

void main() {
  testWidgets('filter sheet stale chip callback is safe after sheet dismissed',
      (tester) async {
    await tester.pumpWidget(_wrap());
    await tester.pumpAndSettle();

    // Open filter sheet.
    await tester.tap(find.byIcon(Icons.filter_list));
    await tester.pumpAndSettle();
    expect(find.byType(FilterChip), findsWidgets);

    // Capture the onSelected callback from a rendered chip, then dismiss the
    // sheet. Invoking the stale callback afterwards must not throw because the
    // handler guards setModalState with modalContext.mounted (crash 196-199).
    final chip = tester.widget<FilterChip>(find.byType(FilterChip).first);
    final staleCallback = chip.onSelected;
    expect(staleCallback, isNotNull);

    Navigator.of(tester.element(find.byType(DraggableScrollableSheet))).pop();
    await tester.pumpAndSettle();
    expect(find.byType(DraggableScrollableSheet), findsNothing);

    // This used to throw: setState() called after dispose().
    staleCallback!(true);
    await tester.pump();
    expect(tester.takeException(), isNull);
  });
}
