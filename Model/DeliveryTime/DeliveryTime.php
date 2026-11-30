<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\DeliveryTime;

/**
 * Delivery time of a product or an order, expressed in working days.
 */
class DeliveryTime
{
    /**
     * @var string
     */
    private $label;

    /**
     * @var int|null
     */
    private $minDays;

    /**
     * @var int|null
     */
    private $maxDays;

    /**
     * @var bool
     */
    private $direct;

    /**
     * @var bool
     */
    private $onRequest;

    /**
     * @param string $label
     * @param int|null $minDays
     * @param int|null $maxDays
     * @param bool $direct
     * @param bool $onRequest
     */
    public function __construct(string $label, ?int $minDays, ?int $maxDays, bool $direct, bool $onRequest = false)
    {
        $this->label = $label;
        $this->minDays = $minDays;
        $this->maxDays = $maxDays;
        $this->direct = $direct;
        $this->onRequest = $onRequest;
    }

    /**
     * Customer facing label, for example "3-5 business days".
     *
     * @return string
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * Minimum number of working days, null when the source value could not be parsed.
     *
     * @return int|null
     */
    public function getMinDays(): ?int
    {
        return $this->minDays;
    }

    /**
     * Maximum number of working days, null when the source value could not be parsed.
     *
     * @return int|null
     */
    public function getMaxDays(): ?int
    {
        return $this->maxDays;
    }

    /**
     * Whether the product ships from own stock.
     *
     * @return bool
     */
    public function isDirect(): bool
    {
        return $this->direct;
    }

    /**
     * Whether the product can be ordered, but neither own stock nor a supplier gives a delivery time.
     *
     * @return bool
     */
    public function isOnRequest(): bool
    {
        return $this->onRequest;
    }

    /**
     * Compare on maximum days first, then on minimum days; unknown days count as the slowest, on request last.
     *
     * @param DeliveryTime $other
     * @return bool
     */
    public function isSlowerThan(DeliveryTime $other): bool
    {
        $own = [$this->sortValue($this->maxDays), $this->sortValue($this->minDays)];
        $theirs = [$this->sortValue($other->getMaxDays()), $this->sortValue($other->getMinDays())];

        return $own === $theirs ? $this->onRequest && !$other->isOnRequest() : $own > $theirs;
    }

    /**
     * Sort value for a number of days.
     *
     * @param int|null $days
     * @return int
     */
    private function sortValue(?int $days): int
    {
        return $days === null ? PHP_INT_MAX : $days;
    }
}
