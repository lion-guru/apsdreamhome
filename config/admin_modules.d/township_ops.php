<?php
/**
 * Township Ops modules.
 *
 * Tenant rollout: the township_* log tables had no tenant_id. Started with
 * the township_water_logs pilot (2026-12-22) and rolled out to every other
 * township log table the same day (migrations add_tenant_id_township_*):
 * each owning service now writes tenant_id and scopes its reads for
 * tenant > 1. The two security tables got the same treatment but stay
 * unexposed here - /admin/township-security is one combined desk listing
 * guards and incidents together, not a per-table list the module engine
 * can mirror.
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
    'township-cctv-logs' => [
        'label' => 'CCTV Surveillance Logs',
        'section' => 'township_ops',
        'web_url' => '/admin/township-cctv',
        'source' => ['table' => 'township_cctv_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'audit_date', 'nvr_identifier', 'total_cameras_installed', 'cameras_online_count', 'cameras_offline_count', 'uptime_percentage', 'hdd_storage_status', 'night_vision_ir_status', 'cctv_technician_name', 'created_at'],
            'search' => ['nvr_identifier', 'cctv_technician_name', 'remarks'],
            'filters' => [
                'hdd_storage_status' => [
                    'healthy' => 'Healthy', 'warning_space_low' => 'Space low',
                    'hdd_fault' => 'HDD fault', 'overwriting_normal' => 'Overwriting normal',
                ],
                'night_vision_ir_status' => [
                    'all_functional' => 'All functional', 'minor_led_failure' => 'Minor LED failure',
                    'maintenance_needed' => 'Maintenance needed',
                ],
            ],
            'order' => ['audit_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'colony_id', 'audit_date', 'nvr_identifier',
                'total_cameras_installed', 'cameras_online_count', 'cameras_offline_count',
                'uptime_percentage', 'recording_retention_days', 'hdd_storage_status',
                'night_vision_ir_status', 'footage_exported_count', 'cctv_technician_name',
                'offline_camera_locations', 'remarks', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'CCTV uptime audits are recorded from the CCTV surveillance desk.',
    ],
    'township-fire-safety-logs' => [
        'label' => 'Fire Safety & NOC Logs',
        'section' => 'township_ops',
        'web_url' => '/admin/township-fire-safety',
        'source' => ['table' => 'township_fire_safety_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'inspection_date', 'fire_zone_identifier', 'static_line_pressure_bar', 'jockey_pump_status', 'main_electric_pump_status', 'diesel_engine_backup_status', 'hydrant_valves_tested', 'hydrant_valves_healthy', 'up_fire_noc_status', 'created_at'],
            'search' => ['fire_zone_identifier', 'noc_certificate_number', 'defects_observed'],
            'filters' => [
                'up_fire_noc_status' => [
                    'valid_compliant' => 'Valid compliant', 'renewal_due_30d' => 'Renewal due 30d',
                    'renewal_applied' => 'Renewal applied', 'provisional_noc' => 'Provisional NOC',
                    'expired' => 'Expired',
                ],
                'jockey_pump_status' => [
                    'auto_standby' => 'Auto standby', 'running_pressurizing' => 'Running pressurizing',
                    'manual_mode' => 'Manual mode', 'fault_tripped' => 'Fault tripped',
                ],
                'main_electric_pump_status' => [
                    'operational_ready' => 'Operational ready', 'service_due' => 'Service due',
                    'phase_trip' => 'Phase trip', 'breakdown' => 'Breakdown',
                ],
                'diesel_engine_backup_status' => [
                    'operational_ready' => 'Operational ready', 'battery_weak' => 'Battery weak',
                    'fuel_low' => 'Fuel low', 'cranking_failure' => 'Cranking failure',
                ],
            ],
            'order' => ['inspection_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'colony_id', 'inspection_date', 'fire_zone_identifier',
                'static_line_pressure_bar', 'jockey_pump_status', 'main_electric_pump_status',
                'diesel_engine_backup_status', 'fire_water_storage_kl', 'hydrant_valves_tested',
                'hydrant_valves_healthy', 'hose_boxes_equipped', 'extinguishers_checked',
                'fire_drill_conducted', 'up_fire_noc_status', 'noc_certificate_number',
                'noc_expiry_date', 'fire_officer_name', 'defects_observed', 'remarks',
                'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Fire NOC inspections are recorded from the fire safety desk.',
    ],
    'township-genset-logs' => [
        'label' => 'DG Genset Logs',
        'section' => 'township_ops',
        'web_url' => '/admin/township-genset',
        'source' => ['table' => 'township_genset_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'log_date', 'genset_number', 'run_hours', 'diesel_consumed_litres', 'power_generated_kwh', 'fuel_efficiency_kwh_per_litre', 'diesel_expense_inr', 'outage_reason', 'mechanical_status', 'operator_name', 'created_at'],
            'search' => ['genset_number', 'operator_name', 'remarks'],
            'filters' => [
                'outage_reason' => [
                    'discom_grid_failure' => 'Discom grid failure', 'transformer_overload' => 'Transformer overload',
                    'storm_feeder_breakdown' => 'Storm feeder breakdown',
                    'scheduled_load_shedding' => 'Scheduled load shedding',
                    'preventive_routine_trial' => 'Preventive routine trial',
                ],
                'mechanical_status' => [
                    'optimal' => 'Optimal', 'lube_oil_service_due' => 'Lube oil service due',
                    'low_coolant' => 'Low coolant', 'battery_charger_fault' => 'Battery charger fault',
                    'breakdown' => 'Breakdown',
                ],
            ],
            'order' => ['log_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'colony_id', 'log_date', 'genset_number', 'start_time',
                'stop_time', 'run_hours', 'diesel_consumed_litres', 'diesel_added_litres',
                'diesel_closing_stock_litres', 'power_generated_kwh', 'fuel_efficiency_kwh_per_litre',
                'diesel_rate_per_litre', 'diesel_expense_inr', 'outage_reason', 'operator_name',
                'mechanical_status', 'remarks', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'DG runs are recorded from the genset desk (fuel and expense are computed there).',
    ],
    'township-horticulture-logs' => [
        'label' => 'Park Horticulture Logs',
        'section' => 'township_ops',
        'web_url' => '/admin/township-horticulture',
        'source' => ['table' => 'township_horticulture_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'census_date', 'park_name', 'green_area_sqft', 'trees_planted_count', 'survival_rate_pct', 'watering_method', 'gardener_headcount', 'maintenance_tasks', 'horticulture_supervisor', 'created_at'],
            'search' => ['park_name', 'tree_species_summary', 'horticulture_supervisor'],
            'filters' => [
                'watering_method' => [
                    'automated_sprinkler' => 'Automated sprinkler', 'tractor_tanker' => 'Tractor tanker',
                    'manual_hose' => 'Manual hose', 'drip_irrigation' => 'Drip irrigation',
                ],
                'maintenance_tasks' => [
                    'routine_watering' => 'Routine watering', 'grass_cutting_mowing' => 'Grass cutting / mowing',
                    'pest_control_spray' => 'Pest control spray', 'sapling_plantation' => 'Sapling plantation',
                    'hedges_pruning' => 'Hedges pruning',
                ],
            ],
            'order' => ['census_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'colony_id', 'census_date', 'park_name', 'green_area_sqft',
                'trees_planted_count', 'tree_species_summary', 'survival_rate_pct',
                'watering_method', 'fertilizer_used_kg', 'gardener_headcount',
                'maintenance_tasks', 'horticulture_supervisor', 'remarks', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Tree census and park maintenance are recorded from the horticulture desk.',
    ],
    'township-lighting-logs' => [
        'label' => 'Street Lighting Logs',
        'section' => 'township_ops',
        'web_url' => '/admin/township-lighting',
        'source' => ['table' => 'township_lighting_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'audit_date', 'feeder_pillar_code', 'total_poles_connected', 'poles_functional', 'poles_faulty', 'uptime_percent', 'timer_mode', 'phase_balance_status', 'cable_health', 'electrician_name', 'created_at'],
            'search' => ['feeder_pillar_code', 'electrician_name', 'faulty_pole_numbers'],
            'filters' => [
                'timer_mode' => [
                    'astronomical_timer' => 'Astronomical timer', 'photocell_sensor' => 'Photocell sensor',
                    'manual_mcb_switch' => 'Manual MCB switch', 'smart_iot' => 'Smart IoT',
                ],
                'phase_balance_status' => [
                    'balanced_ryb' => 'Balanced RYB', 'phase_r_trip' => 'Phase R trip',
                    'phase_y_trip' => 'Phase Y trip', 'phase_b_trip' => 'Phase B trip',
                    'voltage_fluctuation' => 'Voltage fluctuation',
                ],
                'cable_health' => [
                    'healthy_underground' => 'Healthy underground', 'minor_joint_fault' => 'Minor joint fault',
                    'cut_repair_needed' => 'Cut repair needed',
                ],
            ],
            'order' => ['audit_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'colony_id', 'audit_date', 'feeder_pillar_code',
                'total_poles_connected', 'poles_functional', 'poles_faulty', 'uptime_percent',
                'timer_mode', 'on_time', 'off_time', 'phase_balance_status', 'cable_health',
                'faulty_pole_numbers', 'electrician_name', 'remarks', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Street-light audits are recorded from the lighting desk.',
    ],
    'township-rwh-logs' => [
        'label' => 'Rainwater Harvesting Logs',
        'section' => 'township_ops',
        'web_url' => '/admin/township-rwh',
        'source' => ['table' => 'township_rwh_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'audit_date', 'pit_identifier', 'recharge_type', 'catchment_area_sqft', 'filtration_media_status', 'recharge_capacity_kl', 'water_table_depth_ft', 'monsoon_readiness_score', 'up_groundwater_noc_status', 'environmental_officer_name', 'created_at'],
            'search' => ['pit_identifier', 'environmental_officer_name', 'maintenance_actions_done'],
            'filters' => [
                'recharge_type' => [
                    'borewell_recharge_shaft' => 'Borewell recharge shaft', 'percolation_tank' => 'Percolation tank',
                    'injection_well' => 'Injection well', 'catchment_swale' => 'Catchment swale',
                ],
                'filtration_media_status' => [
                    'clean_gravel_sand' => 'Clean gravel sand', 'needs_flushing' => 'Needs flushing',
                    'replaced_charcoal' => 'Replaced charcoal', 'clogged' => 'Clogged',
                ],
                'monsoon_readiness_score' => [
                    'optimal_ready' => 'Optimal ready', 'needs_cleaning' => 'Needs cleaning',
                    'urgent_civil_repair' => 'Urgent civil repair', 'decommissioned' => 'Decommissioned',
                ],
                'up_groundwater_noc_status' => [
                    'compliant_valid' => 'Compliant valid', 'inspection_due' => 'Inspection due',
                    'renewal_applied' => 'Renewal applied', 'exempt' => 'Exempt',
                ],
            ],
            'order' => ['audit_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'colony_id', 'audit_date', 'pit_identifier', 'recharge_type',
                'catchment_area_sqft', 'filtration_media_status', 'desilting_chambers_cleared',
                'recharge_capacity_kl', 'water_table_depth_ft', 'monsoon_readiness_score',
                'up_groundwater_noc_status', 'environmental_officer_name',
                'maintenance_actions_done', 'remarks', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Recharge-pit audits are recorded from the rainwater harvesting desk.',
    ],
    'township-stp-logs' => [
        'label' => 'STP Effluent Logs',
        'section' => 'township_ops',
        'web_url' => '/admin/township-stp',
        'source' => ['table' => 'township_stp_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'log_date', 'stp_plant_code', 'raw_sewage_inflow_kl', 'treated_water_output_kl', 'outlet_bod_mg_l', 'outlet_cod_mg_l', 'uppcb_compliance_status', 'water_reuse_purpose', 'operator_name', 'created_at'],
            'search' => ['stp_plant_code', 'operator_name', 'remarks'],
            'filters' => [
                'uppcb_compliance_status' => [
                    'fully_compliant' => 'Fully compliant', 'minor_deviation' => 'Minor deviation',
                    'critical_violation' => 'Critical violation', 'sample_sent_lab' => 'Sample sent to lab',
                ],
                'water_reuse_purpose' => [
                    'gardening_horticulture' => 'Gardening / horticulture', 'toilet_dual_flush' => 'Toilet dual flush',
                    'road_washing_dust_suppression' => 'Road washing / dust suppression',
                    'groundwater_recharge' => 'Groundwater recharge', 'overspill_drain' => 'Overspill drain',
                ],
            ],
            'order' => ['log_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'colony_id', 'log_date', 'stp_plant_code',
                'raw_sewage_inflow_kl', 'treated_water_output_kl', 'inlet_bod_mg_l',
                'outlet_bod_mg_l', 'inlet_cod_mg_l', 'outlet_cod_mg_l', 'outlet_tss_mg_l',
                'outlet_ph', 'chlorine_dosing_ppm', 'aeration_blower_hours',
                'water_reuse_purpose', 'sludge_cake_disposed_kg', 'uppcb_compliance_status',
                'operator_name', 'remarks', 'created_at', 'updated_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'STP effluent runs are recorded from the STP compliance desk (UPPCB status is auto-evaluated there).',
    ],
    'township-waste-logs' => [
        'label' => 'Waste & Sanitation Logs',
        'section' => 'township_ops',
        'web_url' => '/admin/township-waste',
        'source' => ['table' => 'township_waste_logs', 'pk' => 'id', 'tenant_column' => 'tenant_id', 'soft_delete' => null],
        'list' => [
            'columns' => ['id', 'colony_id', 'collection_date', 'shift', 'plots_serviced_count', 'wet_waste_kg', 'dry_waste_kg', 'total_waste_kg', 'compost_pit_diverted_kg', 'disposal_destination', 'sanitation_supervisor', 'drain_cleaning_status', 'created_at'],
            'search' => ['sanitation_supervisor', 'remarks'],
            'filters' => [
                'shift' => ['morning_sweep' => 'Morning sweep', 'evening_sweep' => 'Evening sweep'],
                'disposal_destination' => [
                    'society_compost_pit' => 'Society compost pit',
                    'nagar_nigam_designated_dump' => 'Nagar Nigam designated dump',
                    'recycling_vendor' => 'Recycling vendor',
                ],
                'drain_cleaning_status' => [
                    'completed' => 'Completed', 'in_progress' => 'In progress',
                    'scheduled' => 'Scheduled', 'clogged_alert' => 'Clogged alert',
                ],
            ],
            'order' => ['collection_date', 'DESC'],
        ],
        'detail' => [
            'columns' => [
                'id', 'tenant_id', 'colony_id', 'collection_date', 'shift',
                'plots_serviced_count', 'wet_waste_kg', 'dry_waste_kg', 'total_waste_kg',
                'compost_pit_diverted_kg', 'disposal_destination', 'tractor_trips_count',
                'sanitation_headcount', 'sanitation_supervisor', 'drain_cleaning_status',
                'remarks', 'created_at',
            ],
        ],
        'actions' => [],
        'read_only_reason' => 'Waste collection shifts are recorded from the sanitation desk.',
    ],
    // township_security_rosters / township_security_incidents: intentionally no module.
    // /admin/township-security is ONE combined desk that lists guards and incidents on
    // the same page (TownshipSecurityController::index renders both), so it is not a
    // per-table list the module engine can mirror. Both tables still got the tenant_id
    // migration and service-level scoping.
];
