<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Api;

/**
 * Optional hook for emitting supplier-import metrics to an external
 * system (StatsD, Graphite, Prometheus pushgateway, New Relic, ...).
 *
 * The default preference is a no-op implementation so nothing changes
 * for installations that don't configure metrics. Projects that want
 * to observe import runs can swap the preference in their own di.xml
 * and keep the module logic untouched.
 */
interface ImportMetricsInterface
{
    /**
     * Increment a counter by $value. Tags are arbitrary key=>value
     * pairs (e.g. supplier_name, status) the backend may choose to use.
     *
     * @param array<string, scalar|null> $tags
     */
    public function increment(string $name, int $value = 1, array $tags = []): void;

    /**
     * Record a duration in seconds for timing/histogram style backends.
     *
     * @param array<string, scalar|null> $tags
     */
    public function timing(string $name, float $seconds, array $tags = []): void;

    /**
     * Record an arbitrary gauge value (e.g. row counts).
     *
     * @param array<string, scalar|null> $tags
     */
    public function gauge(string $name, float $value, array $tags = []): void;
}
