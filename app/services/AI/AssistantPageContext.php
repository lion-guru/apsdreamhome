<?php

namespace App\Services\AI;

/**
 * Pure-static, read-only page-context resolver for the shared APS AI assistant.
 *
 * page_path is an UNTRUSTED client hint. It is used only as a lookup key against
 * the authored allowlists below; the raw input is never returned, echoed into a
 * prompt, logged, or used for authorization or database access. Role gating uses
 * only the server-resolved role passed by the controller.
 */
class AssistantPageContext
{
    /**
     * @return array{path:string,family:string,label:string,help:string,tips:list<string>}|null
     */
    public static function resolve(?string $rawPath, string $role, ?string $adminRole = null): ?array
    {
        $path = self::normalize($rawPath);
        if ($path === null) {
            return null;
        }

        $role = strtolower(trim($role));
        // $adminRole is accepted for callers that surface a validated admin
        // sub-role; it never widens or narrows the static allowlist.
        unset($adminRole);

        // Portal prefixes never fall through to another portal's generic map.
        if (strpos($path, '/admin/') === 0 || $path === '/admin') {
            return $role === 'admin' ? self::match(self::ADMIN_PAGES, $path, '/admin', 'admin_general', 'Admin Panel', 'Admin control panel for managing APS operations, records and settings.') : null;
        }
        if (strpos($path, '/associate/') === 0 || $path === '/associate') {
            return $role === 'associate' ? self::match(self::ASSOCIATE_PAGES, $path, '/associate', 'associate_general', 'Associate Portal', 'Associate workspace for leads, customers, bookings and commissions.') : null;
        }
        if (strpos($path, '/agent/') === 0 || $path === '/agent') {
            return $role === 'agent' ? self::match(self::AGENT_PAGES, $path, '/agent', 'agent_general', 'Agent Portal', 'Agent workspace for leads, bookings, properties and collections.') : null;
        }
        if (strpos($path, '/employee/') === 0 || $path === '/employee' || strpos($path, '/telecaller/') === 0 || $path === '/telecaller') {
            $staffRoles = ['employee', 'telecaller', 'backoffice_staff'];
            if (!in_array($role, $staffRoles, true)) {
                return null;
            }
            return self::match(self::STAFF_PAGES, $path, '/employee', 'staff_general', 'Staff Workspace', 'Employee and telecaller workspace for daily tasks, attendance and calling.');
        }
        if (strpos($path, '/user/') === 0 || $path === '/user' || strpos($path, '/customer/') === 0 || $path === '/customer'
            || strpos($path, '/wallet/') === 0 || $path === '/wallet' || strpos($path, '/dashboard/') === 0 || $path === '/dashboard') {
            if ($role !== 'customer') {
                return null;
            }
            return self::match(self::CUSTOMER_PAGES, $path, '/user', 'customer_general', 'Customer Dashboard', 'Yahan aap apni bookings, payments, documents aur profile dekh sakte hain.');
        }

        // Public website families: readable by any role, but the generic public
        // fallback applies only to guests/customers (a staff session hinting at
        // an unmapped public URL gets null, not a misleading generic label).
        $public = self::match(self::PUBLIC_PAGES, $path, '/', 'public_general', 'Public website page', 'APS Dream Home public website - properties, colonies aur company information.');
        if ($public['family'] === 'public_general' && !in_array($role, ['guest', 'customer'], true)) {
            return null;
        }
        return $public;
    }

    /**
     * Pure-static Work Assist intent classifier for staff messages.
     * Returns the intent category or null; no DB, no session, no side effects.
     */
    public static function workAssistIntent(string $message): ?string
    {
        // Require a drafting verb/context: bare channel nouns like 'WhatsApp
        // number' or 'Email ID' are factual lookups, NOT writing tasks.
        // Content is checked before writing so "write a social caption" is
        // classified as content rather than a generic writing task.
        $patterns = [
            'content' => [
                '/\b(caption|announcement|campaign copy|social post|tagline)\b/i',
                '/\b(post|copy)\s+likho\b/i',
            ],
            'writing' => [
                '/\b(likho|likhiye|likh kar|likh do|draft|compose|write a|write an|follow-up message|objection response|call script|reply script)\b/i',
                '/\b(sms|whatsapp|email|message|reply)\b.{0,60}\b(likho|likhiye|likh do|draft|compose|banao|banayiye)\b/i',
                '/\b(likho|likhiye|likh do|draft|compose|banao)\b.{0,60}\b(sms|whatsapp|email|message|reply)\b/i',
            ],
            'research' => [
                '/\b(summarize|summarise|summary|research|key points|brief karo|saar)\b/i',
            ],
            'decision' => [
                '/\b(pros and cons|checklist|next steps|compare|comparison|prioritize|priority order|plan karo)\b/i',
            ],
        ];
        foreach ($patterns as $intent => $regexes) {
            foreach ($regexes as $regex) {
                if (preg_match($regex, $message) === 1) {
                    return $intent;
                }
            }
        }
        return null;
    }

    private static function normalize(?string $rawPath): ?string
    {
        if ($rawPath === null) {
            return null;
        }
        $p = trim($rawPath);
        if ($p === '') {
            return null;
        }
        $fragment = strpos($p, '#');
        if ($fragment !== false) {
            $p = substr($p, 0, $fragment);
        }
        $query = strpos($p, '?');
        if ($query !== false) {
            $p = substr($p, 0, $query);
        }
        $p = rawurldecode($p);
        if ($p === '') {
            return null;
        }
        $p = str_replace('\\', '/', $p);
        $p = preg_replace('#/+#', '/', $p) ?? '';

        if (defined('BASE_URL')) {
            $base = parse_url((string) BASE_URL, PHP_URL_PATH);
            if (is_string($base) && $base !== '' && $base !== '/') {
                $base = rtrim($base, '/');
                if (strpos($p, $base) === 0) {
                    $p = substr($p, strlen($base));
                }
            }
        }

        $segments = explode('/', $p);
        $clean = [];
        foreach ($segments as $segment) {
            if ($segment === '') {
                continue;
            }
            // Reject traversal and any character outside the tiny safe charset.
            if ($segment === '.' || $segment === '..' || !preg_match('/^[A-Za-z0-9_\-]+$/', $segment)) {
                return null;
            }
            $clean[] = $segment;
        }
        if (empty($clean)) {
            return strlen($p) <= 160 ? '/' : null;
        }
        $normalized = '/' . implode('/', $clean);
        return strlen($normalized) <= 160 ? $normalized : null;
    }

    /**
     * @param list<array{path:string,family:string,label:string,help:string,tips:list<string>}> $pages
     * @return array{path:string,family:string,label:string,help:string,tips:list<string>}
     */
    private static function match(array $pages, string $path, string $genericPath, string $genericFamily, string $genericLabel, string $genericHelp): array
    {
        foreach ($pages as $page) {
            $prefix = $page['path'];
            if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
                return $page;
            }
        }
        return [
            'path' => $genericPath,
            'family' => $genericFamily,
            'label' => $genericLabel,
            'help' => $genericHelp,
            'tips' => ['Explain what this section is for', 'Draft a short, safe message or checklist', 'Point to the correct verified page if unsure'],
        ];
    }

    private const ADMIN_PAGES = [
        ['path' => '/admin/leads', 'family' => 'leads', 'label' => 'Lead Management',
            'help' => 'Yahan admin team leads ko assign, track aur follow-up karta hai.',
            'tips' => ['Draft a follow-up message for a lead', 'Explain what each lead status means', 'Suggest how to prioritize leads']],
        ['path' => '/admin/sales/bookings', 'family' => 'bookings', 'label' => 'Booking Approvals',
            'help' => 'Booking approvals aur lifecycle management ka screen.',
            'tips' => ['Explain the booking approval steps', 'Draft a neutral status-update message', 'List documents to verify before approval']],
        ['path' => '/admin/plots/development', 'family' => 'plots', 'label' => 'Plot Development Tracker',
            'help' => 'Plot development progress aur related records track karne ka screen.',
            'tips' => ['Draft an internal progress note', 'Suggest a site-review checklist', 'Explain how to navigate plot records']],
        ['path' => '/admin/plots', 'family' => 'plots', 'label' => 'Plots Inventory',
            'help' => 'Plots inventory, availability aur pricing dekhne ka screen.',
            'tips' => ['Draft a plot listing description without claims', 'Explain inventory status terms', 'Suggest a comparison checklist']],
        ['path' => '/admin/properties', 'family' => 'properties', 'label' => 'Property Listings',
            'help' => 'Property listings aur marketplace records manage karne ka screen.',
            'tips' => ['Draft a factual listing copy', 'Suggest what details to verify first', 'Explain listing fields plainly']],
        ['path' => '/admin/payments', 'family' => 'payments', 'label' => 'Payments & Collections',
            'help' => 'Payment collections aur ledger review ka screen; status yahan verify karein, assume nahi karein.',
            'tips' => ['Explain a payment status or next step', 'Draft a polite payment reminder', 'Suggest a reconciliation checklist']],
        ['path' => '/admin/reports/receivables-aging', 'family' => 'reports', 'label' => 'Receivables Aging Report',
            'help' => 'Receivables aging aur pending amounts ka detailed report.',
            'tips' => ['Explain aging buckets in plain language', 'Draft a polite follow-up note', 'Suggest how to prioritize review']],
        ['path' => '/admin/reports', 'family' => 'reports', 'label' => 'Reports & Analytics',
            'help' => 'Sales, financial aur operational reports dekhne ka screen.',
            'tips' => ['Explain a report section', 'Draft a short internal summary', 'Suggest which figures to double-check']],
        ['path' => '/admin/gst-invoices', 'family' => 'gst', 'label' => 'GST Invoices',
            'help' => 'GST invoices aur related compliance records ka screen.',
            'tips' => ['Explain an invoice field', 'Draft a polite invoice-query reply', 'List details to check before sharing']],
        ['path' => '/admin/gst', 'family' => 'gst', 'label' => 'GST Compliance',
            'help' => 'GST returns, invoices aur compliance workflow ka screen.',
            'tips' => ['Explain a GST step in plain language', 'Draft an internal reminder', 'Suggest a document checklist']],
        ['path' => '/admin/users', 'family' => 'users', 'label' => 'User & Role Management',
            'help' => 'Users, roles aur permissions manage karne ka admin screen.',
            'tips' => ['Explain a role-management step', 'Draft an internal access-review checklist', 'Summarize what to verify before changes']],
        ['path' => '/admin/colonies', 'family' => 'colonies', 'label' => 'Colonies Management',
            'help' => 'Colonies aur colony-level records manage karne ka screen.',
            'tips' => ['Draft neutral colony copy without legal claims', 'Explain colony fields', 'Point RERA queries to up-rera.in or legal desk']],
        ['path' => '/admin/legal-approval', 'family' => 'legal_approval', 'label' => 'Legal Approval Queue',
            'help' => 'Legal documents review aur approval workflow; legality/RERA questions legal desk par bhejein.',
            'tips' => ['Draft a document-review checklist', 'Summarize the approval workflow', 'Route RERA queries to +91 70074 44842']],
        ['path' => '/admin/documents', 'family' => 'documents', 'label' => 'Document Management',
            'help' => 'Documents upload, categorize aur review karne ka screen.',
            'tips' => ['Draft a document-request message', 'Explain a document category', 'Suggest a verification checklist']],
        ['path' => '/admin/marketing-campaigns', 'family' => 'marketing_campaigns', 'label' => 'Marketing Campaigns',
            'help' => 'Marketing campaigns aur templates banane aur review karne ka screen.',
            'tips' => ['Draft ad copy without fabricated claims', 'Write a short social caption', 'Suggest a campaign review checklist']],
        ['path' => '/admin/ai/executive-assistant', 'family' => 'ai', 'label' => 'Executive AI Assistant',
            'help' => 'Admin AI assistant surface for deeper role-based workflow help.',
            'tips' => ['Draft a short internal brief', 'Explain the available AI workflow', 'Suggest next review steps']],
        ['path' => '/admin/ai/hub', 'family' => 'ai', 'label' => 'AI Hub',
            'help' => 'Admin AI tools aur insights ka central command center.',
            'tips' => ['Explain an AI tool in plain language', 'Draft a short internal note', 'Suggest where to verify results']],
        ['path' => '/admin/ai-morning-brief', 'family' => 'ai', 'label' => 'AI Morning Brief',
            'help' => 'Daily admin overview aur priority signals ka morning brief screen.',
            'tips' => ['Draft a short internal briefing note', 'Explain a morning-brief section', 'Suggest review priorities']],
        ['path' => '/admin/ai', 'family' => 'ai', 'label' => 'AI Hub',
            'help' => 'Admin AI tools aur insights ka central section.',
            'tips' => ['Explain an AI tool in plain language', 'Draft a short internal note', 'Suggest where to verify results']],
        ['path' => '/admin/scheduled-reports', 'family' => 'scheduled_reports', 'label' => 'Scheduled Reports',
            'help' => 'Recurring report schedules aur delivery settings ka screen.',
            'tips' => ['Explain scheduling fields', 'Draft a short internal reminder', 'Suggest a delivery checklist']],
        ['path' => '/admin/recurring-journal-entries', 'family' => 'recurring_journal_entries', 'label' => 'Recurring Journal Entries',
            'help' => 'Recurring accounting entries aur their schedule manage karne ka screen.',
            'tips' => ['Explain the entry schedule', 'Draft a review checklist', 'Suggest what to verify before activation']],
        ['path' => '/admin/service-configs', 'family' => 'service_configs', 'label' => 'Service Configurations',
            'help' => 'API service configurations aur system settings ka screen; credentials kabhi share na karein.',
            'tips' => ['Explain a configuration step safely', 'Draft a no-secret support note', 'List checks before saving changes']],
        ['path' => '/admin/finance/cash-drawer', 'family' => 'cash_drawer', 'label' => 'Cash Drawer',
            'help' => 'Cash drawer closing aur related finance entries ka screen.',
            'tips' => ['Explain the cash-closing checklist', 'Draft a neutral internal reminder', 'Suggest what to reconcile first']],
        ['path' => '/admin/feature-flags', 'family' => 'feature_flags', 'label' => 'Feature Flags',
            'help' => 'Runtime feature toggles manage karne ka screen.',
            'tips' => ['Explain what a feature flag does', 'Draft a rollout checklist', 'Suggest safe verification steps']],
        ['path' => '/admin/notifications', 'family' => 'notifications', 'label' => 'Notifications',
            'help' => 'System notifications aur notices manage karne ka screen.',
            'tips' => ['Draft a clear short announcement', 'Explain notification settings', 'Suggest a recipient-review checklist']],
        ['path' => '/admin/settings/smtp', 'family' => 'settings', 'label' => 'SMTP Email Settings',
            'help' => 'Outgoing email (SMTP) configuration ka admin screen; passwords kabhi print na karein.',
            'tips' => ['Explain an SMTP field safely', 'Draft a no-secret support checklist', 'Suggest how to test configuration']],
        ['path' => '/admin/multi-currency', 'family' => 'multi_currency', 'label' => 'Multi-Currency Settings',
            'help' => 'Currencies aur exchange-rate records manage karne ka screen.',
            'tips' => ['Explain currency fields plainly', 'Draft an internal rate-review checklist', 'Suggest what to verify before updating']],
        ['path' => '/admin/holiday-calendar', 'family' => 'holiday_calendar', 'label' => 'Holiday Calendar',
            'help' => 'Holidays aur calendar entries manage karne ka screen.',
            'tips' => ['Draft a holiday announcement', 'Explain calendar fields', 'Suggest a review checklist']],
        ['path' => '/admin/franchises', 'family' => 'franchises', 'label' => 'Franchises',
            'help' => 'Franchise records aur status manage karne ka screen.',
            'tips' => ['Draft a neutral franchise follow-up', 'Explain franchise status terms', 'Suggest a document checklist']],
        ['path' => '/admin/franchise-applications', 'family' => 'franchise_applications', 'label' => 'Franchise Applications',
            'help' => 'Incoming franchise applications review karne ka screen.',
            'tips' => ['Draft an acknowledgement message', 'Explain review steps', 'Suggest verification checks before approval']],
        ['path' => '/admin/erp/collection-sheet', 'family' => 'erp', 'label' => 'ERP Collection Sheet',
            'help' => 'ERP collection sheet aur related export view.',
            'tips' => ['Explain the sheet columns', 'Suggest how to review entries', 'Draft a short internal note']],
        ['path' => '/admin/erp', 'family' => 'erp', 'label' => 'ERP Dashboard',
            'help' => 'ERP overview: modules, KPIs aur quick actions for daily administration.',
            'tips' => ['Explain where to find a module', 'Outline an admin workflow step by step', 'Draft a short internal note']],
        ['path' => '/admin/dashboard', 'family' => 'erp', 'label' => 'ERP Dashboard',
            'help' => 'ERP overview: modules, KPIs aur quick actions for daily administration.',
            'tips' => ['Explain where to find a module', 'Outline an admin workflow step by step', 'Draft a short internal note']],
    ];

    private const ASSOCIATE_PAGES = [
        ['path' => '/associate/leads/bulk-whatsapp', 'family' => 'bulk_whatsapp', 'label' => 'Bulk WhatsApp Outreach',
            'help' => 'Leads ko batch mein message karne ka associate tool; bhejne se pehle text review karein.',
            'tips' => ['Draft a short WhatsApp follow-up', 'Write an objection-response script', 'Suggest a safe recipient-review checklist']],
        ['path' => '/associate/leads', 'family' => 'leads', 'label' => 'My Leads',
            'help' => 'Associate ke leads, follow-ups aur CRM pipeline ka screen.',
            'tips' => ['Draft a lead follow-up message', 'Explain lead status meanings', 'Suggest how to prioritize leads']],
        ['path' => '/associate/followups', 'family' => 'followups', 'label' => 'Follow-ups',
            'help' => 'Scheduled follow-ups aur pending actions track karne ka screen.',
            'tips' => ['Draft a follow-up SMS or WhatsApp text', 'Plan the next 3 steps', 'Suggest what to log after a call']],
        ['path' => '/associate/my-customers', 'family' => 'my_customers', 'label' => 'My Customers',
            'help' => 'Associate ke assigned customers aur unke records dekhne ka screen.',
            'tips' => ['Draft a polite check-in message', 'Suggest a follow-up checklist', 'Explain customer fields']],
        ['path' => '/associate/commissions', 'family' => 'commissions', 'label' => 'My Commissions',
            'help' => 'Commission records aur status dekhne ka associate screen.',
            'tips' => ['Explain commission status terms', 'Draft a polite query for the finance desk', 'Suggest which entries to verify']],
        ['path' => '/associate/my-bookings', 'family' => 'my_bookings', 'label' => 'My Bookings',
            'help' => 'Associate se related bookings aur unki status dekhne ka screen.',
            'tips' => ['Explain a booking status', 'Draft a neutral update message', 'List documents to verify']],
        ['path' => '/associate/site-visits/schedule', 'family' => 'site_visits', 'label' => 'Schedule Site Visit',
            'help' => 'Site visit schedule karne ka associate screen; confirmation se pehle details verify karein.',
            'tips' => ['Draft a site-visit confirmation text', 'Suggest a pre-visit checklist', 'Explain scheduling fields']],
        ['path' => '/associate/site-visits', 'family' => 'site_visits', 'label' => 'Site Visits',
            'help' => 'Associate ke site visits aur their status track karne ka screen.',
            'tips' => ['Draft a reminder message', 'Explain site-visit status terms', 'Suggest next steps after a visit']],
        ['path' => '/associate/payment-history', 'family' => 'payment_history', 'label' => 'Payment History',
            'help' => 'Payment history dekhne ka screen; koi payment confirm karne se pehle yahan verify karein.',
            'tips' => ['Explain a payment entry plainly', 'Draft a polite receipt-query message', 'Suggest what to verify before replying']],
        ['path' => '/associate/wallet/transactions', 'family' => 'wallet', 'label' => 'Wallet Transactions',
            'help' => 'Wallet transactions aur history dekhne ka screen.',
            'tips' => ['Explain a transaction status', 'Draft a neutral support query', 'Suggest entries to cross-check']],
        ['path' => '/associate/wallet', 'family' => 'wallet', 'label' => 'Associate Wallet',
            'help' => 'Wallet balance, top-up aur withdrawal options ka associate screen.',
            'tips' => ['Explain wallet options', 'Draft a no-promise support reply', 'Suggest checks before a transaction']],
        ['path' => '/associate/ai-coach', 'family' => 'ai_coach', 'label' => 'AI Coach',
            'help' => 'Sales coaching aur scripts ke liye associate AI coach screen.',
            'tips' => ['Draft an objection response', 'Write a short follow-up script', 'Plan the next 3 calling steps']],
        ['path' => '/associate/tools', 'family' => 'tools', 'label' => 'Associate Tools',
            'help' => 'Associate ke productivity aur calculation tools ka section.',
            'tips' => ['Explain a tool in plain language', 'Suggest a safe usage checklist', 'Draft a short how-to note']],
        ['path' => '/associate/offers', 'family' => 'offers', 'label' => 'Offers',
            'help' => 'Associate offers aur promotional material dekhne ka screen; terms verify karke hi share karein.',
            'tips' => ['Draft factual offer copy', 'List terms to confirm first', 'Avoid discounts or guarantees not written here']],
        ['path' => '/associate/referral', 'family' => 'referral', 'label' => 'Referral Program',
            'help' => 'Referral program details aur status dekhne ka screen.',
            'tips' => ['Explain the referral steps', 'Draft a short invite message', 'Suggest what to verify before sharing']],
        ['path' => '/associate/rank-eligibility', 'family' => 'rank_eligibility', 'label' => 'Rank Eligibility',
            'help' => 'Rank aur eligibility criteria dekhne ka associate screen.',
            'tips' => ['Explain eligibility criteria plainly', 'Draft a personal action checklist', 'Suggest which figures to verify']],
        ['path' => '/associate/documents', 'family' => 'documents', 'label' => 'Associate Documents',
            'help' => 'Associate documents upload aur status dekhne ka screen.',
            'tips' => ['Draft a document-request message', 'Explain document requirements', 'Suggest a verification checklist']],
        ['path' => '/associate/book-plot', 'family' => 'book_plot', 'label' => 'Book Plot',
            'help' => 'Plot booking workflow ka associate screen; booking submit karne se pehle details confirm karein.',
            'tips' => ['Explain the booking steps', 'Draft a pre-booking checklist', 'List buyer details to verify']],
        ['path' => '/associate/dashboard', 'family' => 'dashboard', 'label' => 'Associate Dashboard',
            'help' => 'Associate overview: leads, pipeline aur quick actions.',
            'tips' => ['Plan todays top 3 actions', 'Draft a follow-up message', 'Explain where a metric comes from']],
    ];

    private const AGENT_PAGES = [
        ['path' => '/agent/leads', 'family' => 'leads', 'label' => 'Agent Leads',
            'help' => 'Agent ke leads aur follow-ups manage karne ka screen.',
            'tips' => ['Draft a lead follow-up message', 'Explain lead status terms', 'Suggest how to prioritize calls']],
        ['path' => '/agent/bookings', 'family' => 'bookings', 'label' => 'Agent Bookings',
            'help' => 'Agent se related bookings aur status dekhne ka screen.',
            'tips' => ['Explain a booking status', 'Draft a neutral status-update message', 'List details to check first']],
        ['path' => '/agent/properties', 'family' => 'properties', 'label' => 'Agent Properties & Pricing',
            'help' => 'Properties aur pricing information dekhne ka agent screen.',
            'tips' => ['Draft a factual listing description', 'Explain pricing fields', 'Avoid unconfirmed discounts or claims']],
        ['path' => '/agent/collections', 'family' => 'collections', 'label' => 'Collections',
            'help' => 'Collection aur payment status dekhne ka agent screen.',
            'tips' => ['Draft a polite reminder', 'Explain a payment status', 'Suggest what to verify before replying']],
        ['path' => '/agent/site-visits', 'family' => 'site_visits', 'label' => 'Agent Site Visits',
            'help' => 'Site-visit records aur scheduling ka agent screen.',
            'tips' => ['Draft a visit confirmation text', 'Suggest a pre-visit checklist', 'Explain visit status terms']],
        ['path' => '/agent/wallet', 'family' => 'wallet', 'label' => 'Agent Wallet',
            'help' => 'Wallet balance aur transactions dekhne ka agent screen.',
            'tips' => ['Explain wallet entries', 'Draft a neutral support query', 'Suggest what to cross-check']],
        ['path' => '/agent/dashboard', 'family' => 'dashboard', 'label' => 'Agent Dashboard',
            'help' => 'Agent overview aur daily quick actions ka screen.',
            'tips' => ['Plan the next 3 steps', 'Draft a follow-up message', 'Explain where to find a section']],
    ];

    private const STAFF_PAGES = [
        ['path' => '/employee/tasks', 'family' => 'tasks', 'label' => 'Staff Tasks',
            'help' => 'Daily tasks aur assigned work track karne ka screen.',
            'tips' => ['Prioritize the top 3 tasks', 'Draft a short status update', 'Suggest a completion checklist']],
        ['path' => '/employee/attendance', 'family' => 'attendance', 'label' => 'Attendance',
            'help' => 'Attendance aur check-in/check-out records dekhne ka screen.',
            'tips' => ['Explain attendance fields', 'Draft a neutral HR query', 'Suggest what to verify first']],
        ['path' => '/employee/leaves', 'family' => 'leaves', 'label' => 'Leave Management',
            'help' => 'Leave requests aur balances dekhne ka screen.',
            'tips' => ['Draft a polite leave note', 'Explain leave status terms', 'List details to check before applying']],
        ['path' => '/employee/ai-coach', 'family' => 'ai_coach', 'label' => 'AI Coach',
            'help' => 'Employee aur telecaller coaching aur scripts ka AI screen.',
            'tips' => ['Draft a short call script', 'Write an objection response', 'Plan the next 3 steps']],
        ['path' => '/employee/leads', 'family' => 'leads', 'label' => 'Staff Leads',
            'help' => 'Assigned leads aur calling list dekhne ka screen.',
            'tips' => ['Draft a follow-up SMS within 160 chars', 'Explain lead status meanings', 'Suggest call-priority order']],
        ['path' => '/employee/telecalling', 'family' => 'telecalling', 'label' => 'Telecalling Workspace',
            'help' => 'Telecalling queue aur call follow-up ka screen.',
            'tips' => ['Draft a short call script', 'Write an objection response', 'Suggest what to log after a call']],
        ['path' => '/employee/site-visits', 'family' => 'site_visits', 'label' => 'Staff Site Visits',
            'help' => 'Site-visit records aur status dekhne ka screen.',
            'tips' => ['Draft a visit reminder', 'Explain visit status terms', 'Suggest a pre-visit checklist']],
        ['path' => '/employee/dashboard', 'family' => 'dashboard', 'label' => 'Employee Dashboard',
            'help' => 'Employee overview: daily tasks, attendance aur notifications.',
            'tips' => ['Plan todays top 3 actions', 'Draft a short status note', 'Explain where to find a section']],
        ['path' => '/telecaller/followups', 'family' => 'followups', 'label' => 'Telecaller Follow-ups',
            'help' => 'Pending callbacks aur follow-up queue ka screen.',
            'tips' => ['Draft a follow-up SMS within 160 chars', 'Suggest call order', 'Write an objection response']],
        ['path' => '/telecaller/leads', 'family' => 'leads', 'label' => 'Telecaller Leads',
            'help' => 'Assigned calling leads dekhne ka screen.',
            'tips' => ['Draft a short opening script', 'Explain lead status terms', 'Suggest next steps']],
        ['path' => '/telecaller/scripts', 'family' => 'scripts', 'label' => 'Calling Scripts',
            'help' => 'Calling scripts aur response guidance dekhne ka screen.',
            'tips' => ['Draft a concise script', 'Write an objection response', 'Suggest what to customize per lead']],
        ['path' => '/telecaller/performance', 'family' => 'performance', 'label' => 'Telecaller Performance',
            'help' => 'Performance aur activity summary dekhne ka screen.',
            'tips' => ['Explain metric labels plainly', 'Draft an internal review note', 'Suggest next-week actions']],
        ['path' => '/telecaller/dashboard', 'family' => 'dashboard', 'label' => 'Telecaller Dashboard',
            'help' => 'Telecaller overview aur daily calling actions.',
            'tips' => ['Plan the next 3 calls', 'Draft a follow-up message', 'Explain where to find a section']],
    ];

    private const CUSTOMER_PAGES = [
        ['path' => '/user/ai-assistant', 'family' => 'ai_assistant', 'label' => 'AI Assistant',
            'help' => 'Aapke liye property search aur guidance ka AI assistant screen.',
            'tips' => ['Ask about plot selection', 'Ask how EMI works', 'Check RERA at up-rera.in or +91 70074 44842']],
        ['path' => '/user/bookings', 'family' => 'bookings', 'label' => 'My Bookings',
            'help' => 'Aapki plot bookings aur unki status dekhne ka screen.',
            'tips' => ['Explain a booking status', 'List documents usually needed', 'Draft a polite status-query message']],
        ['path' => '/customer/bookings', 'family' => 'bookings', 'label' => 'My Bookings',
            'help' => 'Aapki plot bookings aur unki status dekhne ka screen.',
            'tips' => ['Explain a booking status', 'List documents usually needed', 'Draft a polite status-query message']],
        ['path' => '/user/pay-emi', 'family' => 'payments', 'label' => 'Pay EMI',
            'help' => 'EMI payment options aur schedule dekhne ka screen; payment confirm karne se pehle details check karein.',
            'tips' => ['Explain the EMI steps', 'Draft a payment-query message', 'Check status before claiming a payment']],
        ['path' => '/user/payments', 'family' => 'payments', 'label' => 'My Payments',
            'help' => 'Payment history aur receipts dekhne ka screen.',
            'tips' => ['Explain a payment entry', 'Draft a receipt-request message', 'Suggest what to verify first']],
        ['path' => '/customer/payments', 'family' => 'payments', 'label' => 'My Payments',
            'help' => 'Payment history aur receipts dekhne ka screen.',
            'tips' => ['Explain a payment entry', 'Draft a receipt-request message', 'Suggest what to verify first']],
        ['path' => '/user/emi-tracker', 'family' => 'emi', 'label' => 'EMI Tracker',
            'help' => 'EMI schedule aur due dates track karne ka screen.',
            'tips' => ['Explain due-date terms', 'Draft a polite clarification query', 'Suggest what to verify in the schedule']],
        ['path' => '/user/installments', 'family' => 'emi', 'label' => 'Installments',
            'help' => 'Installments aur their status dekhne ka screen.',
            'tips' => ['Explain installment status', 'Draft a short support query', 'Suggest what to verify first']],
        ['path' => '/user/documents', 'family' => 'documents', 'label' => 'My Documents',
            'help' => 'Aapke documents aur downloads dekhne ka screen.',
            'tips' => ['Explain document categories', 'Draft a document-request message', 'Check RERA certificates at up-rera.in']],
        ['path' => '/customer/documents', 'family' => 'documents', 'label' => 'My Documents',
            'help' => 'Aapke documents aur downloads dekhne ka screen.',
            'tips' => ['Explain document categories', 'Draft a document-request message', 'Check RERA certificates at up-rera.in']],
        ['path' => '/user/favorites', 'family' => 'favorites', 'label' => 'Favorites',
            'help' => 'Saved aur favorite properties dekhne ka screen.',
            'tips' => ['Suggest how to compare saved plots', 'Explain favorite fields', 'Draft a short inquiry message']],
        ['path' => '/dashboard/favorites', 'family' => 'favorites', 'label' => 'Favorites',
            'help' => 'Saved aur favorite properties dekhne ka screen.',
            'tips' => ['Suggest how to compare saved plots', 'Explain favorite fields', 'Draft a short inquiry message']],
        ['path' => '/user/profile', 'family' => 'profile', 'label' => 'My Profile',
            'help' => 'Aapni profile aur contact details update karne ka screen.',
            'tips' => ['Explain profile fields', 'Suggest which details to keep current', 'Draft a support query']],
        ['path' => '/dashboard/profile', 'family' => 'profile', 'label' => 'My Profile',
            'help' => 'Aapni profile aur contact details update karne ka screen.',
            'tips' => ['Explain profile fields', 'Suggest which details to keep current', 'Draft a support query']],
        ['path' => '/user/dashboard', 'family' => 'dashboard', 'label' => 'Customer Dashboard',
            'help' => 'Aapki bookings, payments aur updates ka overview screen.',
            'tips' => ['Explain where to find a section', 'Suggest next steps for a booking', 'Route legal questions to +91 70074 44842']],
        ['path' => '/customer/dashboard', 'family' => 'dashboard', 'label' => 'Customer Dashboard',
            'help' => 'Aapki bookings, payments aur updates ka overview screen.',
            'tips' => ['Explain where to find a section', 'Suggest next steps for a booking', 'Route legal questions to +91 70074 44842']],
        ['path' => '/dashboard', 'family' => 'dashboard', 'label' => 'Customer Dashboard',
            'help' => 'Aapki bookings, payments aur updates ka overview screen.',
            'tips' => ['Explain where to find a section', 'Suggest next steps for a booking', 'Route legal questions to +91 70074 44842']],
        ['path' => '/user/wallet', 'family' => 'wallet', 'label' => 'My Wallet',
            'help' => 'Wallet balance aur transactions dekhne ka screen.',
            'tips' => ['Explain wallet entries', 'Draft a neutral support query', 'Suggest what to cross-check']],
        ['path' => '/wallet', 'family' => 'wallet', 'label' => 'My Wallet',
            'help' => 'Wallet balance aur transactions dekhne ka screen.',
            'tips' => ['Explain wallet entries', 'Draft a neutral support query', 'Suggest what to cross-check']],
    ];

    private const PUBLIC_PAGES = [
        ['path' => '/colonies', 'family' => 'colonies', 'label' => 'Colonies',
            'help' => 'APS colonies aur unki availability suggestions dekhne ka public page.',
            'tips' => ['Compare colony location and budget fit', 'Ask about site visits', 'Verify RERA at up-rera.in or +91 70074 44842']],
        ['path' => '/plots', 'family' => 'plots', 'label' => 'Plots',
            'help' => 'Available plots browse karne ka public page.',
            'tips' => ['Explain plot size and pricing fields', 'Suggest a shortlist checklist', 'Ask about a site visit']],
        ['path' => '/properties', 'family' => 'properties', 'label' => 'Properties',
            'help' => 'Property listings search karne ka public page.',
            'tips' => ['Help narrow down by budget', 'Explain listing fields', 'Suggest what to verify before booking']],
        ['path' => '/legal', 'family' => 'legal', 'label' => 'Legal Information',
            'help' => 'Legal policies aur information ka public section; RERA status up-rera.in par verify karein.',
            'tips' => ['Point to up-rera.in for verification', 'Route legal questions to +91 70074 44842', 'Avoid guessing legal status']],
        ['path' => '/privacy', 'family' => 'privacy', 'label' => 'Privacy Policy',
            'help' => 'Website privacy policy ka public page.',
            'tips' => ['Summarize what the page covers', 'Suggest checking the full policy text', 'Avoid giving legal advice']],
        ['path' => '/terms', 'family' => 'terms', 'label' => 'Terms & Conditions',
            'help' => 'Terms aur conditions ka public page.',
            'tips' => ['Summarize the section asked about', 'Suggest checking the full terms', 'Route legal questions to +91 70074 44842']],
        ['path' => '/refund-policy', 'family' => 'refund_policy', 'label' => 'Refund Policy',
            'help' => 'Refund policy ka public page; specific cases support desk se confirm karein.',
            'tips' => ['Point to the published policy', 'Draft a clarification query', 'Avoid promising refunds']],
        ['path' => '/cancellation-policy', 'family' => 'cancellation_policy', 'label' => 'Cancellation Policy',
            'help' => 'Cancellation policy ka public page; specific cases support desk se confirm karein.',
            'tips' => ['Point to the published policy', 'Draft a clarification query', 'Avoid promising cancellations']],
        ['path' => '/franchise-apply', 'family' => 'franchise_apply', 'label' => 'Franchise Apply',
            'help' => 'Franchise application ka public form page.',
            'tips' => ['Explain the form fields', 'List details to keep ready', 'Draft a short inquiry message']],
        ['path' => '/contact', 'family' => 'contact', 'label' => 'Contact Us',
            'help' => 'APS office contact aur inquiry page.',
            'tips' => ['Share the published contact details', 'Draft a short inquiry', 'Route legal queries to +91 70074 44842']],
        ['path' => '/about', 'family' => 'about', 'label' => 'About Us',
            'help' => 'Company overview aur information ka public page.',
            'tips' => ['Summarize available details only', 'Avoid unverified statistics', 'Suggest exploring listings']],
        ['path' => '/emi-calculator', 'family' => 'emi_calculator', 'label' => 'EMI Calculator',
            'help' => 'EMI estimate calculate karne ka public tool; final terms lender approval par depend karte hain.',
            'tips' => ['Explain how to use the calculator', 'Note that EMI is an estimate', 'Avoid approval guarantees']],
        ['path' => '/list-property', 'family' => 'list_property', 'label' => 'List Your Property',
            'help' => 'Property listing submit karne ka public form.',
            'tips' => ['Explain the form steps', 'List details to keep ready', 'Draft a factual description']],
        ['path' => '/login', 'family' => 'login', 'label' => 'Login',
            'help' => 'Portal login page for existing users and staff.',
            'tips' => ['Explain which login to use', 'Suggest checking credentials', 'Never ask for or repeat passwords']],
        ['path' => '/register', 'family' => 'register', 'label' => 'Register',
            'help' => 'New account registration ka public page.',
            'tips' => ['Explain registration steps', 'List details to keep ready', 'Never ask for or repeat passwords']],
        ['path' => '/', 'family' => 'public_general', 'label' => 'Public website page',
            'help' => 'APS Dream Home public website - properties, colonies aur company information.',
            'tips' => ['Help find a property or colony', 'Explain how to book a site visit', 'Check RERA at up-rera.in or +91 70074 44842']],
    ];
}
