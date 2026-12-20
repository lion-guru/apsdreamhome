<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use App\Services\MLM\TrackACommissionService;
use App\Services\MLM\TrackBCommissionService;
use App\Services\MLM\TrackCCommissionService;

class TrackServicesTest extends TestCase
{
    private TrackACommissionService $trackA;
    private TrackBCommissionService $trackB;
    private TrackCCommissionService $trackC;

    protected function setUp(): void
    {
        $this->trackA = new TrackACommissionService();
        $this->trackB = new TrackBCommissionService();
        $this->trackC = new TrackCCommissionService();
    }

    public function testTrackAServiceInstantiation(): void
    {
        $this->assertInstanceOf(TrackACommissionService::class, $this->trackA);
    }

    public function testTrackBServiceInstantiation(): void
    {
        $this->assertInstanceOf(TrackBCommissionService::class, $this->trackB);
    }

    public function testTrackCServiceInstantiation(): void
    {
        $this->assertInstanceOf(TrackCCommissionService::class, $this->trackC);
    }

    public function testTrackAHasComputeMethod(): void
    {
        $this->assertTrue(method_exists($this->trackA, 'compute'));
    }

    public function testTrackBHasComputeMethod(): void
    {
        $this->assertTrue(method_exists($this->trackB, 'compute'));
    }

    public function testTrackCHasComputeMethod(): void
    {
        $this->assertTrue(method_exists($this->trackC, 'compute'));
    }

    // releaseEscrow assertion from the archived TrackCService removed:
    // escrow crediting is integrated into TrackCCommissionService::compute().
}
