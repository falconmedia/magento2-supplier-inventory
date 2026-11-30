<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Console\Command;

use FalconMedia\SupplierInventory\Model\Supplier\LegacyAttributeValueRemapper;
use Magento\Framework\Exception\LocalizedException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shows, and with --apply performs, the conversion of legacy product supplier values to supplier_id.
 */
class RemapLegacySupplierValues extends Command
{
    private const OPTION_APPLY = 'apply';
    private const OPTION_ENABLE_CRON = 'enable-cron';

    public function __construct(
        private readonly LegacyAttributeValueRemapper $remapper
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('falconmedia:supplier:remap-legacy-values');
        $this->setDescription(
            'Convert product supplier values from the former fixed option list to supplier_id. '
            . 'Only for databases that still use the old numbering. Dry run unless --apply is given.'
        );
        $this->addOption(self::OPTION_APPLY, null, InputOption::VALUE_NONE, 'Write the changes');
        $this->addOption(
            self::OPTION_ENABLE_CRON,
            null,
            InputOption::VALUE_NONE,
            'Also include suppliers with a feed URL in the scheduled import'
        );
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $apply = (bool)$input->getOption(self::OPTION_APPLY);
        $output->writeln($apply ? '<comment>Applying changes.</comment>' : '<info>Dry run, nothing is written.</info>');

        try {
            $this->remapValues($apply, $output);
            if ($input->getOption(self::OPTION_ENABLE_CRON)) {
                $this->enableCron($apply, $output);
            }
        } catch (LocalizedException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * @throws LocalizedException
     */
    private function remapValues(bool $apply, OutputInterface $output): void
    {
        if ($this->remapper->isApplied()) {
            $output->writeln('<comment>Supplier values were already remapped on this database; skipped.</comment>');
            return;
        }

        $plan = $this->remapper->plan();
        $table = new Table($output);
        $table->setHeaders(['Stored value', 'Rows', 'Old label', 'Result']);
        foreach ($plan as $row) {
            $table->addRow([
                $row['value'] ?? 'NULL',
                $row['rows'],
                $row['legacy_name'] ?? '-',
                match ($row['action']) {
                    LegacyAttributeValueRemapper::ACTION_MAP => sprintf(
                        'supplier_id %d (%s)',
                        $row['target_id'],
                        $row['target_name']
                    ),
                    LegacyAttributeValueRemapper::ACTION_DELETE => 'deleted, no supplier with this name',
                    default => 'unchanged, not in the old list',
                },
            ]);
        }
        $table->render();

        if (!$apply) {
            return;
        }
        $result = $this->remapper->apply($plan);
        $output->writeln(sprintf(
            '<info>%d rows remapped, %d rows deleted.</info>',
            $result['mapped'],
            $result['deleted']
        ));
        $output->writeln(
            'Run bin/magento indexer:reindex catalogrule_rule catalog_product_price and bin/magento cache:flush.'
        );
    }

    private function enableCron(bool $apply, OutputInterface $output): void
    {
        $suppliers = $this->remapper->getSuppliersToEnableForCron();
        if ($suppliers === []) {
            $output->writeln('No suppliers with a feed URL left to include in the scheduled import.');
            return;
        }
        foreach ($suppliers as $supplierId => $name) {
            $output->writeln(sprintf('Include in cron: %d %s', $supplierId, $name));
        }
        if ($apply) {
            $output->writeln(sprintf(
                '<info>%d suppliers included in the scheduled import.</info>',
                $this->remapper->enableForCron(array_keys($suppliers))
            ));
        }
    }
}
