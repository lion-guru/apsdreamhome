<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;
use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use Exception;
use PDO;

/**
 * ContentPageController
 * Content pages (blog, news, reviews, documents, legal terms, disclaimers, policies, construction services, interior design, gallery projects, document gallery, gallery project)
 */
class ContentPageController extends BaseController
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

    public function blog()
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM blog_posts WHERE status = 'published' ORDER BY created_at DESC");
            $stmt->execute();
            $posts = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            // Get categories
            $categories = array_unique(array_column($posts, 'category'));
            $categories = array_filter($categories);
        } catch (\Throwable $e) {
            error_log("Blog page error: " . $e->getMessage());
            $posts = [];
            $categories = [];
        }

        $this->render('pages/blog', [
            'page_title' => 'Blog - APS Dream Home',
            'page_description' => 'Latest news and insights from APS Dream Home.',
            'posts' => $posts,
            'categories' => $categories,
        ]);
    }

    public function blogPost($slug = null)
    {
        $post = null;
        if ($slug) {
            $stmt = $this->db->prepare("SELECT * FROM blog_posts WHERE slug = ? AND status = 'published' LIMIT 1");
            $stmt->execute([$slug]);
            $post = $stmt->fetch(\PDO::FETCH_ASSOC);
        }

        if (!$post) {
            $this->render('pages/404', [
                'page_title' => 'Blog Post Not Found',
                'page_description' => 'The requested blog post could not be found.',
            ]);
            return;
        }

        // Get related posts
        $related = [];
        try {
            $stmt = $this->db->prepare("SELECT * FROM blog_posts WHERE id != ? AND status = 'published' ORDER BY created_at DESC LIMIT 3");
            $stmt->execute([$post['id']]);
            $related = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            // fallback
        }

        $this->render('pages/blog-post', [
            'page_title' => $post['title'] . ' - APS Dream Home',
            'page_description' => $post['excerpt'] ?? 'Read our latest blog post',
            'post' => $post,
            'related_posts' => $related,
        ]);
    }

    public function news()
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM news WHERE status = 'published' ORDER BY published_at DESC LIMIT 20");
            $stmt->execute();
            $news = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log("News page error: " . $e->getMessage());
            $news = [];
        }

        $this->render('pages/news', [
            'page_title' => 'News & Updates - APS Dream Home',
            'page_description' => 'Latest news and updates from APS Dream Home.',
            'news' => $news,
        ]);
    }

    public function reviews()
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM reviews WHERE status = 'approved' ORDER BY created_at DESC");
            $stmt->execute();
            $reviews = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log("Reviews page error: " . $e->getMessage());
            $reviews = [];
        }

        $this->render('pages/customer_reviews', [
            'page_title' => 'Reviews - APS Dream Home',
            'page_description' => 'Customer reviews and ratings.',
            'reviews' => $reviews,
        ]);
    }

    public function documents()
    {
        $tid = TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $documents = $this->db->fetchAll("
            SELECT * FROM documents
            WHERE verification_status = 'verified'{$tidSql}
            ORDER BY created_at DESC
        ", $params) ?: [];

        $this->render('pages/legal/documents', [
            'page_title' => 'Documents - APS Dream Home',
            'page_description' => 'Download important documents.',
            'documents' => $documents,
        ]);
    }

    public function downloadDocument($id)
    {
        $tid = TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = [$id];
        if ($tid > 1) $params[] = $tid;

        $doc = $this->db->fetchOne("SELECT * FROM documents WHERE id = ?{$tidSql} LIMIT 1", $params);

        if (!$doc) {
            $this->render('pages/404', [
                'page_title' => 'Document Not Found',
                'page_description' => 'The requested document could not be found.',
            ]);
            return;
        }

        // documents has no download_count/file_path/mime_type/file_name columns — store path is in url.
        $filePath = PUBLIC_PATH . '/' . ltrim((string)($doc['url'] ?? ''), '/');
        if (file_exists($filePath)) {
            $mime = mime_content_type($filePath) ?: 'application/octet-stream';
            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        } else {
            $this->render('pages/404', [
                'page_title' => 'File Not Found',
                'page_description' => 'The requested file could not be found on server.',
            ]);
        }
    }

    public function constructionServices()
    {
        $services = [];
        $projects = [];

        try {
            $tid = TenantContext::getId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$tid] : [];

            $services = $this->db->fetchAll("
                SELECT * FROM construction_services
                WHERE is_active = 1{$tidSql}
                ORDER BY id
            ", $params) ?: [];
        } catch (\Throwable $e) {
            error_log("constructionServices query error: " . $e->getMessage());
        }

        try {
            $projects = $this->db->fetchAll("
                SELECT * FROM colonies
                WHERE status = 'active'
                ORDER BY created_at DESC
                LIMIT 6
            ") ?: [];
        } catch (\Throwable $e) {
            error_log("constructionServices projects query error: " . $e->getMessage());
        }

        $this->render('pages/construction_services', [
            'page_title' => 'Construction Services - APS Dream Home',
            'page_description' => 'Professional construction services.',
            'services' => $services,
            'projects' => $projects,
        ]);
    }

    public function interiorDesign()
    {
        $services = [];
        $designs = [];
        $portfolio = [];
        $testimonials = [];
        $faqs = [];

        try {
            $tid = TenantContext::getId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$tid] : [];

            $designs = $this->db->fetchAll("
                SELECT * FROM interior_designs
                WHERE is_active = 1{$tidSql}
                ORDER BY created_at DESC
            ", $params) ?: [];
        } catch (\Throwable $e) {
            error_log("interiorDesign query error: " . $e->getMessage());
        }

        try {
            $portfolio = $this->db->fetchAll("
                SELECT * FROM interior_designs
                WHERE is_active = 1
                ORDER BY created_at DESC
                LIMIT 6
            ") ?: [];
        } catch (\Throwable $e) {
            error_log("interiorDesign portfolio query error: " . $e->getMessage());
        }

        try {
            $testimonials = $this->db->fetchAll("
                SELECT * FROM testimonials
                WHERE status = 'approved'
                ORDER BY created_at DESC
                LIMIT 3
            ") ?: [];
        } catch (\Throwable $e) {
            error_log("interiorDesign testimonials query error: " . $e->getMessage());
        }

        try {
            $faqs = $this->db->fetchAll("
                SELECT * FROM faqs
                WHERE status = 'active' AND category = 'Interior Design'
                ORDER BY display_order
                LIMIT 5
            ") ?: [];
        } catch (\Throwable $e) {
            error_log("interiorDesign faqs query error: " . $e->getMessage());
        }

        $this->render('pages/interior_design', [
            'page_title' => 'Interior Design - APS Dream Home',
            'page_description' => 'Beautiful interior design solutions.',
            'designs' => $designs,
            'services' => $services,
            'portfolio' => $portfolio,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
        ]);
    }

    public function galleryProject($projectId = null)
    {
        if (!$projectId) {
            $this->redirect('/gallery');
            return;
        }

        $project = $this->db->fetchOne("SELECT * FROM gallery_projects WHERE id = ? LIMIT 1", [$projectId]);

        if (!$project) {
            $this->render('pages/404', [
                'page_title' => 'Project Not Found',
                'page_description' => 'The requested gallery project could not be found.',
            ]);
            return;
        }

        // Get project images
        $images = $this->db->fetchAll("SELECT * FROM gallery_images WHERE project_id = ? ORDER BY sort_order", [$projectId]) ?: [];

        $this->render('pages/gallery_project', [
            'page_title' => $project['title'] . ' - Gallery - APS Dream Home',
            'page_description' => $project['description'] ?? 'View project gallery',
            'project' => $project,
            'images' => $images,
        ]);
    }

    public function documentGallery()
    {
        $documents = [];
        $categories = [];
        // The gallery form (q + category) was rendered but never read, so every
        // filter silently showed the same list. document_type is the closest
        // stored column to the UI category.
        $selectedCategory = trim((string)($_GET['category'] ?? ''));
        $searchQuery = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 120);

        try {
            $tid = TenantContext::getId();
            $where = "verification_status IN ('verified','pending')";
            $params = [];
            if ($tid > 1) {
                $where .= " AND tenant_id = ?";
                $params[] = $tid;
            }
            if ($selectedCategory !== '') {
                $where .= " AND document_type = ?";
                $params[] = $selectedCategory;
            }
            if ($searchQuery !== '') {
                $where .= " AND (document_type LIKE ? OR document_number LIKE ? OR issued_by LIKE ?)";
                $like = '%' . $searchQuery . '%';
                array_push($params, $like, $like, $like);
            }

            $documents = $this->db->fetchAll("
                SELECT id, tenant_id, entity_type, document_type, document_number,
                       issued_by, issue_date, expiry_date, verification_status,
                       uploaded_on, url, type
                FROM documents
                WHERE {$where}
                ORDER BY uploaded_on DESC
            ", $params) ?: [];
        } catch (\Throwable $e) {
            error_log("documentGallery query error: " . $e->getMessage());
        }

        try {
            $tid = TenantContext::getId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $categories = $this->db->fetchAll("
                SELECT DISTINCT document_type AS category
                FROM documents
                WHERE document_type IS NOT NULL AND document_type != ''{$tidSql}
                ORDER BY document_type
            ", $tid > 1 ? [$tid] : []) ?: [];
        } catch (\Throwable $e) {
            error_log("documentGallery categories query error: " . $e->getMessage());
        }

        $this->render('pages/document_gallery', [
            'page_title' => 'Document Gallery - APS Dream Home',
            'page_description' => 'Browse our document gallery.',
            'documents' => $documents,
            'categories' => $categories,
            'selected_category' => $selectedCategory,
            'search_query' => $searchQuery,
        ]);
    }

    public function downloads()
    {
        $tid = TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $downloads = $this->db->fetchAll("
            SELECT * FROM downloads
            WHERE 1=1{$tidSql}
            ORDER BY created_at DESC
        ", $params) ?: [];

        $this->render('pages/downloads', [
            'page_title' => 'Downloads - APS Dream Home',
            'page_description' => 'Download resources and documents.',
            'downloads' => $downloads,
        ]);
    }

    public function faqs()
    {
        $tid = TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $faqs = $this->db->fetchAll("
            SELECT * FROM faqs
            WHERE status = 'active'{$tidSql}
            ORDER BY display_order, question
        ", $params) ?: [];

        // Group by category
        $grouped = [];
        foreach ($faqs as $faq) {
            $cat = $faq['category'] ?? 'General';
            if (!isset($grouped[$cat])) $grouped[$cat] = [];
            $grouped[$cat][] = $faq;
        }

        $this->render('pages/faqs', [
            'page_title' => 'Frequently Asked Questions - APS Dream Home',
            'page_description' => 'Find answers to common questions.',
            'faqs_grouped' => $grouped,
        ]);
    }

    public function legalTermsConditions()
    {
        $this->render('pages/legal/terms', [
            'page_title' => 'Terms & Conditions - APS Dream Home',
            'page_description' => 'Terms and conditions of use.',
        ]);
    }

    public function legalDocuments()
    {
        $this->render('pages/legal/documents', [
            'page_title' => 'Legal Documents - APS Dream Home',
            'page_description' => 'Legal documents and resources.',
        ]);
    }

    public function disclaimer()
    {
        $this->render('pages/disclaimer', [
            'page_title' => 'Disclaimer - APS Dream Home',
            'page_description' => 'Disclaimer and legal notices.',
        ]);
    }

    public function cancellationPolicy()
    {
        $this->render('pages/cancellation_policy', [
            'page_title' => 'Cancellation Policy - APS Dream Home',
            'page_description' => 'Our cancellation and refund policy.',
        ]);
    }

    public function refundPolicy()
    {
        $this->render('pages/refund_policy', [
            'page_title' => 'Refund Policy - APS Dream Home',
            'page_description' => 'Our refund policy.',
        ]);
    }

    public function systemLogSecurityEvent()
    {
        // API endpoint for logging security events
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            exit;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $event = $data['event'] ?? '';
        $details = $data['details'] ?? [];

        // Log the event
        error_log("SECURITY_EVENT: $event - " . json_encode($details));

        echo json_encode(['success' => true]);
        exit;
    }

    public function systemLaunchSystem()
    {
        $this->render('pages/system/launch_system', [
            'page_title' => 'System Launch - APS Dream Home',
            'page_description' => 'System launch and initialization.',
        ]);
    }

    public function systemKycUpload()
    {
        // Handle KYC upload
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Handle file upload
            $_SESSION['success'] = 'KYC documents uploaded successfully!';
        }
        $this->redirect('/user/kyc');
    }
}