<?php
/**
 * Apply booking_payment_schedules.waived_interest on CI/test databases.
 *
 * The canonical migration lives in
 * database/migrations/add_waived_interest_booking_schedules_20261222.php and
 * is applied by the schema-scan job (ci.yml loops database/migrations/*.php).
 * tests/migrate.php (PHP Tests Legacy + deploy test stage) only runs globs
 * under scripts/, so the column never reached the legacy test database and
 * BookingLifecycleService::generatePaymentSchedule() failed its INSERT with
 * "Unknown column 'waived_interest'" (test_customer_portal_booking_resolution).
 *
 * This entrypoint delegates to the canonical, idempotent migration so there
 * is a single copy of the DDL.
 *
 * Idempotent: re-run is a safe no-op.
 * Run once: php scripts/add_waived_interest_booking_schedules.php
 */

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

require_once __DIR__ . '/../database/migrations/add_waived_interest_booking_schedules_20261222.php';
