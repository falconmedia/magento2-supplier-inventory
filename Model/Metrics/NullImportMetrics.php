<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Metrics;

use FalconMedia\SupplierInventory\Api\ImportMetricsInterface;

/**
 * Default no-op metrics implementation. Keeps the processor free of
 * conditional checks while making real metrics a simple DI preference
 * swap in a project- or environment-specific module.
 */
class NullImportMetrics implements ImportMetricsInterface
{
    public function increment(string $name, int $value = 1, array $tags = []): void
    {
    }

    public function timing(string $name, float $seconds, array $tags = []): void
    {
    }

    public function gauge(string $name, float $value, array $tags = []): void
    {
    }
}
