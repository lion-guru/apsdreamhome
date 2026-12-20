<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use App\Services\LeadService;
use App\Services\TaskService;

class CRMServiceTest extends TestCase
{
    private LeadService $leadService;
    private TaskService $taskService;

    protected function setUp(): void
    {
        $this->leadService = new LeadService();
        $this->taskService = new TaskService();
    }

    public function testLeadServiceInstantiation(): void
    {
        $this->assertInstanceOf(LeadService::class, $this->leadService);
    }

    public function testTaskServiceInstantiation(): void
    {
        $this->assertInstanceOf(TaskService::class, $this->taskService);
    }

    public function testLeadServiceHasKeyMethods(): void
    {
        $methods = [
            'getLeads',
            'getLeadById',
            'createLead',
            'updateLead',
            'getLeadActivities',
            'addActivity',
            'getLeadNotes',
            'getLeadStats',
            'getSources',
            'getStatuses',
            'getAssignableUsers',
        ];

        foreach ($methods as $method) {
            $this->assertTrue(
                method_exists($this->leadService, $method),
                "LeadService should have method $method"
            );
        }
    }

    public function testTaskServiceHasKeyMethods(): void
    {
        $methods = [
            'getTasks',
            'getTaskById',
            'createTask',
            'updateTask',
            'deleteTask',
            'getTaskStats',
        ];

        foreach ($methods as $method) {
            $this->assertTrue(
                method_exists($this->taskService, $method),
                "TaskService should have method $method"
            );
        }
    }

    // InteractionService and DealService tests removed 2026-12-07: both
    // classes were archived as unused duplicates (see
    // _archive/dead_services/InteractionService_root.php and
    // DealService_root.php). Live replacements are the unified
    // Lead\LeadService above (incl. calculateScore/getDealProbability)
    // and TaskService.
}
