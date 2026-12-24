@Timeout(Duration(minutes: 2))
library;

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
import 'package:apsdreamhome_app_v2/presentation/pages/agent/agent_crm_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/agent/agent_documents_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/agent/agent_bookings_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/agent/deal_pipeline_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_workflows_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_journey_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/loan_foreclosure_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_followups_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_snagging_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_construction_track_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/kyc_verification_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/home_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/profile_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/plot_transfers_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/pmay_checker_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/prepayment_calculator_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/user_network_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/registry_appointments_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/owner_property_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/payment/payment_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/property/property_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_rewards_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_complaints_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/marketing_hub_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/documents_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/language_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/support_tickets_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/my_site_visits_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/notifications_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/notifications_center_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/settings_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/tools_hub_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/contact_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/faq_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/vastu_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/gallery_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/privacy_policy_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/terms_conditions_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/disclaimer_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/cancellation_policy_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/how_it_works_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/about_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/blog_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/careers_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/projects_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/team_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/insurance_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/invest_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/sell_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/services_directory_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/construction_services_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/book_site_visit_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/kyc_status_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/booking_confirmation_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/agent/agent_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_tasks_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_crm_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_profile_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_leave_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_payslips_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_reimbursements_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_site_visits_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/employee_team_attendance_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/telecaller/telecaller_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/telecaller/templates_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/telecaller/bulk_operations_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/telecaller/voice_call_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/telecaller/auto_dialer_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_offers_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_my_customers_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_allowances_page.dart';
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
import 'package:apsdreamhome_app_v2/presentation/pages/properties/sell_property_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/properties/property_swipe_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/property/property_marketplace_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/property/property_gallery_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/property/comparison_page.dart';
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
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_insurance_claims_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_nominee_sheet_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_booking_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/registry_appointment_slip_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/township_utility_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/user_ai_suggestions_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/customer/user_inquiries_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/leaderboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/whatsapp_templates_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/colony_health_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/rent_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/resell_properties_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/interior_design_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/nach_mandate_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/document_esign_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/legal_documents_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/testimonials_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/inbox_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/chat_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/blog_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/career_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/legal_document_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/legal_document_preview_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/welcome_screen_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/buy_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/map_view_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/rera_lookup_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/site_visit_scheduler_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/rent_vs_buy_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/tools/sip_vs_realestate_page.dart';

/// Accessibility baseline for representative customer pages.
/// These guidelines catch unlabeled tap targets and targets smaller than
/// the 48x48dp Android minimum.

class _FakeInsuranceClaimsApi extends InsuranceClaimsApi {
  @override
  Future<Map<String, dynamic>> load() async => {
    'success': true,
    'data': {
      'policies': [
        {
          'id': 1,
          'policy_number': 'POL-1001',
          'plan_name': 'Home Shield',
          'start_date': '2026-01-01',
          'end_date': '2027-01-01',
          'status': 'active',
          'sum_insured': 2500000,
        },
      ],
      'claims': [
        {
          'id': 11,
          'claim_type': 'damage',
          'policy_number': 'POL-1001',
          'status': 'pending',
          'incident_date': '2026-11-01',
          'estimated_loss': 150000,
          'payout_amount': 50000,
          'created_at': '2026-11-02 10:00:00',
          'admin_notes': 'Surveyor visit scheduled',
        },
      ],
    },
  };

  @override
  Future<Map<String, dynamic>> submit(Map<String, dynamic> data) async => {
    'success': true,
    'message': 'Claim filed',
  };
}

class _FakeNomineeSheetApi extends NomineeSheetApi {
  @override
  Future<Map<String, dynamic>> load() async => {
    'success': true,
    'data': [
      {
        'id': 1,
        'booking_number': 'BK-2001',
        'colony_name': 'Suryoday Colony',
        'plot_number': 'A-12',
        'status': 'confirmed',
        'nominee_name': 'Asha Sharma',
        'nominee_relation': 'Spouse',
        'nominee_dob': '1985-06-12',
        'nominee_phone': '9876500000',
        'nominee_aadhaar': 'XXXX-XXXX-1234',
        'guardian_name': 'Rakesh Sharma',
      },
    ],
  };
}

class _FakeBookingDetailApi extends BookingDetailApi {
  @override
  Future<Map<String, dynamic>> load(int id) async => {
    'status': 'confirmed',
    'booking_number': 'BK-3001',
    'property_title': 'Suryoday Colony Plot A-5',
    'customer_name': 'Sanjay Bansal',
    'booking_date': '2026-07-05',
    'plot_id': 'A-5',
    'colony_id': '2',
    'booking_amount': 1200000,
    'total_amount': 1500000,
    'amount': 450000,
    'payment_status': 'partial',
    'registry_status': 'pending',
    'registry_date': '2026-12-01',
    'possession_status': 'not_delivered',
  };
}

class _FakeLeaderboardApi extends LeaderboardApi {
  @override
  Future<Map<String, dynamic>> snapshot(String metric) async => <String, dynamic>{
    'snapshot_date': '2026-12-01 00:00:00',
    'records': <Map<String, dynamic>>[
      <String, dynamic>{
        'user_name': 'Test Associate',
        'total_sales': 120000,
        'team_size': 4,
      },
    ],
  };
}

void main() {
  Future<void> pumpPage(WidgetTester tester, Widget page) async {
    await tester.pumpWidget(ProviderScope(child: MaterialApp(home: page)));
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

  testWidgets('AssociateIdCardPage meets tap-target guidelines', (
    tester,
  ) async {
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

  testWidgets('ColonyTimelapsePage meets tap-target guidelines', (
    tester,
  ) async {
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

  testWidgets('AgentCollectionPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const AgentCollectionPage());

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('CustomerJourneyPage meets tap-target guidelines', (
    tester,
  ) async {
    final handle = tester.ensureSemantics();
    await pumpPage(tester, const CustomerJourneyPage(bookingId: 1));

    await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
    await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));

    handle.dispose();
  });

  testWidgets('LoanForeclosurePage meets tap-target guidelines', (
    tester,
  ) async {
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
    ('EmployeeTasksPage', const EmployeeTasksPage()),
    ('EmployeeCRMPage', const EmployeeCRMPage()),
    ('EmployeeProfilePage', const EmployeeProfilePage()),
    ('EmployeeLeavePage', const EmployeeLeavePage()),
    ('EmployeePayslipsPage', const EmployeePayslipsPage()),
    ('EmployeeReimbursementsPage', const EmployeeReimbursementsPage()),
    ('EmployeeSiteVisitsPage', const EmployeeSiteVisitsPage()),
    ('EmployeeTeamAttendancePage', const Scaffold(body: EmployeeTeamAttendancePage())),
    ('TelecallerDashboardPage', const TelecallerDashboardPage()),
    ('TemplatesPage', const TemplatesPage()),
    ('BulkOperationsPage', const BulkOperationsPage()),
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
    (
      'CustomerInsuranceClaimsPage',
      CustomerInsuranceClaimsPage(api: _FakeInsuranceClaimsApi()),
    ),
    (
      'CustomerNomineeSheetPage',
      CustomerNomineeSheetPage(api: _FakeNomineeSheetApi()),
    ),
    (
      'CustomerBookingDetailPage',
      CustomerBookingDetailPage(bookingId: 1, api: _FakeBookingDetailApi()),
    ),
    ('CustomerFollowupsPage', const CustomerFollowupsPage()),
    ('CustomerSnaggingPage', const CustomerSnaggingPage()),
    ('CustomerConstructionTrackPage', const CustomerConstructionTrackPage()),
    ('KYCVerificationPage', const KYCVerificationPage()),
    ('HomePage', const HomePage()),
    ('ProfilePage', const ProfilePage()),
    ('PmayCheckerPage', const PmayCheckerPage()),
    ('PrepaymentCalculatorPage', const PrepaymentCalculatorPage()),
    ('UserNetworkPage', const UserNetworkPage()),
    ('RegistryAppointmentsPage', const RegistryAppointmentsPage()),
    ('OwnerPropertyDetailPage', const OwnerPropertyDetailPage(listingId: 1)),
    (
      'PaymentPage',
      const PaymentPage(
        amount: 1000,
        description: 'Test payment',
        entityType: 'test',
        entityId: 1,
      ),
    ),
    ('PropertyDetailPage', const PropertyDetailPage(propertyId: '1')),
    ('AssociateRewardsPage', const AssociateRewardsPage()),
    ('AssociateComplaintsPage', const AssociateComplaintsPage()),
    ('MarketingHubPage', const MarketingHubPage()),
    ('KYCStatusPage', const KYCStatusPage()),
    ('BookingConfirmationPage', const BookingConfirmationPage(bookingId: '1')),
    (
      'RegistryAppointmentSlipPage',
      const RegistryAppointmentSlipPage(appointmentId: '1'),
    ),
    (
      'TownshipUtilityDetailPage',
      const TownshipUtilityDetailPage(type: 'water'),
    ),
    ('UserAISuggestionsPage', const UserAISuggestionsPage()),
    ('UserInquiriesPage', const UserInquiriesPage()),
    ('AgentCRMPage', const AgentCRMPage()),
    ('AgentDocumentsPage', const AgentDocumentsPage()),
    ('AgentBookingsPage', const AgentBookingsPage()),
    ('DealPipelinePage', const DealPipelinePage()),
    ('AssociateWorkflowsPage', const AssociateWorkflowsPage()),
    ('VoiceCallPage', const VoiceCallPage()),
    ('AutoDialerDashboardPage', const AutoDialerDashboardPage()),
    ('AssociateOffersPage', const AssociateOffersPage()),
    ('AssociateMyCustomersPage', const AssociateMyCustomersPage()),
    ('AssociateAllowancesPage', const AssociateAllowancesPage()),
    ('ToolsHubPage', const ToolsHubPage()),
    ('ContactPage', const ContactPage()),
    ('FaqPage', const FaqPage()),
    ('VastuPage', const VastuPage()),
    ('GalleryPage', const GalleryPage()),
    ('PrivacyPolicyPage', const PrivacyPolicyPage()),
    ('TermsConditionsPage', const TermsConditionsPage()),
    ('DisclaimerPage', const DisclaimerPage()),
    ('CancellationPolicyPage', const CancellationPolicyPage()),
    ('HowItWorksPage', const HowItWorksPage()),
    ('AboutPage', const AboutPage()),
    ('BlogPage', const BlogPage()),
    ('CareersPage', const CareersPage()),
    ('ProjectsPage', const ProjectsPage()),
    ('TeamPage', const TeamPage()),
    ('InsurancePage', const InsurancePage()),
    ('InvestPage', const InvestPage()),
    ('SellPage', const SellPage()),
    ('ServicesDirectoryPage', const ServicesDirectoryPage()),
    ('ConstructionServicesPage', const ConstructionServicesPage()),
    ('LeaderboardPage', LeaderboardPage(api: _FakeLeaderboardApi())),
    ('WhatsAppTemplatesPage', const WhatsAppTemplatesPage()),
    ('ColonyHealthPage', const ColonyHealthPage()),
    ('RentPage', const RentPage()),
    ('ResellPropertiesPage', const ResellPropertiesPage()),
    ('InteriorDesignPage', const InteriorDesignPage()),
    ('NACHMandatePage', const NACHMandatePage()),
    ('DocumentEsignPage', const DocumentEsignPage()),
    ('LegalDocumentsPage', const LegalDocumentsPage()),
    ('TestimonialsPage', const TestimonialsPage()),
    ('InboxPage', const InboxPage()),
    (
      'ChatDetailPage',
      const ChatDetailPage(otherUserId: 2, otherUserName: 'Test User'),
    ),
    ('BlogDetailPage', const BlogDetailPage(slug: 'test-post')),
    ('CareerDetailPage', const CareerDetailPage(jobId: '1')),
    ('LegalDocumentDetailPage', const LegalDocumentDetailPage(documentId: 1)),
    (
      'LegalDocumentPreviewPage',
      const LegalDocumentPreviewPage(documentId: 1),
    ),
    ('WelcomeScreenPage', const WelcomeScreenPage()),
    ('BuyPage', const BuyPage()),
    ('SellPropertyPage', const SellPropertyPage()),
    ('PropertySwipePage', const PropertySwipePage()),
    ('PropertyMarketplacePage', const PropertyMarketplacePage()),
    ('PropertyGalleryPage', const PropertyGalleryPage(propertyId: '1')),
    ('ComparisonPage', const ComparisonPage()),
    ('MapViewPage', const MapViewPage()),
    ('ReraLookupPage', const ReraLookupPage()),
    ('SiteVisitSchedulerPage', const SiteVisitSchedulerPage()),
    ('RentVsBuyPage', const RentVsBuyPage()),
    ('SipVsRealestatePage', const SipVsRealestatePage()),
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
