<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\Http;

/**
 * Pauses between portal requests; a separate class so tests do not wait.
 */
class Sleeper
{
    /**
     * Sleep for a number of milliseconds.
     *
     * @param int $milliseconds
     *
     * @return void
     */
    public function sleep(int $milliseconds): void
    {
        if ($milliseconds > 0) {
            usleep($milliseconds * 1000);
        }
    }
}
