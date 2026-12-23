<?php

/**
 * Agentic AI roster — the single source of truth for the 8 autonomous agents.
 *
 * Consumed by:
 *   - App\Http\Controllers\Admin\AgenticAIController (dashboard cards, detail pages)
 *   - App\Services\AgenticAI\AgentOrchestrator (run loop)
 *
 * Key is the agent_type stored in agent_task_logs / agent_insights.
 * `enabled` is orchestration intent; the dashboard only renders name/icon/color/description.
 */

return [
    'lead_gen'   => [
        'name'        => 'Lead Generation Agent',
        'icon'        => 'fa-magnet',
        'color'       => '#3b82f6',
        'description' => 'Auto-qualifies, scores, and nurtures leads 24/7',
        'enabled'     => true,
    ],
    'sales'      => [
        'name'        => 'Sales Agent',
        'icon'        => 'fa-handshake',
        'color'       => '#10b981',
        'description' => 'Booking follow-ups, payment reminders, closing deals',
        'enabled'     => true,
    ],
    'marketing'  => [
        'name'        => 'Marketing Agent',
        'icon'        => 'fa-bullhorn',
        'color'       => '#f59e0b',
        'description' => 'Campaigns, social media, content, SEO',
        'enabled'     => true,
    ],
    'ceo'        => [
        'name'        => 'CEO Dashboard Agent',
        'icon'        => 'fa-crown',
        'color'       => '#8b5cf6',
        'description' => 'Executive insights, P&L alerts, strategic decisions',
        'enabled'     => true,
    ],
    'hr'         => [
        'name'        => 'HR Agent',
        'icon'        => 'fa-users',
        'color'       => '#ec4899',
        'description' => 'Attendance, leaves, payroll, hiring pipeline',
        'enabled'     => true,
    ],
    'finance'    => [
        'name'        => 'Finance Agent',
        'icon'        => 'fa-calculator',
        'color'       => '#06b6d4',
        'description' => 'TDS, GST, reconciliation, cash flow, budgets',
        'enabled'     => true,
    ],
    'operations' => [
        'name'        => 'Operations Agent',
        'icon'        => 'fa-cogs',
        'color'       => '#f97316',
        'description' => 'Site visits, maintenance, inventory, scheduling',
        'enabled'     => true,
    ],
    'customer'   => [
        'name'        => 'Customer Success Agent',
        'icon'        => 'fa-heart',
        'color'       => '#ef4444',
        'description' => 'Complaints, NPS surveys, retention, feedback',
        'enabled'     => true,
    ],
];
