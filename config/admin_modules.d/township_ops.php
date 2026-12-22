<?php
/**
 * Township Ops modules.
 *
 * Tenant rollout: township_* log tables had no tenant_id. The pilot
 * (2026-12-22) added it to township_water_logs (migration
 * add_tenant_id_township_water_logs) together with read/write scoping in
 * TownshipWaterService. Other township log tables stay unexposed until they
 * get the same migration + insert-path audit.
 */
return [
    'township-water-logs' => [
        'label' => 'Water Supply Logs',
        'section' => 'township_ops',
        'web_url' => '/admin/township-water-supply',
        'source' => ['table' => 'township_water_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'log_date', 'shift', 'pump_number', 'run_hours', 'water_pumped_kl', 'pump_health', 'operator_name', 'created_at'],
            'search' => ['operator_name', 'pump_number', 'remarks'],
            'filters' => [
                'shift' => [
                    'morning' => 'Morning', 'afternoon' => 'Afternoon',
                    'evening' => 'Evening', 'night' => 'Night',
                ],
                'pump_health' => [
                    'optimal' => 'Optimal', 'minor_vibration' => 'Minor vibration',
                    'low_yield' => 'Low yield', 'needs_servicing' => 'Needs servicing',
                    'breakdown' => 'Breakdown',
                ],
            ],
            'order' => ['log_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'colony_id', 'log_date', 'shift', 'pump_number',
                'pump_start_time', 'pump_stop_time', 'run_hours', 'power_units_kwh',
                'water_pumped_kl', 'oht_level_pct', 'tds_ppm', 'ph_level',
                'chlorine_dose_gm', 'line_pressure_bar', 'operator_name',
                'pump_health', 'remarks', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Logging a pumping run goes through the water service desk (it evaluates potable quality).',
    ],
];
