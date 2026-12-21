import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/book_site_visit_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/plot_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/properties/property_list_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/construction_cost_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/emi_calculator_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/gst_calculator_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/investment_calculator_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/plot_converter_page.dart';

/// Layout robustness at a real phone width: a RenderFlex overflow throws in
/// debug mode and is invisible (clipped) in release - exactly the class of
/// bug a user reports as "text cut off". 411dp matches the existing layout
/// tests.
void main() {
  Future<void> pumpAtPhoneSize(WidgetTester tester, Widget page) async {
    tester.view.physicalSize = const Size(411, 891);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(ProviderScope(child: MaterialApp(home: page)));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));
  }

  for (final (name, page) in <(String, Widget)>[
    ('BookSiteVisitPage', const BookSiteVisitPage()),
    ('PlotDetailPage', const PlotDetailPage(plotId: '1')),
    ('PropertyListPage', const PropertyListPage()),
    ('ConstructionCostPage', const ConstructionCostPage()),
    ('EMICalculatorPage', const EMICalculatorPage()),
    ('GstCalculatorPage', const GstCalculatorPage()),
    ('InvestmentCalculatorPage', const InvestmentCalculatorPage()),
    ('PlotConverterPage', const PlotConverterPage()),
  ]) {
    testWidgets('$name does not overflow at 411dp width', (tester) async {
      await pumpAtPhoneSize(tester, page);
      final error = tester.takeException();
      if (error is FlutterError) {
        debugPrint('OVERFLOW in $name:\n$error');
      }
      expect(error, isNull);
    });
  }
}
