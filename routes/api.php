<?php

/** @var Router $router */

// ============================================================
// GLOBAL RATE LIMITING FOR ALL API ROUTES
// ============================================================
// This runs for every API request before route matching
$apiUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (strpos($apiUri, '/api/') !== false || strpos($apiUri, '/apsdreamhome/api/') !== false) {
    if (class_exists('\App\Core\Middleware\RateLimitMiddleware')) {
        $rateLimiter = new \App\Core\Middleware\RateLimitMiddleware();
        $rateLimiter->check();
    } elseif (class_exists('\App\Middleware\RateLimiter')) {
        \App\Middleware\RateLimiter::checkApi();
    }
}

// Rate Limit Middleware Helper
// Usage: $router->get('/path', 'Controller@method')->middleware('rate_limit:api.default');
function applyRateLimit(string $endpoint): string
{
    return 'App\Http\Middleware\RateLimitMiddleware:' . $endpoint;
}

// ============================================================
// AUTH ROUTES - Strict limits
// ============================================================
$router->post('/api/v2/mobile/auth/login', 'Api\MobileAuthApiController@login')
    ->middleware(applyRateLimit('auth.login'));
$router->post('/api/v2/mobile/auth/register', 'Api\MobileAuthApiController@register')
    ->middleware(applyRateLimit('auth.register'));
$router->post('/api/v2/mobile/auth/logout', 'Api\MobileAuthApiController@logout');
$router->post('/api/v2/mobile/auth/google-login', 'Api\MobileAuthApiController@googleLogin')
    ->middleware(applyRateLimit('auth.login'));
$router->post('/api/v2/mobile/auth/air-login', 'Api\MobileAuthApiController@requestAirLoginOtp')
    ->middleware(applyRateLimit('auth.air_login'));
$router->post('/api/v2/mobile/auth/air-login/verify', 'Api\MobileAuthApiController@verifyAirLoginOtp')
    ->middleware(applyRateLimit('auth.otp'));

// Web auth routes (must mirror routes/web.php live handlers — CoreAuthController is archived/dead)
$router->post('/auth/login', 'Auth\AuthController@authenticate')
    ->middleware(applyRateLimit('auth.login'));
$router->post('/auth/register', 'Auth\RegisterController@handleRegister')
    ->middleware(applyRateLimit('auth.register'));
$router->post('/auth/forgot-password', 'Auth\AuthController@forgotPassword')
    ->middleware(applyRateLimit('auth.password'));
$router->post('/auth/reset-password', 'Auth\AuthController@resetPassword')
    ->middleware(applyRateLimit('auth.password'));
$router->post('/auth/verify-otp', 'Auth\OtpAuthController@verifyOtp')
    ->middleware(applyRateLimit('auth.otp'));
$router->post('/auth/air-login', 'Auth\OtpAuthController@requestAirLoginOtp')
    ->middleware(applyRateLimit('auth.air_login'));
$router->post('/auth/air-login/verify', 'Auth\OtpAuthController@verifyAirLoginOtp')
    ->middleware(applyRateLimit('auth.otp'));

// ============================================================
// SEARCH ROUTES - Lower limits
// ============================================================
$router->get('/api/v2/mobile/properties/search', 'Api\MobilePropertyApiController@searchProperties')
    ->middleware(applyRateLimit('api.search'));
$router->get('/api/search/properties', 'Api\SearchController@searchProperties')
    ->middleware(applyRateLimit('api.search'));
$router->get('/api/v2/mobile/colonies/search', 'Api\MobilePropertyApiController@searchColonies')
    ->middleware(applyRateLimit('api.search'));
$router->get('/api/v2/mobile/leads/search', 'Api\CRMController@search')
    ->middleware(applyRateLimit('api.search'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// API Routes
$router->get('/api/user/resolve-sponsor', 'Api\UserController@resolveSponsor')
    ->middleware(applyRateLimit('api.default'));

// Voice Assistant
$router->post('/api/voice-assistant/query', 'Api\VoiceAssistantController@query')
    ->middleware(applyRateLimit('api.default'));
$router->get('/api/voice-assistant', 'Api\VoiceAssistantController@index')
    ->middleware(applyRateLimit('api.default'));

// ============================================================
// AI CHATBOT & SMART SEARCH
// ============================================================
$router->post('/api/ai/chat', 'Api\AIChatbotController@chat')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/chat/providers', 'Api\AIChatbotController@providers')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/chat/set-provider', 'Api\AIChatbotController@setProvider')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/chat/current-provider', 'Api\AIChatbotController@currentProvider')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/chat/clear', 'Api\AIChatbotController@clearHistory')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/chat/export', 'Api\AIChatbotController@exportConversation')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/chat/import', 'Api\AIChatbotController@importConversation')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/chat/history', 'Api\AIChatbotController@getHistory')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/chat/test-provider', 'Api\AIChatbotController@testProvider')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/chat/status', 'Api\AIChatbotController@status')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/ai/lead-from-photo', 'Api\AIChatbotController@leadFromPhoto')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/ai/visit-confirm', 'Api\AIChatbotController@visitConfirm')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Smart Search
$router->post('/api/ai/search', 'Api\SmartSearchController@search')
    ->middleware(applyRateLimit('api.search'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/search/suggestions', 'Api\SmartSearchController@suggestions')
    ->middleware(applyRateLimit('api.search'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/search/filters', 'Api\SmartSearchController@filters')
    ->middleware(applyRateLimit('api.search'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Lead Scoring & Deal Probability
$router->get('/api/ai/lead-score/{leadId}', 'Api\LeadScoringController@getScore')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/deal-probability/{leadId}', 'Api\LeadScoringController@getDealProbability')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/lead-score/bulk', 'Api\LeadScoringController@bulkScore')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/lead-score/priority', 'Api\LeadScoringController@priorityLeads')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/lead-score/{leadId}/recalculate', 'Api\LeadScoringController@recalculate')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Property Recommendations
$router->post('/api/ai/property-recommendations', 'Api\PropertyRecommendationController@getRecommendations')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/property-recommendations/me', 'Api\PropertyRecommendationController@getMyRecommendations')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/property-recommendations/lead/{leadId}', 'Api\PropertyRecommendationController@getLeadRecommendations')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Deal Probability
$router->post('/api/ai/deal-probability', 'Api\DealProbabilityController@calculateProbability')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/deal-probability/bulk', 'Api\DealProbabilityController@bulkCalculate')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// AI ADMIN ENDPOINTS
// ============================================================
$router->get('/api/ai/admin/dashboard', 'Api\AIAnalyticsController@dashboard')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/admin/insights', 'Api\AIAnalyticsController@insights')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// EXECUTIVE AI (CEO-LEVEL AI AGENT)
// ============================================================
$router->get('/api/ai/executive/health', 'Api\ExecutiveAIController@health')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/ai/executive/snapshot', 'Api\ExecutiveAIController@snapshot')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/ai/executive/summary', 'Api\ExecutiveAIController@summary')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/ai/executive/ask', 'Api\ExecutiveAIController@ask')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/ai/executive/report', 'Api\ExecutiveAIController@report')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/ai/executive/execute', 'Api\ExecutiveAIController@execute')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/ai/executive/competitive', 'Api\ExecutiveAIController@competitive')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/ai/executive/resources', 'Api\ExecutiveAIController@resources')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/ai/executive/briefing', 'Api\ExecutiveAIController@briefing')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/ai/executive/weekly-review', 'Api\ExecutiveAIController@weeklyReview')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/ai/executive/insight', 'Api\ExecutiveAIController@insight')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/ai/executive/actions', 'Api\ExecutiveAIController@actions')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// EMAIL CLASSIFICATION & SMART ROUTING
// ============================================================
$router->post('/api/ai/email/classify', 'Api\EmailClassificationController@classify')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/email/route', 'Api\EmailClassificationController@route')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/email/batch-classify', 'Api\EmailClassificationController@batchClassify')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/email/categories', 'Api\EmailClassificationController@categories')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// SMART ROUTING
// ============================================================
$router->post('/api/ai/routing/lead', 'Api\SmartRoutingController@routeLead')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/routing/bulk-leads', 'Api\SmartRoutingController@bulkRouteLeads')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/routing/task', 'Api\SmartRoutingController@routeTask')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/routing/associates', 'Api\SmartRoutingController@getAssociates')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/ai/routing/load-balance', 'Api\SmartRoutingController@loadBalance')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/ai/routing/rebalance', 'Api\SmartRoutingController@rebalance')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Voice Assistant
$router->post('/api/voice-assistant/query', 'Api\VoiceAssistantController@query')
    ->middleware(applyRateLimit('api.default'));
$router->get('/api/voice-assistant', 'Api\VoiceAssistantController@index')
    ->middleware(applyRateLimit('api.default'));
$router->get('/api/v2/mobile/sync', 'Api\MobileSyncApiController@syncProperties')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/leads', 'Api\CRMController@createLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/leads/batch-sync', 'Api\MobileSyncApiController@batchSyncLeads')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/properties', 'Api\MobilePropertyApiController@syncProperties')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/updates', 'Api\MobileSyncApiController@getUpdates')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/sync', 'Api\MobileSyncApiController@sync')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/summary', 'Api\MobileMLMApiController@getMlmSummary')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/payouts', 'Api\MobileMLMApiController@getMlmPayouts')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/incentives', 'Api\MobileMLMApiController@getMlmIncentives')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/upload-document', 'Api\MobileUserApiController@uploadDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/documents', 'Api\MobileUserApiController@getDocuments')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/site-visit/start', 'Api\MobileBookingApiController@startSiteVisit')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/site-visit/update', 'Api\MobileBookingApiController@updateSiteVisitLocation')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/site-visit/complete', 'Api\MobileBookingApiController@completeSiteVisit')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/site-visit/status', 'Api\MobileBookingApiController@getSiteVisitStatus')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/site-visit/slots', 'Api\MobileBookingApiController@getAvailableSlots');
$router->post('/api/v2/mobile/site-visit/book', 'Api\MobileBookingApiController@bookSiteVisitApi')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/site-visit/my-visits', 'Api\MobileBookingApiController@getMySiteVisits')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/site-visit/cancel', 'Api\MobileBookingApiController@cancelSiteVisitApi')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/site-visit/{id}/feedback', 'Api\MobileBookingApiController@submitSiteVisitFeedback')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/site-visit/reschedule', 'Api\MobileBookingApiController@rescheduleSiteVisitApi')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/profile', 'Api\MobileUserApiController@getUserProfile')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/payouts/pending', 'Api\MobileUserApiController@getPendingPayouts')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/payouts/process', 'Api\MobileUserApiController@processPayouts')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/payouts/history', 'Api\MobileUserApiController@getPayoutHistory')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// CRASH REPORTING (mobile app - anonymous report allowed)
// ============================================================
$router->post('/api/v2/mobile/crash/report', 'Api\CrashReportController@report');
$router->get('/api/v2/mobile/crash/reports', 'Api\CrashReportController@listReports')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/crash/stats', 'Api\CrashReportController@stats')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/crash/reports/{id}', 'Api\CrashReportController@deleteReport')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// WALLET ACTIVATION PACKAGES
// ============================================================
$router->get('/api/v2/mobile/wallet/activation/packages', 'Api\MobileUserApiController@walletActivationPackages')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/wallet/activation/my-wallet', 'Api\MobileUserApiController@walletActivationMyWallet')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/wallet/activation/purchase', 'Api\MobileUserApiController@walletActivationPurchase')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/wallet/activation/verify-payment', 'Api\MobileUserApiController@walletActivationVerifyPayment')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/wallet/balance', 'Api\MobileUserApiController@walletBalance')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// REFERRAL EARNINGS
// ============================================================
$router->get('/api/v2/mobile/referral/earnings', 'Api\MobileUserApiController@referralEarnings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/referral/leaderboard', 'Api\MobileUserApiController@referralLeaderboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/referral/share-url', 'Api\MobileUserApiController@referralShareUrl')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/associate/offers', 'Api\MobileUserApiController@associateOffers')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/promotional-offers', 'Api\MobileUserApiController@promotionalOffers')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/promo/validate', 'Api\MobileUserApiController@validatePromo')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// CUSTOMER INVESTMENTS
// ============================================================
// Public: plans are marketing material (guests browse them in the app).
$router->get('/api/v2/mobile/investment-plans', 'Api\MobileUserApiController@investmentPlans');
$router->get('/api/v2/mobile/user/investments', 'Api\MobileUserApiController@userInvestments')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/ai-suggestions', 'Api\MobileUserApiController@userAiSuggestions')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/invest', 'Api\MobileUserApiController@investmentCreate')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/investment/cancel', 'Api\MobileUserApiController@investmentCancel')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Customer inquiries / bank details / network — the mobile pages read these
// (user_inquiries_page.dart, user_bank_details_page.dart, user_network_page.dart)
// but no backend route existed, so every call 404'd.
$router->get('/api/v2/mobile/user/inquiries', 'Api\MobileUserApiController@getUserInquiries')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/inquiries/read-all', 'Api\MobileUserApiController@markAllInquiriesRead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/inquiry-threads', 'Api\MobileUserApiController@getInquiryThreads')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/inquiry-threads/{id}', 'Api\MobileUserApiController@getInquiryThreadDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/inquiry-threads/{id}/read', 'Api\MobileUserApiController@markInquiryThreadRead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/inquiry-threads/{id}/reply', 'Api\MobileUserApiController@replyInquiryThread')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/bank-details', 'Api\MobileUserApiController@getUserBankDetails')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/bank-details', 'Api\MobileUserApiController@saveUserBankDetails')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/network-summary', 'Api\MobileUserApiController@getNetworkSummary')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/referral/activate-code', 'Api\MobileUserApiController@activateReferralCode')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/referral/withdraw-request', 'Api\MobileUserApiController@requestReferralWithdrawal')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/direct-referrals', 'Api\MobileUserApiController@getDirectReferrals')->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/v2/mobile/mlm/genealogy', 'Api\MobileMLMApiController@getGenealogy')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/business-breakdown', 'Api\MobileMLMApiController@getBusinessBreakdown')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/my-team', 'Api\MobileMLMApiController@getMyTeam')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/rank-progress', 'Api\MobileMLMApiController@getRankProgress')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/mlm/request-payout', 'Api\MobileMLMApiController@requestPayout')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/customer/bookings', 'Api\MobileUserApiController@getCustomerBookings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/customer/emi-schedule', 'Api\MobileUserApiController@getEmiSchedule')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/customer/pay-emi', 'Api\MobileUserApiController@makeEmiPayment')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/properties/submit', 'Api\MobileAdminApiController@submitProperty')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/properties/my-submissions', 'Api\MobileAdminApiController@getSubmissions')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 - MLM Engagement, Incentives, Packages
// ============================================================
$router->get('/api/v2/mobile/mlm/incentives/summary', 'Api\MobileMLMApiController@getIncentiveSummary')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/incentives/targets', 'Api\MobileMLMApiController@getMonthlyTargets')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/packages', 'Api\MobileMLMApiController@listPackages')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/mlm/packages/purchase', 'Api\MobileMLMApiController@purchasePackage')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/goals', 'Api\MobileMLMApiController@getGoals')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/leaderboard/{metricType}', 'Api\MobileMLMApiController@getLeaderboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/form-data/{type}', 'Api\MobileMLMApiController@getFormData')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 — User Favorites
// ============================================================
$router->get('/api/v2/mobile/user/favorites', 'Api\MobilePropertyApiController@getFavorites')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/documents', 'Api\MobileUserApiController@getCustomerDocuments')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/documents/{id}/download', 'Api\MobileUserApiController@downloadUserDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/alerts', 'Api\MobileCustomerListsApiController@alertsGet')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/alerts', 'Api\MobileCustomerListsApiController@alertsCreate')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put('/api/v2/mobile/user/alerts/{id}', 'Api\MobileCustomerListsApiController@alertsUpdate')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/saved-searches', 'Api\MobileCustomerListsApiController@savedSearchesList')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/saved-searches', 'Api\MobileCustomerListsApiController@savedSearchCreate')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put('/api/v2/mobile/user/saved-searches/{id}', 'Api\MobileCustomerListsApiController@savedSearchUpdate')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/user/saved-searches/{id}', 'Api\MobileCustomerListsApiController@savedSearchDelete')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/whatsapp/templates', 'App\Http\Controllers\WhatsAppTemplateController@mobileList')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 — User Notifications
// ============================================================
$router->get('/api/v2/mobile/user/notifications', 'Api\MobileUserApiController@getCustomerNotifications')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/notifications/read', 'Api\MobileUserApiController@markNotificationsRead')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 — User Notifications
// ============================================================
$router->get('/api/v2/mobile/user/notifications', 'Api\MobileUserApiController@getCustomerNotifications')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/notifications/read', 'Api\MobileUserApiController@markNotificationsRead')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 — Employee Self-Service Portal
// ============================================================
// Tax Regime
$router->get('/api/v2/mobile/self-service/tax-regime', 'Api\MobileUserApiController@getTaxRegime')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/tax-regime', 'Api\MobileUserApiController@setTaxRegime')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Investment Declaration
$router->get('/api/v2/mobile/self-service/investment-declaration', 'Api\MobileUserApiController@getInvestmentDeclaration')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/investment-declaration', 'Api\MobileUserApiController@saveInvestmentDeclaration')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/investment-declaration/upload-proof', 'Api\MobileUserApiController@uploadInvestmentProof')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Form 16
$router->get('/api/v2/mobile/self-service/form16', 'Api\MobileUserApiController@getForm16List')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/form16/generate', 'Api\MobileUserApiController@generateForm16')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/form16/download/{financialYear}', 'Api\MobileUserApiController@downloadForm16')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Payslips
$router->get('/api/v2/mobile/self-service/payslips', 'Api\MobileUserApiController@getPayslips')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/payslips/{id}/download', 'Api\MobileUserApiController@downloadPayslip')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Leave Management
$router->get('/api/v2/mobile/self-service/leave', 'Api\MobileUserApiController@getLeaveBalances')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/leave-types', 'Api\MobileUserApiController@getLeaveTypes')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/leave/apply', 'Api\MobileUserApiController@applyLeave')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/leave/history', 'Api\MobileUserApiController@getLeaveHistory')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Dashboard (composite)
$router->get('/api/v2/mobile/self-service/dashboard', 'Api\MobileUserApiController@getSelfServiceDashboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Reimbursement
$router->get('/api/v2/mobile/self-service/reimbursement', 'Api\MobileUserApiController@getReimbursements')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/reimbursement', 'Api\MobileUserApiController@submitReimbursement')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Profile
$router->get('/api/v2/mobile/self-service/profile', 'Api\MobileUserApiController@getProfile')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/profile', 'Api\MobileUserApiController@updateProfile')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/profile/change-password', 'Api\MobileUserApiController@changePassword')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Attendance
$router->get('/api/v2/mobile/self-service/attendance', 'Api\MobileUserApiController@getAttendance')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/attendance/stats', 'Api\MobileUserApiController@getAttendanceStats')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 — Employee Self-Service: Encashment, Overtime, Helpdesk, Training
// ============================================================

// Encashment
$router->get('/api/v2/mobile/self-service/encashment', 'Api\MobileUserApiController@getEncashment')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/encashment/apply', 'Api\MobileUserApiController@applyEncashment')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Overtime
$router->get('/api/v2/mobile/self-service/overtime', 'Api\MobileUserApiController@getOvertime')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/overtime/apply', 'Api\MobileUserApiController@requestOvertime')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/overtime/{id}', 'Api\MobileUserApiController@getOvertimeDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Helpdesk / Tickets
$router->get('/api/v2/mobile/self-service/helpdesk', 'Api\MobileUserApiController@getHelpdeskTickets')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/helpdesk/create', 'Api\MobileUserApiController@createTicket')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/helpdesk/{id}', 'Api\MobileUserApiController@getTicketDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/helpdesk/{id}/reply', 'Api\MobileUserApiController@addTicketReply')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/helpdesk/{id}/close', 'Api\MobileUserApiController@closeTicket')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Training
$router->get('/api/v2/mobile/self-service/training', 'Api\MobileUserApiController@getTrainingCourses')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/training/{id}', 'Api\MobileUserApiController@getTrainingDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/training/{id}/enroll', 'Api\MobileUserApiController@enrollInTraining')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/training/{id}/progress', 'Api\MobileUserApiController@getTrainingProgress')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/training/{id}/contents', 'Api\MobileUserApiController@getTrainingContents')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/training/{id}/complete', 'Api\MobileUserApiController@completeTrainingModule')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Asset Assignment
$router->get('/api/v2/mobile/self-service/assets', 'Api\MobileUserApiController@getAssets')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/assets/report-issue', 'Api\MobileUserApiController@reportAssetIssue')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Expense claims (own claims only; reuses ExpenseReimbursementService)
$router->get('/api/v2/mobile/self-service/expenses', 'Api\MobileUserApiController@getExpenseClaims')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/expense-categories', 'Api\MobileUserApiController@getExpenseCategories')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/expenses/{id}', 'Api\MobileUserApiController@getExpenseClaimDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/expenses', 'Api\MobileUserApiController@submitExpenseClaim')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Two-factor authentication (TOTP) - same TotpService as the web desk
$router->get('/api/v2/mobile/user/two-factor', 'Api\MobileUserApiController@getTwoFactorStatus')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/two-factor/enable', 'Api\MobileUserApiController@enableTwoFactor')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/two-factor/disable', 'Api\MobileUserApiController@disableTwoFactor')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Customer -> Associate Partner upgrade (shared AssociateUpgradeService, Rs.500 bonus)
$router->post('/api/v2/mobile/user/upgrade-to-associate', 'Api\MobileUserApiController@upgradeToAssociate')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/two-factor/backup-codes', 'Api\MobileUserApiController@getTwoFactorBackupCodes')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Performance & goals (employee self-service)
$router->get('/api/v2/mobile/self-service/performance', 'Api\MobileUserApiController@getEmployeePerformance')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/performance/progress', 'Api\MobileUserApiController@recordPerformanceProgress')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/holidays', 'Api\MobileUserApiController@getHolidays')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Construction tracking (customer's booked plots)
$router->get('/api/v2/mobile/customer/construction-track', 'Api\MobileUserApiController@getConstructionTrack')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Snagging / defect reports (customer's own bookings)
$router->get('/api/v2/mobile/customer/snagging', 'Api\MobileUserApiController@getSnagging')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/customer/snagging', 'Api\MobileUserApiController@submitSnagging')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Nominee sheet (read-only; Aadhaar masked, changes go through the legal desk)
$router->get('/api/v2/mobile/customer/nominee-sheet', 'Api\MobileUserApiController@getNomineeSheet')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Insurance claims (customer policies/claims; submit mirrors the web desk)
$router->get('/api/v2/mobile/customer/insurance-claims', 'Api\MobileUserApiController@getInsuranceClaims')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/customer/insurance-claims', 'Api\MobileUserApiController@submitInsuranceClaim')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Announcements
$router->get('/api/v2/mobile/self-service/announcements', 'Api\MobileUserApiController@getAnnouncements')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/announcements/{id}/read', 'Api\MobileUserApiController@markAnnouncementRead')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Advances / Salary Advances
$router->get('/api/v2/mobile/self-service/advances', 'Api\MobileUserApiController@getAdvances')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/advances/apply', 'Api\MobileUserApiController@applyAdvance')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/advances/{id}', 'Api\MobileUserApiController@getAdvanceDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Grievances
$router->get('/api/v2/mobile/self-service/grievances', 'Api\MobileUserApiController@getGrievances')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/grievances/create', 'Api\MobileUserApiController@createGrievance')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/grievances/{id}', 'Api\MobileUserApiController@getGrievanceDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/grievances/{id}/comment', 'Api\MobileUserApiController@addGrievanceComment')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/grievances/{id}/close', 'Api\MobileUserApiController@closeGrievance')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Shift Swaps
$router->get('/api/v2/mobile/self-service/shift-swaps', 'Api\MobileUserApiController@getShiftSwaps')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/shift-swaps/request', 'Api\MobileUserApiController@requestShiftSwap')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/shift-swaps/{id}', 'Api\MobileUserApiController@getShiftSwapDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/shift-swaps/{id}/respond', 'Api\MobileUserApiController@respondShiftSwap')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Announcements
$router->get('/api/v2/mobile/self-service/announcements', 'Api\MobileUserApiController@getAnnouncements')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/self-service/announcements/{id}/read', 'Api\MobileUserApiController@markAnnouncementRead')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Gratuity & F&F
$router->get('/api/v2/mobile/gratuity/calculator', 'Api\MobileUserApiController@gratuityCalculator')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/gratuity/report', 'Api\MobileUserApiController@gratuityReport')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/gratuity/detail/{id}', 'Api\MobileUserApiController@gratuityDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/fnf/calculator', 'Api\MobileUserApiController@fnfCalculator')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/fnf/process', 'Api\MobileUserApiController@fnfProcess')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// Attendance
$router->get('/api/v2/mobile/self-service/attendance', 'Api\MobileUserApiController@getAttendance')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/self-service/attendance/stats', 'Api\MobileUserApiController@getAttendanceStats')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 — FCM Token Registration
// ============================================================
$router->post('/api/v2/mobile/fcm/register', 'Api\MobileAuthApiController@registerFcmToken')->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/user/favorites', 'Api\MobilePropertyApiController@addFavorite')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/user/favorites/{id}', 'Api\MobilePropertyApiController@removeFavorite')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/favorites/check', 'Api\MobilePropertyApiController@checkFavorite')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/favorites/stats', 'Api\MobilePropertyApiController@getFavoritesStats')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 — Colonies & Plots (Public Browsing)
// ============================================================
$router->get('/api/v2/mobile/colonies', 'Api\MobilePropertyApiController@getColonies');
$router->get('/api/v2/mobile/colonies/{id}', 'Api\MobilePropertyApiController@getColonyDetail');
$router->get('/api/v2/mobile/colonies/{id}/stats', 'Api\MobilePropertyApiController@getColonyStats');
$router->get('/api/v2/mobile/colonies/{id}/plots', 'Api\MobilePropertyApiController@getColonyPlots');
$router->get('/api/v2/mobile/colonies/{id}/health', 'Api\MobilePropertyApiController@getColonyHealth');
$router->get('/api/v2/mobile/colonies/health/all', 'Api\MobilePropertyApiController@getAllColoniesHealth');
$router->get('/api/v2/mobile/testimonials', 'Api\MobilePropertyApiController@getTestimonials');

$router->get('/api/v2/mobile/plots/{id}', 'Api\MobilePropertyApiController@getPlotDetail');
$router->post('/api/v2/mobile/plots/{id}/hold', 'Api\MobilePropertyApiController@holdPlot')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/plots/{id}/release', 'Api\MobilePropertyApiController@releasePlot')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 — Property Marketplace / Premium Listings
// ============================================================
$router->get('/api/v2/mobile/marketplace', 'Api\MobilePropertyApiController@getMarketplace');
$router->get('/api/v2/mobile/marketplace/premium', 'Api\MobilePropertyApiController@getPremiumProperties');

// Public property browsing (no auth required)
$router->get('/api/v2/mobile/properties/browse', 'Api\MobilePropertyApiController@properties');
// Public marketplace detail (the app's Properties tab is public). The
// controller strips owner_contact, so removing auth here is deliberate.
$router->get('/api/v2/mobile/properties/{id}', 'Api\MobilePropertyApiController@propertyDetail');
$router->get('/api/v2/mobile/plots/all', 'Api\MobilePropertyApiController@getAllPlots');

// Property detail + search under /api/v2/mobile/ prefix
$router->get('/api/v2/mobile/properties/featured', 'Api\MobilePropertyApiController@getFeaturedProperties')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 — Township Operations: Maintenance, Grievances, Site Visits
// ============================================================
$router->get('/api/v2/mobile/maintenance-dues', 'Api\MobileTownshipApiController@getMaintenanceDues');
$router->post('/api/v2/mobile/maintenance-dues/{id}/pay', 'Api\MobileTownshipApiController@payMaintenanceDue');
$router->get('/api/v2/mobile/township-grievances', 'Api\MobileTownshipApiController@getTownshipGrievances');
$router->post('/api/v2/mobile/township-grievances', 'Api\MobileTownshipApiController@createTownshipGrievance');
$router->post('/api/v2/mobile/site-visits/book', 'Api\MobileTownshipApiController@bookSiteVisit');
$router->get('/api/v2/mobile/site-visits/my-visits', 'Api\MobileTownshipApiController@getMySiteVisits');

// ============================================================
// MOBILE API V2 — Township Operations & Utilities (read-only monitoring)
// ============================================================
$router->get('/api/v2/mobile/township/operations', 'Api\MobileTownshipOpsApiController@getOperations')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/township/operations/{type}', 'Api\MobileTownshipOpsApiController@getUtilityDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/township/colonies/{id}/utilities', 'Api\MobileTownshipOpsApiController@getColonyUtilities');
$router->get('/api/v2/mobile/solar/requests', 'Api\MobileTownshipOpsApiController@getSolarRequests')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/solar/apply', 'Api\MobileTownshipOpsApiController@applySolarRequest')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/discover/feed', 'Api\MobilePropertyApiController@discoverFeed');

// ============================================================
// MOBILE API V2 — Web-to-Mobile Parity Endpoints (Customer & Associate)
// ============================================================
$router->get('/api/v2/mobile/passbook', 'Api\MobileFeatureEndpointsController@getPassbook');
$router->post('/api/v2/mobile/passbook/simulate', 'Api\MobileFeatureEndpointsController@simulatePrepayment');
$router->get('/api/v2/mobile/passbook/{bookingId}/statement-pdf', 'Api\MobileFeatureEndpointsController@statementPdf')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/plot-transfers', 'Api\MobileFeatureEndpointsController@getPlotTransfers');
$router->post('/api/v2/mobile/plot-transfers/apply', 'Api\MobileFeatureEndpointsController@applyPlotTransfer');
$router->get('/api/v2/mobile/foreclosure/preview', 'Api\MobileFeatureEndpointsController@getForeclosurePreview');
$router->post('/api/v2/mobile/foreclosure/request', 'Api\MobileFeatureEndpointsController@requestForeclosure');
$router->get('/api/v2/mobile/nri-desk', 'Api\MobileFeatureEndpointsController@getNriDesk');
$router->post('/api/v2/mobile/nri-desk/inquiry', 'Api\MobileFeatureEndpointsController@submitNriInquiry');
$router->get('/api/v2/mobile/customer-journey/{bookingId}', 'Api\MobileFeatureEndpointsController@getCustomerJourney');
$router->get('/api/v2/mobile/associate/id-card', 'Api\MobileFeatureEndpointsController@getAssociateIdCard');
$router->get('/api/v2/mobile/associate/marketing-posters', 'Api\MobileFeatureEndpointsController@getAssociatePosters');
$router->get('/api/v2/mobile/associate/tds', 'Api\MobileFeatureEndpointsController@getAssociateTds');
$router->get('/api/v2/mobile/associate/bonanza-races', 'Api\MobileFeatureEndpointsController@getAssociateBonanza');
$router->get('/api/v2/mobile/agent/collections', 'Api\MobileFeatureEndpointsController@getAgentCollections');
$router->post('/api/v2/mobile/agent/collections/create', 'Api\MobileFeatureEndpointsController@createAgentCollection');

// Sponsor change requests (reasoned, admin-approved; never self-service)
$router->get('/api/v2/mobile/sponsor-change/current', 'Api\MobileFeatureEndpointsController@getSponsorChangeCurrent');
$router->post('/api/v2/mobile/sponsor-change/request', 'Api\MobileFeatureEndpointsController@submitSponsorChange');
$router->get('/api/v2/mobile/sponsor-change/requests', 'Api\MobileFeatureEndpointsController@getMySponsorChangeRequests');
$router->post('/api/v2/mobile/sponsor-change/requests/{id}/cancel', 'Api\MobileFeatureEndpointsController@cancelSponsorChange');

// Registry Desk & Sub-Registrar Appointments
$router->get('/api/v2/mobile/registry/desk', 'Api\MobileFeatureEndpointsController@getRegistryDesk');
$router->post('/api/v2/mobile/registry/book', 'Api\MobileFeatureEndpointsController@bookRegistrySlot');

// Colony Construction & Drone Timelapse
$router->get('/api/v2/mobile/colony/{id}/timelapse', 'Api\MobileFeatureEndpointsController@getColonyTimelapse');

// Digital Allotment Letter Acceptance
$router->get('/api/v2/mobile/allotments', 'Api\MobileFeatureEndpointsController@getAllotments');
$router->post('/api/v2/mobile/allotments/accept', 'Api\MobileFeatureEndpointsController@acceptAllotment');
$router->get('/api/v2/mobile/allotments/{id}/download', 'Api\MobileFeatureEndpointsController@downloadAllotmentLetter');

// Associate Commission Advances & Festival Loans
$router->get('/api/v2/mobile/associate/advances', 'Api\MobileFeatureEndpointsController@getAssociateAdvances');
$router->post('/api/v2/mobile/associate/advances/apply', 'Api\MobileFeatureEndpointsController@applyAssociateAdvance');

// Associate Official Document Vault
$router->get('/api/v2/mobile/associate/documents', 'Api\MobileFeatureEndpointsController@getAssociateDocuments');
// Associate's own customer book (allow-listed columns, tenant + associate scoped)
$router->get('/api/v2/mobile/associate/my-customers', 'Api\MobileFeatureEndpointsController@getAssociateCustomers')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// One customer detail with owned bookings (e-sign / nominee / cleared paid sum)
$router->get('/api/v2/mobile/associate/customers/{id}', 'Api\MobileFeatureEndpointsController@getAssociateCustomerDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Call recordings (own recordings only; playback/download stay on the web desk)
$router->get('/api/v2/mobile/associate/call-recordings', 'Api\MobileFeatureEndpointsController@getAssociateCallRecordings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/associate/call-recordings/{id}/note', 'Api\MobileFeatureEndpointsController@addCallRecordingNote')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Workflow automation rules (read-only; the builder stays on the web desk)
$router->get('/api/v2/mobile/associate/workflows', 'Api\MobileFeatureEndpointsController@getAssociateWorkflows')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Payment receipts for bookings where I am the associate
$router->get('/api/v2/mobile/associate/payment-history', 'Api\MobileFeatureEndpointsController@getAssociatePaymentHistory')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Career rank rewards (read + claim; the claim workflow is the same service as web)
$router->get('/api/v2/mobile/associate/rewards', 'Api\MobileFeatureEndpointsController@getAssociateRewards')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/associate/rewards/{id}/claim', 'Api\MobileFeatureEndpointsController@claimAssociateReward')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Commission disputes (list + raise; admin resolves on the web desk)
$router->get('/api/v2/mobile/associate/commission-disputes', 'Api\MobileFeatureEndpointsController@getAssociateCommissionDisputes')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/associate/commission-disputes', 'Api\MobileFeatureEndpointsController@raiseAssociateCommissionDispute')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Leadership & site-visit allowances (read-only; claims stay on the web desk)
$router->get('/api/v2/mobile/associate/allowances', 'Api\MobileFeatureEndpointsController@getAssociateAllowances')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Associate web-parity: my customers' locker documents (read-only), legal
// consent status/accept, complaints assigned to me (read-only v1)
$router->get('/api/v2/mobile/associate/customer-documents', 'Api\MobileFeatureEndpointsController@getAssociateCustomerDocuments');
$router->get('/api/v2/mobile/associate/customer-documents/{id}/download', 'Api\MobileFeatureEndpointsController@downloadAssociateCustomerDocument');
$router->get('/api/v2/mobile/associate/legal-consent/status', 'Api\MobileFeatureEndpointsController@getAssociateLegalConsent');
$router->post('/api/v2/mobile/associate/legal-consent/accept', 'Api\MobileFeatureEndpointsController@acceptAssociateLegalConsent');
$router->get('/api/v2/mobile/associate/complaints', 'Api\MobileFeatureEndpointsController@getAssociateComplaints');

// Multi-Channel Notification Preferences
$router->get('/api/v2/mobile/notification-preferences', 'Api\MobileFeatureEndpointsController@getNotificationPreferences');
$router->post('/api/v2/mobile/notification-preferences/save', 'Api\MobileFeatureEndpointsController@saveNotificationPreferences');

// Daily Cash Drawer & Safe Closing Desk
$router->get('/api/v2/mobile/cash-drawer/today', 'Api\MobileFeatureEndpointsController@getCashDrawerToday')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/cash-drawer/close', 'Api\MobileFeatureEndpointsController@submitCashDrawerClosing')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');

// Property Auctions & Live Bidding Desk
$router->get('/api/v2/mobile/auctions', 'Api\MobileFeatureEndpointsController@getAuctions');
$router->post('/api/v2/mobile/auctions/{id}/bid', 'Api\MobileFeatureEndpointsController@placeAuctionBid');

// Farmer & Landowner Partner Desk
$router->get('/api/v2/mobile/farmer/dashboard', 'Api\MobileFeatureEndpointsController@getFarmerDashboard');
$router->post('/api/v2/mobile/farmer/offer-land', 'Api\MobileFeatureEndpointsController@submitFarmerLandOffer');

// VIP Executive Meeting & Consultation Scheduler
$router->get('/api/v2/mobile/meetings/slots', 'Api\MobileFeatureEndpointsController@getExecutiveMeetings');
$router->post('/api/v2/mobile/meetings/book', 'Api\MobileFeatureEndpointsController@bookExecutiveMeeting');

// Rental Property Marketplace (किराया का घर)
$router->get('/api/v2/rentals', 'Api\MobileFeatureEndpointsController@getRentals');
$router->post('/api/v2/rentals/post', 'Api\MobileFeatureEndpointsController@postRental');
$router->get('/api/v2/mobile/rentals', 'Api\MobileFeatureEndpointsController@getRentals');
$router->post('/api/v2/mobile/rentals/post', 'Api\MobileFeatureEndpointsController@postRental');

$router->get('/api/health', 'Api\SystemController@health');
$router->get('/api/ai/health', 'Api\SystemController@aiHealth');
$router->get('/api/properties', 'Api\PropertyController@index');
$router->post('/api/contact', 'Api\ApiEnquiryController@store');
$router->post('/api/newsletter', 'Api\NewsletterController@subscribe');
$router->post('/api/property-inquiry', 'Api\ApiEnquiryController@propertyInquiry');

// Location API (Pan-India)
$router->get('/api/locations', 'Api\LocationApiController@index');
$router->get('/api/locations/state/{id}', 'Api\LocationApiController@byState');
$router->get('/api/locations/district/{id}', 'Api\LocationApiController@byDistrict');

// Notification API
$router->post('/api/notification', 'Api\NotificationController@create');


// Payment Gateway API Routes
$router->post('/api/payment/phonepe/initiate', 'Api\PaymentGatewayController@initiatePhonePe')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/payment/phonepe/verify/{transactionId}', 'Api\PaymentGatewayController@verifyPhonePe')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/payment/phonepe/webhook', 'Api\PaymentGatewayController@phonePeWebhook');
$router->post('/api/payment/gpay/initiate', 'Api\PaymentGatewayController@initiateGPay')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/payment/upi/qrcode', 'Api\PaymentGatewayController@generateQRCode')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/payment/upi/callback', 'Api\PaymentGatewayController@upiCallback');
$router->get('/api/payment/status/{orderId}', 'Api\PaymentGatewayController@getStatus')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/payment/methods', 'Api\PaymentGatewayController@getPaymentMethods')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');


// AI Assistant API Routes
$router->post('/api/assistant/chat', 'App\\Http\\Controllers\\AIAssistantController@chat');
$router->post('/api/v2/mobile/ai/parse-lead', 'App\\Http\\Controllers\\AIAssistantController@parseLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Gemini AI API Routes
$router->post('/api/gemini/chat', 'Api\GeminiApiController@chat');
$router->post('/api/gemini/generate', 'Api\GeminiApiController@generateContent');
$router->post('/api/gemini/recommendations', 'Api\GeminiApiController@propertyRecommendations');
$router->post('/api/gemini/support', 'Api\GeminiApiController@customerSupport');
$router->post('/api/gemini/market-analysis', 'Api\GeminiApiController@marketAnalysis');
$router->post('/api/gemini/social-media', 'Api\GeminiApiController@socialMediaContent');
$router->get('/api/gemini/test', 'Api\GeminiApiController@testConnection');
$router->get('/api/gemini/status', 'Api\GeminiApiController@getStatus');

// Farmer Management Routes
require_once __DIR__ . '/farmers.php';

// Event Bus Management Routes
require_once __DIR__ . '/events.php';

// Core Functions Management Routes - Now integrated in web.php
$router->get('/api/ai/recommendations', 'App\\Http\\Controllers\\AIAssistantController@recommendations');
$router->get('/api/ai/analyze/{id}', 'App\\Http\\Controllers\\AIAssistantController@analyze');
// Browser-extension endpoints (POST JSON; see extension/background.js)
$router->post('/api/ai/rewrite', 'App\\Http\\Controllers\\AIAssistantController@rewrite');
$router->post('/api/ai/summarize', 'App\\Http\\Controllers\\AIAssistantController@summarize');
$router->post('/api/ai/translate', 'App\\Http\\Controllers\\AIAssistantController@translate');
$router->post('/api/ai/quick-share', 'App\\Http\\Controllers\\AIAssistantController@quickShare');
$router->post('/api/ai/save-lead', 'App\\Http\\Controllers\\AIAssistantController@saveLead');
$router->get('/api/notifications/unread', 'App\\Http\\Controllers\\AIAssistantController@unreadCount');

// Monitoring API Routes
$router->get('/api/monitoring/health', 'App\\Http\\Controllers\\MonitoringController@healthCheck');

// ============================================================
// MOBILE API V2 (legacy prefix - same handlers as /api/v2/mobile/*)
// ============================================================
// NOTE (S449): this namespace had NO auth middleware on its user-scoped
// routes, so $GLOBALS['api_user_id'] was never set. Every one of them
// then 401'd - and dashboardV2/dashboardV3 silently answered with the
// dashboard of user id 0 (always empty) instead of the caller's own.
// The canonical /api/v2/mobile/* twins already carry ApiAuthMiddleware;
// mirror that here. Public browse/search stay open, exactly like their
// canonical counterparts (/api/v2/mobile/properties/browse, .../search).
$router->post('/api/mobile/auth/login', 'Api\MobileAuthApiController@loginV2');
$router->post('/api/mobile/auth/refresh', 'Api\MobileAuthApiController@refreshV2');
$router->get('/api/mobile/profile', 'Api\MobileUserApiController@profileV2')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/mobile/properties', 'Api\MobilePropertyApiController@properties');
$router->get('/api/mobile/dashboard', 'Api\MobileUserApiController@dashboardV2')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/mobile/notifications/register', 'Api\MobileUserApiController@registerPushTokenV2')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// MOBILE API V2 EXTENDED — Properties, Bookings, Inquiries, Profile
// ============================================================
$router->get('/api/mobile/v2/properties', 'Api\MobilePropertyApiController@browseProperties');
$router->get('/api/mobile/v2/properties/search', 'Api\MobilePropertyApiController@searchProperties');
$router->get('/api/mobile/v2/properties/{id}', 'Api\MobilePropertyApiController@propertyDetail');
$router->get('/api/mobile/v2/bookings', 'Api\MobileBookingApiController@listBookings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/mobile/v2/bookings/{id}', 'Api\MobileBookingApiController@bookingDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/mobile/v2/bookings/{id}/pay', 'Api\MobileBookingApiController@recordBookingPayment')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/mobile/v2/inquiries', 'Api\MobileUserApiController@submitInquiryV2');
$router->get('/api/mobile/v2/inquiries', 'Api\MobileUserApiController@listInquiries')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put('/api/mobile/v2/profile', 'Api\MobileUserApiController@updateProfileV2')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/mobile/v2/dashboard', 'Api\MobileUserApiController@dashboardV3')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Employee Dashboard API Routes (mobile v2)
$router->get('/api/mobile/v2/employee/dashboard', 'Api\MobileAdminApiController@employeeDashboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/mobile/v2/employee/tasks', 'Api\MobileAdminApiController@employeeTasks')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/mobile/v2/employee/attendance', 'Api\MobileAdminApiController@employeeAttendance')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// AI Dashboard API Routes
$router->post('/api/ai-dashboard/training', 'App\\Http\\Controllers\\AIDashboardController@startTraining');
$router->post('/api/ai-dashboard/reset', 'App\\Http\\Controllers\\AIDashboardController@resetMemory');
$router->post('/api/ai-dashboard/export', 'App\\Http\\Controllers\\AIDashboardController@exportData');
$router->get('/api/ai-dashboard/training-log', 'App\\Http\\Controllers\\AIDashboardController@getTrainingLog');

// Analytics API Routes
$router->get('/api/analytics/metrics', 'Api\AnalyticsController@getRealTimeMetrics');
$router->post('/api/analytics/export', 'Api\AnalyticsController@exportData');
$router->get('/api/analytics/properties', 'Api\AnalyticsController@getPropertyAnalytics');
$router->get('/api/analytics/users', 'Api\AnalyticsController@getUserAnalytics');

// Meta WhatsApp Business Cloud API: catalog feed (webhook lives in routes/web.php)
$router->get('/api/whatsapp/catalog-feed', 'App\\Http\\Controllers\\Api\\WhatsAppCatalogFeedController@feed');

// WhatsApp Templates API Routes
$router->post('/api/whatsapp-templates/create', 'App\\Http\\Controllers\\WhatsAppTemplateController@createTemplate');
$router->post('/api/whatsapp-templates/update/{id}', 'App\\Http\\Controllers\\WhatsAppTemplateController@updateTemplate');
$router->delete('/api/whatsapp-templates/delete/{id}', 'App\\Http\\Controllers\\WhatsAppTemplateController@deleteTemplate');
$router->post('/api/whatsapp-templates/send-test', 'App\\Http\\Controllers\\WhatsAppTemplateController@sendTestMessage');
$router->get('/api/whatsapp-templates/stats', 'App\\Http\\Controllers\\WhatsAppTemplateController@getUsageStats');
$router->get('/api/whatsapp-templates/preview/{id}', 'App\\Http\\Controllers\\WhatsAppTemplateController@previewTemplate');

// Referral API Routes
$router->get('/api/v2/verify-referral', 'Api\ReferralController@verify');
$router->get('/api/referral/dashboard', 'Api\ReferralController@dashboard')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/referral/stats', 'Api\ReferralController@stats')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/referral/list', 'Api\ReferralController@index')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/referral/track', 'Api\MobileMLMApiController@trackReferral')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');


// Attendance API Routes (geo-fenced to office)
$router->post('/api/attendance/punch-in', 'Api\MobileMLMApiController@punchIn')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/attendance/punch-out', 'Api\MobileMLMApiController@punchOut')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/attendance/status', 'Api\MobileMLMApiController@attendanceStatus')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');


// MLM API Routes
$router->get('/api/mlm/analytics', 'App\\Http\\Controllers\\MLMController@getAnalytics');
$router->post('/api/mlm/commission', 'App\\Http\\Controllers\\MLMController@calculateCommission');
$router->get('/api/mlm/network-tree', 'App\\Http\\Controllers\\MLMController@getNetworkTree');
$router->get('/api/mlm/commission-history', 'App\\Http\\Controllers\\MLMController@getCommissionHistory');
$router->get('/api/mlm/my-rank', 'App\\Http\\Controllers\\MLMController@myRank');
$router->get('/api/mlm/member-details', 'App\\Http\\Controllers\\MLMController@getMemberDetails');

// AI Valuation API Routes
$router->post('/api/ai-valuation/calculator', 'App\\Http\\Controllers\\AIValuationController@calculateValuation');
$router->get('/api/ai-valuation/market-trends', 'App\\Http\\Controllers\\AIValuationController@getMarketTrends');
$router->post('/api/ai-valuation/investment-analysis', 'App\\Http\\Controllers\\AIValuationController@getInvestmentAnalysis');

// Legacy Mobile API Routes (v1 — Deprecated, use /api/v2/mobile/*)
// These routes are kept for backward compatibility. Added Sunset/Deprecation headers via middleware.
// v1 routes will be removed in a future release. Please migrate to /api/v2/mobile/* endpoints.
$router->get('/api/v1/mobile/properties', 'Api\MobilePropertyApiController@properties')
    ->middleware('App\Http\Middleware\DeprecationHeaderMiddleware');
$router->get('/api/v1/mobile/properties/{id}', 'Api\MobilePropertyApiController@property')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware')
    ->middleware('App\Http\Middleware\DeprecationHeaderMiddleware');
$router->get('/api/v1/mobile/leads', 'Api\CRMController@leads')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware')
    ->middleware('App\Http\Middleware\DeprecationHeaderMiddleware');
$router->post('/api/v1/mobile/leads', 'Api\CRMController@createLead')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware')
    ->middleware('App\Http\Middleware\DeprecationHeaderMiddleware');
$router->get('/api/v1/mobile/user/profile', 'Api\MobileUserApiController@userProfile')
    ->middleware('App\Http\Middleware\DeprecationHeaderMiddleware');
$router->get('/api/v1/search/properties', 'Api\SearchController@searchProperties')
    ->middleware('App\Http\Middleware\DeprecationHeaderMiddleware');
$router->post('/api/v1/finance/emi-calculate', 'Api\NewFeaturesApiController@calculateEmi')
    ->middleware('App\Http\Middleware\DeprecationHeaderMiddleware');
$router->post('/api/v1/ocr/extract', 'Api\NewFeaturesApiController@ocrExtract')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Advanced Search API Routes
$router->get('/api/search/suggestions', 'Api\SearchController@getSuggestions');
$router->get('/api/search/facets', 'Api\SearchController@getFacets');
$router->get('/api/search/recent', 'Api\SearchController@getRecentSearches');
$router->get('/api/search/popular', 'Api\SearchController@getPopularSearches');
$router->post('/api/search/clear-cache', 'Api\SearchController@clearCache');

// Voice Agent API Routes
$router->post('/api/voice-agent/start-call', 'App\Http\Controllers\Api\VoiceAgentController@startCall')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/voice-agent/process-response', 'App\Http\Controllers\Api\VoiceAgentController@processResponse')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/voice-agent/session/{id}', 'App\Http\Controllers\Api\VoiceAgentController@getSession')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/voice-agent/end-call', 'App\Http\Controllers\Api\VoiceAgentController@endCall')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/voice-agent/schedule', 'App\Http\Controllers\Api\VoiceAgentController@getSchedule')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/voice-agent/schedule', 'App\Http\Controllers\Api\VoiceAgentController@scheduleCall')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/voice-agent/extracted-leads', 'App\Http\Controllers\Api\VoiceAgentController@getExtractedLeads')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/voice-agent/extracted-leads/convert/{id}', 'App\Http\Controllers\Api\VoiceAgentController@convertExtractedLead')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/voice-agent/stats', 'App\Http\Controllers\Api\VoiceAgentController@getStats')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/voice-agent/call-history', 'App\Http\Controllers\Api\VoiceAgentController@getCallHistory')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');


// AI Agent API Routes (Mobile App)
$router->get('/api/v2/mobile/ai-agent/providers', 'App\Http\Controllers\Api\AIAgentApiController@providers');
$router->post('/api/v2/mobile/ai-agent/chat', 'App\Http\Controllers\Api\AIAgentApiController@chat');
// Security audit F2 (2026-12-11): sibling endpoints were public —
// analytics/stats leaked all-tenant aggregates, feedback accepted
// anonymous writes, decide/process-lead burned AI quota unauthenticated.
// App callers (dashboard, internal agent, provider) all send the Bearer
// token via interceptor when logged in. chat + providers stay public
// by design (optional-bearer guest chat; provider keys are stripped).
$router->post('/api/v2/mobile/ai-agent/process-lead', 'App\Http\Controllers\Api\AIAgentApiController@processLead')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/ai-agent/analyze-property', 'App\Http\Controllers\Api\AIAgentApiController@analyzeProperty')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/ai-agent/recommendations', 'App\Http\Controllers\Api\AIAgentApiController@recommendations')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/ai-agent/decide', 'App\Http\Controllers\Api\AIAgentApiController@decide')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/ai-agent/feedback', 'App\Http\Controllers\Api\AIAgentApiController@feedback')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/ai-agent/stats', 'App\Http\Controllers\Api\AIAgentApiController@stats')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/ai-agent/analytics', 'App\Http\Controllers\Api\AIAgentApiController@analytics')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Live Chat Widget API (Mobile App) - aliases for existing /api/chat/* routes
$router->post('/api/v2/mobile/chat/start', 'App\Http\Controllers\Front\LiveChatWidgetController@start');
$router->post('/api/v2/mobile/chat/send', 'App\Http\Controllers\Front\LiveChatWidgetController@send');
$router->get('/api/v2/mobile/chat/poll', 'App\Http\Controllers\Front\LiveChatWidgetController@poll');
$router->get('/api/v2/mobile/chat/history', 'App\Http\Controllers\Front\LiveChatWidgetController@history');
$router->get('/api/v2/mobile/chat/widget', 'App\Http\Controllers\Front\LiveChatWidgetController@widget');

// Auto-Dialer API (call scheduling, bulk messaging)
$router->post('/api/v2/mobile/auto-dialer/schedule', 'App\Http\Controllers\Api\AutoDialerController@schedule')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/auto-dialer/bulk-schedule', 'App\Http\Controllers\Api\AutoDialerController@bulkSchedule')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/v2/mobile/auto-dialer/schedule', 'App\Http\Controllers\Api\AutoDialerController@getSchedule')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/auto-dialer/cancel/{id}', 'App\Http\Controllers\Api\AutoDialerController@cancel')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/auto-dialer/reschedule/{id}', 'App\Http\Controllers\Api\AutoDialerController@reschedule')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/v2/mobile/auto-dialer/stats', 'App\Http\Controllers\Api\AutoDialerController@stats')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/v2/mobile/auto-dialer/history', 'App\Http\Controllers\Api\AutoDialerController@history')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/auto-dialer/process', 'App\Http\Controllers\Api\AutoDialerController@processQueue')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/auto-dialer/send-sms', 'App\Http\Controllers\Api\AutoDialerController@sendSms')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/auto-dialer/send-whatsapp', 'App\Http\Controllers\Api\AutoDialerController@sendWhatsApp')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/auto-dialer/bulk-sms', 'App\Http\Controllers\Api\AutoDialerController@bulkSms')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/auto-dialer/bulk-whatsapp', 'App\Http\Controllers\Api\AutoDialerController@bulkWhatsApp')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/auto-dialer/ai-schedule', 'App\Http\Controllers\Api\AutoDialerController@aiSchedule')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/calls/log', 'App\Http\Controllers\Api\AutoDialerController@logCall')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/v2/mobile/calls/stats', 'App\Http\Controllers\Api\AutoDialerController@callStats')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/voice-chat', 'App\Http\Controllers\Api\AutoDialerController@voiceChat');
// Public by design: the website voice-booking widget calls this as a
// guest (no bearer token exists pre-login, so ApiAuthMiddleware 401'd
// every public conversation). Abuse is bounded by the per-IP rate
// limit at the top of voiceChat() plus ConversationEngine slot
// validation; logged-in app users still get their identity from the
// session when present.


// Voice Agent API (Mobile App) - aliases for existing /api/voice-agent/* routes
$router->post('/api/v2/mobile/voice/start-call', 'App\Http\Controllers\Api\VoiceAgentController@startCall')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/voice/process-response', 'App\Http\Controllers\Api\VoiceAgentController@processResponse')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Operator/audit endpoint: full AI call transcript + lead PII of ANY session id.
// No customer-facing caller exists in the app; admins only.
$router->get('/api/v2/mobile/voice/session/{id}', 'App\Http\Controllers\Api\VoiceAgentController@getSession')
    ->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');

$router->post('/api/v2/mobile/voice/end-call', 'App\Http\Controllers\Api\VoiceAgentController@endCall')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/v2/mobile/voice/schedule', 'App\Http\Controllers\Api\VoiceAgentController@getSchedule')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->post('/api/v2/mobile/voice/schedule', 'App\Http\Controllers\Api\VoiceAgentController@scheduleCall')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/v2/mobile/voice/stats', 'App\Http\Controllers\Api\VoiceAgentController@getStats')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

$router->get('/api/v2/mobile/voice/call-history', 'App\Http\Controllers\Api\VoiceAgentController@getCallHistory')
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');


// Voice Assistant API (Mobile App)
$router->post('/api/v2/mobile/voice-assistant/query', 'App\Http\Controllers\Api\VoiceAssistantController@query');

// Telecaller API (Mobile App)
$router->get('/api/v2/mobile/telecaller/dashboard', 'App\Http\Controllers\Api\MobileTelecallerApiController@dashboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/telecaller/report', 'App\Http\Controllers\Api\MobileTelecallerApiController@report')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/telecaller/report', 'App\Http\Controllers\Api\MobileTelecallerApiController@submitReport')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// Telecaller lead-workflow mirrors of the web portal (claim/release/outcome + pool)
$router->get('/api/v2/mobile/telecaller/leads/pool', 'App\Http\Controllers\Api\MobileTelecallerApiController@pool')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/telecaller/leads/{id}/claim', 'App\Http\Controllers\Api\MobileTelecallerApiController@claimLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/telecaller/leads/{id}/release', 'App\Http\Controllers\Api\MobileTelecallerApiController@releaseLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/telecaller/leads/{id}/outcome', 'App\Http\Controllers\Api\MobileTelecallerApiController@logOutcome')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Gemini Chatbot API (separate from GeminiApiController)
$router->post('/api/gemini/chatbot/message', 'Api\GeminiChatbotController@message')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/gemini/chatbot/history/{userId}', 'Api\GeminiChatbotController@history')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/gemini/chatbot/suggestions', 'Api\GeminiChatbotController@suggestions')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/gemini/chatbot/detect-intent', 'Api\GeminiChatbotController@detectIntent')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/gemini/chatbot/health', 'Api\GeminiChatbotController@health');

// Social Sharing API
$router->post('/api/sharing/generate', 'Api\SharingController@generate');
$router->post('/api/sharing/track', 'Api\SharingController@trackClick');

// WhatsApp Click Tracking
$router->post('/api/track/whatsapp-click', function() {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    $source = $input['source'] ?? 'unknown';
    $page = $input['page'] ?? '';
    $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
    try {
        $db = \App\Core\Database\Database::getInstance();
        $db->execute("INSERT INTO whatsapp_click_log (user_id, source_page, referral_page, clicked_at) VALUES (?, ?, ?, NOW())",
            [$userId, $source, $page]);
    } catch (\Throwable $e) {
        error_log("WA track error: " . $e->getMessage());
    }
    echo json_encode(['success' => true]);
});

// Workflow API
$router->get('/api/workflow', 'Api\WorkflowController@index');
$router->get('/api/workflow/{id}', 'Api\WorkflowController@show');
$router->post('/api/workflow', 'Api\WorkflowController@store');
$router->put('/api/workflow/{id}', 'Api\WorkflowController@update');
$router->delete('/api/workflow/{id}', 'Api\WorkflowController@destroy');

// Async Task API
$router->post('/api/async/process', 'App\Http\Controllers\Async\AsyncController@processNextTask');
$router->get('/api/async/tasks', 'App\Http\Controllers\Async\AsyncController@getTasks');
$router->post('/api/async/create', 'App\Http\Controllers\Async\AsyncController@createTaskAjax');
$router->post('/api/async/cancel/{id}', 'App\Http\Controllers\Async\AsyncController@cancelTaskAjax');
$router->post('/api/async/retry/{id}', 'App\Http\Controllers\Async\AsyncController@retryTaskAjax');

// Work Distribution API
$router->get('/api/work-distribution/analytics', 'App\Http\Controllers\Employee\WorkDistributionController@getDistributionAnalytics');

// ============================================================
// NEW API ROUTES (Batch - June 2026)
// ============================================================

// --- Api\AuthController ---
$router->post('/api/auth/login', 'Api\AuthController@login');
$router->get('/api/auth/me', 'Api\AuthController@me');
$router->post('/api/auth/refresh', 'Api\AuthController@refresh');
$router->post('/api/auth/logout', 'Api\AuthController@logout');

// --- Api\MonitorController ---
$router->get('/api/monitor/status', 'Api\\MonitorController@status');
$router->get('/api/monitor/health', 'Api\\MonitorController@health');
$router->get('/api/monitor/performance', 'Api\\MonitorController@performance');
$router->get('/api/monitor/errors', 'Api\\MonitorController@errors');

// ============================================================
// Twilio Voice Webhooks (Cluster 2 - 2026-06-05)
// ============================================================
// Inbound from Twilio. CSRF is bypassed (HMAC-signed by Twilio).
$router->post('/api/twilio/voice', 'Api\TwilioVoiceWebhookController@voice');
$router->post('/api/twilio/voice/status', 'Api\TwilioVoiceWebhookController@status');
$router->post('/api/twilio/voice/recording', 'Api\TwilioVoiceWebhookController@recording');

// ============================================================
// Auto-generated API Documentation (Cluster 4 - 2026-06-05)
// ============================================================
// DocsController introspects the live Router and generates an OpenAPI 3.0 spec.
// CSRF is bypassed for these GET endpoints (read-only, no state mutation).
$router->get('/api/docs', 'App\Http\Controllers\Api\DocsController@index');
$router->get('/api/docs/spec', 'App\Http\Controllers\Api\DocsController@spec');
$router->get('/api/docs/spec/{version}', 'App\Http\Controllers\Api\DocsController@specVersion');
$router->get('/api/docs/list', 'App\Http\Controllers\Api\DocsController@list');
$router->post('/api/twilio/voice/gather', 'Api\TwilioVoiceWebhookController@gather');

// GET returns a friendly status page instead of a panic-inducing 404.
$router->get('/api/twilio/voice', function() {
    header('Content-Type: text/plain; charset=utf-8');
    echo "APS Dream Home - Twilio Voice Webhook\n\n" .
         "This is an HTTP endpoint for Twilio, not a web page.\n" .
         "POST requests only. Twilio sends X-Twilio-Signature\n" .
         "(HMAC-SHA1 of URL + params, keyed by the account auth token)\n" .
         "which is verified before any TwiML is generated.\n\n" .
         "Status: OK - webhook is live.\n";
    exit;
});
$router->get('/api/twilio/voice/status', function() {
    header('Content-Type: text/plain; charset=utf-8');
    echo "APS Dream Home - Twilio Call Status Callback\n\nPOST only. Status: OK - callback is live.\n";
    exit;
});
$router->get('/api/twilio/voice/recording', function() {
    header('Content-Type: text/plain; charset=utf-8');
    echo "APS Dream Home - Twilio Recording Ready Callback\n\nPOST only. Status: OK - callback is live.\n";
    exit;
});
$router->get('/api/twilio/voice/gather', function() {
    header('Content-Type: text/plain; charset=utf-8');
    echo "APS Dream Home - Twilio Gather Callback\n\nPOST only. Status: OK - callback is live.\n";
    exit;
});


// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
// CRM API (Flutter Lead Management + Pipeline + Follow-ups)
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
$crmPrefix = '/api/v2/mobile/crm';

// Public endpoints (no auth — for lead capture forms)
$router->post("$crmPrefix/capture", 'Api\CRMController@captureForm');

// Authenticated endpoints
$router->get("$crmPrefix/dashboard", 'Api\CRMController@dashboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/admin-overview", 'Api\CRMController@adminOverview')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/pipeline", 'Api\CRMController@pipeline')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/pipeline/move-stage", 'Api\CRMController@moveStage')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/leads", 'Api\CRMController@leads')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/leads", 'Api\CRMController@createLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/leads/{id}", 'Api\CRMController@leadDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put("$crmPrefix/leads/{id}", 'Api\CRMController@updateLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete("$crmPrefix/leads/{id}", 'Api\CRMController@deleteLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/leads/{id}/interact", 'Api\CRMController@addInteraction')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/leads/{id}/interactions", 'Api\CRMController@getInteractions')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/leads/{id}/assign", 'Api\CRMController@assignLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/leads/{id}/transfer", 'Api\CRMController@transferLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/tasks", 'Api\CRMController@myTasks')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/tasks", 'Api\CRMController@createTask')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put("$crmPrefix/tasks/{id}/complete", 'Api\CRMController@completeTask')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/campaigns", 'Api\CRMController@campaigns')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/campaigns", 'Api\CRMController@createCampaign')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/forms", 'Api\CRMController@forms')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/admin-employees", 'Api\CRMController@adminEmployees')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/finance-overview", 'Api\CRMController@financeOverview')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/search", 'Api\CRMController@search')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/rescore-all", 'Api\CRMController@rescoreAll')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/rescore/{id}", 'Api\CRMController@rescoreLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/auto-assign", 'Api\CRMController@autoAssign')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ——— CSV Import ——————————————————————————————————————————————————————
$router->post("$crmPrefix/import-csv", 'Api\CRMController@importCsv')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ─── Marketplace lead webhooks (IndiaMart / JustDial / TradeIndia / Meta) ───
$router->post('/api/v2/leads/marketplace/{source}', 'Api\MarketplaceLeadController@webhook');
$router->get('/api/v2/leads/marketplace/docs', 'Api\MarketplaceLeadController@docs');

// ——— Deal Pipeline ———————————————————————————————————————————————————
$router->get("$crmPrefix/deals", 'Api\CRMController@deals')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/deals", 'Api\CRMController@createDeal')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/deals/pipeline", 'Api\CRMController@dealPipeline')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/deals/{id}", 'Api\CRMController@dealDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put("$crmPrefix/deals/{id}", 'Api\CRMController@updateDeal')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$crmPrefix/deals/{id}/move-stage", 'Api\CRMController@moveDealStage')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete("$crmPrefix/deals/{id}", 'Api\CRMController@deleteDeal')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ——— Score Breakdown —————————————————————————————————————————————————
$router->get("$crmPrefix/leads/{id}/score-breakdown", 'Api\CRMController@scoreBreakdown')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ——— Lead Timeline ———————————————————————————————————————————————————
$router->get("$crmPrefix/leads/{id}/timeline", 'Api\CRMController@leadTimeline')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ——— Commission Estimate —————————————————————————————————————————————
$router->get("$crmPrefix/leads/{id}/commission-estimate", 'Api\CRMController@commissionEstimate')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ——— Follow-up Reminders —————————————————————————————————————————————
$router->get("$crmPrefix/reminders", 'Api\CRMController@followUpReminders')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ——— Bulk Operations —————————————————————————————————————————————————
$router->post("$crmPrefix/bulk-update", 'Api\CRMController@bulkUpdate')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ——— Analytics ———————————————————————————————————————————————————————
$router->get("$crmPrefix/analytics/sources", 'Api\CRMController@sourceAnalytics')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/analytics/funnel", 'Api\CRMController@conversionFunnel')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$crmPrefix/analytics/agents", 'Api\CRMController@agentPerformance')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
// FLUTTER ROUTE ALIASES — Map /api/v2/mobile/* to existing routes
// Flutter app sends ALL requests under /api/v2/mobile/ prefix
// but backend routes for employee, bookings, etc use different prefixes
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�

// Employee routes (existing at /api/mobile/v2/employee/*)
$router->get('/api/v2/mobile/employee/dashboard', 'Api\MobileAdminApiController@employeeDashboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/employee/attendance', 'Api\MobileAdminApiController@employeeAttendance')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/admin/menu', 'Api\MobileAdminApiController@menu')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Bookings routes (existing at /api/mobile/v2/bookings)
$router->get('/api/v2/mobile/bookings', 'Api\MobileBookingApiController@listBookings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/bookings/{id}', 'Api\MobileBookingApiController@bookingDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/bookings/{id}/pay', 'Api\MobileBookingApiController@recordBookingPayment')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// MLM aliases (Flutter calls /mlm/commissions, /mlm/network, etc but routes exist at different names)
$router->get('/api/v2/mobile/mlm/commissions', 'Api\MobileMLMApiController@getMlmPayouts')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/network', 'Api\MobileMLMApiController@getMyTeam')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/network/tree', 'Api\MobileMLMApiController@getGenealogy')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/dashboard', 'Api\MobileMLMApiController@getMlmSummary')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/rank', 'Api\MobileMLMApiController@getRankProgress')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/direct-referrals', 'Api\MobileMLMApiController@getMyTeam')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/referrals', 'Api\MobileMLMApiController@getMyTeam')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Commission Simulation API (admin-only, for what-if analysis)
$router->post('/api/commission/simulate', 'Api\CommissionSimulationController@simulate');
$router->post('/api/commission/simulate-bulk', 'Api\CommissionSimulationController@simulateBulk');
$router->get('/api/commission/tds', 'Api\CommissionSimulationController@tdsCalc');
$router->get('/api/commission/summary/{id}', 'Api\CommissionSimulationController@summary');

// Referral routes — point to MobileApiController (Api\ReferralController doesn't exist)
$router->get('/api/v2/mobile/referral/stats', 'Api\MobileMLMApiController@getMlmSummary')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/referral/dashboard', 'Api\MobileMLMApiController@getMlmSummary')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/referral/list', 'Api\MobileMLMApiController@getMyTeam')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/referral/track', 'Api\MobileMLMApiController@trackReferral')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// KYC routes (existing at /api/kyc/*)
$router->get('/api/v2/mobile/kyc/status', 'Api\KYCController@getStatus')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/kyc/verify-pan', 'Api\KYCController@verifyPAN')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/kyc/verify-aadhaar', 'Api\KYCController@verifyAadhaar')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Attendance routes (existing at /api/attendance/*)
$router->get('/api/v2/mobile/attendance/status', 'Api\MobileMLMApiController@attendanceStatus')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/attendance/punch-in', 'Api\MobileMLMApiController@punchIn')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/attendance/punch-out', 'Api\MobileMLMApiController@punchOut')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Geo Check-In (S690) — geofenced office/field check-in, anti-fraud heuristics,
// field ping breadcrumbs, AI daily summary. Additive to the legacy punch-* family.
$router->get('/api/v2/mobile/geo-attendance/zones', 'Api\GeoCheckinController@zones')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/geo-attendance/check-in', 'Api\GeoCheckinController@checkIn')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/geo-attendance/check-out', 'Api\GeoCheckinController@checkOut')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/geo-attendance/ping', 'Api\GeoCheckinController@ping')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/geo-attendance/me/today', 'Api\GeoCheckinController@meToday')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/geo-attendance/team/today', 'Api\GeoCheckinController@teamToday')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Employee self-service tasks (mobile app, Bearer auth).
// Tasks are owned by users.id (admin TaskController assigns users.id).
$router->get('/api/v2/mobile/employee/tasks', 'Api\EmployeeController@tasks')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/employee/tasks/update/{id}', 'Api\EmployeeController@updateTask')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Admin GPS work-zones manager endpoints (mobile admin app, Bearer auth + admin-role gate)
$router->get('/api/v2/mobile/admin/work-zones', 'Api\MobileWorkZonesController@index')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/admin/work-zones/store', 'Api\MobileWorkZonesController@store')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/admin/work-zones/{id}/update', 'Api\MobileWorkZonesController@update')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/admin/work-zones/{id}/toggle', 'Api\MobileWorkZonesController@toggle')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Notification registration (existing at /api/mobile/notifications/*)
$router->post('/api/v2/mobile/notifications/register', 'Api\MobileUserApiController@registerPushTokenV2')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// CRM analytics aliases (Flutter calls /crm/analytics, /crm/team-performance)
$router->get('/api/v2/mobile/crm/analytics', 'Api\CRMController@adminOverview');

// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
// MOBILE API V2 — User Bank Accounts (dedicated)
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
$router->get('/api/v2/mobile/user/bank-accounts', 'Api\MobileUserApiController@getUserBankAccounts')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/bank-accounts', 'Api\MobileUserApiController@saveUserBankAccount')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/user/bank-accounts', 'Api\MobileUserApiController@deleteUserBankAccount')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
// MOBILE API V2 — User Addresses (dedicated)
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
$router->get('/api/v2/mobile/user/addresses', 'Api\MobileUserApiController@getUserAddresses')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/addresses', 'Api\MobileUserApiController@saveUserAddress')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/user/addresses', 'Api\MobileUserApiController@deleteUserAddress')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
// MOBILE API V2 — Payment History (standalone)
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
$router->get('/api/v2/mobile/user/payment-history', 'Api\MobileUserApiController@getPaymentHistory')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
// MOBILE API V2 — Blog / News (public)
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
$router->get('/api/v2/mobile/blog', 'Api\MobileUserApiController@getBlogPosts');
$router->get('/api/v2/mobile/blog/{slug}', 'Api\MobileUserApiController@getBlogPostDetail');
$router->get('/api/v2/mobile/news', 'Api\MobileUserApiController@getNews');
$router->post('/api/v2/mobile/news/{id}/view', 'Api\MobileUserApiController@recordNewsView');
$router->post('/api/v2/mobile/user/news', 'Api\MobileUserApiController@submitNews')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/reviews/eligibility', 'Api\MobileUserApiController@reviewEligibility')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/reviews', 'Api\MobileUserApiController@createReview')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/blog', 'Api\MobileUserApiController@submitBlogPost')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
// MOBILE API V2 — About Us (public)
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
$router->get('/api/v2/mobile/about', 'Api\MobileUserApiController@getAboutInfo');

// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
// MOBILE API V2 — Careers / Jobs (public + auth for apply)
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
$router->get('/api/v2/mobile/careers', 'Api\MobileUserApiController@getJobListings');
$router->get('/api/v2/mobile/careers/jobs', 'Api\MobileUserApiController@getJobListings');
$router->post('/api/v2/mobile/careers/apply', 'Api\MobileUserApiController@submitJobApplication')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/careers/{id}', 'Api\MobileUserApiController@getJobDetail');

// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�

// ============================================================
// MOBILE API V2 -- Missing Flutter Route Aliases
// Flutter calls PUT user/profile, POST user/profile/avatar,
// GET /dashboard -- these routes map to existing methods
// ============================================================
$router->put('/api/v2/mobile/user/profile', 'Api\MobileUserApiController@updateProfileV2')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/profile/avatar', 'Api\MobileUserApiController@uploadAvatar')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/dashboard', 'Api\MobileUserApiController@dashboardV3')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// S765 — canonical mobile paths the Flutter app actually calls but which were
// never registered (mobile↔backend contract audit). Prior fixes (S566/S567)
// only caught endpoints written with the full /api/ prefix, so bare endpoints
// such as '/site-settings' and '/gallery' were invisible to that scan.
$router->get('/api/v2/mobile/site-settings', 'Api\MobileUserApiController@getSiteSettings');
$router->get('/api/v2/mobile/gallery', 'Api\MobileUserApiController@getGallery');
$router->get('/api/v2/mobile/user/agreements', 'Api\MobileUserApiController@getUserAgreements')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/agreements/{id}', 'Api\MobileUserApiController@getUserAgreementDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/agreements/{id}/sign', 'Api\MobileUserApiController@signUserAgreement')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/careers/jobs/{id}', 'Api\MobileUserApiController@getJobDetail');
$router->post('/api/v2/mobile/contact', 'Api\ApiEnquiryController@store');
$router->post('/api/v2/mobile/ai/lead-from-photo', 'Api\AIChatbotController@leadFromPhoto')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/ai/visit-confirm', 'Api\AIChatbotController@visitConfirm')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/ai/email/classify', 'Api\EmailClassificationController@classify')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Agent Portal API (Mobile App)
$router->get('/api/v2/mobile/agent/analytics', 'Api\MobileAgentApiController@analytics')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/lead-to-cash', 'Api\MobileAgentApiController@leadToCash')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/heatmap', 'Api\MobileAgentApiController@heatmap')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/commission-forecast', 'Api\MobileAgentApiController@commissionForecast')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/bookings', 'Api\MobileAgentApiController@bookings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/commissions', 'Api\MobileAgentApiController@commissions')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/documents', 'Api\MobileAgentApiController@documents')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/agent/documents/upload', 'Api\MobileAgentApiController@uploadDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/documents/{id}/download', 'Api\MobileAgentApiController@downloadDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/follow-ups', 'Api\MobileAgentApiController@followUps')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/agent/follow-ups/{id}/complete', 'Api\MobileAgentApiController@followUpComplete')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/agent/follow-ups/{id}/reschedule', 'Api\MobileAgentApiController@followUpReschedule')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/leads', 'Api\MobileAgentApiController@leads')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/payouts', 'Api\MobileAgentApiController@payouts')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/properties', 'Api\MobileAgentApiController@properties')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/site-visits', 'Api\MobileAgentApiController@siteVisits')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/my-team', 'Api\MobileAgentApiController@myTeam')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/rank-progress', 'Api\MobileAgentApiController@rankProgress')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/offers', 'Api\MobileAgentApiController@offers')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/agent/salary', 'Api\MobileAgentApiController@salary')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/associate/bookings', 'Api\MobileAgentApiController@associateBookings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/associate/emi-tracker', 'Api\MobileAgentApiController@associateEmiTracker')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ADMIN MOBILE API — JSON endpoints for Flutter admin pages
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
$adminMobilePrefix = '/api/v2/mobile/admin';
$router->get("$adminMobilePrefix/bookings", 'Api\AdminMobileController@bookings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$adminMobilePrefix/bookings/{id}/status", 'Api\AdminMobileController@updateBookingStatus')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$adminMobilePrefix/commissions", 'Api\AdminMobileController@commissions')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post("$adminMobilePrefix/commissions/{id}/action", 'Api\AdminMobileController@commissionAction')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$adminMobilePrefix/plots", 'Api\AdminMobileController@plots')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$adminMobilePrefix/users", 'Api\AdminMobileController@users')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$adminMobilePrefix/reports", 'Api\AdminMobileController@reports')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get("$adminMobilePrefix/telecaller-dashboard", 'Api\AdminMobileController@telecallerDashboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/crm/team-performance', 'Api\CRMController@dashboard');

// Admin Module Engine - data-driven native screens for the web admin sidebar.
// Registry: config/admin_modules.php (code-owned). Admin-role gate + per-module
// sidebar RBAC inside the controller.
$router->get("$adminMobilePrefix/users/roles", 'Api\MobileAdminUsersApiController@getRoles')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post("$adminMobilePrefix/users", 'Api\MobileAdminUsersApiController@createUser')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post("$adminMobilePrefix/module/{slug}/{id}/action/{action}", 'Api\AdminModuleApiController@action')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post("$adminMobilePrefix/module/{slug}/{id}", 'Api\AdminModuleApiController@update')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post("$adminMobilePrefix/module/{slug}", 'Api\AdminModuleApiController@create')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get("$adminMobilePrefix/module/{slug}/form", 'Api\AdminModuleApiController@form')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get("$adminMobilePrefix/module/{slug}/export", 'Api\AdminModuleApiController@export')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get("$adminMobilePrefix/module/{slug}/{id}", 'Api\AdminModuleApiController@detail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get("$adminMobilePrefix/module/{slug}", 'Api\AdminModuleApiController@index')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get("$adminMobilePrefix/module-catalog", 'Api\AdminModuleApiController@catalog')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');

// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
// MOBILE API V2 — Flutter Route Alias Expansion Batch
// Maps /api/v2/mobile/* calls from Flutter to existing controllers
// •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�

// --- Auth (password mgmt, OTP, phone checks) ---
$router->post('/api/v2/mobile/auth/forgot-password', 'Api\MobileAuthApiController@forgotPassword');
$router->post('/api/v2/mobile/auth/verify-otp', 'Api\MobileAuthApiController@verifyOtp');
$router->post('/api/v2/mobile/auth/resend-otp', 'Api\MobileAuthApiController@resendOtp');
$router->post('/api/v2/mobile/auth/reset-password', 'Api\MobileAuthApiController@resetPassword');
$router->post('/api/v2/mobile/auth/change-password', 'Api\MobileAuthApiController@changePassword')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/auth/refresh', 'Api\MobileAuthApiController@refresh');
$router->get('/api/v2/mobile/auth/check-user', 'Api\MobileAuthApiController@checkUser');
$router->get('/api/v2/mobile/auth/referrer', 'Api\MobileAuthApiController@getReferrer');

// --- Leads (flat pattern) — alias to CRMController ---
$router->get('/api/v2/mobile/leads', 'Api\CRMController@leads')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/leads/create', 'Api\CRMController@createLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/leads/{id}', 'Api\CRMController@leadDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put('/api/v2/mobile/leads/{id}', 'Api\CRMController@updateLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/leads/{id}', 'Api\CRMController@deleteLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/leads/follow-ups', 'Api\CRMController@followUpReminders')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/leads/{id}/status', 'Api\MobileAdminApiController@changeLeadStatus')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/leads/{id}/follow-up', 'Api\MobileAdminApiController@scheduleLeadFollowup')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/leads/{id}/activities', 'Api\MobileAdminApiController@addLeadActivity')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/leads/{id}/convert', 'Api\MobileAdminApiController@convertLead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/leads/{id}/lost', 'Api\MobileAdminApiController@markLeadLost')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/leads/statistics', 'Api\MobileAdminApiController@getLeadStatistics')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/leads/{id}/call-logs', 'Api\MobileAdminApiController@logLeadCall')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Bookings (full CRUD) ---
$router->post('/api/v2/mobile/bookings', 'Api\MobileBookingApiController@createBookingRequest')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put('/api/v2/mobile/bookings/{id}', 'Api\MobileBookingApiController@updateBooking')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/bookings/{id}', 'Api\MobileBookingApiController@cancelBooking')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Deals ---
$router->get('/api/v2/mobile/deals', 'Api\CRMController@deals')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Properties (favorite, similar, colony properties) ---
$router->post('/api/v2/mobile/properties/{id}/favorite', 'Api\MobilePropertyApiController@toggleFavorite')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/properties/{id}/status', 'Api\MobilePropertyApiController@updatePropertyStatus')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/properties/{id}/similar', 'Api\MobilePropertyApiController@getSimilarProperties')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/colonies/{colonyId}/properties', 'Api\MobilePropertyApiController@getColonyProperties')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Notifications (individual read/delete) ---
$router->post('/api/v2/mobile/user/notifications/{id}/read', 'Api\MobileUserApiController@markNotificationRead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/user/notifications/{id}', 'Api\MobileUserApiController@deleteNotification')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Referral (customer dashboard, share tracking, sponsor claim) ---
$router->get('/api/v2/mobile/user/referral/dashboard', 'Api\MobileUserApiController@getReferralDashboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/referral/share', 'Api\MobileUserApiController@trackReferralShare')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/claim-sponsor', 'Api\MobileUserApiController@claimSponsor')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Support Tickets ---
$router->get('/api/v2/mobile/user/support/tickets', 'Api\MobileUserApiController@getSupportTickets')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/support/tickets', 'Api\MobileUserApiController@createSupportTicket')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/support/tickets/{id}', 'Api\MobileUserApiController@getSupportTicketDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/support/tickets/{id}/reply', 'Api\MobileUserApiController@replySupportTicket')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/contacts', 'Api\MobileUserApiController@getUserContacts')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/contacts', 'Api\MobileUserApiController@createUserContact')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put('/api/v2/mobile/user/contacts/{id}/stage', 'Api\MobileUserApiController@updateUserContactStage')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/nach', 'Api\MobileUserApiController@getAllNachMandates')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/nach/eligible-bookings', 'Api\MobileUserApiController@getNachEligibleBookings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/bookings/{id}/nach', 'Api\MobileUserApiController@getNachMandates')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/bookings/{id}/nach/register', 'Api\MobileUserApiController@registerNachMandate')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Settings ---
$router->post('/api/v2/mobile/user/notification-preferences', 'Api\MobileUserApiController@updateNotificationPreferences')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/preferences', 'Api\MobileUserApiController@updateUserPreferences')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/account/delete', 'Api\MobileUserApiController@deleteAccount')->middleware('App\Http\Middleware\ApiAuthMiddleware');
// DPDP privacy rights (mirrors the web /user/privacy desk)
$router->get('/api/v2/mobile/user/privacy', 'Api\MobilePrivacyApiController@status')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/privacy/marketing', 'Api\MobilePrivacyApiController@setMarketing')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/user/privacy/export', 'Api\MobilePrivacyApiController@exportData')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/privacy/delete-request', 'Api\MobilePrivacyApiController@requestDeletion')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/user/privacy/delete-cancel', 'Api\MobilePrivacyApiController@cancelDeletion')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Admin Analytics ---
$router->get('/api/v2/mobile/admin/dashboard-stats', 'Api\AdminMobileController@dashboardStats')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/sales-trend', 'Api\AdminMobileController@salesTrend')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/top-associates', 'Api\AdminMobileController@topAssociates')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/colony-performance', 'Api\AdminMobileController@colonyPerformance')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/emi-collection', 'Api\AdminMobileController@emiCollection')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/admin/lead-conversion', 'Api\AdminMobileController@leadConversion')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/daily-sales', 'Api\AdminMobileController@dailySales')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/sponsor-change-requests', 'Api\AdminMobileController@sponsorChangeRequests')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/sponsor-change-requests/{id}/decide', 'Api\AdminMobileController@decideSponsorChange')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/sponsor-change/transfer', 'Api\AdminMobileController@adminSponsorTransfer')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/payout-requests', 'Api\AdminMobileController@payoutRequests')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/payout-requests/{id}/action', 'Api\AdminMobileController@payoutRequestAction')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/inquiries', 'Api\AdminMobileController@inquiries')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/inquiries/{id}/action', 'Api\AdminMobileController@inquiryAction')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/kyc-requests', 'Api\AdminMobileController@kycRequests')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/kyc-requests/{id}/action', 'Api\AdminMobileController@kycRequestAction')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/assignment-approvals', 'Api\AdminMobileController@assignmentApprovals')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/assignment-approvals/{id}/action', 'Api\AdminMobileController@assignmentApprovalAction')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/legal-approvals', 'Api\AdminMobileController@legalApprovals')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/legal-approvals/draft', 'Api\AdminMobileController@legalApprovalCreateDraft')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/legal-approvals/officer', 'Api\AdminMobileController@legalApprovalOfficer')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/legal-approvals/{id}/action', 'Api\AdminMobileController@legalApprovalAction')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/department-requests', 'Api\AdminMobileController@departmentRequests')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/department-requests', 'Api\AdminMobileController@departmentRequestCreate')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/department-requests/{id}', 'Api\AdminMobileController@departmentRequestDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/department-requests/{id}/status', 'Api\AdminMobileController@departmentRequestStatus')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/department-requests/{id}/assign', 'Api\AdminMobileController@departmentRequestAssign')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/department-requests/{id}/comment', 'Api\AdminMobileController@departmentRequestComment')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/job-applications', 'Api\AdminMobileController@jobApplications')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/job-applications/offers', 'Api\AdminMobileController@jobOfferCreate')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/job-applications/interviews/{id}/feedback', 'Api\AdminMobileController@jobInterviewFeedback')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/job-applications/{id}', 'Api\AdminMobileController@jobApplicationDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/job-applications/{id}/status', 'Api\AdminMobileController@jobApplicationStatus')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/job-applications/{id}/schedule', 'Api\AdminMobileController@jobApplicationSchedule')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/job-applications/offers/{id}/send', 'Api\AdminMobileController@jobOfferSend')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/job-applications/offers/{id}/accept', 'Api\AdminMobileController@jobOfferAccept')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/disbursements', 'Api\AdminMobileController@disbursements')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/disbursements/submit', 'Api\AdminMobileController@disbursementSubmit')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/disbursements/{id}/verify', 'Api\AdminMobileController@disbursementVerify')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/disbursements/{id}/approve', 'Api\AdminMobileController@disbursementApprove')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/disbursements/{id}/decide', 'Api\AdminMobileController@disbursementDecide')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/disbursements/{id}/release', 'Api\AdminMobileController@disbursementRelease')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/leave-requests', 'Api\AdminMobileController@leaveRequests')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/leave-requests/{id}/approve', 'Api\AdminMobileController@leaveApprove')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/leave-requests/{id}/reject', 'Api\AdminMobileController@leaveReject')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/support-tickets', 'Api\AdminMobileController@supportTickets')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/support-tickets/{id}', 'Api\AdminMobileController@supportTicketDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/support-tickets/{id}/reply', 'Api\AdminMobileController@supportTicketReply')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/support-tickets/{id}/assign', 'Api\AdminMobileController@supportTicketAssign')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/support-tickets/{id}/status', 'Api\AdminMobileController@supportTicketStatus')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/expense-claims', 'Api\AdminMobileController@expenseClaims')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/expense-claims/{id}', 'Api\AdminMobileController@expenseClaimDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/expense-claims/{id}/approve', 'Api\AdminMobileController@expenseClaimApprove')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/expense-claims/{id}/reject', 'Api\AdminMobileController@expenseClaimReject')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/expense-claims/{id}/pay', 'Api\AdminMobileController@expenseClaimPay')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/salary-advances', 'Api\AdminMobileController@salaryAdvances')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/salary-advances/{id}/approve', 'Api\AdminMobileController@salaryAdvanceApprove')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/salary-advances/{id}/reject', 'Api\AdminMobileController@salaryAdvanceReject')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/overtime-requests', 'Api\AdminMobileController@overtimeRequests')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/overtime-requests/{id}/action', 'Api\AdminMobileController@overtimeAction')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/legal-disputes', 'Api\AdminMobileController@legalDisputes')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/legal-disputes/{id}', 'Api\AdminMobileController@legalDisputeDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/legal-disputes/{id}/update', 'Api\AdminMobileController@legalDisputeUpdate')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/grievances', 'Api\AdminMobileController@grievances')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/grievances/{id}', 'Api\AdminMobileController@grievanceDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/grievances/{id}/status', 'Api\AdminMobileController@grievanceStatus')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/grievances/{id}/assign', 'Api\AdminMobileController@grievanceAssign')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/grievances/{id}/comment', 'Api\AdminMobileController@grievanceComment')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/commission-recalculations', 'Api\AdminMobileController@commissionRecalculations')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/commission-recalculations/{id}/approve', 'Api\AdminMobileController@commissionRecalculationApprove')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/commission-recalculations/{id}/reject', 'Api\AdminMobileController@commissionRecalculationReject')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/nocs', 'Api\AdminMobileController@nocs')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/nocs/{id}', 'Api\AdminMobileController@nocDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/nocs/{id}/action', 'Api\AdminMobileController@nocAction')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/registries', 'Api\AdminMobileController@registries')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/registries/{id}/status', 'Api\AdminMobileController@registryStatus')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/user-properties', 'Api\AdminMobileController@userProperties')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/user-properties/{id}/action', 'Api\AdminMobileController@userPropertyAction')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/service-interests', 'Api\AdminMobileController@serviceInterests')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/service-interests/{id}/status', 'Api\AdminMobileController@serviceInterestStatus')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/possessions', 'Api\AdminMobileController@possessions')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/possessions/{id}', 'Api\AdminMobileController@possessionDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/possessions/{id}/checklist/add', 'Api\AdminMobileController@possessionChecklistAdd')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/possessions/{id}/checklist/complete', 'Api\AdminMobileController@possessionChecklistComplete')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/possessions/{id}/defects/report', 'Api\AdminMobileController@possessionDefectReport')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/defects/{id}/assign', 'Api\AdminMobileController@possessionDefectAssign')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/defects/{id}/resolve', 'Api\AdminMobileController@possessionDefectResolve')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/content-moderation', 'Api\AdminMobileController@contentModeration')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/content-moderation/{kind}/{id}/action', 'Api\AdminMobileController@contentModerationAction')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/agreements', 'Api\AdminMobileController@agreements')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/agreements/{id}/status', 'Api\AdminMobileController@agreementStatus')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/legal-enquiries', 'Api\AdminMobileController@legalEnquiries')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/legal-enquiries/{id}/update', 'Api\AdminMobileController@legalEnquiryUpdate')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/admin/service-desks/{service}', 'Api\AdminMobileController@serviceDeskList')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/admin/service-desks/{service}/{id}/update', 'Api\AdminMobileController@serviceDeskUpdate')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');

// --- Authentication (firebase login) ---
$router->post('/api/v2/mobile/auth/firebase-login', 'Api\MobileAuthApiController@firebaseLogin');

// --- Misc (employee tasks with wrong path) ---
$router->get('/api/v2/mobile/employee/api/tasks', 'Api\MobileAdminApiController@employeeTasks')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- MLM aliases ---
$router->get('/api/v2/mobile/mlm/team-performance', 'Api\CRMController@dashboard')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/mlm/process-sale', 'Api\MobileMLMApiController@processMlmSale')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/mlm/upgrade-rank', 'Api\MobileMLMApiController@upgradeMlmRank')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/form16', 'Api\MobileMLMApiController@getForm16')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/mlm/tax-summary', 'Api\MobileMLMApiController@getTaxSummary')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Notification/lead assignment webhook ---
$router->post('/api/v2/mobile/notification', 'Api\MobileUserApiController@createNotification')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Company Loan API ---
$router->get('/api/v2/mobile/loans', 'Api\MobileUserApiController@getLoans')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/loans/{id}', 'Api\MobileUserApiController@getLoanDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/loans/{id}/installments', 'Api\MobileUserApiController@getLoanInstallments')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/loans/apply', 'Api\MobileUserApiController@applyLoan')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/loans/offers', 'Api\MobileUserApiController@getLoanOffers');
$router->post('/api/v2/mobile/loans/calculate-eligibility', 'Api\MobileUserApiController@calculateLoanEligibility');
$router->get('/api/v2/mobile/loans/early-settlement/{id}', 'Api\MobileUserApiController@getEarlySettlement')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Legal Documents API ---
$router->get('/api/v2/mobile/legal/documents', 'Api\LegalApiController@getDocuments')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/legal/documents/{id}', 'Api\LegalApiController@getDocumentDetail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/legal/documents/{id}/upload', 'Api\LegalApiController@uploadDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/legal/categories', 'Api\LegalApiController@getCategories');
$router->get('/api/v2/mobile/legal/templates', 'Api\LegalApiController@getTemplates');
$router->get('/api/v2/mobile/legal/documents/{id}/preview', 'Api\LegalApiController@previewDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- In-App Messaging API ---
$router->get('/api/v2/mobile/messages/conversations', 'Api\MobileUserApiController@getConversations')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/messages/{otherUserId}', 'Api\MobileUserApiController@getMessages')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/messages/send', 'Api\MobileUserApiController@sendMessage')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/messages/read/{otherUserId}', 'Api\MobileUserApiController@markMessagesRead')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/messages/unread/count', 'Api\MobileUserApiController@getUnreadCount')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Stamp Duty Calculator API (mobile) ---
$router->post('/api/v2/mobile/stamp-duty/calculate', 'Api\StampDutyController@calculate');
$router->get('/api/v2/mobile/stamp-duty/rates', 'Api\StampDutyController@getRates');
$router->get('/api/v2/mobile/stamp-duty/states', 'Api\StampDutyController@getStates');
$router->get('/api/v2/mobile/stamp-duty/circle-rate', 'Api\StampDutyController@getCircleRate');
$router->get('/api/v2/mobile/stamp-duty/circle-rates', 'Api\StampDutyController@searchCircleRates');

// --- AI Property Search ---
$router->post('/api/properties/ai-search', 'Api\PropertyMatchmakerController@aiSearch');

// --- Property Tax Calculator API (mobile) ---
$router->post('/api/v2/mobile/property-tax/calculate', 'Api\PropertyTaxController@calculate');
$router->get('/api/v2/mobile/property-tax/rates', 'Api\PropertyTaxController@getRates');
$router->get('/api/v2/mobile/property-tax/search', 'Api\PropertyTaxController@search');
$router->get('/api/v2/mobile/property-tax/states', 'Api\PropertyTaxController@getStates');

// --- Customer dues API (mobile): property tax + society maintenance, read-only ---
$router->get('/api/v2/mobile/customer/tax-dues', 'Api\MobileUserApiController@getTaxDues')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/customer/society-dues', 'Api\MobileUserApiController@getSocietyDues')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Landmarks & Neighborhood API (mobile) ---
$router->get('/api/v2/mobile/landmarks/nearby', 'Api\LandmarksApiController@nearby');
$router->get('/api/v2/mobile/landmarks/list', 'Api\LandmarksApiController@list');
$router->get('/api/v2/mobile/landmarks/types', 'Api\LandmarksApiController@types');
$router->get('/api/v2/mobile/landmarks/colony/{colonyId}', 'Api\LandmarksApiController@byColony');

// --- Public Verification API (receipt/allotment/etc - no auth, masked) ---
$router->get('/api/v2/public-verify/{type}/{ref}', 'Front\\PublicVerifyController@verifyJson');

// --- RERA Verification API (mobile) ---
$router->get('/api/v2/mobile/rera/verify/{reraNumber}', 'Api\MobileUserApiController@reraVerify');
$router->get('/api/v2/mobile/rera/search', 'Api\MobileUserApiController@reraSearch');
$router->get('/api/v2/mobile/rera/projects', 'Api\MobileUserApiController@reraProjects');

// --- Directory API (mobile) ---
$router->get('/api/v2/mobile/directory/categories', 'Api\MobileUserApiController@directoryCategories');
$router->get('/api/v2/mobile/directory/featured', 'Api\MobileUserApiController@directoryFeatured');
$router->get('/api/v2/mobile/directory/jobs', 'Api\MobileUserApiController@directoryJobs');
$router->get('/api/v2/mobile/faqs', 'Api\MobileUserApiController@getFaqs');
$router->get('/api/v2/mobile/payment-accounts', 'Api\MobileUserApiController@getPaymentAccounts')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Property Valuation API (mobile) ---
$router->post('/api/v2/mobile/property-valuation/calculate', 'Api\MobilePropertyApiController@propertyValuation');
$router->get('/api/v2/mobile/property-valuation/cities', 'Api\MobilePropertyApiController@valuationCities');

// --- Property Marketplace APIs (my listings, packages, messaging, boost) ---
$router->get('/api/v2/mobile/my-listings', 'Api\MobilePropertyApiController@getMyListings')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/listing-packages', 'Api\MobilePropertyApiController@getListingPackages');
$router->post('/api/v2/mobile/properties/inquiry', 'Api\MobilePropertyApiController@submitPropertyInquiry');
$router->post('/api/v2/mobile/properties/message', 'Api\MobilePropertyApiController@sendPropertyMessage')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/properties/{id}/messages', 'Api\MobilePropertyApiController@getPropertyMessages')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/properties/boost', 'Api\MobilePropertyApiController@boostProperty')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/properties/messages/{id}/read', 'Api\MobileUserApiController@markMessageRead')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Mobile v2-mobile lane alias: the Flutter app requests '/ai/property-recommendations/me'
// via the /api/v2/mobile base, which resolved to a path with no route (404). The
// canonical '/api/ai/property-recommendations/me' was unreachable for mobile clients.
$router->get('/api/v2/mobile/ai/property-recommendations/me', 'Api\PropertyRecommendationController@getMyRecommendations')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Owner marketplace: direct-from-owner verified listings. Sellers post via
// the app; admins verify via /admin/user-properties. Verified/approved
// listings become publicly visible on mobile; pending ones wait for review.
$router->get('/api/v2/mobile/properties/owner-listings', 'Api\MobileUserApiController@getOwnerListings');
$router->get('/api/v2/mobile/properties/owner-listing/{id}', 'Api\MobileUserApiController@getOwnerListingDetail');
$router->post('/api/v2/mobile/properties/owner-listings', 'Api\MobileUserApiController@createOwnerListing')
    ->middleware(applyRateLimit('api.default'))
    ->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put('/api/v2/mobile/properties/owner-listing/{id}', 'Api\MobileUserApiController@updateOwnerListing')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/properties/owner-listing/{id}', 'Api\MobileUserApiController@deleteOwnerListing')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/home-loan/apply', 'Api\MobileUserApiController@applyHomeLoan')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/home-loan/my-applications', 'Api\MobileUserApiController@getMyLoanApplications')->middleware('App\Http\Middleware\ApiAuthMiddleware');


// --- Listing Upgrade Payment ---
$router->post('/api/v2/mobile/listing/create-order', 'Api\ListingPaymentController@createOrder')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/listing/verify-payment', 'Api\ListingPaymentController@verifyPayment')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/listing/activate-free', 'Api\ListingPaymentController@activateFree')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- DigiLocker API (KYC / document fetch) ---
$router->get('/api/digilocker/auth-url', 'Api\DigiLockerController@getAuthUrl');
$router->get('/api/digilocker/callback', 'Api\DigiLockerController@callback');
$router->get('/api/digilocker/user-data', 'Api\DigiLockerController@getUserData');
$router->post('/api/digilocker/kyc/initiate', 'Api\DigiLockerController@initiateKyc');

// --- Document AI API (extraction jobs) ---
$router->post('/api/document-ai/extract', 'Api\DocumentAIController@createJob');
$router->post('/api/document-ai/process/{jobId}', 'Api\DocumentAIController@processJob');
$router->get('/api/document-ai/job/{jobId}', 'Api\DocumentAIController@getJob');
$router->get('/api/document-ai/jobs', 'Api\DocumentAIController@listJobs');
$router->post('/api/document-ai/review/{jobId}', 'Api\DocumentAIController@reviewJob');
$router->get('/api/document-ai/template/{documentType}', 'Api\DocumentAIController@getTemplate');
$router->get('/api/document-ai/engines', 'Api\DocumentAIController@getEngines');
$router->get('/api/document-ai/document-types', 'Api\DocumentAIController@getDocumentTypes');

// --- eSign API ---
$router->post('/api/esign/initiate', 'Api\ESignController@initiate');
$router->post('/api/esign/verify-otp', 'Api\ESignController@verifyOtp');
$router->get('/api/esign/status/{transactionId}', 'Api\ESignController@getStatus')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/esign/document/{transactionId}', 'Api\ESignController@getDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/esign/booking/{bookingId}', 'Api\ESignController@getByBooking')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/esign/callback', 'Api\ESignController@callback');

// --- Document E-Sign API (New - Property Transaction Documents) ---
$router->post('/api/v2/mobile/document-esign/store', 'Api\DocumentEsignApiController@store')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/document-esign/sign/{id}', 'Api\DocumentEsignApiController@sign')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/document-esign/{id}', 'Api\DocumentEsignApiController@getDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/document-esign', 'Api\DocumentEsignApiController@getDocuments')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Property Verification Badge API ---
$router->get('/api/v2/mobile/property-verification/levels', 'Api\PropertyVerificationApiController@getLevels')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/property-verification/levels/{id}', 'Api\PropertyVerificationApiController@getLevel')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Verification Requests
$router->post('/api/v2/mobile/property-verification/request', 'Api\PropertyVerificationApiController@createRequest')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/property-verification/request/{id}', 'Api\PropertyVerificationApiController@getRequest')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/property-verification/my-requests', 'Api\PropertyVerificationApiController@getMyRequests')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/property-verification/property/{propertyId}', 'Api\PropertyVerificationApiController@getPropertyRequests')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->put('/api/v2/mobile/property-verification/request/{id}', 'Api\PropertyVerificationApiController@updateRequest')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/property-verification/request/{id}/submit', 'Api\PropertyVerificationApiController@submitRequest')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/property-verification/request/{id}/approve', 'Api\PropertyVerificationApiController@approveRequest')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/property-verification/request/{id}/reject', 'Api\PropertyVerificationApiController@rejectRequest')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Documents
$router->post('/api/v2/mobile/property-verification/request/{requestId}/documents', 'Api\PropertyVerificationApiController@uploadDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/property-verification/request/{requestId}/documents', 'Api\PropertyVerificationApiController@getDocuments')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/property-verification/documents/{docId}/verify', 'Api\PropertyVerificationApiController@verifyDocument')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Badges
$router->post('/api/v2/mobile/property-verification/request/{requestId}/badge', 'Api\PropertyVerificationApiController@issueBadge')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/property-verification/badge/{code}', 'Api\PropertyVerificationApiController@verifyBadge');
$router->post('/api/v2/mobile/property-verification/badge/{badgeId}/revoke', 'Api\PropertyVerificationApiController@revokeBadge')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// Stats
$router->get('/api/v2/mobile/property-verification/stats', 'Api\PropertyVerificationApiController@getStats')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// CAMPAIGN TEMPLATES API (Mobile)
// ============================================================

$router->get('/api/v2/mobile/campaign-templates', 'Api\CampaignTemplateApiController@index')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/campaign-templates/{id}', 'Api\CampaignTemplateApiController@show')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// VOICE UPLOADS API (Mobile)
// ============================================================

$router->get('/api/v2/mobile/voice-uploads', 'Api\VoiceUploadApiController@index')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/voice-uploads/{id}', 'Api\VoiceUploadApiController@show')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// APP FEEDBACK API (Mobile)
// ============================================================

$router->get('/api/v2/mobile/app-feedback', 'Api\AppFeedbackApiController@index')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/app-feedback', 'Api\AppFeedbackApiController@store')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/app-feedback/{id}', 'Api\AppFeedbackApiController@show')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// SEARCH HISTORY API (Mobile)
// ============================================================

$router->get('/api/v2/mobile/search-history', 'Api\SearchHistoryApiController@index')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// REGISTRY TIMELINE API (Mobile — customer registry journey + possession certificate)
// ============================================================

$router->get('/api/v2/mobile/registry/timeline/{bookingId}', 'Api\RegistryTimelineApiController@timeline')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/registry/possession-certificate/{bookingId}', 'Api\RegistryTimelineApiController@certificate')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// REGISTRY APPOINTMENT API (Mobile — book SRO registry date slot)
// ============================================================
$router->get('/api/v2/mobile/registry-appointments', 'Api\RegistryAppointmentApiController@list')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/registry-appointments/{id}/slip', 'Api\RegistryAppointmentApiController@slip')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/registry-appointments/book', 'Api\RegistryAppointmentApiController@book')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// PAYOUT BATCH API (Mobile — staff bulk payout list/detail/CSV export)
// ============================================================

$router->get('/api/v2/mobile/payout-batches', 'Api\PayoutBatchApiController@index')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/payout-batches/{id}/export-bank-csv', 'Api\PayoutBatchApiController@exportCsv')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/payout-batches/{id}', 'Api\PayoutBatchApiController@detail')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// SITE VISIT DISPATCH API (Mobile — staff assign/outcome/send-pin)
// ============================================================

$router->get('/api/v2/mobile/site-visits/executives', 'Api\SiteVisitDispatchApiController@executives')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/site-visits/pending', 'Api\SiteVisitDispatchApiController@pendingVisits')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/site-visits/{id}/assign', 'Api\SiteVisitDispatchApiController@assign')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/site-visits/{id}/outcome', 'Api\SiteVisitDispatchApiController@outcome')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/site-visits/{id}/send-pin', 'Api\SiteVisitDispatchApiController@sendPin')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// DEMAND LETTER & CONSTRUCTION (Mobile — Phase 6)
// ============================================================

$router->get('/api/v2/mobile/demand-letters', 'Api\DemandLetterApiController@list')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/demand-letters/{id}', 'Api\DemandLetterApiController@detail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/demand-letters/{id}/pdf', 'Api\DemandLetterApiController@pdf')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/construction/colonies', 'Api\ConstructionApiController@colonyProgress')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/construction/colonies/{id}/milestones', 'Api\ConstructionApiController@colonyMilestones')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/construction/materials', 'Api\ConstructionApiController@materialInventory')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/construction/materials/usage', 'Api\ConstructionApiController@logUsage')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// 360° INTERLINKING API
// ============================================================
$router->get('/api/v2/admin/360-degree/dashboard', 'Api\ThreeSixtyDegreeApiController@dashboard')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/admin/360-degree/customer', 'Api\ThreeSixtyDegreeApiController@customer')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/admin/360-degree/associate', 'Api\ThreeSixtyDegreeApiController@associate')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/admin/360-degree/plot', 'Api\ThreeSixtyDegreeApiController@plot')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/admin/360-degree/booking', 'Api\ThreeSixtyDegreeApiController@booking')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/admin/360-degree/colony', 'Api\ThreeSixtyDegreeApiController@colony')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');

// ============================================================
// QUERY ANALYZER API
// ============================================================
$router->get('/api/v2/admin/query-analyzer/slow-queries', 'Api\QueryAnalyzerController@slowQueries')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/admin/query-analyzer/table-stats', 'Api\QueryAnalyzerController@tableStats')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/admin/query-analyzer/index-stats', 'Api\QueryAnalyzerController@indexStats')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/admin/query-analyzer/missing-indexes', 'Api\QueryAnalyzerController@missingIndexes')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/admin/query-analyzer/processes', 'Api\QueryAnalyzerController@processList')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/admin/query-analyzer/kill/{id}', 'Api\QueryAnalyzerController@killProcess')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/admin/query-analyzer/explain', 'Api\QueryAnalyzerController@explainQuery')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');

// ============================================================
// LEGAL KIT API (Mobile — download legal kit ZIP)
// ============================================================

$router->get('/api/v2/mobile/legal-kit/{bookingId}', 'Api\LegalKitApiController@download')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/legal-kit/{bookingId}/admin', 'Api\LegalKitApiController@download')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/legal-kit/{bookingId}/sales', 'Api\LegalKitApiController@download')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// COMMISSION RECALCULATION API (Mobile — staff)
// ============================================================

$router->get('/api/v2/mobile/commission-recalculations', 'Api\CommissionRecalculationApiController@index')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/commission-recalculations/{id}', 'Api\CommissionRecalculationApiController@detail')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/commission-recalculations/request', 'Api\CommissionRecalculationApiController@request')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/commission-recalculations/bulk-request', 'Api\CommissionRecalculationApiController@bulkRequest')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// ============================================================
// INFRASTRUCTURE & DEBUGGING API (Admin Tools)
// ============================================================
// ============================================================
// COLONY PIPELINE MOBILE API
// ============================================================
$router->get('/api/v2/mobile/colony-pipeline/dashboard', 'Api\MobileAdminApiController@colonyPipelineDashboard')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/detail/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineDetail')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/layout/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineLayout')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/colony-pipeline/generate-plots/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineGeneratePlots')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/colony-pipeline/save-layout/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineSaveLayout')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/colony-pipeline/delete-plots/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineDeletePlots')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/pricing/{colonyId}', 'Api\MobileAdminApiController@colonyPipelinePricing')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/colony-pipeline/calculate-pricing/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineCalculatePricing')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/colony-pipeline/apply-pricing/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineApplyPricing')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/costs/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineCosts')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/colony-pipeline/costs/store/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineStoreCost')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/plots/{colonyId}', 'Api\MobileAdminApiController@colonyPipelinePlots')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/plots/stats/{colonyId}', 'Api\MobileAdminApiController@colonyPipelinePlotsStats')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/map/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineMap')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/map/geojson/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineMapGeoJson')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/colony-pipeline/pricing-plan/save/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineSavePricingPlan')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/colony-pipeline/pricing-plan/activate/{colonyId}/{planId}', 'Api\MobileAdminApiController@colonyPipelineActivatePricingPlan')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->post('/api/v2/mobile/colony-pipeline/pricing-plan/apply/{colonyId}/{planId}', 'Api\MobileAdminApiController@colonyPipelineApplyPricingPlan')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/pricing-plan/history/{colonyId}', 'Api\MobileAdminApiController@colonyPipelinePricingPlanHistory')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/pricing-plan/applications/{colonyId}', 'Api\MobileAdminApiController@colonyPipelinePricingPlanApplications')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/map/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineMap')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');
$router->get('/api/v2/mobile/colony-pipeline/map/geojson/{colonyId}', 'Api\MobileAdminApiController@colonyPipelineMapGeoJson')->middleware('App\Http\Middleware\ApiAdminRoleMiddleware');

// --- Marketplace Mobile API ---
$router->get('/api/v2/mobile/marketplace/saved-properties', 'Api\MobileUserApiController@getSavedProperties')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/marketplace/save-property', 'Api\MobileUserApiController@saveProperty')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->delete('/api/v2/mobile/marketplace/saved-property/{id}', 'Api\MobileUserApiController@removeSavedProperty')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/marketplace/followups', 'Api\MobileUserApiController@getFollowups')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/marketplace/followup/{id}/complete', 'Api\MobileUserApiController@completeFollowup')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->get('/api/v2/mobile/marketplace/transactions', 'Api\MobileUserApiController@getTransactions')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/marketplace/boost/initiate-payment', 'Api\MobileUserApiController@initiateBoostPayment')->middleware('App\Http\Middleware\ApiAuthMiddleware');
$router->post('/api/v2/mobile/marketplace/boost/verify-payment', 'Api\MobileUserApiController@verifyBoostPayment')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- Mobile App Upgrades & Auto-Update Endpoints ---
$router->get('/api/v1/app/version', 'Api\MobileFeatureEndpointsController@getAppVersion');
$router->get('/api/v2/mobile/app/version', 'Api\MobileFeatureEndpointsController@getAppVersion');
$router->get('/api/v2/mobile/associate/posters', 'Api\MobileFeatureEndpointsController@getAssociatePosters');
$router->get('/api/v2/mobile/emi/receipt', 'Api\MobileFeatureEndpointsController@getEmiReceipt')->middleware('App\Http\Middleware\ApiAuthMiddleware');

// --- IoT field-device telemetry ingest (Session 222) ---
// Auth = device_uid in body (no session, no CSRF; /api/ is in router excludedPaths).
$router->post('/api/iot/ingest', 'Api\IotIngestController@ingest');

require_once __DIR__ . '/container.php';
require_once __DIR__ . '/performance-cache.php';
require_once __DIR__ . '/request-middleware.php';
