<?php
namespace App\Http\Controllers\Agent;

use App\Http\Controllers\BaseController;
use App\Traits\DataScopeTrait;

class AgentBookingsController extends BaseController
{
    use DataScopeTrait;

    protected $db;
    protected $userId;
    protected $associateId;

    public function __construct()
    {
        parent::__construct();
        $this->db = \App\Core\Database\Database::getInstance();
        $this->layout = 'layouts/agent';
        $this->userId = (int)($_SESSION['user_id'] ?? 0);
        $this->associateId = (int)($_SESSION['associate_id'] ?? 0);
    }

    public function index()
    {
        if ($this->userId <= 0) {
            $this->redirect('/agent/login');
            return;
        }
        // Phase 3 Unit 1 dual-ID pilot (#12): redundant-safe layer matching the
        // manual (created_by = users.id OR associate_id = associates.id) scope.
        $itemsQuery = "SELECT pb.*, p.plot_number, c.name AS colony_name FROM plot_bookings pb LEFT JOIN plots p ON p.id = pb.plot_id LEFT JOIN colonies c ON c.id = pb.colony_id WHERE (pb.created_by = ? OR pb.associate_id = ?) AND pb.deleted_at IS NULL ORDER BY pb.created_at DESC";
        $itemsParams = [$this->userId, $this->associateId];
        $this->applyDataScope($itemsQuery, $itemsParams, 'plot_bookings', 'pb.created_by', '', '', 'pb.associate_id', $this->associateId);
        $items = $this->db->fetchAll($itemsQuery, $itemsParams);
        return $this->render('agent/bookings', [
            'page_title' => 'My Bookings',
            'items' => $items ?: [],
        ]);
    }

    public function show($id)
    {
        if ($this->userId <= 0) {
            $this->redirect('/agent/login');
            return;
        }
        $itemQuery = "SELECT pb.*, p.plot_number, c.name AS colony_name FROM plot_bookings pb LEFT JOIN plots p ON p.id = pb.plot_id LEFT JOIN colonies c ON c.id = pb.colony_id WHERE pb.id = ? AND (pb.created_by = ? OR pb.associate_id = ?) AND pb.deleted_at IS NULL";
        $itemParams = [(int)$id, $this->userId, $this->associateId];
        $this->applyDataScope($itemQuery, $itemParams, 'plot_bookings', 'pb.created_by', '', '', 'pb.associate_id', $this->associateId);
        $item = $this->db->fetchOne($itemQuery, $itemParams);
        if (!$item) {
            $this->redirect('/agent/bookings');
            return;
        }
        return $this->render('agent/booking_detail', [
            'page_title' => 'Booking Detail',
            'item' => $item,
        ]);
    }
}
