<?php
/**
 * Portal Menu Service
 * Single source of truth for role-based sidebar menus across all portal layouts
 * (customer, associate, agent, employee, admin)
 *
 * Menu structure:
 *  - "common"   = items that appear for ALL logged-in users (profile, address, bank, KYC, docs, insurance, logout)
 *  - role key   = items specific to that role
 *
 * Each item is [
 *   'key'         => unique id (used for badge data attribute)
 *   'section'     => section name (groups items in sidebar)
 *   'label'       => display text (i18n key)
 *   'url'         => path
 *   'icon'        => font-awesome class
 *   'badge'       => optional badge count (e.g. properties_count)
 *   'badge_color' => badge color (default primary)
 *   'badge_query' => SQL table to count from, e.g. ['user_properties' => 'user_id = ?']
 * ]
 *
 * RBAC: All menu visibility is driven by $userRole from session.
 */
namespace App\Services;

use App\Traits\ServiceTenantTrait;

class PortalMenuService
{
    use ServiceTenantTrait;

    private const ICON_BALANCE_SCALE = 'fas fa-balance-scale';
    private const ICON_ID_CARD = 'fas fa-id-card';
    private const ICON_FOLDER_OPEN = 'fas fa-folder-open';
    private const ICON_HAND_HOLDING_USD = 'fas fa-hand-holding-usd';
    private const SECTION_SELF_SERVICE = 'Self Service';

    private ?\PDO $pdo = null;
    private ?int $userId = null;
    private string $role = 'guest';

    public function __construct(?\PDO $pdo = null, ?int $userId = null, ?string $role = null)
    {
        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->role = $role ?? ($_SESSION['role'] ?? 'guest');
    }

    public function setContext(?\PDO $pdo, ?int $userId, ?string $role): void
    {
        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->role = $role ?? 'guest';
    }

    /**
     * Get the full menu tree for the current user role.
     * Returns: array<array{section:string, items:array}>
     */
    public function getMenu(): array
    {
        $role = $this->normalizeRole($this->role);
        $specific = $this->roleSpecificItems($role);

        // Common items (Account/Settings) only for customer/user portal
        // Other portals (associate, agent, employee) have their own items in roleSpecificItems()
        $common = in_array($role, ['customer', 'user']) ? $this->commonItems() : [];

        // Role-specific items FIRST, then common items (Account/Settings at bottom)
        $all = array_merge($specific, $common);
        $sections = [];
        foreach ($all as $item) {
            $section = $item['section'];
            if (!isset($sections[$section])) {
                $sections[$section] = ['name' => $section, 'items' => []];
            }
            $sections[$section]['items'][] = $item;
        }
        return array_values($sections);
    }

    /**
     * Items every authenticated user sees.
     * Split into Account + Settings sections for better UX.
     */
    private function commonItems(): array
    {
        return [
            // Account
            $this->item('profile', 'Account', 'My Profile', $this->profileUrl(), 'fas fa-user'),
            $this->item('notifications', 'Account', 'Notifications', $this->notificationsUrl(), 'fas fa-bell', $this->countTable('notifications', 'user_id')),
            $this->item('messages', 'Account', 'Messages', $this->messagesUrl(), 'fas fa-envelope'),
            $this->item('address', 'Account', 'My Address', $this->addressUrl(), 'fas fa-map-marker-alt'),
            $this->item('bank', 'Account', 'Bank Details', $this->bankUrl(), 'fas fa-university'),
            $this->item('kyc', 'Account', 'KYC', $this->kycUrl(), self::ICON_ID_CARD),
            $this->item('documents', 'Account', 'Documents', $this->documentsUrl(), self::ICON_FOLDER_OPEN),

            // Settings
            $this->item('settings', 'Settings', 'Settings', $this->settingsUrl(), 'fas fa-cog'),
            $this->item('logout', 'Settings', 'Logout', $this->logoutUrl(), 'fas fa-sign-out-alt', null, 'danger'),
        ];
    }

    /**
     * Role-specific items.
     */
    private function roleSpecificItems(string $role): array
    {
        switch ($role) {
            case 'customer':
            case 'user':
                return $this->customerItems();
            case 'associate':
                return $this->associateItems();
            case 'agent':
                return $this->agentItems();
            case 'employee':
            case 'telecaller':
                return $this->employeeItems();
            case 'admin':
            case 'super_admin':
            case 'manager':
                return $this->adminItems();
            default:
                return [];
        }
    }

    private function customerItems(): array
    {
        // NOTE (Option B, canonical): ALL customer menu URLs use /user/*
        // prefixes. Every /customer/* URL 301-redirects to its /user/*
        // equivalent (see routes/web.php "Customer Portal Redirects").
        // NEVER add a /customer/* menu URL — it would only add a hop.
        return [
            $this->item('dashboard', 'Main', 'Dashboard', '/user/dashboard', 'fas fa-tachometer-alt'),
            $this->item('properties', 'Main', 'My Properties', '/user/properties', 'fas fa-building', $this->countTable('user_properties', 'user_id')),
            $this->item('inquiries', 'Main', 'My Inquiries', '/user/inquiries', 'fas fa-envelope-open-text', $this->countTable('inquiries', 'user_id')),
            $this->item('contacts', 'Main', 'My Contacts', '/user/contacts', 'fas fa-address-book', $this->countTable('user_contacts', 'user_id')),
            $this->item('threads', 'Main', 'Message Threads', '/user/inquiries/threads', 'fas fa-comments'),
            $this->item('bookings', 'Main', 'My Bookings', '/user/bookings', 'fas fa-file-contract', $this->countTable('bookings', 'user_id')),
            $this->item('favorites', 'Main', 'Favorites', '/user/favorites', 'fas fa-heart', $this->countTable('favorites', 'user_id')),
            $this->item('saved-searches', 'Main', 'Saved Searches', '/user/saved-searches', 'fas fa-bookmark', $this->countTable('saved_searches', 'user_id')),

            // Finance
            $this->item('passbook', 'Finance', 'Payment Passbook', '/user/payment-history', 'fas fa-book'),
            $this->item('emi-tracker', 'Finance', 'EMI Tracker', '/user/emi-tracker', 'fas fa-calendar-check'),
            $this->item('payment-history', 'Finance', 'Payment History', '/user/payment-history', 'fas fa-receipt'),
            $this->item('site-visits', 'Finance', 'Site Visits', '/user/site-visits', 'fas fa-map-marker-alt'),
            $this->item('wallet', 'Finance', 'My Wallet', '/user/wallet', 'fas fa-wallet'),
            $this->item('wallet-packages', 'Finance', 'Activate Wallet', '/user/wallet/packages', 'fas fa-bolt'),
            $this->item('foreclosure', 'Finance', 'Foreclosure', '/user/foreclosure', 'fas fa-gavel'),
            $this->item('maintenance', 'Finance', 'Maintenance Dues', '/user/maintenance-dues', 'fas fa-tools'),

            // Support
            $this->item('tickets', 'Support', 'Support Tickets', '/user/tickets', 'fas fa-life-ring', $this->countTable('support_tickets', 'user_id')),
            $this->item('referral', 'Support', 'Refer & Earn', '/user/referral', 'fas fa-user-friends'),
            $this->item('autopilot', 'Support', 'Auto Outreach', '/user/autopilot', 'fas fa-robot'),
            $this->item('insurance', 'Support', 'Insurance', '/user/insurance', 'fas fa-shield-alt'),
            $this->item('insurance-claims', 'Support', 'Insurance Claims', '/user/insurance-claims', 'fas fa-file-contract'),
            $this->item('investment', 'Support', 'Investments', '/user/investment-plans', 'fas fa-chart-line'),
            $this->item('investment-portfolio', 'Support', 'My Portfolio', '/user/investment-portfolio', 'fas fa-chart-pie'),

            // Resident & Township Services
            $this->item('documents', 'Resident Services', 'My Documents', '/user/documents', self::ICON_FOLDER_OPEN),
            $this->item('grievances', 'Resident Services', 'Township Grievances', '/user/township-grievances', 'fas fa-tools'),
            $this->item('construction', 'Resident Services', 'Construction Permit NOC', '/user/construction-approvals', 'fas fa-drafting-compass'),
            $this->item('solar', 'Resident Services', 'PM Surya Ghar Solar', '/user/solar-calculator', 'fas fa-solar-panel'),
            $this->item('registry', 'Resident Services', 'SRO Registry Slot', '/user/registry-appointments', 'fas fa-stamp'),
            $this->item('plot-transfers', 'Resident Services', 'Plot Transfers', '/user/plot-transfers', 'fas fa-exchange-alt'),
            $this->item('nri-desk', 'Resident Services', 'NRI Desk', '/user/nri-desk', 'fas fa-globe'),
            $this->item('construction-track', 'Resident Services', 'Construction Tracking', '/user/construction-track', 'fas fa-hard-hat'),
            $this->item('society-grievances', 'Resident Services', 'Society Grievances', '/user/society-grievances', 'fas fa-tools'),
            $this->item('society-dues', 'Resident Services', 'Society Dues', '/user/society-dues', 'fas fa-file-invoice-dollar'),
            $this->item('community', 'Resident Services', 'My Colony Community', '/user/community', 'fas fa-users'),
            $this->item('snagging', 'Resident Services', 'Snagging Reports', '/user/snagging', 'fas fa-clipboard-check'),
            $this->item('vendors', 'Resident Services', 'Our Vendors', '/user/vendors', 'fas fa-store'),
            $this->item('media-booking', 'Resident Services', 'Book Photo/Video Shoot', '/user/media-booking', 'fas fa-camera'),
            $this->item('document-locker', 'Resident Services', 'Document Locker', '/user/document-locker', 'fas fa-folder-open'),
            $this->item('renovation', 'Resident Services', 'Renovation Enquiry', '/user/renovation', 'fas fa-tools'),
            $this->item('loan-application', 'Tools & Scores', 'Loan Application', '/user/loan-application', 'fas fa-file-contract'),
            $this->item('rent-to-own', 'Tools & Scores', 'Rent-to-Own Simulator', '/user/rent-to-own', 'fas fa-key'),
            $this->item('rental-enquiry', 'Resident Services', 'Rental Enquiry', '/user/rental-enquiry', 'fas fa-key'),
            $this->item('moving', 'Resident Services', 'Moving &amp; Packing', '/user/moving', 'fas fa-truck'),

            // Tools & Scores (calculators + colony scores; all read-only guidance)
            $this->item('prepayment-calculator', 'Tools & Scores', 'Prepayment Calculator', '/user/prepayment-calculator', 'fas fa-calculator'),
            $this->item('total-cost-calculator', 'Tools & Scores', 'Total Cost Calculator', '/user/total-cost-calculator', 'fas fa-calculator'),
            $this->item('instant-valuation', 'Tools & Scores', 'Instant Valuation', '/user/instant-valuation', 'fas fa-chart-line'),
            $this->item('user-compare', 'Tools & Scores', 'Compare Shortlist', '/user/compare', 'fas fa-balance-scale'),
            $this->item('tax-calculator', 'Tools & Scores', 'Tax Calculator', '/user/tax-calculator', 'fas fa-landmark'),
            $this->item('pmay-checker', 'Tools & Scores', 'PMAY Pre-Checker', '/user/pmay-checker', 'fas fa-home'),
            $this->item('green-score', 'Tools & Scores', 'Green Score', '/user/green-score', 'fas fa-leaf'),
            $this->item('vastu-score', 'Tools & Scores', 'Vastu Guidance', '/user/vastu-score', 'fas fa-compass'),
            $this->item('neighborhood-score', 'Tools & Scores', 'Neighborhood Score', '/user/neighborhood-score', 'fas fa-map-marked-alt'),
            $this->item('senior-friendly', 'Tools & Scores', 'Senior-Friendly Colonies', '/user/senior-friendly', 'fas fa-heartbeat'),
            $this->item('legal-services', 'Tools & Scores', 'Legal Services', '/user/legal-services', 'fas fa-gavel'),
            $this->item('smart-home', 'Tools & Scores', 'Smart Home Guide', '/user/smart-home', 'fas fa-microchip'),
            $this->item('will-draft', 'Tools & Scores', 'Will Draft Helper', '/user/will-draft', 'fas fa-scroll'),
            $this->item('privacy', 'Tools & Scores', 'Privacy & Consent', '/user/privacy', 'fas fa-user-shield'),

            // Explore
            $this->item('browse', 'Explore', 'Browse Properties', '/properties', 'fas fa-search'),
            $this->item('list-property', 'Explore', 'Post Property', '/list-property', 'fas fa-plus-circle'),
            $this->item('compare', 'Explore', 'Compare Properties', '/compare', self::ICON_BALANCE_SCALE),
            $this->item('auctions', 'Explore', 'Auctions', '/auctions', 'fas fa-gavel'),
        ];
    }

    private function associateItems(): array
    {
        return [
            // Main Operations
            $this->item('dashboard', 'Main', 'Dashboard', '/associate/dashboard', 'fas fa-tachometer-alt'),
            $this->item('crm', 'Main', 'CRM Dashboard', '/associate/crm', 'fas fa-funnel-dollar'),
            $this->item('ai-dashboard', 'Main', 'AI Dashboard', '/associate/ai-dashboard', 'fas fa-brain'),
            $this->item('ai-coach', 'Main', 'AI Sales Coach', '/associate/ai-coach', 'fas fa-robot'),
            $this->item('leads', 'Main', 'My Leads', '/associate/leads', 'fas fa-user-friends', $this->countTable('leads', 'assigned_to')),
            $this->item('leads-add', 'Main', 'Add Lead', '/associate/leads/add', 'fas fa-plus-circle'),
            $this->item('leads-import', 'Main', 'Import Leads', '/associate/leads/import', 'fas fa-file-import'),
            $this->item('leads-bulk-wa', 'Main', 'Bulk WhatsApp', '/associate/leads/bulk-whatsapp', 'fab fa-whatsapp'),
            $this->item('leads-revive', 'Main', 'Revive Leads', '/associate/leads/revive', 'fas fa-sync-alt'),
            $this->item('leads-export', 'Main', 'Export Leads', '/associate/leads/export', 'fas fa-file-export'),
            $this->item('followups', 'Main', 'Follow-ups', '/associate/followups', 'fas fa-calendar-check', $this->countTable('crm_tasks', 'assigned_to', 'status', 'pending')),
            $this->item('properties', 'Main', 'My Properties', '/associate/properties', 'fas fa-building', $this->countTable('user_properties', 'posted_by')),

            // Earnings & Finance
            $this->item('commissions', 'Earnings', 'Commissions', '/associate/commissions', 'fas fa-rupee-sign'),
            $this->item('salary', 'Earnings', 'Career Salary Plan', '/associate/salary', 'fas fa-hand-holding-usd'),
            $this->item('allowances', 'Earnings', 'Office & Travel Allowances', '/associate/allowances', 'fas fa-gas-pump'),
            $this->item('rewards', 'Earnings', 'Rank Rewards', '/associate/rewards', 'fas fa-trophy'),
            $this->item('advances', 'Earnings', 'Festival Advances', '/associate/advances', self::ICON_HAND_HOLDING_USD),
            $this->item('offers', 'Earnings', 'Offers', '/associate/offers', 'fas fa-tags'),
            $this->item('wallet', 'Earnings', 'Wallet', '/associate/wallet', 'fas fa-wallet'),
            $this->item('withdraw', 'Earnings', 'Withdraw', '/associate/wallet/withdraw', 'fas fa-money-bill-wave'),
            $this->item('bank-accounts', 'Earnings', 'Bank Accounts', '/associate/bank-details', 'fas fa-university'),
            $this->item('tds-slips', 'Earnings', 'TDS Slips', '/associate/tds-slips', 'fas fa-file-invoice'),

            // Network & Team
            $this->item('network', 'Network', 'Network Tree', '/associate/network/tree', 'fas fa-project-diagram'),
            $this->item('genealogy', 'Network', 'Interactive Genealogy', '/associate/genealogy', 'fas fa-sitemap'),
            $this->item('team', 'Network', 'Team Members', '/associate/team', 'fas fa-users'),
            $this->item('team-pipeline', 'Network', 'Team Pipeline', '/associate/team/pipeline', 'fas fa-stream'),
            $this->item('rank-eligibility', 'Network', 'Rank & Eligibility', '/associate/rank-eligibility', 'fas fa-trophy'),
            $this->item('mlm-plan', 'Network', 'Commission Plan', '/associate/mlm-plan', 'fas fa-file-invoice-dollar'),
            $this->item('referral', 'Network', 'Refer & Earn', '/associate/referral', 'fas fa-user-friends'),
            $this->item('autopilot', 'Field Ops', 'Auto Outreach', '/user/autopilot', 'fas fa-robot'),
            $this->item('leaderboard', 'Network', 'Leaderboard', '/associate/leaderboard', 'fas fa-medal'),
            $this->item('bonanza', 'Network', 'Bonanza Races', '/associate/bonanza-races', 'fas fa-award'),

            // Field Operations
            $this->item('collections', 'Field Ops', 'Cash Collections', '/associate/collections', self::ICON_HAND_HOLDING_USD),
            $this->item('site-visits', 'Field Ops', 'Site Visits', '/associate/site-visits', 'fas fa-map-marker-alt', $this->countSiteVisits()),
            $this->item('schedule', 'Field Ops', 'My Schedule', '/associate/schedule', 'fas fa-calendar-alt'),
            $this->item('call-recordings', 'Field Ops', 'Call Recordings', '/associate/call-recordings', 'fas fa-phone-volume', $this->countTable('call_recordings', 'associate_id')),

            // Property Tools
            $this->item('browse', 'Properties', 'Browse Properties', '/associate/browse', 'fas fa-search'),
            $this->item('list-property', 'Properties', 'Add Property', '/associate/list-property', 'fas fa-plus-circle'),
            $this->item('book-plot', 'Properties', 'Book Plot', '/associate/book-plot', 'fas fa-file-signature'),
            $this->item('compare', 'Properties', 'Compare Properties', '/associate/compare', self::ICON_BALANCE_SCALE),

            // My Business
            $this->item('my-bookings', 'Business', 'My Bookings', '/associate/my-bookings', 'fas fa-file-contract'),
            $this->item('my-customers', 'Business', 'My Customers', '/associate/my-customers', 'fas fa-address-book'),
            $this->item('emi-tracker', 'Business', 'EMI Tracker', '/associate/emi-tracker', 'fas fa-calendar-check'),
            $this->item('payment-history', 'Business', 'Payment History', '/associate/payment-history', 'fas fa-receipt'),
            $this->item('documents', 'Business', 'My Documents', '/associate/documents', self::ICON_FOLDER_OPEN),

            // Tools & Reports
            $this->item('tools', 'Tools', 'Smart Tools & Calculators', '/associate/tools', 'fas fa-toolbox'),
            $this->item('id-card', 'Tools', 'My ID Card', '/associate/id-card', self::ICON_ID_CARD),
            $this->item('posters', 'Tools', 'Marketing Posters', '/associate/posters', 'fas fa-image'),
            $this->item('export-earnings', 'Reports', 'Export Earnings', '/associate/export/my-earnings', 'fas fa-file-download'),
            $this->item('export-team', 'Reports', 'Export Team', '/associate/export/active-team', 'fas fa-file-export'),

            // Account & Settings
            $this->item('profile', 'Account', 'My Profile & KYC', '/associate/profile', 'fas fa-user-circle'),
            $this->item('settings', 'Account', 'Account Settings', '/associate/settings', 'fas fa-cog'),
            $this->item('logout', 'Account', 'Logout', '/associate/logout', 'fas fa-sign-out-alt'),
        ];
    }

    private function agentItems(): array
    {
        return [
            $this->item('dashboard', 'Main', 'Dashboard', '/agent/dashboard', 'fas fa-tachometer-alt'),
            $this->item('leads', 'CRM', 'My Leads', '/agent/leads', 'fas fa-users', $this->countTable('leads', 'assigned_to')),
            $this->item('leads-add', 'CRM', 'Add Lead', '/agent/leads/add', 'fas fa-plus-circle'),
            $this->item('deals', 'CRM', 'My Deals', '/agent/deals', 'fas fa-handshake'),
            $this->item('properties', 'Main', 'My Properties', '/agent/properties', 'fas fa-building', $this->countTable('user_properties', 'posted_by')),
            $this->item('commissions', 'Earnings', 'Commissions', '/agent/commissions', 'fas fa-rupee-sign'),
            $this->item('salary', 'Earnings', 'My Salary', '/agent/salary', 'fas fa-money-check-alt'),
            $this->item('offers', 'Earnings', 'Offers', '/agent/offers', 'fas fa-tags'),
            $this->item('wallet', 'Earnings', 'Wallet', '/agent/wallet', 'fas fa-wallet'),
            $this->item('browse', 'Explore', 'Browse Properties', '/properties', 'fas fa-search'),
        ];
    }

    private function employeeItems(): array
    {
        // DB-driven: read from admin_menu_items filtered by employee sub-role RBAC
        if ($this->pdo && $this->userId) {
            $subRole = $this->resolveEmployeeSubRole();
            if ($subRole) {
                try {
                    $stmt = $this->pdo->prepare("
                        SELECT mi.name, mi.url, mi.icon, mi.order_index
                        FROM admin_menu_items mi
                        INNER JOIN admin_role_menu_permissions rp ON rp.menu_item_id = mi.id
                        WHERE mi.section = 'employee'
                          AND mi.is_active = 1
                          AND rp.role = ?
                          AND rp.can_view = 1" . $this->tenantWhereForAlias('mi') . $this->tenantWhereForAlias('rp') . "
                        ORDER BY mi.order_index ASC
                    ");
                    $params = [$subRole];
                    if ($this->tenantId() > 1) {
                        $params[] = $this->tenantId();
                        $params[] = $this->tenantId();
                    }
                    $stmt->execute($params);
                    $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                    
                    if (!empty($rows)) {
                        $items = [];
                        $skipCommon = ['my profile', 'profile', 'settings', 'logout'];
                        foreach ($rows as $row) {
                            $lowerName = strtolower(trim($row['name']));
                            if (in_array($lowerName, $skipCommon)) {
                                continue;
                            }
                            $section = 'Work';
                            $key = strtolower(str_replace(' ', '_', $row['name']));
                            
                            // Dynamic badges for specific items
                            $badge = null;
                            if ($row['name'] === 'My Leads') {
                                $badge = $this->countTable('leads', 'assigned_to');
                            } elseif ($row['name'] === 'My Tasks') {
                                $badge = $this->countTable('agent_tasks', 'assigned_to');
                            } elseif ($row['name'] === 'Leaves') {
                                $badge = $this->countTable('employee_leave_requests', 'employee_id', 'status', 'pending');
                            } elseif ($row['name'] === 'My Inquiries' || $row['name'] === 'Inquiries') {
                                $badge = $this->countTable('inquiries', 'assigned_to', 'status', 'pending');
                            }
                            
                            $items[] = $this->item($key, $section, $row['name'], $row['url'], $row['icon'], $badge);
                        }
                        return $items;
                    }
                } catch (\Throwable $e) {
                // Fall through to hardcoded fallback
                error_log($e->getMessage());
                }
            }
        }
        
        // Hardcoded fallback (when DB is unavailable or sub-role not found)
        return [
            $this->item('dashboard', 'Main', 'Dashboard', '/employee/dashboard', 'fas fa-tachometer-alt'),
            $this->item('leads', 'CRM', 'My Leads', '/employee/leads', 'fas fa-user-tie', $this->countTable('leads', 'assigned_to')),
            $this->item('inquiries', 'CRM', 'My Inquiries', '/employee/inquiries', 'fas fa-envelope-open-text', $this->countTable('inquiries', 'assigned_to', 'status', 'pending')),
            $this->item('leads-add', 'CRM', 'Add Lead', '/employee/leads/add', 'fas fa-plus-circle'),
            $this->item('tasks', 'Work', 'My Tasks', '/employee/tasks', 'fas fa-tasks', $this->countTable('agent_tasks', 'assigned_to')),
            $this->item('attendance', 'Work', 'Attendance', '/employee/attendance', 'fas fa-calendar-check'),
            $this->item('leaves', 'Work', 'Leaves', '/employee/leaves', 'fas fa-umbrella-beach'),
            $this->item('grievances', self::SECTION_SELF_SERVICE, 'My Grievances', '/employee/self-service/grievances', self::ICON_BALANCE_SCALE),
            $this->item('advances', self::SECTION_SELF_SERVICE, 'Salary Advances', '/employee/self-service/advances', self::ICON_HAND_HOLDING_USD),
            $this->item('training', self::SECTION_SELF_SERVICE, 'Training & Skills', '/employee/self-service/training', 'fas fa-graduation-cap'),
            $this->item('org-chart', self::SECTION_SELF_SERVICE, 'Org Chart', '/employee/self-service/org-chart', 'fas fa-sitemap'),
            $this->item('surveys', self::SECTION_SELF_SERVICE, 'Surveys', '/employee/self-service/surveys', 'fas fa-poll-h'),
            $this->item('payroll', 'Earnings', 'Payroll', '/employee/payroll', 'fas fa-money-check-alt'),
            $this->item('performance', 'Earnings', 'Performance', '/employee/performance', 'fas fa-chart-line'),
        ];
    }

    /**
     * Resolve employee sub-role from designation + department.
     * Queries employees table → employee_designation_roles → returns sub_role string.
     */
    private function resolveEmployeeSubRole(): ?string
    {
        if (!$this->pdo || !$this->userId) return null;
        
        try {
            // Phase 4/7: use IdentityService for profile lookup.
            // anyRole=true: staff role strings vary (telecaller, hr_manager,…);
            // the profile row, not users.role, decides designation mapping.
            $emp = (new \App\Services\IdentityService())->getEmployeeProfile((int)$this->userId, false, true);
            if (!$emp || empty($emp['designation'])) return 'employee';
            
            $stmt = $this->pdo->prepare("
                SELECT edr.sub_role
                FROM employee_designation_roles edr
                WHERE edr.designation = ? AND (edr.department = ? OR edr.department IS NULL)
                    AND edr.tenant_id = {$this->tenantId()}
                LIMIT 1
            ");
            $stmt->execute([$emp['designation'], $emp['department']]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ? $row['sub_role'] : 'employee';
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function adminItems(): array
    {
        // Portal fallback for admin/manager when viewed via portal layout (e.g. /user/* as admin).
        // Admin panel itself uses AdminMenuService (246 items), this is only the portal header shortcut (7 items).
        return [
            $this->item('dashboard', 'Main', 'Admin Dashboard', '/admin/dashboard', 'fas fa-tachometer-alt'),
            $this->item('leads', 'Main', 'All Leads', '/admin/leads', 'fas fa-users', $this->countTable('leads')),
            $this->item('properties', 'Main', 'All Properties', '/admin/properties', 'fas fa-building', $this->countTable('user_properties')),
            $this->item('bookings', 'Main', 'All Bookings', '/admin/bookings', 'fas fa-file-contract', $this->countTable('bookings')),
            $this->item('users', 'Main', 'All Users', '/admin/users', 'fas fa-user-friends', $this->countTable('users')),
            $this->item('onboarding', 'Tools', 'Setup Wizard', '/admin/onboarding', 'fas fa-magic'),
            $this->item('admin-tools', 'Tools', 'Admin Tools', '/admin/dev-tools', 'fas fa-tools'),
            $this->item('admin-kyc', 'Tools', 'KYC Reviews', '/admin/kyc', self::ICON_ID_CARD, $this->countTable('kyc_requests', null, 'status', 'pending')),
        ];
    }

    /**
     * Helper: build a menu item.
     */
    private function item(string $key, string $section, string $label, string $url, string $icon, ?int $badge = null, string $color = 'primary'): array
    {
        return [
            'key'         => $key,
            'section'     => $section,
            'label'       => $label,
            'url'         => $url,
            'icon'        => $icon,
            'badge'       => $badge,
            'badge_color' => $color,
        ];
    }

    /**
     * Helper: count rows in a table for the current user.
     * Cached 120s per user (matches admin layout badge convention) —
     * sidebar badges don't need real-time accuracy, and this turns
     * ~10-15 COUNT queries per portal page-load into cache hits.
     */
    private function countTable(string $table, ?string $userCol = 'user_id', ?string $extraCol = null, ?string $extraVal = null): ?int
    {
        if (!$this->pdo || !$this->userId) {
            return null;
        }
        $tid = $this->tenantId();
        $cacheKey = 'portal_badge_' . $this->userId . '_' . md5($table . '|' . $userCol . '|' . $extraCol . '|' . $extraVal . '|' . $tid);
        return \App\Core\Cache::remember($cacheKey, function () use ($table, $userCol, $extraCol, $extraVal, $tid) {
            try {
                $sql = "SELECT COUNT(*) as cnt FROM `$table`";
                $params = [];
                $where = [];
                if ($userCol && $this->userId) {
                    $where[] = "`$userCol` = ?";
                    $params[] = $this->userId;
                }
                if ($extraCol && $extraVal) {
                    $where[] = "`$extraCol` = ?";
                    $params[] = $extraVal;
                }
                if ($tid > 1) {
                    $where[] = "tenant_id = :tid";
                    $params[':tid'] = $tid;
                }
                if ($where) {
                    $sql .= ' WHERE ' . implode(' AND ', $where);
                }
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                return (int)$stmt->fetch(\PDO::FETCH_ASSOC)['cnt'];
            } catch (\Throwable $e) {
                return null;
            }
        }, 120);
    }

    private function countSiteVisits(): ?int
    {
        if (!$this->pdo || !$this->userId) {
            return null;
        }
        $cacheKey = 'portal_badge_' . $this->userId . '_site_visits_' . $this->tenantId();
        return \App\Core\Cache::remember($cacheKey, function () {
            try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as cnt FROM site_visits WHERE (assigned_to = ? OR user_id = ?) AND status NOT IN ('cancelled','completed') AND visit_date >= CURDATE() {$this->tenantSql()}");
            $stmt->execute([$this->userId, $this->userId]);
            return (int)$stmt->fetch(\PDO::FETCH_ASSOC)['cnt'];
        } catch (\Throwable $e) {
            return null;
        }
        }, 120);
    }

    /**
     * URL helpers (vary by role).
     */
    private function profileUrl(): string
    {
        return match ($this->normalizeRole($this->role)) {
            'associate' => '/associate/profile',
            'agent' => '/agent/profile',
            'employee' => '/employee/profile',
            'admin', 'super_admin', 'manager' => '/admin/profile',
            default => '/user/profile',
        };
    }
    private function addressUrl(): string
    {
        return match ($this->normalizeRole($this->role)) {
            'employee' => '/employee/profile',
            'associate' => '/associate/profile',
            default => '/user/address',
        };
    }
    private function bankUrl(): string
    {
        return match ($this->normalizeRole($this->role)) {
            'associate' => '/associate/bank-details',
            'employee' => '/employee/profile',
            default => '/user/bank-details',
        };
    }
    private function kycUrl(): string
    {
        return match ($this->normalizeRole($this->role)) {
            'admin', 'super_admin' => '/admin/kyc',
            'employee' => '/employee/profile',
            'associate' => '/associate/kyc',
            default => '/user/kyc',
        };
    }
    private function notificationsUrl(): string
    {
        return match ($this->normalizeRole($this->role)) {
            'employee' => '/employee/notifications',
            'associate' => '/associate/settings',
            'agent' => '/agent/profile',
            default => '/user/notifications',
        };
    }
    private function messagesUrl(): string
    {
        return match ($this->normalizeRole($this->role)) {
            'employee' => '/employee/notifications',
            'associate' => '/associate/settings',
            'agent' => '/agent/profile',
            default => '/user/messages',
        };
    }
    private function documentsUrl(): string
    {
        return match ($this->normalizeRole($this->role)) {
            'admin', 'super_admin' => '/admin/documents',
            'employee' => '/employee/documents',
            'associate' => '/associate/documents',
            default => '/user/kyc',
        };
    }
    private function settingsUrl(): string
    {
        return match ($this->normalizeRole($this->role)) {
            'associate' => '/associate/settings',
            'agent' => '/agent/profile',
            'employee' => '/employee/profile',
            default => '/user/notification-settings',
        };
    }
    private function logoutUrl(): string
    {
        return match ($this->normalizeRole($this->role)) {
            'associate' => '/associate/logout',
            'agent' => '/agent/logout',
            'employee' => '/employee/logout',
            'admin', 'super_admin' => '/admin/logout',
            default => '/user/logout',
        };
    }

    /**
     * Normalize role: "user" -> "customer", "super_admin" -> "admin", etc.
     */
    private function normalizeRole(string $role): string
    {
        $role = strtolower(trim($role));
        if ($role === 'user') return 'customer';
        if ($role === 'telecaller') return 'employee';
        if (in_array($role, ['admin', 'super_admin', 'manager', 'ceo', 'cfo', 'coo', 'cto', 'cmo', 'chro', 'director', 'builder', 'investor'], true)) {
            return 'admin';
        }
        return $role;
    }

    /**
     * Static helper for layout files.
     * Usage: $menu = PortalMenuService::forSession();
     */
    public static function forSession(): array
    {
        $pdo = null;
        $userId = null;
        $role = $_SESSION['role'] ?? 'guest';
        $root = dirname(__DIR__, 2);

        if (isset($_SESSION['user_id'])) $userId = (int)$_SESSION['user_id'];
        elseif (isset($_SESSION['admin_id'])) $userId = (int)$_SESSION['admin_id'];
        elseif (isset($_SESSION['associate_id'])) $userId = (int)$_SESSION['associate_id'];
        elseif (isset($_SESSION['agent_id'])) $userId = (int)$_SESSION['agent_id'];
        elseif (isset($_SESSION['employee_id'])) $userId = (int)$_SESSION['employee_id'];

        // Get PDO via the project's global config
        try {
            if (!$pdo) {
                $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            }
        } catch (\Throwable $e) {
            $pdo = null;
        }

        $svc = new self($pdo, $userId, $role);
        return $svc->getMenu();
    }

    /**
     * Get the active role label for display.
     */
    public static function roleLabel(?string $role = null): string
    {
        $role = $role ?? ($_SESSION['role'] ?? 'guest');
        $role = strtolower(trim($role));
        return match ($role) {
            'customer', 'user' => 'Customer Portal',
            'associate' => 'Associate Portal',
            'agent' => 'Agent Portal',
            'employee' => 'Employee Portal',
            'admin', 'super_admin', 'manager', 'ceo', 'cfo', 'coo', 'cto', 'cmo', 'chro', 'director' => 'Admin Portal',
            default => 'Portal',
        };
    }
}
