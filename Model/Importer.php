<?php
/**
 * Copyright © 2016 FireGento e.V. - All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */
namespace FalconMedia\SupplierInventory\Model;

use Magento\ImportExport\Model\Import;
use Psr\Log\LoggerInterface;

class Importer
{
    /**
     * @var \FalconMedia\SupplierInventory\Helper\ImportError
     */
    protected $errorHelper;
    /**
     * @var
     */
    protected $errorMessages;
    /**
     * @var \FalconMedia\SupplierInventory\Model\Adapters\ImportAdapterFactoryInterface
     */
    protected $importAdapterFactory;
    /**
     * @var
     */
    protected $validationResult;
    /**
     * @var \FalconMedia\SupplierInventory\Helper\Config
     */
    protected $configHelper;
    /**
     * @var array
     */
    protected $settings;
    /**
     * @var string
     */
    protected $logTrace = "";

    /**
     * @var \Magento\ImportExport\Model\ImportFactory
     */
    private $importModelFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Importer constructor.
     * @param \Magento\ImportExport\Model\ImportFactory $importModelFactory
     * @param \FalconMedia\SupplierInventory\Helper\ImportError $errorHelper
     * @param \FalconMedia\SupplierInventory\Model\Adapters\ImportAdapterFactoryInterface $importAdapterFactory
     * @param \FalconMedia\SupplierInventory\Helper\Config $configHelper
     * @param LoggerInterface $logger
     */
    public function __construct(
        \Magento\ImportExport\Model\ImportFactory $importModelFactory,
        \FalconMedia\SupplierInventory\Helper\ImportError $errorHelper,
        \FalconMedia\SupplierInventory\Model\Adapters\ImportAdapterFactoryInterface $importAdapterFactory,
        \FalconMedia\SupplierInventory\Helper\Config $configHelper,
        LoggerInterface $logger
    )
    {

        $this->errorHelper = $errorHelper;
        $this->importAdapterFactory = $importAdapterFactory;
        $this->configHelper = $configHelper;
        $this->importModelFactory = $importModelFactory;
        $this->logger = $logger;
        $this->settings = [
            'entity' => $this->configHelper->getEntity(),
            'behavior' => $this->configHelper->getBehavior(),
            'ignore_duplicates' => $this->configHelper->getIgnoreDuplicates(),
            'validation_strategy' => $this->configHelper->getValidationStrategy(),
            'allowed_error_count' => $this->configHelper->getAllowedErrorCount(),
            'import_images_file_dir' => $this->configHelper->getImportFileDir(),
            'category_path_seperator' => $this->configHelper->getCategoryPathSeperator(),
            '_import_multiple_value_separator' =>  Import::DEFAULT_GLOBAL_MULTI_VALUE_SEPARATOR
        ];
    }

    /**
     * Getter for default Delimiter
     * @return mixed
     */

    public function getMultipleValueSeparator()
    {
        return $this->settings['_import_multiple_value_separator'];
    }

    /**
     * Sets the default delimiter
     * @param $multipleValueSeparator
     */
    public function setMultipleValueSeparator($multipleValueSeparator)
    {
        $this->settings['_import_multiple_value_separator'] = $multipleValueSeparator;
    }

    /**
     * @return Adapters\ImportAdapterFactoryInterface
     */
    public function getImportAdapterFactory()
    {
        return $this->importAdapterFactory;
    }

    /**
     * @param Adapters\ImportAdapterFactoryInterface $importAdapterFactory
     */
    public function setImportAdapterFactory($importAdapterFactory)
    {
        $this->importAdapterFactory = $importAdapterFactory;
    }

    public function processImport($dataArray)
    {
        // Magento wires Import::$importData as a shared service (singleton). That means the underlying
        // importexport_importdata table can contain leftovers from previous imports unless we explicitly reset it.
        //
        // IMPORTANT: validateSource() writes validated bunches into that table; importSource() reads it again.
        // Therefore we must NOT clean between validate and import for the same run.
        //
        // The safe pattern is:
        // - clean once before validation
        // - validate + import on the SAME Import model instance
        $importModel = $this->createImportModel();
        $importModel->getDataSourceModel()->cleanBunches();

        $source = $this->importAdapterFactory->create(
            [
                'data' => $dataArray,
                'multipleValueSeparator' => $this->getMultipleValueSeparator(),
            ]
        );

        $this->logger->info(
            'SupplierInventory import: starting validateSource',
            [
                'entity' => $this->settings['entity'] ?? null,
                'behavior' => $this->settings['behavior'] ?? null,
                'row_count' => is_array($dataArray) ? count($dataArray) : null,
                'import_row_stats' => $this->buildImportRowStats($dataArray),
                'importdata_snapshot' => $this->buildImportDataSnapshot($importModel),
            ]
        );

        try {
            $this->validationResult = $importModel->validateSource($source);
        } catch (\Throwable $e) {
            $this->logger->error(
                'SupplierInventory import: validateSource threw',
                [
                    'exception' => $e,
                    'entity' => $this->settings['entity'] ?? null,
                    'behavior' => $this->settings['behavior'] ?? null,
                    'row_count' => is_array($dataArray) ? count($dataArray) : null,
                    'import_row_stats' => $this->buildImportRowStats($dataArray),
                    'importdata_snapshot' => $this->buildImportDataSnapshot($importModel),
                ]
            );
            throw $e;
        }
        $this->addToLogTrace($importModel);

        if (!$this->validationResult) {
            $this->logger->warning(
                'SupplierInventory import: validateSource failed',
                [
                    'entity' => $this->settings['entity'] ?? null,
                    'behavior' => $this->settings['behavior'] ?? null,
                    'row_count' => is_array($dataArray) ? count($dataArray) : null,
                    'import_row_stats' => $this->buildImportRowStats($dataArray),
                    'import_errors' => $this->collectImportErrorSummary($importModel),
                    'importdata_snapshot' => $this->buildImportDataSnapshot($importModel),
                ]
            );
            return false;
        }

        $aggregator = $importModel->getErrorAggregator();
        $errorsCount = $aggregator ? (int)$aggregator->getErrorsCount() : 0;
        $invalidRows = $aggregator ? (int)$aggregator->getInvalidRowsCount() : 0;
        $importDataSnapshotAfterValidate = $this->buildImportDataSnapshot($importModel);

        // validateSource() can return true while the aggregator still lists row-level issues.
        // Only abort importSource when no bunches were persisted (empty staging); otherwise importSource() can throw
        // "entity values are mixed" / getUniqueColumnData failures on an empty import data table.
        if (($importDataSnapshotAfterValidate['row_count'] ?? 0) < 1) {
            $this->logger->warning(
                'SupplierInventory import: validateSource returned OK but no importable bunches were persisted',
                [
                    'entity' => $this->settings['entity'] ?? null,
                    'behavior' => $this->settings['behavior'] ?? null,
                    'row_count' => is_array($dataArray) ? count($dataArray) : null,
                    'import_row_stats' => $this->buildImportRowStats($dataArray),
                    'errors_count' => $errorsCount,
                    'invalid_rows' => $invalidRows,
                    'import_errors' => $this->collectImportErrorSummary($importModel),
                    'importdata_snapshot' => $importDataSnapshotAfterValidate,
                ]
            );

            $this->validationResult = false;
            return false;
        }

        $this->logger->info(
            'SupplierInventory import: validateSource OK, starting importSource',
            [
                'entity' => $this->settings['entity'] ?? null,
                'behavior' => $this->settings['behavior'] ?? null,
                'row_count' => is_array($dataArray) ? count($dataArray) : null,
                'importdata_snapshot' => $importDataSnapshotAfterValidate,
            ]
        );

        try {
            $importModel->importSource();
        } catch (\Throwable $e) {
            $this->logger->error(
                'SupplierInventory import: importSource threw',
                [
                    'exception' => $e,
                    'entity' => $this->settings['entity'] ?? null,
                    'behavior' => $this->settings['behavior'] ?? null,
                    'row_count' => is_array($dataArray) ? count($dataArray) : null,
                    'import_row_stats' => $this->buildImportRowStats($dataArray),
                    'importdata_snapshot' => $this->buildImportDataSnapshot($importModel),
                ]
            );
            throw $e;
        }
        $this->_handleImportResult($importModel);

        return $this->validationResult;
    }

    /**
     * @return \Magento\ImportExport\Model\Import
     */
    public function createImportModel()
    {
        $importModel = $this->importModelFactory->create();
        $importModel->setData($this->settings);
        return $importModel;
    }

    public function addToLogTrace($importModel)
    {
        $this->logTrace = $this->logTrace . $importModel->getFormatedLogTrace();
    }

    protected function _handleImportResult($importModel)
    {
        $errorAggregator = $importModel->getErrorAggregator();
        $this->errorMessages = $this->errorHelper->getImportErrorMessages($errorAggregator);
        $this->addToLogTrace($importModel);
        if (!$importModel->getErrorAggregator()->hasToBeTerminated()) {
            $importModel->invalidateIndex();
        }
    }

    /**
     * @param string $entityCode
     */
    public function setEntityCode($entityCode)
    {
        $this->settings['entity'] = $entityCode;

    }

    /**
     * @param string $behavior
     */
    public function setBehavior($behavior)
    {
        $this->settings['behavior'] = $behavior;
    }

    /**
     * @param string $value
     */
    public function setIgnoreDuplicates($value)
    {
        $this->settings['ignore_duplicates'] = $value;
    }

    /**
     * @param string $strategy
     */
    public function setValidationStrategy($strategy)
    {
        $this->settings['validation_strategy'] = $strategy;
    }

    /**
     * @param int $count
     */
    public function setAllowedErrorCount($count)
    {
        $this->settings['allowed_error_count'] = $count;
    }

    /**
     * @param string $dir
     */
    public function setImportImagesFileDir($dir)
    {
        $this->settings['import_images_file_dir'] = $dir;
    }

    public function getValidationResult()
    {
        return $this->validationResult;
    }

    public function getLogTrace()
    {
        return $this->logTrace;
    }

    public function getErrorMessages()
    {
        return $this->errorMessages;
    }

    /**
     * @param mixed $dataArray
     * @return array<string, mixed>
     */
    private function buildImportRowStats($dataArray)
    {
        if (!is_array($dataArray) || !$dataArray) {
            return [
                'empty' => true,
            ];
        }

        $productTypes = [];
        $attributeSetCodes = [];
        $keyCardinality = [];
        $sampleSkus = [];

        foreach ($dataArray as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }

            $keyCount = 0;
            foreach (array_keys($row) as $k) {
                if (is_int($k)) {
                    continue;
                }
                $keyCount++;
            }

            if (!isset($keyCardinality[$keyCount])) {
                $keyCardinality[$keyCount] = 0;
            }
            $keyCardinality[$keyCount]++;

            if (isset($row['product_type']) && $row['product_type'] !== '') {
                $pt = (string)$row['product_type'];
                $productTypes[$pt] = isset($productTypes[$pt]) ? $productTypes[$pt] + 1 : 1;
            }

            if (isset($row['attribute_set_code']) && $row['attribute_set_code'] !== '') {
                $asc = (string)$row['attribute_set_code'];
                $attributeSetCodes[$asc] = isset($attributeSetCodes[$asc]) ? $attributeSetCodes[$asc] + 1 : 1;
            }

            if (count($sampleSkus) < 10 && isset($row['sku']) && (string)$row['sku'] !== '') {
                $sampleSkus[] = [
                    'sku' => (string)$row['sku'],
                    'product_type' => isset($row['product_type']) ? (string)$row['product_type'] : '',
                    'attribute_set_code' => isset($row['attribute_set_code']) ? (string)$row['attribute_set_code'] : '',
                    'key_count' => $keyCount,
                    'row_index' => (int)$idx,
                ];
            }
        }

        ksort($keyCardinality);

        return [
            'product_type_histogram' => $productTypes,
            'attribute_set_code_histogram' => $attributeSetCodes,
            'key_count_histogram' => $keyCardinality,
            'sample_rows' => $sampleSkus,
        ];
    }

    /**
     * @param \Magento\ImportExport\Model\Import $importModel
     * @return array<int, array<string, string>>
     */
    private function collectImportErrorSummary($importModel)
    {
        $out = [];
        $aggregator = $importModel->getErrorAggregator();
        if (!$aggregator) {
            return $out;
        }

        $rows = $aggregator->getRowsGroupedByErrorCode([], [], false);
        if (!is_array($rows)) {
            return $out;
        }

        $i = 0;
        foreach ($rows as $errorCode => $errorRows) {
            if ($i >= 25) {
                break;
            }

            $sample = '';
            if (is_array($errorRows) && isset($errorRows[0]) && is_array($errorRows[0])) {
                $first = $errorRows[0];
                $sample = isset($first['colName']) ? (string)$first['colName'] : '';
            }

            $out[] = [
                'code' => (string)$errorCode,
                'count' => is_array($errorRows) ? (string)count($errorRows) : '0',
                'sample_col' => $sample,
            ];
            $i++;
        }

        return $out;
    }

    /**
     * Debug helper: show what is currently stored in importexport_importdata (or tmp) for this process.
     *
     * @param \Magento\ImportExport\Model\Import $importModel
     * @return array<string, mixed>
     */
    private function buildImportDataSnapshot($importModel)
    {
        try {
            /** @var \Magento\ImportExport\Model\ResourceModel\Import\Data $data */
            $data = $importModel->getDataSourceModel();
            $conn = $data->getConnection();
            $table = $data->getMainTable();

            $rowCount = (int)$conn->fetchOne($conn->select()->from($table, new \Zend_Db_Expr('COUNT(*)')));

            $entities = $conn->fetchCol($conn->select()->from($table, 'entity')->distinct());
            $behaviors = $conn->fetchCol($conn->select()->from($table, 'behavior')->distinct());

            return [
                'table' => (string)$table,
                'row_count' => $rowCount,
                'distinct_entity' => $entities,
                'distinct_behavior' => $behaviors,
            ];
        } catch (\Throwable $e) {
            return [
                'error' => $e->getMessage(),
            ];
        }
    }

}
