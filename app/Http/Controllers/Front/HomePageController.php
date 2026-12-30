<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;
use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use Exception;
use PDO;

/**
 * HomePageController
 * Core landing pages (home, about, testimonials, team, gallery, 3D tour, thank you, coming soon, sitemap)
 */
class HomePageController extends BaseController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
    }

    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    protected function loadPageContent(string $slug): array
    {
        $pageTitle = '';
        $pageContent = '';
        try {
            $stmt = $this->db->prepare("SELECT title, content FROM pages WHERE slug = ? AND status = 'published' LIMIT 1");
            $stmt->execute([$slug]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row) {
                $pageTitle = $row['title'];
                $pageContent = $row['content'];
            }
        } catch (\Throwable $e) {
            error_log('HomePageController loadPageContent: ' . $e->getMessage());
        }
        return [$pageTitle, $pageContent];
    }

    // Core Pages
    public function home()
    {
        // Hero trust stats: live DB first; CMS override (site content section)
        // wins if explicitly configured. Never fabricate - if the DB is empty the
        // honest zero shows.
        $scStats = \App\Services\SiteContentService::getInstance()->getSection('settings');
        try {
            $db = $this->db;
            $plotCount = (int)($db->fetch("SELECT COUNT(*) AS c FROM plots WHERE status IN ('booked','sold','registered')")['c'] ?? 0);
            $colonyCount = (int)($db->fetch("SELECT COUNT(*) AS c FROM colonies WHERE is_active = 1")['c'] ?? 0);
            $buyerCount = (int)($db->fetch("SELECT COUNT(DISTINCT customer_id) AS c FROM plot_bookings")['c'] ?? 0);
            $yearsTrust = max(1, (int)date('Y') - 2019);
        } catch (\Throwable $e) {
            error_log('home hero stats: ' . $e->getMessage());
            $plotCount = $colonyCount = $buyerCount = 0;
            $yearsTrust = max(1, (int)date('Y') - 2019);
        }
        $hero_stats_view = [
            'plots_sold' => (int) preg_replace('/[^0-9]/', '', $scStats['stat_plots_booked_value'] ?? (string)$plotCount) ?: $plotCount,
            'happy_families' => (int) preg_replace('/[^0-9]/', '', $scStats['stat_families_sold_value'] ?? (string)$buyerCount) ?: $buyerCount,
            'colonies_delivered' => (int) preg_replace('/[^0-9]/', '', $scStats['stat_colonies_value'] ?? (string)$colonyCount) ?: $colonyCount,
            'years_trust' => (int) preg_replace('/[^0-9]/', '', $scStats['stat_years_sold_value'] ?? (string)$yearsTrust) ?: $yearsTrust,
        ];
        // No invented fallbacks: unset CMS overrides derive from the
        // live DB counts computed above (awards have no data source -> 0).
        $hero_stats = [
            'years_experience' => (int) preg_replace('/[^0-9]/', '', $scStats['stat_experience_value'] ?? (string)$yearsTrust) ?: $yearsTrust,
            'projects_completed' => (int) preg_replace('/[^0-9]/', '', $scStats['stat_projects_value'] ?? (string)$colonyCount) ?: $colonyCount,
            'happy_customers' => (int) preg_replace('/[^0-9]/', '', $scStats['stat_families_value'] ?? (string)$buyerCount) ?: $buyerCount,
            'awards_won' => (int) preg_replace('/[^0-9]/', '', $scStats['stat_properties_value'] ?? '0') ?: 0,
        ];

        // Get featured properties from database (hot-path cached, 15 min TTL)
        $featured_properties = [];
        $all_projects = [];
        try {
            $cachedHome = \App\Services\Cache\HotPathCacheService::getHomeFeaturedProperties(
                function () {
                    $stmt = $this->db->prepare("SELECT * FROM sites WHERE status IN ('active', 'completed') ORDER BY site_name LIMIT 6");
                    $stmt->execute();
                    return $stmt->fetchAll(\PDO::FETCH_OBJ);
                }
            );
            $all_projects = is_array($cachedHome) ? $cachedHome : [];

            // Resolve each site to its REAL colony before pricing. sites.id
            // and colonies.id are different ID spaces - the old code passed
            // the site id as colony_id and displayed another colony's rate
            // (Budh Bihar showed Lakeview's 2200, Raghunath showed 0).
            $coloniesBySlug = [];
            $coloniesByName = [];
            try {
                $tidHome = (int)$this->tenantId();
                $colonyRows = $this->db->fetchAll(
                    "SELECT id, name, slug, starting_price FROM colonies WHERE deleted_at IS NULL" . ($tidHome > 1 ? ' AND tenant_id = ?' : ''),
                    $tidHome > 1 ? [$tidHome] : []
                ) ?: [];
                foreach ($colonyRows as $c) {
                    $coloniesBySlug[strtolower((string)($c['slug'] ?? ''))] = $c;
                    $coloniesByName[strtolower(trim((string)($c['name'] ?? '')))] = $c;
                }
            } catch (\Throwable $e) {
                error_log('HomePageController colony map: ' . $e->getMessage());
            }

            // Map to featured format
            foreach ($all_projects as $project) {
                // Hot-path cache payloads may unserialize as arrays or objects
                // (and broken payloads as incomplete objects with no fields) —
                // normalize both shapes, and never let empty rows through.
                $row = is_object($project) ? (array)$project : (is_array($project) ? $project : []);
                $siteName = trim((string)($row['site_name'] ?? ''));
                if ($siteName === '') {
                    continue;
                }
                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $siteName));

                // Price from the matched colony (same source as /company/projects):
                // colony rate card first, then the colony's plots, never a
                // different colony's data and never a bare ₹0.
                $priceText = 'Price on Request';
                $colony = $coloniesBySlug[$slug] ?? $coloniesByName[strtolower($siteName)] ?? null;
                if ($colony) {
                    $startPrice = (float)($colony['starting_price'] ?? 0);
                    if ($startPrice <= 0) {
                        try {
                            $priceStmt = $this->db->prepare("SELECT MIN(price_per_sqft) AS min_price FROM plots WHERE colony_id = ? AND status != 'sold' AND price_per_sqft > 0");
                            $priceStmt->execute([(int)$colony['id']]);
                            $priceRow = $priceStmt->fetch(\PDO::FETCH_ASSOC);
                            $startPrice = (float)($priceRow['min_price'] ?? 0);
                        } catch (\Throwable $e) {
                            error_log('HomePageController price: ' . $e->getMessage());
                        }
                    }
                    if ($startPrice > 0) {
                        $priceText = 'Starting from ' . "\xE2\x82\xB9" . number_format($startPrice) . '/sqft';
                    }
                }

                $featured_properties[] = [
                    'id' => $row['id'] ?? null,
                    'title' => $siteName,
                    'location' => ($row['district'] ?? '') . ', ' . ($row['state'] ?? ''),
                    'city' => $row['district'] ?? '',
                    'price' => $priceText,
                    'slug' => $slug,
                    'type' => ucfirst((string)($row['site_type'] ?? 'Residential')),
                    'status' => (($row['status'] ?? '') === 'active') ? 'Available' : 'Completed',
                    'total_area' => $row['total_area'] ?? null,
                    'description' => $row['description'] ?? null
                ];
            }
        } catch (\Throwable $e) {
            error_log("Home projects error: " . $e->getMessage());
        }

        // Get latest blog posts for homepage
        $latest_blog_posts = [];
        try {
            $stmt = $this->db->prepare("SELECT id, title, slug, excerpt, featured_image, category, created_at FROM blog_posts WHERE status = 'published' ORDER BY created_at DESC LIMIT 3");
            $stmt->execute();
            $latest_blog_posts = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            foreach ($latest_blog_posts as &$post) {
                if (!empty($post['featured_image']) && strpos($post['featured_image'], 'http') !== 0) {
                    $post['featured_image'] = BASE_URL . '/' . ltrim($post['featured_image'], '/');
                }
            }
        } catch (\Throwable $e) {
            error_log("Home blog posts error: " . $e->getMessage());
        }

        // Get hero properties from cache (hot-path)
        $hero_properties = \App\Services\Cache\HotPathCacheService::getHomeHeroProperties(
            function () {
                $stmt = $this->db->prepare("SELECT p.id, p.title, p.price, p.city, p.location, p.type, p.area_sqft, p.bedrooms, p.featured, (SELECT image_path FROM property_images WHERE property_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image FROM properties p WHERE p.status = 'active' AND p.featured = 1 ORDER BY p.created_at DESC LIMIT 3");
                $stmt->execute();
                return $stmt->fetchAll(\PDO::FETCH_ASSOC);
            }
        );

        // Load all active colonies for Homepage Colony Development Showcase
        $showcase_colonies = [];
        try {
            $colStmt = $this->db->prepare("
                SELECT c.id, c.name, c.slug, c.description, c.image_path, c.status, d.name AS district_name,
                       COUNT(CASE WHEN p.status = 'available' AND p.is_active = 1 THEN 1 END) AS available_plots,
                       COUNT(p.id) AS total_plots
                FROM colonies c
                LEFT JOIN districts d ON c.district_id = d.id
                LEFT JOIN plots p ON p.colony_id = c.id
                WHERE c.is_active = 1
                GROUP BY c.id, c.name, c.slug, c.description, c.image_path, c.status, d.name
                ORDER BY available_plots DESC, c.id ASC
            ");
            $colStmt->execute();
            $showcase_colonies = $colStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('Home showcase colonies error: ' . $e->getMessage());
        }
        $this->render('pages/home', [
            'showcase_colonies' => $showcase_colonies,
            'page_title' => 'APS Dream Home - Find Your Dream Property',
            'page_description' => 'Discover premium residential and commercial properties across India. Verified listings, transparent pricing, and expert guidance.',
            'hero_stats' => $hero_stats,
            'hero_stats_view' => $hero_stats_view,
            'featured_properties' => $featured_properties,
            'latest_blog_posts' => $latest_blog_posts,
            'hero_properties' => $hero_properties,
        ]);
    }

    public function threeDTour()
    {
        $this->render('pages/3d-tour', [
            'page_title' => '3D Virtual Tour - APS Dream Home',
            'page_description' => 'Explore our properties with immersive 3D virtual tours.',
        ]);
    }

    public function about()
    {
        $siteContent = \App\Services\SiteContentService::getInstance()->getSection('about');
        $leaders = [
            [
                'name' => $siteContent['leader_1_name'] ?? 'Abhaay Singh',
                'role' => $siteContent['leader_1_role'] ?? 'Founder & Director',
                'bio' => $siteContent['leader_1_bio'] ?? 'Visionary leader with 20+ years in real estate development.',
                'photo' => $siteContent['leader_1_photo'] ?? 'leader-1.jpg',
                'linkedin' => $siteContent['leader_1_linkedin'] ?? '#',
                'twitter' => $siteContent['leader_1_twitter'] ?? '#',
            ],
            [
                'name' => $siteContent['leader_2_name'] ?? 'Praveen Prabhat',
                'role' => $siteContent['leader_2_role'] ?? 'Senior Property Advisor',
                'bio' => $siteContent['leader_2_bio'] ?? 'Government servant with passion for real estate advisory.',
                'photo' => $siteContent['leader_2_photo'] ?? 'leader-2.jpg',
                'linkedin' => $siteContent['leader_2_linkedin'] ?? '#',
                'twitter' => $siteContent['leader_2_twitter'] ?? '#',
            ],
            [
                'name' => $siteContent['leader_3_name'] ?? 'Vijay Verma',
                'role' => $siteContent['leader_3_role'] ?? 'Chief Technology Officer',
                'bio' => $siteContent['leader_3_bio'] ?? 'Tech leader driving digital transformation in real estate.',
                'photo' => $siteContent['leader_3_photo'] ?? 'leader-3.jpg',
                'linkedin' => $siteContent['leader_3_linkedin'] ?? '#',
                'twitter' => $siteContent['leader_3_twitter'] ?? '#',
            ],
            [
                'name' => $siteContent['leader_4_name'] ?? 'Shushant Srivastava',
                'role' => $siteContent['leader_4_role'] ?? 'Legal Head',
                'bio' => $siteContent['leader_4_bio'] ?? 'Legal expert ensuring compliance and transparency.',
                'photo' => $siteContent['leader_4_photo'] ?? 'leader-4.jpg',
                'linkedin' => $siteContent['leader_4_linkedin'] ?? '#',
                'twitter' => $siteContent['leader_4_twitter'] ?? '#',
            ],
            [
                'name' => $siteContent['leader_5_name'] ?? 'Anuj Srivastava',
                'role' => $siteContent['leader_5_role'] ?? 'Finance Head',
                'bio' => $siteContent['leader_5_bio'] ?? 'Financial strategist with expertise in real estate financing.',
                'photo' => $siteContent['leader_5_photo'] ?? 'leader-5.jpg',
                'linkedin' => $siteContent['leader_5_linkedin'] ?? '#',
                'twitter' => $siteContent['leader_5_twitter'] ?? '#',
            ],
            [
                'name' => $siteContent['leader_6_name'] ?? 'Pramod Sharma',
                'role' => $siteContent['leader_6_role'] ?? 'Marketing Head',
                'bio' => $siteContent['leader_6_bio'] ?? 'Marketing expert with focus on customer acquisition.',
                'photo' => $siteContent['leader_6_photo'] ?? 'leader-6.jpg',
                'linkedin' => $siteContent['leader_6_linkedin'] ?? '#',
                'twitter' => $siteContent['leader_6_twitter'] ?? '#',
            ],
        ];

        $this->render('pages/about', [
            'page_title' => 'About Us - APS Dream Home',
            'page_description' => 'Learn about APS Dream Home - your trusted real estate partner.',
            'leaders' => $leaders,
            'siteContent' => $siteContent,
        ]);
    }

    public function testimonials()
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM testimonials WHERE status = 'approved' ORDER BY created_at DESC LIMIT 10");
            $stmt->execute();
            $testimonials = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('Testimonials error: ' . $e->getMessage());
            $testimonials = [];
        }

        $this->render('pages/testimonials', [
            'page_title' => 'Customer Testimonials - APS Dream Home',
            'page_description' => 'Read what our customers say about us.',
            'testimonials' => $testimonials,
        ]);
    }

    public function team()
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM team_members WHERE status = 'active' ORDER BY sort_order ASC");
            $stmt->execute();
            $teamMembers = $stmt->fetchAll(\PDO::FETCH_OBJ) ?: [];
        } catch (\Throwable $e) {
            error_log('Team page error: ' . $e->getMessage());
            $teamMembers = [];
        }

        // Build category_groups from team members (category => [members])
        $category_groups = [];
        foreach ($teamMembers as $m) {
            $cat = $m->category ?? 'team';
            $category_groups[$cat][] = $m;
        }

        // Fetch team groups for the competition/battle groups section
        try {
            $stmt = $this->db->query("SELECT * FROM team_groups WHERE is_active = 1 ORDER BY score DESC");
            $teamGroups = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $teamGroups = [];
        }

        // Real public-facing stats (no fabricated fallbacks — experience is a
        // free-text varchar like '20+ years', so digit-strip and sum).
        $membersCount = count($teamMembers);
        $totalExp = 0;
        foreach ($teamMembers as $m) {
            $totalExp += (int) preg_replace('/\D/', '', (string)($m->experience ?? ''));
        }

        $this->render('pages/team', [
            'page_title' => 'Our Team - APS Dream Home',
            'page_description' => 'Meet the team behind APS Dream Home.',
            'team_members' => $teamMembers,
            'category_groups' => $category_groups,
            'team_groups' => $teamGroups,
            'members_count' => $membersCount,
            'total_exp' => $totalExp,
        ]);
    }

    public function gallery()
    {
        try {
            // Live gallery table (image_path/category/caption, status + sort_order) —
            // gallery_albums is an unmigrated 4-column stub with zero writers.
            $tid = \App\Core\Middleware\TenantContext::getId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tidParams = $tid > 1 ? [$tid] : [];
            $galleryImages = $this->db->fetchAll(
                "SELECT id, image_path, title, category, caption, description\n"
                 . "FROM gallery WHERE status = 'active'" . $tidSql . "\n"
                 . "ORDER BY sort_order ASC, id ASC",
                $tidParams
            ) ?: [];
            $galleryCategories = array_values(array_unique(array_filter(
                array_map('strval', array_column($galleryImages, 'category'))
            )));
        } catch (\Throwable $e) {
            error_log('Gallery error: ' . $e->getMessage());
            $galleryImages = [];
            $galleryCategories = [];
        }

        $this->render('pages/gallery', [
            'page_title' => 'Gallery - APS Dream Home',
            'page_description' => 'Explore our project gallery.',
            'galleryImages' => $galleryImages,
            'galleryCategories' => $galleryCategories,
        ]);
    }

    public function thankYou()
    {
        $this->render('pages/thank_you', [
            'page_title' => 'Thank You - APS Dream Home',
            'page_description' => 'Thank you for your submission.',
        ]);
    }

    public function comingSoon()
    {
        $this->render('pages/coming_soon', [
            'page_title' => 'Coming Soon - APS Dream Home',
            'page_description' => 'Exciting features coming soon!',
        ]);
    }

    /**
     * Public Vastu Shastra page - Vedic directional guidance for plot buyers.
     * Static, self-contained content (previously unrouted view file).
     */
    public function vastu()
    {
        $this->render('pages/vastu', [
            'page_title' => 'Vastu Shastra for Homes - APS Dream Home',
            'page_description' => 'Vastu guidance for plot selection and home direction.',
        ]);
    }

    /**
     * Public company projects portfolio - live `sites` table rows grouped by
     * state -> district. No invented projects: honestly empty state otherwise.
     */
    public function companyProjects()
    {
        try {
            $tid = \App\Core\Middleware\TenantContext::getId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tidParams = $tid > 1 ? [$tid] : [];
            $projects = $this->db->fetchAll(
                "SELECT * FROM sites WHERE status IN ('active','completed')" . $tidSql . " ORDER BY state, district",
                $tidParams
            ) ?: [];
            $data['projects'] = $projects;
        } catch (\Throwable $e) {
            error_log('Company projects error: ' . $e->getMessage());
            $data['projects'] = [];
        }
        $this->render('pages/company_projects', [
            'page_title' => 'Our Projects - APS Dream Home',
            'page_description' => 'Explore APS Dream Home townships across Uttar Pradesh.',
            'projects' => $data['projects'],
        ]);
    }

    public function sitemap()
    {
        $this->render('pages/sitemap', [
            'page_title' => 'Sitemap - APS Dream Home',
            'page_description' => 'Site map for APS Dream Home.',
        ]);
    }
}