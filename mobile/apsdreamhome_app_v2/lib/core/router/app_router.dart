import 'package:flutter/foundation.dart' show kDebugMode;
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

// Auth
import '../../core/providers/auth_provider.dart';
import '../../core/services/deep_link_service.dart';
import '../../presentation/pages/auth/login_page.dart';
import '../../presentation/pages/auth/register_page.dart';
import '../../presentation/pages/auth/forgot_password_page.dart';

// Customer
import '../../presentation/pages/customer/home_page.dart';
import '../../presentation/pages/customer/customer_dashboard_page.dart';
import '../../presentation/pages/customer/colony_detail_page.dart';
import '../../presentation/pages/customer/plots_page.dart';
import '../../presentation/pages/customer/colonies_page.dart';
import '../../presentation/pages/customer/my_bookings_page.dart';
import '../../presentation/pages/customer/registry_timeline_page.dart';
import '../../presentation/pages/admin/payout_batches_page.dart';
import '../../presentation/pages/admin/payout_batch_detail_page.dart';
import '../../presentation/pages/customer/favorites_page.dart';
import '../../presentation/pages/customer/kyc_verification_page.dart';
import '../../presentation/pages/customer/kyc_status_page.dart';
import '../../presentation/pages/customer/emi_schedule_page.dart';
import '../../presentation/pages/customer/documents_page.dart';
import '../../presentation/pages/customer/colony_plot_grid_page.dart';
import '../../presentation/pages/customer/plot_detail_page.dart';
import '../../presentation/pages/customer/customer_bookings_page.dart';
import '../../presentation/pages/customer/post_property_page.dart';
import '../../presentation/pages/customer/user_inquiries_page.dart';
import '../../presentation/pages/customer/inquiry_threads_page.dart';
import '../../presentation/pages/customer/home_loan_apply_page.dart';
import '../../presentation/pages/customer/user_contacts_page.dart';
import '../../presentation/pages/customer/booking_confirmation_page.dart';
import '../../presentation/pages/customer/user_bank_details_page.dart';
import '../../presentation/pages/customer/user_ai_suggestions_page.dart';

import '../../presentation/pages/customer/user_network_page.dart';

// Property
import '../../presentation/pages/property/property_marketplace_page.dart';
import '../../presentation/pages/property/property_detail_page.dart';
import '../../presentation/pages/customer/owner_property_detail_page.dart';
import '../../presentation/pages/property/property_gallery_page.dart';

// Splash
import '../../presentation/pages/common/splash_page.dart';

// Common
import '../../presentation/pages/common/notifications_page.dart';
import '../../presentation/pages/common/profile_page.dart';
import '../../presentation/pages/common/settings_page.dart';
import '../../presentation/pages/common/notifications_center_page.dart';
import '../../presentation/pages/common/faq_page.dart';
import '../../presentation/pages/common/testimonials_page.dart';
import '../../presentation/pages/common/about_page.dart';
import '../../presentation/pages/common/blog_page.dart';
import '../../presentation/pages/common/blog_detail_page.dart';
import '../../presentation/pages/common/careers_page.dart';
import '../../presentation/pages/common/career_detail_page.dart';
import '../../presentation/pages/common/how_it_works_page.dart';
import '../../presentation/pages/common/insurance_page.dart';
import '../../presentation/pages/common/nach_mandate_page.dart';
import '../../presentation/pages/common/agreement_page.dart';
import '../../presentation/pages/common/services_directory_page.dart';
import '../../presentation/pages/common/tools_hub_page.dart';
import '../../presentation/pages/common/projects_page.dart';
import '../../presentation/pages/common/legal_documents_page.dart';
import '../../presentation/pages/common/legal_document_detail_page.dart';
import '../../presentation/pages/common/legal_document_preview_page.dart';
import '../../presentation/pages/common/document_esign_page.dart';
import '../../presentation/pages/common/document_esign_detail_page.dart';
import '../../presentation/pages/common/contact_page.dart';
import '../../presentation/pages/common/team_page.dart';
import '../../presentation/pages/common/privacy_policy_page.dart';
import '../../presentation/pages/common/privacy_data_page.dart';
import '../../presentation/pages/common/terms_conditions_page.dart';
import '../../presentation/pages/common/legal_services_page.dart';
import '../../presentation/pages/common/disclaimer_page.dart';
import '../../presentation/pages/common/cancellation_policy_page.dart';
import '../../presentation/pages/common/construction_services_page.dart';
import '../../presentation/pages/common/interior_design_page.dart';
import '../../presentation/pages/common/document_gallery_page.dart';
import '../../presentation/pages/common/vastu_page.dart';
import '../../presentation/pages/common/whatsapp_templates_page.dart';
import '../../presentation/pages/common/buy_page.dart';
import '../../presentation/pages/common/sell_page.dart';
import '../../presentation/pages/common/resell_properties_page.dart';
import '../../presentation/pages/common/rent_page.dart';
import '../../presentation/pages/common/invest_page.dart';
import '../../presentation/pages/common/gallery_page.dart';
import '../../presentation/pages/customer/investment_plans_page.dart';
import '../../presentation/pages/customer/investment_form_page.dart';
import '../../presentation/pages/customer/customer_investments_page.dart';
import '../../presentation/pages/common/welcome_screen_page.dart';
import '../../presentation/pages/common/inbox_page.dart';
import '../../presentation/pages/common/chat_detail_page.dart';
import '../../presentation/pages/customer/payment_history_page.dart';

// Customer Features
import '../../presentation/pages/customer/saved_searches_page.dart';
import '../../presentation/pages/customer/property_alerts_page.dart';
import '../../presentation/pages/property/comparison_page.dart';
import '../../presentation/pages/customer/referral_page.dart';
import '../../presentation/pages/customer/language_page.dart';
import '../../presentation/pages/customer/support_tickets_page.dart';
import '../../presentation/pages/customer/user_agreements_page.dart';
import '../../presentation/pages/customer/agreement_detail_page.dart';

// Tools
import '../../presentation/pages/tools/stamp_duty_calculator_page.dart';
import '../../presentation/pages/tools/plot_converter_page.dart';
import '../../presentation/pages/tools/capital_gains_page.dart';
import '../../presentation/pages/tools/property_appreciation_page.dart';
import '../../presentation/pages/tools/construction_cost_page.dart';
import '../../presentation/pages/tools/rental_yield_page.dart';
import '../../presentation/pages/tools/rent_vs_buy_page.dart';
import '../../presentation/pages/tools/property_tax_page.dart';
import '../../presentation/pages/tools/sip_vs_realestate_page.dart';
import '../../presentation/pages/tools/gst_calculator_page.dart';
import '../../presentation/pages/tools/rera_lookup_page.dart';
import '../../presentation/pages/tools/title_protection_page.dart';
import '../../presentation/pages/tools/property_verification_page.dart';
import '../../presentation/pages/tools/investment_calculator_page.dart';
import '../../presentation/pages/tools/neighborhood_page.dart';
import '../../presentation/pages/tools/virtual_tour_page.dart';
import '../../presentation/pages/tools/quick_send_page.dart';
import '../../presentation/pages/tools/news_page.dart';
import '../../presentation/pages/common/colony_health_page.dart';

// Customer Shell
import '../../presentation/pages/customer/customer_shell.dart';
import '../../presentation/pages/associate/associate_shell.dart';
import '../../presentation/pages/agent/agent_shell.dart';

// Tools
import '../../presentation/pages/tools/emi_calculator_page.dart';
import '../../presentation/pages/tools/home_loan_eligibility_page.dart';
import '../../presentation/pages/tools/property_valuation_page.dart' as tools_pv;
import '../../presentation/pages/tools/site_visit_scheduler_page.dart';
import '../../presentation/pages/tools/my_site_visits_page.dart';
import '../../presentation/pages/tools/map_view_page.dart';
import '../../presentation/pages/tools/live_chat_page.dart';

// AI
import '../../presentation/pages/ai/advanced_ai_chat_page.dart';
import '../../presentation/pages/ai/ai_agent_dashboard_page.dart';
import '../../presentation/pages/ai/ai_chatbot_page.dart';
import '../../presentation/pages/ai/property_valuation_page.dart';
import '../../presentation/pages/ai/rag_chat_page.dart';
import '../../presentation/pages/ai/smart_routing_page.dart';
import '../../presentation/pages/ai/email_classification_page.dart';
import '../../presentation/pages/ai/document_scanner_page.dart';
import '../../presentation/pages/ai/voice_call_page.dart';
import '../../presentation/pages/common/qr_scanner_page.dart';

// Payment
import '../../presentation/pages/payment/payment_page.dart';

// Associate
import '../../presentation/pages/associate/associate_dashboard_page.dart';
import '../../presentation/pages/associate/associate_my_customers_page.dart';
import '../../presentation/pages/associate/associate_rewards_page.dart';
import '../../presentation/pages/associate/associate_commission_disputes_page.dart';
import '../../presentation/pages/associate/associate_allowances_page.dart';
import '../../presentation/pages/associate/associate_call_recordings_page.dart';
import '../../presentation/pages/associate/associate_workflows_page.dart';
import '../../presentation/pages/associate/associate_payment_history_page.dart';
import '../../presentation/pages/associate/leads_page.dart';
import '../../presentation/pages/customer/booking_page.dart';
import '../../presentation/pages/associate/offline_booking_page.dart';
import '../../presentation/pages/associate/commission_page.dart';
import '../../presentation/pages/associate/payout_page.dart';
import '../../presentation/pages/associate/my_team_page.dart';
import '../../presentation/pages/associate/genealogy_page.dart';
import '../../presentation/pages/associate/associate_emi_tracker_page.dart';
import '../../presentation/pages/associate/associate_offers_page.dart';
import '../../presentation/pages/associate/marketing_hub_page.dart';
import '../../presentation/pages/associate/associate_customer_documents_page.dart';
import '../../presentation/pages/associate/associate_complaints_page.dart';

// Agent
import '../../presentation/pages/agent/agent_dashboard_page.dart';
import '../../presentation/pages/agent/lead_kanban_page.dart';
import '../../presentation/pages/agent/deal_pipeline_page.dart';
import '../../presentation/pages/agent/commission_approval_page.dart';
import '../../presentation/pages/agent/agent_crm_page.dart';
import '../../presentation/pages/agent/lead_create_page.dart';
import '../../presentation/pages/agent/agent_analytics_page.dart';
import '../../presentation/pages/agent/agent_bookings_page.dart';
import '../../presentation/pages/agent/agent_documents_page.dart';
import '../../presentation/pages/agent/agent_lead_to_cash_page.dart';
import '../../presentation/pages/agent/agent_heatmap_page.dart';
import '../../presentation/pages/agent/agent_commission_forecast_page.dart';
import '../../presentation/pages/agent/agent_follow_ups_page.dart';
import '../../presentation/pages/agent/agent_lead_detail_page.dart';
import '../../presentation/pages/agent/agent_properties_page.dart';
import '../../presentation/pages/agent/agent_site_visits_page.dart';
import '../../presentation/pages/agent/agent_my_team_page.dart';
import '../../presentation/pages/agent/agent_rank_progress_page.dart';
import '../../presentation/pages/agent/agent_offers_page.dart';
import '../../presentation/pages/agent/agent_salary_page.dart';

// Employee
import '../../presentation/pages/employee/employee_shell.dart';
import '../../presentation/pages/employee/employee_dashboard_page.dart';
import '../../presentation/pages/employee/employee_tasks_page.dart';
import '../../presentation/pages/employee/employee_site_visits_page.dart';
import '../../presentation/pages/employee/check_in_page.dart';
import '../../presentation/pages/employee/employee_profile_page.dart';
import '../../presentation/pages/employee/employee_crm_page.dart';
import '../../presentation/pages/employee/employee_attendance_history_page.dart';
import '../../presentation/pages/employee/employee_payslips_page.dart';
import '../../presentation/pages/employee/employee_leave_page.dart';
import '../../presentation/pages/employee/employee_team_attendance_page.dart';
import '../../presentation/pages/employee/employee_reimbursements_page.dart';
import '../../presentation/pages/employee/self_service/self_service_hub_page.dart';
import '../../presentation/pages/employee/self_service/announcements_page.dart';
import '../../presentation/pages/employee/self_service/advances_page.dart';
import '../../presentation/pages/employee/self_service/expenses_page.dart';
import '../../presentation/pages/employee/self_service/overtime_page.dart';
import '../../presentation/pages/employee/self_service/encashment_page.dart';
import '../../presentation/pages/employee/self_service/performance_page.dart';
import '../../presentation/pages/employee/self_service/holidays_page.dart';
import '../../presentation/pages/employee/self_service/shift_swaps_page.dart';
import '../../presentation/pages/employee/self_service/helpdesk_page.dart';
import '../../presentation/pages/employee/self_service/grievances_page.dart';
import '../../presentation/pages/employee/self_service/training_page.dart';
import '../../presentation/pages/employee/self_service/assets_page.dart';
import '../../presentation/pages/employee/self_service/tax_regime_page.dart';
import '../../presentation/pages/employee/self_service/investment_declaration_page.dart';
import '../../presentation/pages/employee/self_service/form16_page.dart';

// Admin
import '../../presentation/pages/admin/admin_shell.dart';
import '../../presentation/pages/admin/admin_dashboard_page.dart';
import '../../presentation/pages/admin/crm_page.dart';
import '../../presentation/pages/admin/booking_approvals_page.dart';
import '../../presentation/pages/admin/sponsor_change_admin_page.dart';
import '../../presentation/pages/admin/payout_requests_admin_page.dart';
import '../../presentation/pages/admin/inquiries_admin_page.dart';
import '../../presentation/pages/admin/kyc_admin_page.dart';
import '../../presentation/pages/admin/assignment_approvals_admin_page.dart';
import '../../presentation/pages/admin/legal_approvals_admin_page.dart';
import '../../presentation/pages/admin/department_requests_admin_page.dart';
import '../../presentation/pages/admin/job_applications_admin_page.dart';
import '../../presentation/pages/admin/disbursements_admin_page.dart';
import '../../presentation/pages/admin/leave_requests_admin_page.dart';
import '../../presentation/pages/admin/support_tickets_admin_page.dart';
import '../../presentation/pages/admin/expense_claims_admin_page.dart';
import '../../presentation/pages/admin/salary_advances_admin_page.dart';
import '../../presentation/pages/admin/overtime_requests_admin_page.dart';
import '../../presentation/pages/admin/legal_disputes_admin_page.dart';
import '../../presentation/pages/admin/grievances_admin_page.dart';
import '../../presentation/pages/admin/commission_recalculations_admin_page.dart';
import '../../presentation/pages/admin/noc_registry_admin_page.dart';
import '../../presentation/pages/admin/legal_enquiries_admin_page.dart';
import '../../presentation/pages/admin/user_properties_admin_page.dart';
import '../../presentation/pages/admin/service_enquiries_admin_page.dart';
import '../../presentation/pages/admin/possession_admin_page.dart';
import '../../presentation/pages/admin/content_moderation_admin_page.dart';
import '../../presentation/pages/admin/agreements_admin_page.dart';
import '../../presentation/pages/admin/service_desk_admin_page.dart';
import '../../presentation/pages/admin/admin_site_visits_page.dart';
import '../../presentation/pages/admin/user_management_page.dart';
import '../../presentation/pages/admin/reports_page.dart';
import '../../presentation/pages/admin/colony_management_page.dart';
import '../../presentation/pages/admin/plot_management_page.dart';
import '../../presentation/pages/admin/employee_management_page.dart';
import '../../presentation/pages/admin/commission_approvals_page.dart';
import '../../presentation/pages/admin/accounts_page.dart';
import '../../presentation/pages/admin/work_zones_page.dart';
import '../../presentation/pages/admin/analytics_dashboard_page.dart';
import '../../presentation/pages/admin/campaign_management_page.dart';
import '../../presentation/pages/admin/bulk_marketing_page.dart';
import '../../presentation/pages/admin/admin_tools_page.dart';
import '../../presentation/pages/admin/dev_tools_page.dart';
import '../../presentation/pages/admin/module_engine/admin_module_list_page.dart';
import '../../presentation/pages/admin/module_engine/admin_module_detail_page.dart';
import '../../presentation/pages/admin/module_engine/admin_module_directory_page.dart';
import '../../presentation/pages/admin/module_engine/admin_module_form_page.dart';
import '../../presentation/pages/admin/module_engine/admin_global_search_page.dart';
import '../../presentation/pages/admin/module_engine/admin_section_hub_page.dart';
import '../../presentation/pages/admin/module_engine/admin_user_create_page.dart';

// MLM
import '../../presentation/pages/mlm/mlm_dashboard_page.dart';

// Orphaned pages (wired in Session 52)
import '../../presentation/pages/properties/sell_property_page.dart';
import '../../presentation/pages/voice/voice_to_lead_page.dart';
import '../../presentation/pages/mlm/document_locker_page.dart';
import '../../presentation/pages/mlm/incentive_dashboard_page.dart';
import '../../presentation/pages/receipt/receipt_view_page.dart';
import '../../presentation/pages/site_visit/site_visit_page.dart';
import '../../presentation/pages/telecaller/telecaller_dashboard_page.dart';
import '../../presentation/pages/telecaller/auto_dialer_dashboard_page.dart';
import '../../presentation/pages/telecaller/templates_page.dart';
import '../../presentation/pages/telecaller/bulk_operations_page.dart';
import '../../presentation/pages/telecaller/voice_call_page.dart' as tele_voice;

// Phase 6 — Demand Letters & Construction
import '../../presentation/pages/customer/demand_letters_page.dart';
import '../../presentation/pages/admin/colony_progress_page.dart';
import '../../presentation/pages/admin/material_inventory_page.dart';

// Wallet Activation & Referral Earnings
import '../../presentation/pages/customer/wallet_activation_page.dart';
import '../../presentation/pages/customer/referral_earnings_page.dart';
import '../../presentation/pages/customer/offers_page.dart';

// Township Operations & Customer Features
import '../../presentation/pages/customer/maintenance_dues_page.dart';
import '../../presentation/pages/customer/township_grievances_page.dart';
import '../../presentation/pages/customer/book_site_visit_page.dart';
import '../../presentation/pages/customer/township_operations_page.dart';
import '../../presentation/pages/customer/township_utility_detail_page.dart';
import '../../presentation/pages/customer/registry_appointments_page.dart';
import '../../presentation/pages/customer/registry_appointment_slip_page.dart';
import '../../presentation/pages/customer/solar_subsidy_page.dart';

// Web Parity Pages (Customer & Associate)
import '../../presentation/pages/customer/customer_passbook_page.dart';
import '../../presentation/pages/customer/customer_followups_page.dart';
import '../../presentation/pages/customer/customer_booking_detail_page.dart';
import '../../presentation/pages/customer/customer_construction_track_page.dart';
import '../../presentation/pages/customer/customer_snagging_page.dart';
import '../../presentation/pages/customer/customer_transactions_page.dart';
import '../../presentation/pages/customer/become_associate_page.dart';
import '../../presentation/pages/customer/pmay_checker_page.dart';
import '../../presentation/pages/customer/customer_nominee_sheet_page.dart';
import '../../presentation/pages/customer/customer_insurance_claims_page.dart';
import '../../presentation/pages/customer/customer_dues_page.dart';
import '../../presentation/pages/customer/prepayment_calculator_page.dart';
import '../../presentation/pages/common/wallet_hub_page.dart';
import '../../presentation/pages/common/bank_accounts_page.dart';
import '../../presentation/pages/common/two_factor_page.dart';
import '../../presentation/pages/common/leaderboard_page.dart';
import '../../presentation/pages/customer/plot_transfers_page.dart';
import '../../presentation/pages/customer/loan_foreclosure_page.dart';
import '../../presentation/pages/customer/nri_desk_page.dart';
import '../../presentation/pages/customer/customer_journey_page.dart';
import '../../presentation/pages/associate/associate_id_card_page.dart';
import '../../presentation/pages/associate/change_sponsor_page.dart';
import '../../presentation/pages/associate/associate_posters_page.dart';
import '../../presentation/pages/associate/associate_tds_page.dart';
import '../../presentation/pages/associate/associate_bonanza_page.dart';
import '../../presentation/pages/agent/agent_collection_page.dart';

// Deep Scan Feature Desks (Registry, Drone Timelapse, Allotments, Advances, Dossier, Alerts, Drawer)
import '../../presentation/pages/customer/registry_desk_page.dart';
import '../../presentation/pages/customer/colony_timelapse_page.dart';
import '../../presentation/pages/customer/allotment_acceptance_page.dart';
import '../../presentation/pages/associate/associate_advances_page.dart';
import '../../presentation/pages/associate/associate_documents_page.dart';
import '../../presentation/pages/customer/notification_preferences_page.dart';
import '../../presentation/pages/agent/cash_drawer_page.dart';
import '../../presentation/pages/property/property_auctions_page.dart';
import '../../presentation/pages/customer/farmer_desk_page.dart';
import '../../presentation/pages/customer/meeting_scheduler_page.dart';
import '../../presentation/pages/common/public_verify_page.dart';

// User model
import '../../data/models/user_model.dart';

// Orphaned pages wired this session
import '../../presentation/pages/ar/ar_plot_overlay_page.dart';
import '../../presentation/pages/mlm/auto_payout_page.dart';

import '../../presentation/pages/emi/emi_collection_page.dart';
import '../../presentation/pages/leads/lead_list_page.dart';
import '../../presentation/pages/property/listing_packages_page.dart';
import '../../presentation/pages/property/my_listings_page.dart';
import '../../presentation/pages/properties/property_list_page.dart';
import '../../presentation/pages/properties/property_swipe_page.dart';


/// Global auth state bridge — ValueNotifier avoids Riverpod ↔ InheritedModel conflict in GoRouter redirect
class AuthBridge {
  AuthBridge._();
  static final AuthBridge instance = AuthBridge._();
  final ValueNotifier<User?> currentUser = ValueNotifier<User?>(null);
}

/// Matches a route prefix with an exact-or-slash boundary
/// ('/admin' matches '/admin' and '/admin/crm', but not '/administrator').
bool _pathMatches(String uri, List<String> prefixes) =>
    prefixes.any((p) => uri == p || uri.startsWith('$p/'));

/// Associate equivalent of an agent URL, or null.
///
/// Associates and agents share most desks but the router guards are separate,
/// so an agent deep link (e.g. a lead notification) would dead-end an
/// associate on the access-denied page. Map the ones with a real equivalent.
String? associateEquivalentFor(String uri) {
  const equivalents = {
    '/agent/leads': '/associate/leads',
    '/agent/follow-ups': '/associate/follow-ups',
    '/agent/my-team': '/associate/my-team',
    '/agent/site-visits': '/associate/site-visits',
    '/agent/documents': '/associate-documents',
    '/agent/rank-progress': '/associate/rank-progress',
    '/agent/wallet': '/associate/wallet',
    '/agent/bookings': '/associate/bookings',
  };
  return equivalents[uri] ??
      equivalents.entries
          .where((e) => uri.startsWith('${e.key}/'))
          .map((e) => e.value)
          .firstOrNull;
}

/// Global router instance — NOT a Riverpod Provider to avoid InheritedModel assertion
GoRouter? _globalRouter;

/// Tracks PopupRoute (dialog / bottom sheet / menu) pushes so global floating
/// overlays never paint above an open modal. Registered directly in the
/// GoRouter constructor below — post-hoc `router.observers.add()` did not
/// take effect, which is why the AI FAB kept painting over dialogs.
final ValueNotifier<int> fabRouteTick = ValueNotifier<int>(0);
final FabRouteObserver fabRouteObserver = FabRouteObserver();

class FabRouteObserver extends NavigatorObserver {
  int popupCount = 0;

  void _track(Route<dynamic>? route, {required bool pushed}) {
    if (route is PopupRoute<dynamic>) {
      popupCount = (popupCount + (pushed ? 1 : -1)).clamp(0, 100);
    }
    // Defer notifier update: observer callbacks can fire during build/layout.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      fabRouteTick.value++;
    });
  }

  @override
  void didPush(Route<dynamic> route, Route<dynamic>? previousRoute) =>
      _track(route, pushed: true);

  @override
  void didPop(Route<dynamic> route, Route<dynamic>? previousRoute) =>
      _track(route, pushed: false);

  @override
  void didRemove(Route<dynamic> route, Route<dynamic>? previousRoute) =>
      _track(route, pushed: false);

  @override
  void didReplace({Route<dynamic>? newRoute, Route<dynamic>? oldRoute}) {
    _track(oldRoute, pushed: false);
    _track(newRoute, pushed: true);
  }
}

GoRouter getRouter() {
  _globalRouter ??= createRouter();
  return _globalRouter!;
}

void refreshRouter() {
  _globalRouter = createRouter();
}

/// Centralized logout — clears everything and navigates to /login.
/// Pass BuildContext + optional WidgetRef to clear Riverpod state too.
Future<void> appLogout(BuildContext context, [dynamic ref]) async {
  try {
    // Clear Riverpod auth state (full token + DB cleanup)
    if (ref != null) {
      await ref.read(authProvider.notifier).logout();
    }
  } catch (_) {}
  // Clear GoRouter auth bridge
  AuthBridge.instance.currentUser.value = null;
  // Navigate to login (replaces entire nav stack)
  if (context.mounted) {
    context.go('/login');
  }
}

GoRouter createRouter() {
  final router = GoRouter(
    initialLocation: '/splash',
    redirect: (context, state) {
      // External deep links arrive as full URIs (apsdreamhome://host/path or
      // https://apsdreamhome.com/path). GoRouter would try to match the raw
      // URI and land on the error page — translate to an in-app path first,
      // then let the normal guards below judge staff prefixes.
      if (state.uri.scheme == 'apsdreamhome' || state.uri.scheme == 'https') {
        final mapped = DeepLinkService.parseRoute(state.uri.toString());
        if (mapped != null) return mapped;
        final host = state.uri.host.toLowerCase();
        final segs = <String>[
          if (host.isNotEmpty) host,
          ...state.uri.pathSegments.where((s) => s.isNotEmpty),
        ];
        if (segs.isNotEmpty &&
            const ['admin', 'agent', 'associate', 'employee'].contains(segs.first)) {
          return '/${segs.join('/')}';
        }
        return '/home';
      }

      final authUser = AuthBridge.instance.currentUser.value;
      final isAuthenticated = authUser != null;
      final uri = state.uri.path; // path only - query strings must not break route classification

      // Auth pages
      final isLoginPage = uri == '/login';
      final isRegisterPage = uri == '/register';
      final isForgotPassword = uri.startsWith('/forgot-password');
      final isOtp = uri.startsWith('/otp');

      // Public pages — accessible without login
      final isSplash = uri == '/splash';
      final isHomePage = uri == '/home';
      final isColonies = uri == '/colonies';
      final isColonyHealth = uri == '/colony-health';
      final isColonyDetail = uri.startsWith('/colony-detail');
      final isColonyPlots = uri.startsWith('/colony-plots');
      final isPlots = uri == '/plots';
      final isPlotDetail = uri.startsWith('/plot-detail');
      final isProperties = uri == '/properties';
      final isPropertyDetail = uri.startsWith('/property-detail');
      final isPropertyGallery = uri.startsWith('/property-gallery');
      final isEmiCalc = uri == '/emi-calculator';
      final isValuation = uri == '/property-valuation';
      final isSiteVisit = uri == '/site-visit';
      final isMap = uri == '/map';
      final isLiveChat = uri == '/live-chat';
      final isAiChat = uri == '/ai-chat';
      final isAiAgent = uri == '/ai-agent';
      final isHowItWorks = uri == '/how-it-works';
      final isInsurance = uri == '/insurance';
      final isNachMandate = uri == '/nach-mandate';
      final isAgreements = uri == '/agreements';
      final isServices = uri == '/services';
      final isToolsHub = uri == '/tools-hub';
      // QR scanner is reachable from the public Tools Hub, so guests
      // must be able to open it too (scanning itself needs no account;
      // targets it opens guard themselves). Without this, guests were
      // bounced to login from an otherwise public hub (device-verified).
      final isQrScanner = uri == '/qr-scanner';
      final isProjects = uri == '/projects';
      final isHomeLoanEligibility = uri == '/home-loan-eligibility';
      final isBlog = uri == '/blog';
      final isBlogDetail = uri.startsWith('/blog/');
      final isLegalDocs = uri == '/legal-documents';
      final isLegalDocDetail = uri.startsWith('/legal-documents/');
      final isDocEsign = uri == '/document-esign';
      final isDocEsignDetail = uri.startsWith('/document-esign/');
      final isContact = uri == '/contact';
      final isTeam = uri == '/team';
      final isPrivacy = uri == '/privacy';
      final isTerms = uri == '/terms';
      final isLegalServices = uri == '/legal/services';
      final isDisclaimer = uri == '/disclaimer';
      final isCancellationPolicy = uri == '/cancellation-policy';
      final isConstructionServices = uri == '/construction-services';
      final isInteriorDesign = uri == '/interior-design';
      final isDocumentGallery = uri == '/document-gallery';
      final isVastu = uri == '/vastu';
      final isWhatsAppTemplates = uri == '/whatsapp-templates';
      final isBuy = uri == '/buy';
      final isSell = uri == '/sell';
      final isResellProperties = uri == '/resell-properties';
      final isRent = uri == '/rent';
      final isInvest = uri == '/invest';
      final isGallery = uri == '/gallery';
      final isCapitalGains = uri == '/capital-gains-calculator';
      final isPropertyAppreciation = uri == '/property-appreciation-calculator';
      final isConstructionCost = uri == '/construction-cost-estimator';
      final isRentalYield = uri == '/rental-yield-calculator';
      final isRentVsBuy = uri == '/rent-vs-buy';
      final isPropertyTax = uri == '/property-tax-calculator';
      final isSipVsRealestate = uri == '/sip-vs-realestate';
      final isGst = uri == '/gst-calculator';
      final isReraLookup = uri == '/rera-lookup';
      final isTitleProtection = uri == '/title-protection';
      final isPropertyVerification = uri == '/property-verification';
      final isInvestmentCalculator = uri == '/investment-calculator';
      final isNeighborhood = uri == '/neighborhood';
      final isVirtualTour = uri == '/virtual-tour';
      final isNews = uri == '/news';
      final isWelcome = uri == '/welcome';
      final isAccessDenied = uri == '/access-denied';
      final isSellProperty = uri == '/sell-property';
      final isFaq = uri == '/faq';
      final isAbout = uri == '/about';
      final isCareers = uri == '/careers' || uri.startsWith('/careers/');
      final isTestimonials = uri == '/testimonials';
      final isStampDuty = uri == '/stamp-duty-calculator';
      final isPlotConverter = uri == '/plot-converter';
      final isCompare = uri == '/compare';
      final isNriDesk = uri == '/nri-desk';
      final isAuctions = uri == '/property-auctions';
      final isFarmerDesk = uri == '/farmer-desk';
      final isMeetingScheduler = uri == '/meeting-scheduler';
      final isColonyTimelapse = uri == '/colony-timelapse';
      final isSolarSubsidy = uri == '/solar-subsidy';
      final isTownshipOps = uri == '/township-operations' || uri.startsWith('/township-operations/');
      final isFreeCarSiteVisit = uri == '/book-site-visit';

final isPublicRoute =
          isSplash ||
          isNriDesk ||
          isAuctions ||
          isFarmerDesk ||
          isMeetingScheduler ||
          isColonyTimelapse ||
          isSolarSubsidy ||
          isTownshipOps ||
          isFreeCarSiteVisit ||

          isLoginPage ||
          isRegisterPage ||
          isForgotPassword ||
          isOtp ||
          isHomePage ||
          isColonies ||
          isColonyHealth ||
          isColonyDetail ||
          isColonyPlots ||
          isPlots ||
          isPlotDetail ||
          isProperties ||
          isPropertyDetail ||
          isPropertyGallery ||
          isEmiCalc ||
          isValuation ||
          isSiteVisit ||
          isMap ||
          isLiveChat ||
          isAiChat ||
          isAiAgent ||
          isHowItWorks ||
          isInsurance ||
          isNachMandate ||
          isAgreements ||
          isServices ||
          isToolsHub ||
          isQrScanner ||
          isProjects ||
          isHomeLoanEligibility ||
          isContact ||
          isTeam ||
          isPrivacy ||
          isTerms ||
          isLegalServices ||
isDisclaimer ||
            isCancellationPolicy ||
            isConstructionServices ||
            isInteriorDesign ||
            isDocumentGallery ||
            isVastu ||
            isWhatsAppTemplates ||
            isBuy ||
          isSell ||
          isResellProperties ||
          isRent ||
          isInvest ||
          isGallery ||
          isCapitalGains ||
          isPropertyAppreciation ||
          isConstructionCost ||
          isRentalYield ||
          isRentVsBuy ||
          isPropertyTax ||
          isSipVsRealestate ||
          isGst ||
          isBlog ||
          isBlogDetail ||
          isReraLookup ||
          isTitleProtection ||
          isPropertyVerification ||
          isInvestmentCalculator ||
          isNeighborhood ||
          isVirtualTour ||
          isNews ||
          isWelcome ||
          isAccessDenied ||
          isSellProperty ||
          isLegalDocs ||
          isLegalDocDetail ||
          isFaq ||
          isAbout ||
          isCareers ||
          isTestimonials ||
          isStampDuty ||
          isPlotConverter ||
          isCompare ||
          isDocEsign ||
          isDocEsignDetail;

      // Allow all public and auth routes
      if (isPublicRoute) {
        // If logged in and on splash, redirect to role home
        if (isAuthenticated && isSplash) {
          return defaultRouteForRole(authUser);
        }
        // If logged in and on login/register, redirect to role home
        if (isAuthenticated && (isLoginPage || isRegisterPage)) {
          return defaultRouteForRole(authUser);
        }
        return null;
      }

      // Protected routes - redirect to login if not authenticated
      if (!isAuthenticated) {
        return '/login';
      }

      // Role-prefix guard - an authenticated role cannot open another role's
      // area by typing the URL directly (e.g. a customer hitting /associate/*).
      // Admins keep access to every area they manage.
      // Forbidden areas land on an honest access-denied page (previously
      // these redirects rendered a blank shell body — a dead end).
      if (_pathMatches(uri, const ['/admin']) && !authUser.isAdmin) {
        return '/access-denied?from=${Uri.encodeComponent(uri)}';
      }
      // Associates who land on an agent URL (e.g. a lead notification deep
      // link) get their equivalent associate screen instead of a dead end.
      if (_pathMatches(uri, const ['/agent']) && authUser.isAssociate) {
        final equivalent = associateEquivalentFor(uri);
        if (equivalent != null) return equivalent;
      }
      if (_pathMatches(uri, const ['/agent']) &&
          !(authUser.isAgent || authUser.isAdmin)) {
        return '/access-denied?from=${Uri.encodeComponent(uri)}';
      }
      if (_pathMatches(uri, const ['/associate']) &&
          !(authUser.isAssociate || authUser.isAgent || authUser.isAdmin)) {
        return '/access-denied?from=${Uri.encodeComponent(uri)}';
      }
      if (_pathMatches(uri, const ['/employee']) &&
          !(authUser.isEmployee || authUser.isAdmin)) {
        return '/access-denied?from=${Uri.encodeComponent(uri)}';
      }
      if (_pathMatches(uri, const ['/telecaller', '/auto-dialer']) &&
          !(authUser.isTelecaller || authUser.isAdmin)) {
        return '/access-denied?from=${Uri.encodeComponent(uri)}';
      }
      if (uri == '/customer-dashboard' &&
          !(authUser.isCustomer || authUser.isAdmin)) {
        return '/access-denied?from=${Uri.encodeComponent(uri)}';
      }

      return null;
    },
    routes: [
      // ─── Splash ───
      GoRoute(path: '/splash', builder: (context, state) => const SplashPage()),
      // Root: several pages navigate "home" with go('/'), which had no route
      // (go_router error page). Send each user to their own home instead.
      GoRoute(
        path: '/',
        redirect: (context, state) =>
            defaultRouteForRole(AuthBridge.instance.currentUser.value),
      ),

      // ─── Access denied (role guard landing — honest, never blank) ───
      GoRoute(
        path: '/access-denied',
        builder: (context, state) => AccessDeniedPage(
          fromSection: state.uri.queryParameters['from'],
        ),
      ),

      // ─── Public Routes ───
      GoRoute(
        path: '/how-it-works',
        builder: (context, state) => const HowItWorksPage(),
      ),
      GoRoute(
        path: '/insurance',
        builder: (context, state) => const InsurancePage(),
      ),
      GoRoute(
        path: '/nach-mandate',
        builder: (context, state) => const NACHMandatePage(),
      ),
      GoRoute(
        path: '/agreements',
        builder: (context, state) => const AgreementPage(),
      ),
      GoRoute(
        path: '/services',
        builder: (context, state) => const ServicesDirectoryPage(),
      ),
      GoRoute(
        path: '/tools-hub',
        builder: (context, state) => const ToolsHubPage(),
      ),
      // S846 — user-confirmed one-tap hand-off to the phone's own SMS/WA apps.
      GoRoute(
        path: '/quick-send',
        builder: (context, state) => QuickSendPage(
          initialPhone: state.uri.queryParameters['phone'],
          initialMessage: state.uri.queryParameters['message'],
        ),
      ),
      GoRoute(
        path: '/home-loan-eligibility',
        builder: (context, state) => const HomeLoanEligibilityPage(),
      ),
      GoRoute(
        path: '/projects',
        builder: (context, state) => const ProjectsPage(),
      ),
      GoRoute(
        path: '/contact',
        builder: (context, state) => const ContactPage(),
      ),
      GoRoute(path: '/team', builder: (context, state) => const TeamPage()),
      GoRoute(
        path: '/privacy',
        builder: (context, state) => const PrivacyPolicyPage(),
      ),
      GoRoute(
        path: '/privacy/data',
        builder: (context, state) => const PrivacyDataPage(),
      ),
      GoRoute(
        path: '/terms',
        builder: (context, state) => const TermsConditionsPage(),
      ),
      GoRoute(
        path: '/legal/services',
        builder: (context, state) => const LegalServicesPage(),
      ),
      GoRoute(
        path: '/disclaimer',
        builder: (context, state) => const DisclaimerPage(),
      ),
      GoRoute(
        path: '/cancellation-policy',
        builder: (context, state) => const CancellationPolicyPage(),
      ),
      GoRoute(
        path: '/construction-services',
        builder: (context, state) => const ConstructionServicesPage(),
      ),
      GoRoute(
        path: '/interior-design',
        builder: (context, state) => const InteriorDesignPage(),
      ),
      GoRoute(
        path: '/document-gallery',
        builder: (context, state) => const DocumentGalleryPage(),
      ),
      GoRoute(
        path: '/vastu',
        builder: (context, state) => const VastuPage(),
      ),
      GoRoute(
        path: '/whatsapp-templates',
        builder: (context, state) => const WhatsAppTemplatesPage(),
      ),
      GoRoute(path: '/buy', builder: (context, state) => const BuyPage()),
      GoRoute(path: '/sell', builder: (context, state) => const SellPage()),
      GoRoute(
        path: '/resell-properties',
        builder: (context, state) => const ResellPropertiesPage(),
      ),
      GoRoute(path: '/rent', builder: (context, state) => const RentPage()),
      GoRoute(path: '/invest', builder: (context, state) => const InvestPage()),
      GoRoute(
        path: '/investment-plans',
        builder: (context, state) => const InvestmentPlansPage(),
      ),
      GoRoute(
        path: '/user/investments',
        builder: (context, state) => const CustomerInvestmentsPage(),
      ),
      GoRoute(
        path: '/user/investments/new/:id',
        builder: (context, state) => InvestmentFormPage(
          planId: state.pathParameters['id']!,
        ),
      ),
      GoRoute(
        path: '/gallery',
        builder: (context, state) => const GalleryPage(),
      ),

      // ─── Auth Routes ───
      GoRoute(path: '/login', builder: (context, state) => const LoginPage()),
      GoRoute(
        path: '/register',
        builder: (context, state) => const RegisterPage(),
      ),
      GoRoute(
        path: '/forgot-password',
        builder: (context, state) => const ForgotPasswordPage(),
      ),
      // Legacy /otp deep links: the real 3-step OTP flow lives in
      // ForgotPasswordPage (send/verify/resend/reset all wired). The old
      // standalone OTPPage was a fake duplicate (verify showed
      // 'under development', resend only reset its timer) — archived.
      GoRoute(path: '/otp', redirect: (_, _) => '/forgot-password'),
      GoRoute(
        path: '/welcome',
        builder: (context, state) {
          final extra = state.extra as Map<String, dynamic>? ?? {};
          return WelcomeScreenPage(
            userName: (extra['userName'] as String?) ?? 'User',
            role: (extra['role'] as String?) ?? 'customer',
            registeredOnMobile: (extra['registeredOnMobile'] as bool?) ?? true,
          );
        },
      ),

      // ─── Customer Shell (bottom nav for authenticated customers) ───
      ShellRoute(
        builder: (context, state, child) => CustomerShell(child: child),
        routes: [
          GoRoute(
            path: '/home',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: HomePage()),
          ),
          GoRoute(
            path: '/customer-dashboard',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: CustomerDashboardPage()),
          ),
          GoRoute(
            path: '/properties',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: PropertyMarketplacePage()),
          ),
          GoRoute(
            path: '/colonies',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ColoniesPage()),
          ),
          GoRoute(
            path: '/colony-health',
            builder: (context, state) => const ColonyHealthPage(),
          ),
          GoRoute(
            path: '/plots',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: PlotsPage()),
          ),
          GoRoute(
            path: '/profile',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ProfilePage()),
          ),
          GoRoute(
            path: '/user/agreements',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: UserAgreementsPage()),
          ),
          GoRoute(
            path: '/user/agreements/:id',
            pageBuilder: (context, state) => NoTransitionPage(
              child: AgreementDetailPage(
                agreementId: state.pathParameters['id']!,
              ),
            ),
          ),
        ],
      ),

      // ─── Township Operations & Resident Services ───
      GoRoute(
        path: '/maintenance-dues',
        builder: (context, state) => const MaintenanceDuesPage(),
      ),
      GoRoute(
        path: '/township-grievances',
        builder: (context, state) => const TownshipGrievancesPage(),
      ),
      GoRoute(
        path: '/book-site-visit',
        builder: (context, state) {
          final colonyId = int.tryParse(state.uri.queryParameters['colony_id'] ?? '');
          return BookSiteVisitPage(initialColonyId: colonyId);
        },
      ),

      // ─── Township Operations & Utilities (web ERP parity) ───
      GoRoute(
        path: '/township-operations',
        builder: (context, state) => const TownshipOperationsPage(),
      ),
      GoRoute(
        path: '/township-operations/:type',
        builder: (context, state) => TownshipUtilityDetailPage(
          type: state.pathParameters['type'] ?? '',
        ),
      ),
      GoRoute(
        path: '/solar-subsidy',
        builder: (context, state) => const SolarSubsidyPage(),
      ),
      GoRoute(
        path: '/home-loan-apply',
        builder: (context, state) => const HomeLoanApplyPage(),
      ),

      // ─── Web Parity: Customer Desks ───
      GoRoute(
        path: '/wallet',
        builder: (context, state) => const WalletHubPage(
          shortcuts: [
            WalletShortcut(Icons.add_card_outlined, 'Activate', '/wallet-activation'),
            WalletShortcut(Icons.menu_book_outlined, 'Passbook', '/customer-passbook'),
            WalletShortcut(Icons.book_online_outlined, 'Bookings', '/my-bookings'),
            WalletShortcut(Icons.calculate_outlined, 'Prepay', '/prepayment-calculator'),
            WalletShortcut(Icons.account_balance_outlined, 'Bank', '/bank-accounts'),
            WalletShortcut(Icons.receipt_long_outlined, 'Txns', '/transactions'),
          ],
        ),
      ),
      GoRoute(
        path: '/bank-accounts',
        builder: (context, state) => const BankAccountsPage(),
      ),
      GoRoute(
        path: '/prepayment-calculator',
        builder: (context, state) => const PrepaymentCalculatorPage(),
      ),
      GoRoute(
        path: '/customer-followups',
        builder: (context, state) => const CustomerFollowupsPage(),
      ),
      GoRoute(
        path: '/booking-detail/:id',
        builder: (context, state) => CustomerBookingDetailPage(
          bookingId: int.tryParse(state.pathParameters['id'] ?? '') ?? 0,
        ),
      ),
      GoRoute(
        path: '/two-factor',
        builder: (context, state) => const TwoFactorPage(),
      ),
      GoRoute(
        path: '/become-associate',
        builder: (context, state) => const BecomeAssociatePage(),
      ),
      GoRoute(
        path: '/construction-track',
        builder: (context, state) => const CustomerConstructionTrackPage(),
      ),
      GoRoute(
        path: '/snagging',
        builder: (context, state) => const CustomerSnaggingPage(),
      ),
      GoRoute(
        path: '/transactions',
        builder: (context, state) => const CustomerTransactionsPage(),
      ),
      GoRoute(
        path: '/pmay-checker',
        builder: (context, state) => const PmayCheckerPage(),
      ),
      GoRoute(
        path: '/nominee-sheet',
        builder: (context, state) => const CustomerNomineeSheetPage(),
      ),
      GoRoute(
        path: '/my-dues',
        builder: (context, state) => const CustomerDuesPage(),
      ),
      GoRoute(
        path: '/insurance-claims',
        builder: (context, state) => const CustomerInsuranceClaimsPage(),
      ),
      GoRoute(
        path: '/customer-passbook',
        builder: (context, state) => const CustomerPassbookPage(),
      ),
      GoRoute(
        path: '/plot-transfers',
        builder: (context, state) => const PlotTransfersPage(),
      ),
      GoRoute(
        path: '/loan-foreclosure',
        builder: (context, state) => const LoanForeclosurePage(),
      ),
      GoRoute(
        path: '/nri-desk',
        builder: (context, state) => const NriDeskPage(),
      ),
      GoRoute(
        path: '/customer-journey/:bookingId',
        builder: (context, state) {
          // Invalid id must NOT fall back to booking 1 (another customer's
          // journey) — 0 makes the provider surface an honest error.
          final bookingId = int.tryParse(state.pathParameters['bookingId'] ?? '') ?? 0;
          return CustomerJourneyPage(bookingId: bookingId);
        },
      ),
      GoRoute(
        path: '/registry-appointments',
        builder: (context, state) => const RegistryAppointmentsPage(),
      ),
      GoRoute(
        path: '/registry-appointments/:id/slip',
        builder: (context, state) => RegistryAppointmentSlipPage(
          appointmentId: state.pathParameters['id'] ?? '',
        ),
      ),

      // ─── Web Parity: Associate & Agent Tools ───
      GoRoute(
        path: '/associate/id-card',
        builder: (context, state) => const AssociateIdCardPage(),
      ),
      GoRoute(
        path: '/associate/marketing-posters',
        builder: (context, state) => const AssociatePostersPage(),
      ),
      GoRoute(
        path: '/associate/tds',
        builder: (context, state) => const AssociateTdsPage(),
      ),
      GoRoute(
        path: '/associate/bonanza-races',
        builder: (context, state) => const AssociateBonanzaPage(),
      ),
      GoRoute(
        path: '/agent/collections',
        builder: (context, state) => const AgentCollectionPage(),
      ),
      GoRoute(
        path: '/agent-collection',
        builder: (context, state) => const AgentCollectionPage(),
      ),
      GoRoute(
        path: '/associate-id-card',
        builder: (context, state) => const AssociateIdCardPage(),
      ),
      GoRoute(
        path: '/associate-posters',
        builder: (context, state) => const AssociatePostersPage(),
      ),
      GoRoute(
        path: '/associate-tds',
        builder: (context, state) => const AssociateTdsPage(),
      ),
      GoRoute(
        path: '/associate-bonanza',
        builder: (context, state) => const AssociateBonanzaPage(),
      ),

      // ─── Deep Scan: Registry Desk, Drone Timelapse, Allotments, Advances, Dossier, Alerts, Drawer ───
      GoRoute(
        path: '/registry-desk',
        builder: (context, state) => const RegistryDeskPage(),
      ),
      GoRoute(
        path: '/colony-timelapse',
        builder: (context, state) {
          final id = int.tryParse(state.uri.queryParameters['colony_id'] ?? '') ?? 1;
          return ColonyTimelapsePage(colonyId: id);
        },
      ),
      GoRoute(
        path: '/allotment-acceptance',
        builder: (context, state) => const AllotmentAcceptancePage(),
      ),
      GoRoute(
        path: '/associate-advances',
        builder: (context, state) => const AssociateAdvancesPage(),
      ),
      GoRoute(
        path: '/associate-documents',
        builder: (context, state) => const AssociateDocumentsPage(),
      ),
      GoRoute(
        path: '/notification-preferences',
        builder: (context, state) => const NotificationPreferencesPage(),
      ),
      GoRoute(
        path: '/cash-drawer',
        builder: (context, state) => const CashDrawerPage(),
      ),


      // ─── Customer Detail Routes (full-screen, with slide-up transition) ───
      // Direct-from-owner verified listing detail
      GoRoute(
        path: '/owner-property/:listingId',
        pageBuilder: (context, state) {
          final id = int.tryParse(state.pathParameters['listingId'] ?? '') ?? 0;
          return CustomTransitionPage<void>(
            child: OwnerPropertyDetailPage(listingId: id),
            transitionsBuilder:
                (context, animation, secondaryAnimation, child) {
                  return FadeTransition(
                    opacity: CurvedAnimation(
                      parent: animation,
                      curve: Curves.easeOut,
                    ),
                    child: child,
                  );
                },
          );
        },
      ),
      GoRoute(
        path: '/property-detail/:propertyId',
        pageBuilder: (context, state) {
          final extra = state.extra as Map<String, dynamic>?;
          return CustomTransitionPage<void>(
            child: PropertyDetailPage(
              propertyId: state.pathParameters['propertyId']!,
              // extra may come from FCM data (all values are Strings) —
              // never force-cast, parse leniently.
              title: extra?['title']?.toString() ?? '',
              price: double.tryParse('${extra?['price'] ?? ''}') ?? 0,
              location: extra?['location']?.toString() ?? '',
              area: double.tryParse('${extra?['area'] ?? ''}') ?? 0,
              type: extra?['type']?.toString() ?? '',
              description: extra?['description']?.toString() ?? '',
              image: extra?['image']?.toString() ?? '',
              images: extra?['images'] is List
                  ? (extra!['images'] as List).map((e) => e.toString()).toList()
                  : [],
            ),
            transitionsBuilder:
                (context, animation, secondaryAnimation, child) {
                  return FadeTransition(
                    opacity: CurvedAnimation(
                      parent: animation,
                      curve: Curves.easeOut,
                    ),
                    child: SlideTransition(
                      position:
                          Tween<Offset>(
                            begin: const Offset(0, 0.05),
                            end: Offset.zero,
                          ).animate(
                            CurvedAnimation(
                              parent: animation,
                              curve: Curves.easeOutCubic,
                            ),
                          ),
                      child: child,
                    ),
                  );
                },
          );
        },
      ),

      // ─── Property Gallery ───
      GoRoute(
        path: '/property-gallery/:propertyId',
        pageBuilder: (context, state) {
          final extra = state.extra as Map<String, dynamic>?;
          return CustomTransitionPage<void>(
            child: PropertyGalleryPage(
              propertyId: state.pathParameters['propertyId']!,
              title: extra?['title'] as String? ?? 'Gallery',
            ),
            transitionsBuilder:
                (context, animation, secondaryAnimation, child) {
              return FadeTransition(
                opacity: CurvedAnimation(
                  parent: animation,
                  curve: Curves.easeOut,
                ),
                child: child,
              );
            },
          );
        },
      ),

      GoRoute(
        path: '/colony-detail/:colonyId',
        pageBuilder: (context, state) {
          return CustomTransitionPage<void>(
            child: ColonyDetailPage(
              colonyId: state.pathParameters['colonyId']!,
            ),
            transitionsBuilder:
                (context, animation, secondaryAnimation, child) {
                  return FadeTransition(
                    opacity: CurvedAnimation(
                      parent: animation,
                      curve: Curves.easeOut,
                    ),
                    child: SlideTransition(
                      position:
                          Tween<Offset>(
                            begin: const Offset(0, 0.05),
                            end: Offset.zero,
                          ).animate(
                            CurvedAnimation(
                              parent: animation,
                              curve: Curves.easeOutCubic,
                            ),
                          ),
                      child: child,
                    ),
                  );
                },
          );
        },
      ),
      GoRoute(
        path: '/colony-plots/:colonyId',
        pageBuilder: (context, state) {
          final colonyId = int.parse(state.pathParameters['colonyId']!);
          final extra = state.extra as Map<String, dynamic>?;
          return CustomTransitionPage<void>(
            child: ColonyPlotGridPage(
              colonyId: colonyId,
              colonyName: extra?['colonyName'] as String? ?? 'Colony',
            ),
            transitionsBuilder:
                (context, animation, secondaryAnimation, child) {
                  return FadeTransition(
                    opacity: CurvedAnimation(
                      parent: animation,
                      curve: Curves.easeOut,
                    ),
                    child: SlideTransition(
                      position:
                          Tween<Offset>(
                            begin: const Offset(0, 0.05),
                            end: Offset.zero,
                          ).animate(
                            CurvedAnimation(
                              parent: animation,
                              curve: Curves.easeOutCubic,
                            ),
                          ),
                      child: child,
                    ),
                  );
                },
          );
        },
      ),
      GoRoute(
        path: '/plot-detail/:plotId',
        pageBuilder: (context, state) {
          return CustomTransitionPage<void>(
            child: PlotDetailPage(plotId: state.pathParameters['plotId']!),
            transitionsBuilder:
                (context, animation, secondaryAnimation, child) {
                  return FadeTransition(
                    opacity: CurvedAnimation(
                      parent: animation,
                      curve: Curves.easeOut,
                    ),
                    child: SlideTransition(
                      position:
                          Tween<Offset>(
                            begin: const Offset(0, 0.05),
                            end: Offset.zero,
                          ).animate(
                            CurvedAnimation(
                              parent: animation,
                              curve: Curves.easeOutCubic,
                            ),
                          ),
                      child: child,
                    ),
                  );
                },
          );
        },
      ),
      GoRoute(
        path: '/booking',
        pageBuilder: (context, state) {
          final extra = state.extra as Map<String, dynamic>?;
          final plotId = extra?['plotId']?.toString() ?? state.uri.queryParameters['plotId'] ?? '1';
          return CustomTransitionPage<void>(
            child: BookingPage(
              plotId: plotId,
              promoCode: state.uri.queryParameters['promo'],
            ),
            transitionsBuilder:
                (context, animation, secondaryAnimation, child) {
                  return SlideTransition(
                    position:
                        Tween<Offset>(
                          begin: const Offset(0, 0.08),
                          end: Offset.zero,
                        ).animate(
                          CurvedAnimation(
                            parent: animation,
                            curve: Curves.easeOutCubic,
                          ),
                        ),
                    child: FadeTransition(
                      opacity: CurvedAnimation(
                        parent: animation,
                        curve: Curves.easeOut,
                      ),
                      child: child,
                    ),
                  );
                },
          );
        },
      ),
      GoRoute(
        path: '/booking/:plotId',
        pageBuilder: (context, state) {
          return CustomTransitionPage<void>(
            child: BookingPage(
              plotId: state.pathParameters['plotId']!,
              promoCode: state.uri.queryParameters['promo'],
            ),
            transitionsBuilder:
                (context, animation, secondaryAnimation, child) {
                  return SlideTransition(
                    position:
                        Tween<Offset>(
                          begin: const Offset(0, 0.08),
                          end: Offset.zero,
                        ).animate(
                          CurvedAnimation(
                            parent: animation,
                            curve: Curves.easeOutCubic,
                          ),
                        ),
                    child: FadeTransition(
                      opacity: CurvedAnimation(
                        parent: animation,
                        curve: Curves.easeOut,
                      ),
                      child: child,
                    ),
                  );
                },
          );
        },
      ),
      GoRoute(
        path: '/my-bookings',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: MyBookingsPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/registry-timeline/:bookingId',
        pageBuilder: (context, state) => CustomTransitionPage<void>(
          child: RegistryTimelinePage(bookingId: state.pathParameters['bookingId']!),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/admin/payout-batches',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: PayoutBatchesPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/admin/payout-batches/:batchId',
        pageBuilder: (context, state) => CustomTransitionPage<void>(
          child: PayoutBatchDetailPage(batchId: state.pathParameters['batchId']!),
          transitionsBuilder: _slideTransition,
        ),
      ),
      // Phase 6 — Demand Letters & Construction (auth-required)
      GoRoute(
        path: '/demand-letters',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(child: DemandLettersPage(), transitionsBuilder: _slideTransition),
      ),
      GoRoute(
        path: '/admin/colony-progress',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(child: ColonyProgressPage(), transitionsBuilder: _slideTransition),
      ),
      GoRoute(
        path: '/admin/material-inventory',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(child: MaterialInventoryPage(), transitionsBuilder: _slideTransition),
      ),
      GoRoute(
        path: '/customer-bookings',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: CustomerBookingsPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/emi-schedule',
        pageBuilder: (context, state) {
          final routeExtra = state.extra;
          final bookingId = routeExtra is int
              ? routeExtra
              : (routeExtra is num
                  ? routeExtra.toInt()
                  : int.tryParse(routeExtra?.toString() ?? ''));
          return CustomTransitionPage<void>(
            child: EmiSchedulePage(bookingId: bookingId),
            transitionsBuilder: _slideTransition,
          );
        },
      ),
      GoRoute(
        path: '/favorites',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: FavoritesPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/documents',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: DocumentsPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/kyc-verification',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: KYCVerificationPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/kyc-status',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: KYCStatusPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/post-property',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: PostPropertyPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/user/inquiries',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: UserInquiriesPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/inquiry-threads',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: InquiryThreadsPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/user/contacts',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: UserContactsPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/booking-confirmation/:id',
        pageBuilder: (context, state) => CustomTransitionPage<void>(
          child: BookingConfirmationPage(
            bookingId: state.pathParameters['id'] ?? '',
          ),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/user/bank-details',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: UserBankDetailsPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      GoRoute(
        path: '/user/ai-suggestions',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: UserAISuggestionsPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),
      // /user/notification-settings removed: it duplicated
      // /notification-preferences (typed store) with a divergent flat
      // store whose toggles never reached the typed page. Zero inbound
      // links pushed it; settings now live on the typed page only.
      GoRoute(
        path: '/user/network',
        pageBuilder: (context, state) => const CustomTransitionPage<void>(
          child: UserNetworkPage(),
          transitionsBuilder: _slideTransition,
        ),
      ),

      // ─── Tools Routes ───
      GoRoute(
        path: '/emi-calculator',
        builder: (context, state) => const EMICalculatorPage(),
      ),
      GoRoute(
        path: '/property-valuation',
        builder: (context, state) => const tools_pv.PropertyValuationPage(),
      ),
      GoRoute(
        path: '/site-visit',
        builder: (context, state) => const SiteVisitSchedulerPage(),
      ),
      GoRoute(
        path: '/site-visits',
        builder: (context, state) => const MySiteVisitsPage(),
      ),
      GoRoute(path: '/map', builder: (context, state) => const MapViewPage()),
      GoRoute(
        path: '/live-chat',
        builder: (context, state) => const LiveChatPage(),
      ),

      // ─── Common Routes ───
      GoRoute(
        path: '/notifications',
        builder: (context, state) => const NotificationsPage(),
      ),
      GoRoute(
        path: '/settings',
        builder: (context, state) => const SettingsPage(),
      ),
      GoRoute(
        path: '/notifications-center',
        builder: (context, state) => const NotificationsCenterPage(),
      ),
      GoRoute(path: '/faq', builder: (context, state) => const FaqPage()),
      GoRoute(
        path: '/testimonials',
        builder: (context, state) => const TestimonialsPage(),
      ),
      GoRoute(path: '/about', builder: (context, state) => const AboutPage()),
      GoRoute(path: '/blog', builder: (context, state) => const BlogPage()),
      GoRoute(
        path: '/blog/:slug',
        builder: (context, state) =>
            BlogDetailPage(slug: state.pathParameters['slug']!),
      ),
      GoRoute(
        path: '/careers',
        builder: (context, state) => const CareersPage(),
      ),
      GoRoute(
        path: '/careers/:jobId',
        builder: (context, state) =>
            CareerDetailPage(jobId: state.pathParameters['jobId']!),
      ),
      GoRoute(
        path: '/payment-history',
        builder: (context, state) => const PaymentHistoryPage(),
      ),

      // ─── In-App Messaging Routes ───
      GoRoute(path: '/inbox', builder: (context, state) => const InboxPage()),
      GoRoute(
        path: '/inbox/chat/:userId',
        builder: (context, state) {
          final userId = int.parse(state.pathParameters['userId']!);
          final extra = state.extra as Map<String, dynamic>?;
          return ChatDetailPage(
            otherUserId: userId,
            otherUserName: extra?['userName'] as String? ?? 'User',
            otherUserRole: extra?['userRole'] as String? ?? '',
          );
        },
      ),

      // ─── Legal Document Routes ───
      GoRoute(
        path: '/legal-documents',
        builder: (context, state) => const LegalDocumentsPage(),
      ),
      GoRoute(
        path: '/legal-documents/:id',
        builder: (context, state) => LegalDocumentDetailPage(
          documentId: int.parse(state.pathParameters['id']!),
        ),
      ),
      GoRoute(
        path: '/legal-documents/:id/preview',
        builder: (context, state) => LegalDocumentPreviewPage(
          documentId: int.parse(state.pathParameters['id']!),
        ),
      ),

      // ─── Document E-Sign Routes ───
      GoRoute(
        path: '/document-esign',
        builder: (context, state) => const DocumentEsignPage(),
      ),
      GoRoute(
        path: '/document-esign/:id',
        builder: (context, state) => DocumentEsignDetailPage(
          documentId: int.parse(state.pathParameters['id']!),
        ),
      ),

      // ─── Customer Feature Routes ───
      GoRoute(
        path: '/saved-searches',
        builder: (context, state) => const SavedSearchesPage(),
      ),
      GoRoute(
        path: '/property-alerts',
        builder: (context, state) => const PropertyAlertsPage(),
      ),
      GoRoute(
        path: '/compare',
        builder: (context, state) => const ComparisonPage(),
      ),
      GoRoute(
        path: '/referral',
        builder: (context, state) => const ReferralPage(),
      ),
      GoRoute(
        path: '/referral-earnings',
        builder: (context, state) => const ReferralEarningsPage(),
      ),
      GoRoute(
        path: '/offers',
        builder: (context, state) => const OffersPage(),
      ),
      GoRoute(
        path: '/wallet-activation',
        builder: (context, state) => const WalletActivationPage(),
      ),
      GoRoute(
        path: '/language',
        builder: (context, state) => const LanguagePage(),
      ),
      GoRoute(
        path: '/support-tickets',
        builder: (context, state) => const SupportTicketsPage(),
      ),

      // ─── Tools Routes (extended) ───
      GoRoute(
        path: '/stamp-duty-calculator',
        builder: (context, state) => const StampDutyCalculatorPage(),
      ),
      GoRoute(
        path: '/plot-converter',
        builder: (context, state) => const PlotConverterPage(),
      ),
      GoRoute(
        path: '/capital-gains-calculator',
        builder: (context, state) => const CapitalGainsPage(),
      ),
      GoRoute(
        path: '/property-appreciation-calculator',
        builder: (context, state) => const PropertyAppreciationPage(),
      ),
      GoRoute(
        path: '/construction-cost-estimator',
        builder: (context, state) => const ConstructionCostPage(),
      ),
      GoRoute(
        path: '/rental-yield-calculator',
        builder: (context, state) => const RentalYieldPage(),
      ),
      GoRoute(
        path: '/rent-vs-buy',
        builder: (context, state) => const RentVsBuyPage(),
      ),
      GoRoute(
        path: '/property-tax-calculator',
        builder: (context, state) => const PropertyTaxPage(),
      ),
      GoRoute(
        path: '/sip-vs-realestate',
        builder: (context, state) => const SipVsRealestatePage(),
      ),
      GoRoute(
        path: '/gst-calculator',
        builder: (context, state) => const GstCalculatorPage(),
      ),
      GoRoute(
        path: '/rera-lookup',
        builder: (context, state) => const ReraLookupPage(),
      ),
      GoRoute(
        path: '/title-protection',
        builder: (context, state) => const TitleProtectionPage(),
      ),
      GoRoute(
        path: '/property-verification',
        builder: (context, state) => const PropertyVerificationPage(),
      ),
      GoRoute(
        path: '/investment-calculator',
        builder: (context, state) => const InvestmentCalculatorPage(),
      ),
      GoRoute(
        path: '/neighborhood',
        builder: (context, state) => const NeighborhoodPage(),
      ),
      GoRoute(
        path: '/virtual-tour',
        builder: (context, state) => const VirtualTourPage(),
      ),
      GoRoute(path: '/news', builder: (context, state) => const NewsPage()),

      // ─── AI ───
      GoRoute(
        path: '/ai-agent',
        builder: (context, state) => const AIAgentDashboardPage(),
      ),
      GoRoute(
        path: '/ai-chat',
        builder: (context, state) => const AdvancedAIChatPage(),
      ),
      GoRoute(
        path: '/ai-chatbot',
        builder: (context, state) => const AIChatbotPage(),
      ),
      GoRoute(
        path: '/ai-property-valuation',
        builder: (context, state) => const PropertyValuationPage(),
      ),
      GoRoute(
        path: '/ai-rag-chat',
        builder: (context, state) => const RAGChatPage(),
      ),
      GoRoute(
        path: '/ai-smart-routing',
        builder: (context, state) => const SmartRoutingPage(),
      ),
      GoRoute(
        path: '/ai-email-classification',
        builder: (context, state) => const EmailClassificationPage(),
      ),
      GoRoute(
        path: '/ai-document-scanner',
        builder: (context, state) => const DocumentScannerPage(),
      ),
      GoRoute(
        path: '/qr-scanner',
        builder: (context, state) => const QrScannerPage(),
      ),
      GoRoute(
        path: '/ai-voice-call',
        builder: (context, state) => const VoiceCallPage(),
      ),

      // ─── Payment ───
      GoRoute(
        path: '/payment',
        builder: (context, state) {
          final extra = state.extra as Map<String, dynamic>?;
          return PaymentPage(
            amount: (extra?['amount'] as num?)?.toDouble() ?? 0.0,
            description: extra?['description'] as String? ?? 'Payment',
            entityType: extra?['entity_type'] as String? ?? 'misc',
            entityId: int.tryParse('${extra?['entity_id']}') ?? 0,
            entityName: extra?['entity_name'] as String?,
            bookingId: int.tryParse('${extra?['booking_id']}'),
          );
        },
      ),

      // ─── Associate / MLM Routes ───
      // Associate Shell (bottom nav): Home / Leads / Team / Bookings / Profile
      ShellRoute(
        builder: (context, state, child) => AssociateShell(child: child),
        routes: [
          GoRoute(
            path: '/associate/dashboard',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AssociateDashboardPage()),
          ),
          GoRoute(
            path: '/associate/wallet',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: WalletHubPage(
                title: 'Associate Wallet',
                shortcuts: [
                  WalletShortcut(Icons.account_balance_wallet_outlined, 'Commission', '/associate/commission'),
                  WalletShortcut(Icons.payments_outlined, 'Payout', '/associate/payout'),
                  WalletShortcut(Icons.request_page_outlined, 'EMI Tracker', '/associate/emi-tracker'),
                  WalletShortcut(Icons.account_balance_outlined, 'Bank', '/bank-accounts'),
            WalletShortcut(Icons.receipt_long_outlined, 'Txns', '/transactions'),
                ],
              ),
            ),
          ),
          GoRoute(
            path: '/associate/follow-ups',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AgentFollowUpsPage(leadRoutePrefix: null),
            ),
          ),
          GoRoute(
            path: '/associate/my-customers',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AssociateMyCustomersPage(),
            ),
          ),
          GoRoute(
            path: '/associate/rewards',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AssociateRewardsPage(),
            ),
          ),
          GoRoute(
            path: '/associate/commission-disputes',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AssociateCommissionDisputesPage(),
            ),
          ),
          GoRoute(
            path: '/associate/allowances',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AssociateAllowancesPage(),
            ),
          ),
          GoRoute(
            path: '/associate/call-recordings',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AssociateCallRecordingsPage(),
            ),
          ),
          GoRoute(
            path: '/associate/workflows',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AssociateWorkflowsPage(),
            ),
          ),
          GoRoute(
            path: '/associate/payment-history',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AssociatePaymentHistoryPage(),
            ),
          ),
          GoRoute(
            path: '/associate/leaderboard',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: LeaderboardPage()),
          ),
          GoRoute(
            // Same page as the agent portal, but the associate-accessible
            // MLM rank endpoint instead of the agent-only one.
            path: '/associate/rank-progress',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AgentRankProgressPage(endpointPath: '/mlm/rank-progress'),
            ),
          ),
          GoRoute(
            // Same page as the agent portal; /agent/salary accepts the
            // associate token too (live-verified).
            path: '/associate/salary',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AgentSalaryPage()),
          ),
          GoRoute(
            // Shared agent pages - both APIs accept the associate token
            // (live-verified 200 on /agent/collections and /agent/properties).
            path: '/associate/collections',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AgentCollectionPage()),
          ),
          GoRoute(
            path: '/associate/properties',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AgentPropertiesPage()),
          ),
          GoRoute(
            path: '/associate/leads',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: LeadsPage()),
          ),
          GoRoute(
            path: '/associate/team',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: MyTeamPage()),
          ),
          GoRoute(
            path: '/associate/my-team',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: MyTeamPage()),
          ),
          GoRoute(
            path: '/associate/offline-booking',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: OfflineBookingPage()),
          ),
          GoRoute(
            path: '/associate/profile',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ProfilePage()),
          ),
        ],
      ),
      GoRoute(
        path: '/associate/commission',
        builder: (context, state) => const CommissionPage(),
      ),
      GoRoute(
        path: '/associate/payout',
        builder: (context, state) => const PayoutPage(),
      ),
      GoRoute(
        path: '/associate/bookings',
        builder: (context, state) => const AgentBookingsPage(),
      ),      // Alias — dashboards may deep-link here; unresolved location panics otherwise.
      GoRoute(
        path: '/associate/genealogy',
        builder: (context, state) => const GenealogyPage(),
      ),
      GoRoute(
        path: '/associate/crm',
        builder: (context, state) => const AgentCRMPage(),
      ),
      GoRoute(
        path: '/associate/emi-tracker',
        builder: (context, state) => const AssociateEmiTrackerPage(),
      ),
      GoRoute(
        path: '/associate/offers',
        builder: (context, state) => const AssociateOffersPage(),
      ),
      GoRoute(
        path: '/associate/marketing-hub',
        builder: (context, state) => const MarketingHubPage(),
      ),
      GoRoute(
        path: '/associate/customer-documents',
        builder: (context, state) => const AssociateCustomerDocumentsPage(),
      ),
      GoRoute(
        path: '/associate/complaints',
        builder: (context, state) => const AssociateComplaintsPage(),
      ),

      // Legacy MLM routes (redirect to associate routes)
      GoRoute(
        path: '/mlm',
        builder: (context, state) => const AssociateDashboardPage(),
      ),
      GoRoute(path: '/leads', builder: (context, state) => const LeadsPage()),
      GoRoute(
        path: '/offline-booking',
        builder: (context, state) => const OfflineBookingPage(),
      ),
      GoRoute(
        path: '/mlm-dashboard',
        builder: (context, state) => const MLMDashboardPage(),
      ),

      // ─── Agent Routes ───
      // Agent Shell (bottom nav): Home / Leads / Deals / Bookings / Profile
      ShellRoute(
        builder: (context, state, child) => AgentShell(child: child),
        routes: [
          GoRoute(
            path: '/agent/dashboard',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AgentDashboardPage()),
          ),
          GoRoute(
            path: '/agent/leads',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: LeadKanbanPage()),
          ),
          GoRoute(
            path: '/agent/deals',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: DealPipelinePage()),
          ),
          GoRoute(
            path: '/agent/bookings',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AgentBookingsPage()),
          ),
          GoRoute(
            path: '/agent/bookings/:bookingId',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AgentBookingsPage()),
          ),
          GoRoute(
            path: '/agent/profile',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ProfilePage()),
          ),
        ],
      ),
      GoRoute(
        path: '/agent/commissions',
        builder: (context, state) => const CommissionApprovalPage(),
      ),
      GoRoute(
        path: '/agent/crm',
        builder: (context, state) => const AgentCRMPage(),
      ),
      // ─── Agent Portal Extended Routes (Session 78) ───
      GoRoute(
        path: '/agent/analytics',
        builder: (context, state) => const AgentAnalyticsPage(),
      ),
      GoRoute(
        path: '/agent/documents',
        builder: (context, state) => const AgentDocumentsPage(),
      ),
      GoRoute(
        path: '/agent/follow-ups',
        builder: (context, state) => const AgentFollowUpsPage(),
      ),
      GoRoute(
        path: '/agent/properties',
        builder: (context, state) => const AgentPropertiesPage(),
      ),
      GoRoute(
        path: '/agent/site-visits',
        builder: (context, state) => const AgentSiteVisitsPage(),
      ),
      // Associates are auto-dispatch assignees too; the agent visits page
      // is assigned_to-scoped and serves associate tokens identically.
      GoRoute(
        path: '/associate/site-visits',
        builder: (context, state) => const AgentSiteVisitsPage(),
      ),
      // Telecallers are the primary auto-dispatch assignees; same
      // assigned_to-scoped page (web telecaller panel parity).
      GoRoute(
        path: '/telecaller/site-visits',
        builder: (context, state) => const AgentSiteVisitsPage(),
      ),
      GoRoute(
        path: '/agent/site-visit/:id',
        builder: (context, state) {
          final visitId = int.tryParse(state.pathParameters['id'] ?? '');
          return SiteVisitPage(visitId: visitId);
        },
      ),
      GoRoute(
        path: '/agent/my-team',
        builder: (context, state) => const AgentMyTeamPage(),
      ),
      GoRoute(
        path: '/agent/rank-progress',
        builder: (context, state) => const AgentRankProgressPage(),
      ),
      GoRoute(
        path: '/agent/leaderboard',
        builder: (context, state) => const LeaderboardPage(),
      ),
      GoRoute(
        path: '/agent/lead-to-cash',
        builder: (context, state) => const AgentLeadToCashPage(),
      ),
      GoRoute(
        path: '/agent/heatmap',
        builder: (context, state) => const AgentHeatmapPage(),
      ),
      GoRoute(
        path: '/agent/commission-forecast',
        builder: (context, state) => const AgentCommissionForecastPage(),
      ),
      GoRoute(
        path: '/agent/wallet',
        builder: (context, state) => const WalletHubPage(
          title: 'Agent Wallet',
          shortcuts: [
            WalletShortcut(Icons.monetization_on_outlined, 'Earnings', '/agent/commissions'),
            WalletShortcut(Icons.account_balance_outlined, 'Bank', '/bank-accounts'),
            WalletShortcut(Icons.receipt_long_outlined, 'Txns', '/transactions'),
          ],
        ),
      ),
      GoRoute(
        path: '/agent/offers',
        builder: (context, state) => const AgentOffersPage(),
      ),
      GoRoute(
        path: '/agent/salary',
        builder: (context, state) => const AgentSalaryPage(),
      ),

      // Lead creation (full-page form for agents/associates)
      GoRoute(
        path: '/agent/leads/create',
        builder: (context, state) => const LeadCreatePage(),
      ),
      // Agent lead detail (follow-ups "View Lead" lands here; the
      // route did not exist before and the tap dead-ended).
      GoRoute(
        path: '/agent/leads/:id',
        builder: (context, state) => AgentLeadDetailPage(
          leadId: int.tryParse(state.pathParameters['id'] ?? '') ?? 0,
        ),
      ),
      GoRoute(
        path: '/leads/add',
        builder: (context, state) => const LeadCreatePage(),
      ),

      // ─── Orphaned Pages (wired Session 52) ───
      GoRoute(
        path: '/sell-property',
        builder: (context, state) => const SellPropertyPage(),
      ),
      GoRoute(
        path: '/voice-to-lead',
        builder: (context, state) => const VoiceToLeadPage(),
      ),
      GoRoute(
        path: '/document-locker',
        builder: (context, state) => const DocumentLockerPage(),
      ),
      GoRoute(
        path: '/incentive-dashboard',
        builder: (context, state) => const IncentiveDashboardPage(),
      ),
      GoRoute(
        path: '/receipt-view',
        builder: (context, state) {
          final extra = state.extra as Map<String, dynamic>?;
          return ReceiptViewPage(
            receiptData: extra?['receiptData'] as Map<String, dynamic>?,
            receiptType: extra?['receiptType'] as String?,
          );
        },
      ),
      GoRoute(
        path: '/site-visit-tracker',
        builder: (context, state) => const SiteVisitPage(),
      ),
      // Orphaned pages wired this session
      GoRoute(
        path: '/ar-plot-overlay',
        builder: (context, state) => const ARPlotOverlayPage(),
      ),
      GoRoute(
        path: '/swipe',
        builder: (context, state) => const PropertySwipePage(),
      ),
      GoRoute(
        path: '/properties-list',
        builder: (context, state) => const PropertyListPage(),
      ),
      GoRoute(
        path: '/voice-leads',
        builder: (context, state) => const LeadListPage(),
      ),
      GoRoute(
        path: '/listing-packages/:propertyId',
        builder: (context, state) => ListingPackagesPage(
          propertyId: state.pathParameters['propertyId']!,
        ),
      ),
      GoRoute(
        path: '/my-listings',
        builder: (context, state) => const MyListingsPage(),
      ),
      GoRoute(
        path: '/agent/emi-collection',
        builder: (context, state) => const EMICollectionPage(),
      ),
      GoRoute(
        path: '/admin/auto-payout',
        builder: (context, state) => const AutoPayoutPage(),
      ),
      GoRoute(
        path: '/public-verify/:type/:ref',
        builder: (context, state) => PublicVerifyPage(
          type: state.pathParameters['type']!,
          ref: state.pathParameters['ref']!,
        ),
      ),

      GoRoute(
        path: '/telecaller/dashboard',
        builder: (context, state) => const TelecallerDashboardPage(),
      ),
      GoRoute(
        path: '/auto-dialer',
        builder: (context, state) => const AutoDialerDashboardPage(),
      ),
      GoRoute(
        path: '/auto-dialer/templates',
        builder: (context, state) => const TemplatesPage(),
      ),
      GoRoute(
        path: '/auto-dialer/bulk',
        builder: (context, state) => const BulkOperationsPage(),
      ),
      GoRoute(
        path: '/auto-dialer/voice',
        builder: (context, state) => tele_voice.VoiceCallPage(
          leadId: state.uri.queryParameters['leadId'] != null
              ? int.tryParse(state.uri.queryParameters['leadId']!)
              : null,
        ),
      ),

      // ─── Deep Scan Round 3 Features ───
      GoRoute(
        path: '/property-auctions',
        builder: (context, state) => const PropertyAuctionsPage(),
      ),
      GoRoute(
        path: '/farmer-desk',
        builder: (context, state) => const FarmerDeskPage(),
      ),
      GoRoute(
        path: '/meeting-scheduler',
        builder: (context, state) => const MeetingSchedulerPage(),
      ),

      // ─── Associate & Agent Web Parity Desks ───
      GoRoute(
        path: '/change-sponsor',
        builder: (context, state) => const ChangeSponsorPage(),
      ),
      GoRoute(
        path: '/associate-id-card',
        builder: (context, state) => const AssociateIdCardPage(),
      ),
      GoRoute(
        path: '/associate/id-card',
        builder: (context, state) => const AssociateIdCardPage(),
      ),
      GoRoute(
        path: '/associate-posters',
        builder: (context, state) => const AssociatePostersPage(),
      ),
      GoRoute(
        path: '/associate/marketing-posters',
        builder: (context, state) => const AssociatePostersPage(),
      ),
      GoRoute(
        path: '/associate-tds',
        builder: (context, state) => const AssociateTdsPage(),
      ),
      GoRoute(
        path: '/associate/tds',
        builder: (context, state) => const AssociateTdsPage(),
      ),
      GoRoute(
        path: '/associate-bonanza',
        builder: (context, state) => const AssociateBonanzaPage(),
      ),
      GoRoute(
        path: '/associate/bonanza-races',
        builder: (context, state) => const AssociateBonanzaPage(),
      ),
      GoRoute(
        path: '/agent-collection',
        builder: (context, state) => const AgentCollectionPage(),
      ),


      // ─── Employee Shell ───
      ShellRoute(
        builder: (context, state, child) => EmployeeShell(child: child),
        routes: [
          GoRoute(
            path: '/employee/dashboard',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeDashboardPage()),
          ),
          GoRoute(
            path: '/employee/tasks',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeTasksPage()),
          ),
          GoRoute(
            path: '/employee/site-visits',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeSiteVisitsPage()),
          ),
          GoRoute(
            path: '/employee/check-in',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: CheckInPage()),
          ),
          GoRoute(
            path: '/employee/profile',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeProfilePage()),
          ),
          // Employee profile editing stays inside the employee shell —
          // '/profile' belongs to the customer shell and stranded employees
          // in customer navigation with a mismatched account pill.
          GoRoute(
            path: '/employee/edit-profile',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ProfilePage()),
          ),
          GoRoute(
            path: '/employee/crm',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeCRMPage()),
          ),
          GoRoute(
            path: '/employee/attendance-history',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeAttendanceHistoryPage()),
          ),
          GoRoute(
            path: '/employee/payslips',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeePayslipsPage()),
          ),
          GoRoute(
            path: '/employee/leave',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeLeavePage()),
          ),
          GoRoute(
            path: '/employee/team-attendance',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeTeamAttendancePage()),
          ),
          GoRoute(
            path: '/employee/reimbursements',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeReimbursementsPage()),
          ),
          // Self Service hub + sub-screens (all inside the employee shell).
          GoRoute(
            path: '/employee/self-service',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: SelfServiceHubPage()),
          ),
          GoRoute(
            path: '/employee/self-service/announcements',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeAnnouncementsPage()),
          ),
          GoRoute(
            path: '/employee/self-service/advances',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeAdvancesPage()),
          ),
          GoRoute(
            path: '/employee/self-service/expenses',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeExpensesPage()),
          ),
          GoRoute(
            path: '/employee/self-service/overtime',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeOvertimePage()),
          ),
          GoRoute(
            path: '/employee/self-service/encashment',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeEncashmentPage()),
          ),
          GoRoute(
            path: '/employee/self-service/shift-swaps',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeShiftSwapsPage()),
          ),
          GoRoute(
            path: '/employee/self-service/helpdesk',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeHelpdeskPage()),
          ),
          GoRoute(
            path: '/employee/self-service/grievances',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeGrievancesPage()),
          ),
          GoRoute(
            path: '/employee/self-service/training',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeTrainingPage()),
          ),
          GoRoute(
            path: '/employee/self-service/assets',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeAssetsPage()),
          ),
          GoRoute(
            path: '/employee/self-service/tax-regime',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeTaxRegimePage()),
          ),
          GoRoute(
            path: '/employee/self-service/investment-declaration',
            pageBuilder: (context, state) => const NoTransitionPage(
                child: EmployeeInvestmentDeclarationPage()),
          ),
          GoRoute(
            path: '/employee/self-service/form16',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeForm16Page()),
          ),
          GoRoute(
            // Same token-scoped locker page as /documents (works for every
            // role); kept under the self-service namespace for consistency.
            path: '/employee/self-service/documents',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: DocumentsPage()),
          ),
          GoRoute(
            path: '/employee/self-service/performance',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeePerformancePage()),
          ),
          GoRoute(
            path: '/employee/self-service/holidays',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeHolidaysPage()),
          ),
        ],
      ),

      // ─── Admin Shell (wraps all /admin sub-routes) ───
      ShellRoute(
        builder: (context, state, child) => AdminShell(child: child),
        routes: [
          GoRoute(
            path: '/admin',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AdminDashboardPage()),
          ),
          // Admin Module Engine: one native screen per web sidebar module,
          // plus a section hub fallback. Registry lives on the server
          // (config/admin_modules.php); the drawer resolves every entry here.
          // Literal paths must come before dynamic ones.
          //
          // Create User is the target of the users module's optional
          // `create_route`; registered here as a literal before any
          // '/admin/modules/:slug' dynamic route.
          GoRoute(
            path: '/admin/users/create',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AdminUserCreatePage(),
            ),
          ),
          GoRoute(
            path: '/admin/modules',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AdminModuleDirectoryPage(),
            ),
          ),
          GoRoute(
            path: '/admin/search',
            pageBuilder: (context, state) => const NoTransitionPage(
              child: AdminGlobalSearchPage(),
            ),
          ),
          GoRoute(
            path: '/admin/modules/:slug',
            pageBuilder: (context, state) => NoTransitionPage(
              child: AdminModuleListPage(
                slug: state.pathParameters['slug'] ?? '',
              ),
            ),
          ),
          // Create/edit forms carry a literal trailing segment, so they MUST
          // be registered before the generic '/admin/modules/:slug/:id'
          // detail route (otherwise ':id' swallows 'create').
          GoRoute(
            path: '/admin/modules/:slug/create',
            pageBuilder: (context, state) => NoTransitionPage(
              // Unique key: create and edit forms are the same widget type and
              // must never share State (stale fields/errors, device-observed).
              key: ValueKey('module-create-${state.pathParameters['slug']}'),
              child: AdminModuleFormPage(
                slug: state.pathParameters['slug'] ?? '',
              ),
            ),
          ),
          GoRoute(
            path: '/admin/modules/:slug/:id/edit',
            pageBuilder: (context, state) {
              final extra = state.extra;
              return NoTransitionPage(
                key: ValueKey(
                    'module-edit-${state.pathParameters['slug']}-${state.pathParameters['id']}'),
                child: AdminModuleFormPage(
                  slug: state.pathParameters['slug'] ?? '',
                  // Unparseable id keeps the page in edit mode (record 0 ->
                  // honest not-found) instead of silently switching to create.
                  id: int.tryParse(state.pathParameters['id'] ?? '') ?? 0,
                  initialRow:
                      extra is Map<String, dynamic> ? extra : null,
                ),
              );
            },
          ),
          GoRoute(
            path: '/admin/modules/:slug/:id',
            pageBuilder: (context, state) => NoTransitionPage(
              child: AdminModuleDetailPage(
                slug: state.pathParameters['slug'] ?? '',
                id: int.tryParse(state.pathParameters['id'] ?? '') ?? 0,
              ),
            ),
          ),
          GoRoute(
            path: '/admin/sections/:section',
            pageBuilder: (context, state) => NoTransitionPage(
              child: AdminSectionHubPage(
                section: state.pathParameters['section'] ?? 'main',
              ),
            ),
          ),
          GoRoute(
            path: '/admin/crm',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: CRMPage()),
          ),
          GoRoute(
            path: '/admin/site-visits',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AdminSiteVisitsPage()),
          ),
          GoRoute(
            path: '/admin/bookings',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: BookingApprovalsPage()),
          ),
          GoRoute(
            path: '/admin/sponsor-change-requests',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: SponsorChangeAdminPage()),
          ),
          GoRoute(
            path: '/admin/payout-requests',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: PayoutRequestsAdminPage()),
          ),
          GoRoute(
            path: '/admin/inquiries',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: InquiriesAdminPage()),
          ),
          GoRoute(
            path: '/admin/kyc',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: KycAdminPage()),
          ),
          GoRoute(
            path: '/admin/assignment-approvals',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AssignmentApprovalsAdminPage()),
          ),
          GoRoute(
            path: '/admin/legal-approvals',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: LegalApprovalsAdminPage()),
          ),
          GoRoute(
            path: '/admin/department-requests',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: DepartmentRequestsAdminPage()),
          ),
          GoRoute(
            path: '/admin/job-applications',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: JobApplicationsAdminPage()),
          ),
          GoRoute(
            path: '/admin/disbursements',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: DisbursementsAdminPage()),
          ),
          GoRoute(
            path: '/admin/leave-requests',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: LeaveRequestsAdminPage()),
          ),
          GoRoute(
            path: '/admin/support-tickets',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: SupportTicketsAdminPage()),
          ),
          GoRoute(
            path: '/admin/expense-claims',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ExpenseClaimsAdminPage()),
          ),
          GoRoute(
            path: '/admin/salary-advances',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: SalaryAdvancesAdminPage()),
          ),
          GoRoute(
            path: '/admin/overtime-requests',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: OvertimeRequestsAdminPage()),
          ),
          GoRoute(
            path: '/admin/legal-disputes',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: LegalDisputesAdminPage()),
          ),
          GoRoute(
            path: '/admin/grievances',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: GrievancesAdminPage()),
          ),
          GoRoute(
            path: '/admin/commission-recalculations',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: CommissionRecalculationsAdminPage()),
          ),
          GoRoute(
            path: '/admin/noc-registry',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: NocRegistryAdminPage()),
          ),
          GoRoute(
            path: '/admin/legal-enquiries',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: LegalEnquiriesAdminPage()),
          ),
          GoRoute(
            path: '/admin/user-properties',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: UserPropertiesAdminPage()),
          ),
          GoRoute(
            path: '/admin/service-enquiries',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ServiceEnquiriesAdminPage()),
          ),
          GoRoute(
            path: '/admin/possessions',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: PossessionAdminPage()),
          ),
          GoRoute(
            path: '/admin/content-moderation',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ContentModerationAdminPage()),
          ),
          GoRoute(
            path: '/admin/agreements-desk',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AgreementsAdminPage()),
          ),
          GoRoute(
            path: '/admin/service-desks',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ServiceDeskAdminPage()),
          ),
          GoRoute(
            path: '/admin/service-desks/:service',
            pageBuilder: (context, state) => NoTransitionPage(
                child: ServiceDeskAdminPage(
                    initialService: state.pathParameters['service'] ?? 'rental')),
          ),
          GoRoute(
            path: '/admin/customers',
            pageBuilder: (context, state) {
              final role = state.uri.queryParameters['role'];
              return NoTransitionPage(child: UserManagementPage(initialRole: role));
            },
          ),
          GoRoute(
            path: '/admin/reports',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ReportsPage()),
          ),
          GoRoute(
            path: '/admin/colonies',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ColonyManagementPage()),
          ),
          GoRoute(
            path: '/admin/plots',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: PlotManagementPage()),
          ),
          GoRoute(
            path: '/admin/employees',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: EmployeeManagementPage()),
          ),
          GoRoute(
            path: '/admin/commissions',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: CommissionApprovalsPage()),
          ),
          GoRoute(
            path: '/admin/accounts',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AccountsPage()),
          ),
          GoRoute(
            path: '/admin/work-zones',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AdminWorkZonesPage()),
          ),
          GoRoute(
            path: '/admin/analytics',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AnalyticsDashboardPage()),
          ),
          GoRoute(
            path: '/admin/marketing',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: CampaignManagementPage()),
          ),
          GoRoute(
            path: '/admin/bulk-marketing',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: BulkMarketingPage()),
          ),
          GoRoute(
            path: '/admin/tools',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AdminToolsPage()),
          ),
          GoRoute(
            path: '/admin/dev-tools',
            // Debug-only: never expose dev tooling in release builds.
            pageBuilder: (context, state) => NoTransitionPage(
              child: kDebugMode
                  ? const DevToolsPage()
                  : AccessDeniedPage(
                      fromSection: state.uri.toString(),
                    ),
            ),
          ),
          GoRoute(
            path: '/admin/payouts',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AccountsPage()),
          ),
          GoRoute(
            path: '/admin/invoices',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AccountsPage()),
          ),
          GoRoute(
            path: '/admin/ledger',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AccountsPage()),
          ),
          GoRoute(
            path: '/admin/emi',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: AccountsPage()),
          ),
          GoRoute(
            path: '/admin/leads',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: CRMPage()),
          ),
          GoRoute(
            path: '/admin/settings',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: SettingsPage()),
          ),
          GoRoute(
            path: '/admin/profile',
            pageBuilder: (context, state) =>
                const NoTransitionPage(child: ProfilePage()),
          ),
        ],
      ),
    ],
    observers: [fabRouteObserver],
    errorBuilder: (context, state) => ErrorPage(error: state.error),
  );

  return router;
}

String defaultRouteForRole(User? user) {
  if (user == null) return '/home';
  if (user.isAdmin) return '/admin';
  if (user.isAgent) return '/agent/dashboard';
  if (user.isTelecaller) return '/telecaller/dashboard';
  if (user.isAssociate) return '/associate/dashboard';
  if (user.isEmployee) return '/employee/dashboard';
  if (user.isCustomer) return '/customer-dashboard';
  return '/home';
}

Widget _slideTransition(
  BuildContext context,
  Animation<double> animation,
  Animation<double> secondaryAnimation,
  Widget child,
) {
  return FadeTransition(
    opacity: CurvedAnimation(parent: animation, curve: Curves.easeOut),
    child: SlideTransition(
      position: Tween<Offset>(
        begin: const Offset(0, 0.04),
        end: Offset.zero,
      ).animate(CurvedAnimation(parent: animation, curve: Curves.easeOutCubic)),
      child: child,
    ),
  );
}

class AccessDeniedPage extends StatelessWidget {
  final String? fromSection;
  const AccessDeniedPage({super.key, this.fromSection});

  @override
  Widget build(BuildContext context) {
    final user = AuthBridge.instance.currentUser.value;
    final roleLabel = ((user?.role ?? user?.rank) ?? '').trim();
    return Scaffold(
      appBar: AppBar(title: const Text('Access Restricted')),
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                Icons.lock_outline,
                size: 64,
                color: Theme.of(context).colorScheme.primary,
              ),
              const SizedBox(height: 16),
              const Text(
                'This section belongs to a different role',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              Text(
                [
                  if (fromSection != null && fromSection!.isNotEmpty)
                    'You tried to open $fromSection.',
                  if (roleLabel.isNotEmpty)
                    'You are signed in as $roleLabel, which does not include this section.',
                  'Ask an administrator if you need access.',
                ].join('\n'),
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, color: Colors.grey.shade600),
              ),
              const SizedBox(height: 20),
              ElevatedButton(
                onPressed: () => context.go(defaultRouteForRole(user)),
                child: const Text('Go to my dashboard'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class ErrorPage extends StatelessWidget {
  const ErrorPage({super.key, this.error});

  final dynamic error;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Error')),
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.error_outline, size: 64, color: Colors.red),
            const SizedBox(height: 16),
            const Text('An error occurred', style: TextStyle(fontSize: 24)),
            const SizedBox(height: 8),
            Text(error?.toString() ?? 'Unknown error'),
            const SizedBox(height: 16),
            ElevatedButton(
              onPressed: () => context.go('/home'),
              child: const Text('Go Home'),
            ),
          ],
        ),
      ),
    );
  }
}
