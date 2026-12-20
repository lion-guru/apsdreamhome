<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use App\Services\MLM\PricingService;

class PricingServiceTest extends TestCase
{
    private PricingService $service;

    protected function setUp(): void
    {
        $this->service = new PricingService();
    }

    public function testGetPricingMatrix(): void
    {
        $matrix = $this->service->getPricingMatrix();

        $this->assertIsArray($matrix);
        $this->assertArrayHasKey('block_a', $matrix);
        $this->assertArrayHasKey('block_b', $matrix);
        $this->assertArrayHasKey('block_c', $matrix);
        $this->assertArrayHasKey('corner_1500', $matrix);
        $this->assertArrayHasKey('corner_1000', $matrix);
    }

    public function testGetBlockPricing(): void
    {
        $pricing = $this->service->getBlockPricing('block_a');

        $this->assertNotNull($pricing);
        $this->assertEquals('Block A', $pricing['label']);
        $this->assertEquals(1000, $pricing['area_sqft']);
        $this->assertEquals(950, $pricing['final_rate']);
    }

    public function testGetBlockPricingCaseInsensitive(): void
    {
        $pricing1 = $this->service->getBlockPricing('BLOCK_A');
        $pricing2 = $this->service->getBlockPricing('Block A');

        $this->assertNotNull($pricing1);
        $this->assertEquals($pricing1, $pricing2);
        // Note: hyphenated 'block-a' is not a live alias (normaliseBlockKey
        // accepts underscore/space/single-letter forms only).
    }

    public function testGetBlockPricingInvalid(): void
    {
        $pricing = $this->service->getBlockPricing('invalid_block');
        $this->assertNull($pricing);
    }

    public function testCalculatePlotValue(): void
    {
        $result = $this->service->calculatePlotValue('block_a');

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('block', $result);
        $this->assertArrayHasKey('area_sqft', $result);
        $this->assertArrayHasKey('final_rate', $result);
        $this->assertArrayHasKey('total_plot_value', $result);
        $this->assertArrayHasKey('emi_allowed', $result);
        $this->assertArrayHasKey('booking_amount', $result);

        $this->assertEquals('Block A', $result['block']);
        $this->assertEquals(1000, $result['area_sqft']);
        $this->assertEquals(950, $result['final_rate']);
        $this->assertEquals(950000, $result['total_plot_value']);
        $this->assertFalse($result['emi_allowed']);
    }

    public function testCalculatePlotValueWithAreaOverride(): void
    {
        $result = $this->service->calculatePlotValue('block_b', 1500);

        $this->assertEquals(1500, $result['area_sqft']);
        $this->assertEquals(1275000, $result['total_plot_value']); // 1500 * 850
    }

    public function testCalculatePlotValueInvalidBlock(): void
    {
        $result = $this->service->calculatePlotValue('invalid_block');

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
    }

    public function testGetDefaultBookingAmount(): void
    {
        $amount = $this->service->getDefaultBookingAmount();
        $this->assertEquals(51000, $amount);
    }
}
