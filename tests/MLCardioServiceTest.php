<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class MLCardioServiceTest extends TestCase
{
    public function testMapGlucLevelNormal(): void
    {
        $this->assertSame(1, MLCardioService::mapGlucLevel(90.0));
        $this->assertSame(1, MLCardioService::mapGlucLevel(99.9));
    }

    public function testMapGlucLevelAboveNormal(): void
    {
        $this->assertSame(2, MLCardioService::mapGlucLevel(100.0));
        $this->assertSame(2, MLCardioService::mapGlucLevel(125.0));
    }

    public function testMapGlucLevelWellAboveNormal(): void
    {
        $this->assertSame(3, MLCardioService::mapGlucLevel(126.0));
        $this->assertSame(3, MLCardioService::mapGlucLevel(200.0));
    }

    public function testMapGlucLevelNullDefaultsToNormal(): void
    {
        $this->assertSame(1, MLCardioService::mapGlucLevel(null));
    }

    public function testCardioModelOrPhpFallbackIsReady(): void
    {
        $this->assertTrue(MLCardioService::isReady());
    }
}
