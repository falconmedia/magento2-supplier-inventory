<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\ImportRules\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ConflictSupplierPolicy implements OptionSourceInterface
{
    public const REASSIGN_AND_REPORT = 'reassign_and_report';
    public const REPORT_ONLY = 'report_only';
    public const SKIP_AND_REPORT = 'skip_and_report';
    public const ERROR_AND_REPORT = 'error_and_report';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::REASSIGN_AND_REPORT, 'label' => __('Reassign and report')],
            ['value' => self::REPORT_ONLY, 'label' => __('Report only')],
            ['value' => self::SKIP_AND_REPORT, 'label' => __('Skip and report')],
            ['value' => self::ERROR_AND_REPORT, 'label' => __('Error and report')],
        ];
    }
}

