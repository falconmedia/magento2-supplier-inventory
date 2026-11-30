<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Config\Backend;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * Turns the "run every N minutes" setting into the cron expression of the supplier stock import job.
 */
class CronFrequency extends Value
{
    public const CRON_EXPR_PATH =
        'crontab/falconmedia_import/jobs/falconmedia_supplierinventory_import_stock/schedule/cron_expr';

    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly WriterInterface $configWriter,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * @throws LocalizedException
     */
    public function beforeSave(): self
    {
        $value = trim((string)$this->getValue());
        // A minute step above 59 is not valid in a cron expression.
        if (!ctype_digit($value) || (int)$value < 1 || (int)$value > 59) {
            throw new LocalizedException(__('Cron frequency must be a whole number between 1 and 59 minutes.'));
        }
        $this->setValue((string)(int)$value);

        return parent::beforeSave();
    }

    public function afterSave(): self
    {
        $this->configWriter->save(
            self::CRON_EXPR_PATH,
            sprintf('*/%d * * * *', (int)$this->getValue()),
            $this->getScope() ?: ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
            (int)$this->getScopeId()
        );

        return parent::afterSave();
    }
}
