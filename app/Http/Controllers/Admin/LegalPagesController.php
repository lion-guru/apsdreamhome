<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Core\Database\Database;
use Exception;

/**
 * LegalPagesController - Admin controller for managing legal pages
 * 
 * This controller handles CRUD operations for Terms and Conditions
 * and Privacy Policy pages, allowing admin users to update content.
 */
class LegalPagesController extends AdminController
{
    /** @var \App\Core\Database\Database|null */
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::getInstance();
    }

    /**
     * Display legal pages management dashboard
     */
    public function index()
    {
        if (!isset($_SESSION['admin_id'])) {
            $this->redirect('/admin/login');
            return;
        }

        // Get current legal page content from database or files
        $terms_content = $this->getTermsContent();
        $privacy_content = $this->getPrivacyContent();

        // Get structural pages from pages table (ids 7, 8, 9)
        $pages = [];
        $stmt = $this->db->prepare("SELECT id, slug, title, content, updated_at FROM pages WHERE id IN (7, 8, 9) ORDER BY id");
        $stmt->execute();
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $pages[$row['id']] = $row;
            $pages[$row['slug']] = $row;
        }

        $data = [
            'page_title' => 'Legal Pages Management - Admin',
            'terms_content' => $terms_content,
            'privacy_content' => $privacy_content,
            'pages' => $pages,
            'last_updated' => date('Y-m-d H:i:s')
        ];

        $this->render('admin/legal_pages/index', $data);
    }

    /**
     * Update Terms and Conditions
     */
    public function updateTerms()
    {
        if (!isset($_SESSION['admin_id'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized access']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid request method']);
            return;
        }

        try {
            $content = $_POST['content'] ?? '';
            $title = $_POST['title'] ?? 'Terms and Conditions';

            // Validate content
            if (empty($content)) {
                $this->jsonResponse(['success' => false, 'message' => 'Content cannot be empty']);
                return;
            }

            // Update content in database or file
            $success = $this->saveTermsContent($content, $title);

            if ($success) {
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Terms and Conditions updated successfully',
                    'last_updated' => date('Y-m-d H:i:s')
                ]);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Failed to update content']);
            }
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Update Privacy Policy
     */
    public function updatePrivacy()
    {
        if (!isset($_SESSION['admin_id'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized access']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid request method']);
            return;
        }

        try {
            $content = $_POST['content'] ?? '';
            $title = $_POST['title'] ?? 'Privacy Policy';

            // Validate content
            if (empty($content)) {
                $this->jsonResponse(['success' => false, 'message' => 'Content cannot be empty']);
                return;
            }

            // Update content in database or file
            $success = $this->savePrivacyContent($content, $title);

            if ($success) {
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Privacy Policy updated successfully',
                    'last_updated' => date('Y-m-d H:i:s')
                ]);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Failed to update content']);
            }
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Get Terms and Conditions content
     */
    private function getTermsContent()
    {
        try {
            // Try to get from database first
            $query = "SELECT content, title, updated_at FROM legal_pages WHERE page_type = 'terms' LIMIT 1";
            $result = $this->db->fetch($query);

            if ($result) {
                return [
                    'content' => $result['content'],
                    'title' => $result['title'],
                    'updated_at' => $result['updated_at']
                ];
            }

            // Fallback to default content
            return [
                'content' => $this->getDefaultTermsContent(),
                'title' => 'Terms and Conditions',
                'updated_at' => date('Y-m-d H:i:s')
            ];
        } catch (\Throwable $e) {
            return [
                'content' => $this->getDefaultTermsContent(),
                'title' => 'Terms and Conditions',
                'updated_at' => date('Y-m-d H:i:s')
            ];
        }
    }

    /**
     * Get Privacy Policy content
     */
    private function getPrivacyContent()
    {
        try {
            // Try to get from database first
            $query = "SELECT content, title, updated_at FROM legal_pages WHERE page_type = 'privacy' LIMIT 1";
            $result = $this->db->fetch($query);

            if ($result) {
                return [
                    'content' => $result['content'],
                    'title' => $result['title'],
                    'updated_at' => $result['updated_at']
                ];
            }

            // Fallback to default content
            return [
                'content' => $this->getDefaultPrivacyContent(),
                'title' => 'Privacy Policy',
                'updated_at' => date('Y-m-d H:i:s')
            ];
        } catch (\Throwable $e) {
            return [
                'content' => $this->getDefaultPrivacyContent(),
                'title' => 'Privacy Policy',
                'updated_at' => date('Y-m-d H:i:s')
            ];
        }
    }

    /**
     * Save Terms and Conditions content
     */
    private function saveTermsContent($content, $title)
    {
        try {
            // Check if record exists
            $query = "SELECT id FROM legal_pages WHERE page_type = 'terms' LIMIT 1";
            $result = $this->db->fetch($query);

            if ($result) {
                // Update existing record
                $query = "UPDATE legal_pages SET content = ?, title = ?, updated_at = ? WHERE page_type = 'terms'";
                $this->db->execute($query, [$content, $title, date('Y-m-d H:i:s')]);
            } else {
                // Insert new record
                $query = "INSERT INTO legal_pages (page_type, content, title, updated_at) VALUES (?, ?, ?, ?)";
                $this->db->execute($query, ['terms', $content, $title, date('Y-m-d H:i:s')]);
            }

            return true;
        } catch (\Throwable $e) {
            error_log("Error saving terms content: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Save Privacy Policy content
     */
    private function savePrivacyContent($content, $title)
    {
        try {
            // Check if record exists
            $query = "SELECT id FROM legal_pages WHERE page_type = 'privacy' LIMIT 1";
            $result = $this->db->fetch($query);

            if ($result) {
                // Update existing record
                $query = "UPDATE legal_pages SET content = ?, title = ?, updated_at = ? WHERE page_type = 'privacy'";
                $this->db->execute($query, [$content, $title, date('Y-m-d H:i:s')]);
            } else {
                // Insert new record
                $query = "INSERT INTO legal_pages (page_type, content, title, updated_at) VALUES (?, ?, ?, ?)";
                $this->db->execute($query, ['privacy', $content, $title, date('Y-m-d H:i:s')]);
            }

            return true;
        } catch (\Throwable $e) {
            error_log("Error saving privacy content: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get default Terms and Conditions content
     */
    private function getDefaultTermsContent()
    {
        return "<h1>Terms and Conditions</h1>
<p>Welcome to APS Dream Home. These terms and conditions outline the rules and regulations for the use of our website and services.</p>
<p>By accessing this website we assume you accept these terms and conditions. Do not continue to use APS Dream Home if you do not agree to take all of the terms and conditions stated on this page.</p>";
    }

    /**
     * Get default Privacy Policy content
     */
    private function getDefaultPrivacyContent()
    {
        return "<h1>Privacy Policy</h1>
<p>At APS Dream Home, accessible from apsdreamhome.com, one of our main priorities is the privacy of our visitors. This Privacy Policy document contains types of information that is collected and recorded by APS Dream Home and how we use it.</p>
<p>If you have additional questions or require more information about our Privacy Policy, do not hesitate to contact us.</p>";
    }

    /**
     * Update structural page content (disclaimer, cancellation-policy, associate-rules)
     */
    public function updatePage($id)
    {
        if (!isset($_SESSION['admin_id'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized access']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid request method']);
            return;
        }

        try {
            $content = $_POST['content'] ?? '';
            $title = $_POST['title'] ?? '';

            // Validate content
            if (empty($content)) {
                $this->jsonResponse(['success' => false, 'message' => 'Content cannot be empty']);
                return;
            }

            // Validate page id is one of the structural pages
            $allowedIds = [7, 8, 9];
            if (!in_array($id, $allowedIds)) {
                $this->jsonResponse(['success' => false, 'message' => 'Invalid page ID']);
                return;
            }

            // Update content in pages table
            $stmt = $this->db->prepare("SELECT id FROM pages WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                $this->jsonResponse(['success' => false, 'message' => 'Page not found']);
                return;
            }

            $stmt = $this->db->prepare("UPDATE pages SET content = ?, title = ?, updated_at = ? WHERE id = ?");
            $success = $stmt->execute([$content, $title, date('Y-m-d H:i:s'), $id]);

            if ($success) {
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Page updated successfully',
                    'last_updated' => date('Y-m-d H:i:s')
                ]);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Failed to update content']);
            }
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
}
