import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/common/bank_accounts_page.dart';

class FakeBankApi extends BankAccountsApi {
  Map<String, dynamic> listResponse = {'success': true, 'data': []};
  Object? listError;
  final List<Map<String, dynamic>> added = [];
  final List<int> removed = [];
  int lists = 0;

  @override
  Future<Map<String, dynamic>> list() async {
    lists++;
    if (listError != null) throw listError!;
    return listResponse;
  }

  @override
  Future<Map<String, dynamic>> add(Map<String, dynamic> data) async {
    added.add(data);
    return {'success': true};
  }

  @override
  Future<Map<String, dynamic>> remove(int id) async {
    removed.add(id);
    return {'success': true};
  }
}

void main() {
  testWidgets('renders accounts with a masked number', (tester) async {
    final fake = FakeBankApi()
      ..listResponse = {
        'success': true,
        'data': [
          {
            'id': 3,
            'bank_name': 'State Bank',
            'account_holder_name': 'Customer One',
            'account_number': '123456789012',
            'ifsc_code': 'SBIN0001234',
            'is_default': 1,
          },
        ],
      };
    await tester.pumpWidget(MaterialApp(home: BankAccountsPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('State Bank'), findsOneWidget);
    expect(find.text('XXXX XXXX 9012'), findsOneWidget);
    expect(find.text('123456789012'), findsNothing); // never the full number
    expect(find.text('DEFAULT'), findsOneWidget);
  });

  testWidgets('empty state is honest', (tester) async {
    final fake = FakeBankApi();
    await tester.pumpWidget(MaterialApp(home: BankAccountsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Koi bank account nahi hai'), findsOneWidget);
  });

  testWidgets('adding an account posts the validated payload', (tester) async {
    final fake = FakeBankApi();
    await tester.pumpWidget(MaterialApp(home: BankAccountsPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Add account'));
    await tester.pumpAndSettle();

    final fields = find.byType(TextFormField);
    await tester.enterText(fields.at(0), 'Customer One');
    await tester.enterText(fields.at(1), '12345678');
    await tester.enterText(fields.at(2), 'sbin0001234');
    await tester.enterText(fields.at(3), 'State Bank');
    await tester.tap(find.text('Save account'));
    await tester.pumpAndSettle();

    expect(fake.added, hasLength(1));
    expect(fake.added.single['ifsc_code'], 'SBIN0001234'); // upper-cased
    expect(fake.added.single['account_number'], '12345678');
  });

  testWidgets('deleting asks for confirmation first', (tester) async {
    final fake = FakeBankApi()
      ..listResponse = {
        'success': true,
        'data': [
          {'id': 7, 'bank_name': 'HDFC', 'account_number': '999988887777'},
        ],
      };
    await tester.pumpWidget(MaterialApp(home: BankAccountsPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.byTooltip('Delete account'));
    await tester.pumpAndSettle();
    expect(find.text('Bank account hatayein?'), findsOneWidget);

    await tester.tap(find.text('Nahi'));
    await tester.pumpAndSettle();
    expect(fake.removed, isEmpty);

    await tester.tap(find.byTooltip('Delete account'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Delete'));
    await tester.pumpAndSettle();
    expect(fake.removed, [7]);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeBankApi()..listError = Exception('offline');
    await tester.pumpWidget(MaterialApp(home: BankAccountsPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.lists, 2);
  });
}
