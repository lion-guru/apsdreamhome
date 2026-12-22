import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/farmer_desk_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/notification_preferences_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_passbook_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/nri_desk_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/meeting_scheduler_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_documents_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_id_card_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_tds_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/registry_desk_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/colony_timelapse_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/allotment_acceptance_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_advances_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_posters_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_bonanza_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/property/property_auctions_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/agent/cash_drawer_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/agent/agent_collection_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_journey_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/loan_foreclosure_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_followups_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_snagging_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_construction_track_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/kyc_verification_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/plot_transfers_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/documents_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/language_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/support_tickets_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/my_site_visits_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/notifications_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/notifications_center_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/settings_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/book_site_visit_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/agent/agent_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/telecaller/telecaller_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/favorites_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/saved_searches_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/emi_schedule_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/wallet_activation_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/referral_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/payment_history_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/referral_earnings_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/offers_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/property_alerts_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/my_bookings_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/emi_calculator_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/stamp_duty_calculator_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/plot_converter_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/gst_calculator_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/rental_yield_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/home_loan_eligibility_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/investment_calculator_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/construction_cost_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/capital_gains_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/property_tax_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/colony_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/booking_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/plot_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/colonies_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/plots_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/properties/property_list_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/inquiry_threads_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/home_loan_apply_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/investment_plans_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/news_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/virtual_tour_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/title_protection_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/property_verification_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/property_valuation_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/neighborhood_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/quick_send_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/post_property_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/demand_letters_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_transactions_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_investments_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/agreement_detail_page.dart';

/// Accessibility baseline for representative customer pages.
/// These guidelines catch unlabeled tap targets and targets smaller than
/// the 48x48dp Android minimum.
void main() {
  Future<void> pumpPage(WidgetTester tester, Widget page) async {
    await tester.pumpWidget(
      ProviderScope(child: MaterialApp(home: page)),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));
  }

  testWidgets('FarmerDeskPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const FarmerDeskPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('NotificationPreferencesPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const NotificationPreferencesPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('CustomerPassbookPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const CustomerPassbookPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('NriDeskPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const NriDeskPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('MeetingSchedulerPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const MeetingSchedulerPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('AssociateDocumentsPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const AssociateDocumentsPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('AssociateIdCardPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const AssociateIdCardPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('AssociateTdsPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const AssociateTdsPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('RegistryDeskPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const RegistryDeskPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('ColonyTimelapsePage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const ColonyTimelapsePage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('AllotmentAcceptancePage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const AllotmentAcceptancePage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('AssociateAdvancesPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const AssociateAdvancesPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('AssociatePostersPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const AssociatePostersPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('AssociateBonanzaPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const AssociateBonanzaPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('PropertyAuctionsPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const PropertyAuctionsPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('CashDrawerPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const CashDrawerPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('AgentCollectionPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const AgentCollectionPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('CustomerJourneyPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const CustomerJourneyPage(bookingId: 1));

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('LoanForeclosurePage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const LoanForeclosurePage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('PlotTransfersPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const PlotTransfersPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('DocumentsPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const DocumentsPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('LanguagePage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const LanguagePage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('SupportTicketsPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const SupportTicketsPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('MySiteVisitsPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const MySiteVisitsPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('NotificationsPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const NotificationsPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('NotificationsCenterPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const NotificationsCenterPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('SettingsPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const SettingsPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('BookSiteVisitPage meets tap-target guidelines', (tester) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const BookSiteVisitPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  for (final (name, page) in <(String, Widget)>[
    ('CustomerDashboardPage', const CustomerDashboardPage()),
    ('AssociateDashboardPage', const AssociateDashboardPage()),
    ('AgentDashboardPage', const AgentDashboardPage()),
    ('EmployeeDashboardPage', const EmployeeDashboardPage()),
    ('TelecallerDashboardPage', const TelecallerDashboardPage()),
    ('FavoritesPage', const FavoritesPage()),
    ('SavedSearchesPage', const SavedSearchesPage()),
    ('EmiSchedulePage', const EmiSchedulePage()),
    ('WalletActivationPage', const WalletActivationPage()),
    ('ReferralPage', const ReferralPage()),
    ('PaymentHistoryPage', const PaymentHistoryPage()),
    ('ReferralEarningsPage', const ReferralEarningsPage()),
    ('OffersPage', const OffersPage()),
    ('PropertyAlertsPage', const PropertyAlertsPage()),
    ('MyBookingsPage', const MyBookingsPage()),
    ('EMICalculatorPage', const EMICalculatorPage()),
    ('StampDutyCalculatorPage', const StampDutyCalculatorPage()),
    ('PlotConverterPage', const PlotConverterPage()),
    ('GstCalculatorPage', const GstCalculatorPage()),
    ('RentalYieldPage', const RentalYieldPage()),
    ('HomeLoanEligibilityPage', const HomeLoanEligibilityPage()),
    ('InvestmentCalculatorPage', const InvestmentCalculatorPage()),
    ('ConstructionCostPage', const ConstructionCostPage()),
    ('CapitalGainsPage', const CapitalGainsPage()),
    ('PropertyTaxPage', const PropertyTaxPage()),
    ('ColonyDetailPage', const ColonyDetailPage(colonyId: '1')),
    ('BookingPage', const BookingPage(plotId: '1')),
    ('PlotDetailPage', const PlotDetailPage(plotId: '1')),
    ('ColoniesPage', const ColoniesPage()),
    ('PlotsPage', const PlotsPage()),
    ('PropertyListPage', const PropertyListPage()),
    ('InquiryThreadsPage', const InquiryThreadsPage()),
    ('HomeLoanApplyPage', const HomeLoanApplyPage()),
    ('InvestmentPlansPage', const InvestmentPlansPage()),
    ('NewsPage', const NewsPage()),
    ('VirtualTourPage', const VirtualTourPage()),
    ('TitleProtectionPage', const TitleProtectionPage()),
    ('PropertyVerificationPage', const PropertyVerificationPage()),
    ('PropertyValuationPage', const PropertyValuationPage()),
    ('NeighborhoodPage', const NeighborhoodPage()),
    ('QuickSendPage', const QuickSendPage()),
    ('PostPropertyPage', const PostPropertyPage()),
    ('DemandLettersPage', const DemandLettersPage()),
    ('CustomerTransactionsPage', const CustomerTransactionsPage()),
    ('CustomerInvestmentsPage', const CustomerInvestmentsPage()),
    ('AgreementDetailPage', const AgreementDetailPage(agreementId: '1')),
    ('CustomerFollowupsPage', const CustomerFollowupsPage()),
    ('CustomerSnaggingPage', const CustomerSnaggingPage()),
    ('CustomerConstructionTrackPage', const CustomerConstructionTrackPage()),
    ('KYCVerificationPage', const KYCVerificationPage()),
  ]) {
    testWidgets('$name meets tap-target guidelines', (tester) async {
      final handle = tester.ensureSemantics();
      await pumpPage(tester, page);

      await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
      await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

      handle.dispose();
    });
  }
}
