<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\Analytics\BusinessScorecardService;

/**
 * Business scorecard - deterministic cross-department KPIs.
 */
class ScorecardController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();

        $data = (new BusinessScorecardService())->scores();

        return $this->render('admin/scorecard/index', [
            'page_title' => 'Business Scorecard - APS Dream Home',
            'active_page' => 'scorecard',
            'card' => $data,
        ]);
    }
}
