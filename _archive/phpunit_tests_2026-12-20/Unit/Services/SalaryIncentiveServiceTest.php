<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use App\Services\MLM\SalaryIncentiveService;

class SalaryIncentiveServiceTest extends TestCase
{
    public function test_instantiation(): void
    {
        $this->assertTrue(class_exists(SalaryIncentiveService::class));
    }

    public function test_has_required_methods(): void
    {
        $this->assertTrue(method_exists(SalaryIncentiveService::class, 'checkSalaryIncentiveEligibility'));
        $this->assertTrue(method_exists(SalaryIncentiveService::class, 'activateSalaryGrant'));
        $this->assertTrue(method_exists(SalaryIncentiveService::class, 'processMonthlyGrants'));
        $this->assertTrue(method_exists(SalaryIncentiveService::class, 'checkMonthlyMaintenance'));
        $this->assertTrue(method_exists(SalaryIncentiveService::class, 'getSalaryTiers'));
    }

    public function test_get_salary_tiers_returns_array(): void
    {
        $tiers = (new SalaryIncentiveService())->getSalaryTiers();
        $this->assertIsArray($tiers);
        $this->assertNotEmpty($tiers);
        $this->assertArrayHasKey('volume_threshold', $tiers[0]);
        $this->assertArrayHasKey('monthly_grant', $tiers[0]);
    }

    public function test_eligibility_for_nonexistent_user_returns_array(): void
    {
        $result = (new SalaryIncentiveService())->checkSalaryIncentiveEligibility(999999);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
    }

    // Rewritten 2026-12-07 from MLMIncentiveServiceTest: the archived
    // App\Services\MLMIncentiveService (calculateMonthlyIncentive etc.) was
    // superseded by MLM\SalaryIncentiveService, which the monthly runner
    // tasks call directly.
}
