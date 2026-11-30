<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Setup\Patch\Data;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class InitCronExpr implements DataPatchInterface
{
    private const FREQUENCY_PATH = 'fm_supplier_inventory/cron/frequency_minutes';
    private const CRON_EXPR_PATH = 'crontab/falconmedia_import/jobs/falconmedia_supplierinventory_import_stock/schedule/cron_expr';

    private WriterInterface $configWriter;
    private ScopeConfigInterface $scopeConfig;

    public function __construct(
        WriterInterface $configWriter,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->configWriter = $configWriter;
        $this->scopeConfig = $scopeConfig;
    }

    public function apply()
    {
        $existing = (string)$this->scopeConfig->getValue(self::CRON_EXPR_PATH, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        if ($existing !== '') {
            return $this;
        }

        $minutes = (int)$this->scopeConfig->getValue(self::FREQUENCY_PATH, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        if ($minutes < 1) {
            $minutes = 15;
        }

        $expr = sprintf('*/%d * * * *', $minutes);
        $this->configWriter->save(self::CRON_EXPR_PATH, $expr, ScopeConfigInterface::SCOPE_TYPE_DEFAULT, 0);

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}

