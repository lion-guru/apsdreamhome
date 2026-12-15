<?php

namespace App\Services;

use App\Services\Lead\LeadService as UnifiedLeadService;

/**
 * LeadWorkflowService - Legacy wrapper for backward compatibility
 *
 * @deprecated Use App\Services\Lead\LeadService instead
 * Lead workflow automation merged into unified LeadService.
 */
class LeadWorkflowService extends UnifiedLeadService
{
    /**
     * @deprecated Use parent constructor instead
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Backward-compatible alias for the pre-merge API used by
     * Associate\CrmController (lead_created / status_changed / note_added).
     * The merged implementation is LeadService::handleWorkflow(); without
     * this alias every call threw "Call to undefined method ::handle()"
     * (caught+logged by callers, silently skipping workflow rules).
     */
    public function handle($trigger, $leadId, $userId, array $context = [])
    {
        return $this->handleWorkflow($trigger, $leadId, $userId, $context);
    }
}
