<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Import;

use FalconMedia\SupplierInventory\Api\Data\ImportRunInterface;
use FalconMedia\SupplierInventory\Api\Data\ImportRunInterfaceFactory;
use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\ImportMetricsInterface;
use FalconMedia\SupplierInventory\Api\ImportRunRepositoryInterface;
use FalconMedia\SupplierInventory\Api\InventoryDecisionEngineInterface;
use FalconMedia\SupplierInventory\Api\MagentoProductDataProviderInterface;
use FalconMedia\SupplierInventory\Api\SupplierPolicyResolverInterface;
use FalconMedia\SupplierInventory\Model\Adapters\NestedArrayAdapterFactory;
use FalconMedia\SupplierInventory\Model\Feed\SupplierFeedNormalizer;
use FalconMedia\SupplierInventory\Model\Importer;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;

class SupplierStockImportProcessor
{
    /**
     * Flush buffered report rows once we reach this count during the
     * decision loop. Keeps memory bounded for very large feeds while
     * still giving the DB nicely sized INSERTs.
     */
    private const REPORT_FLUSH_THRESHOLD = 1000;

    private SupplierFeedNormalizer $feedNormalizer;
    private MagentoProductDataProviderInterface $productDataProvider;
    private SupplierPolicyResolverInterface $policyResolver;
    private InventoryDecisionEngineInterface $decisionEngine;
    private ImportRunInterfaceFactory $importRunFactory;
    private ImportRunRepositoryInterface $importRunRepository;
    private ImportReportBulkWriter $reportBulkWriter;
    private Importer $importer;
    private NestedArrayAdapterFactory $nestedArrayAdapterFactory;
    private DateTime $dateTime;
    private ImportMetricsInterface $metrics;
    private LoggerInterface $logger;

    public function __construct(
        SupplierFeedNormalizer $feedNormalizer,
        MagentoProductDataProviderInterface $productDataProvider,
        SupplierPolicyResolverInterface $policyResolver,
        InventoryDecisionEngineInterface $decisionEngine,
        ImportRunInterfaceFactory $importRunFactory,
        ImportRunRepositoryInterface $importRunRepository,
        ImportReportBulkWriter $reportBulkWriter,
        Importer $importer,
        NestedArrayAdapterFactory $nestedArrayAdapterFactory,
        DateTime $dateTime,
        ImportMetricsInterface $metrics,
        LoggerInterface $logger
    ) {
        $this->feedNormalizer = $feedNormalizer;
        $this->productDataProvider = $productDataProvider;
        $this->policyResolver = $policyResolver;
        $this->decisionEngine = $decisionEngine;
        $this->importRunFactory = $importRunFactory;
        $this->importRunRepository = $importRunRepository;
        $this->reportBulkWriter = $reportBulkWriter;
        $this->importer = $importer;
        $this->nestedArrayAdapterFactory = $nestedArrayAdapterFactory;
        $this->dateTime = $dateTime;
        $this->metrics = $metrics;
        $this->logger = $logger;
    }

    public function execute(SupplierInterface $supplier): void
    {
        $supplierId = (int)$supplier->getSupplierId();
        $supplierName = (string)$supplier->getSupplierName();

        $policy = $this->policyResolver->resolve($supplier);

        $feedMap = $this->feedNormalizer->normalize($supplier);
        $totalFeedRows = count($feedMap);

        $startedAt = $this->dateTime->gmtDate('Y-m-d H:i:s');
        $startMicro = microtime(true);

        /** @var ImportRunInterface $run */
        $run = $this->importRunFactory->create();
        $run->setSupplierId($supplierId);
        $run->setSupplierName($supplierName);
        $run->setStartedAt($startedAt);
        $run->setStatus(RunStatus::RUNNING);
        $run->setTotalFeedRows($totalFeedRows);
        $run->setMatchedRows(0);
        $run->setUpdatedRows(0);
        $run->setSkippedRows(0);
        $run->setWarningRows(0);
        $run->setMissingRows(0);
        $run->setErrorRows(0);
        $run->setCreatedAt($startedAt);
        $run->setUpdatedAt($startedAt);

        $run = $this->importRunRepository->save($run);
        $runId = (int)$run->getEntityId();

        $metricTags = ['supplier_id' => $supplierId, 'supplier_name' => $supplierName];
        $this->metrics->increment('supplier_import.run.started', 1, $metricTags);
        $this->metrics->gauge('supplier_import.run.total_feed_rows', (float)$totalFeedRows, $metricTags);

        $this->logger->info(
            'SupplierInventory import run: started',
            [
                'supplier_id' => $supplierId,
                'supplier_name' => $supplierName,
                'run_id' => $runId,
                'feed_rows' => $totalFeedRows,
            ]
        );

        $matchedRows = 0;
        $updatedRows = 0;
        $skippedRows = 0;
        $warningRows = 0;
        $missingRows = 0;
        $errorRows = 0;

        $importRows = [];
        $reportBuffer = [];
        $reportsWritten = 0;
        $importerValidationFailed = false;

        try {
            $skus = array_keys($feedMap);
            $productsBySku = $this->productDataProvider->getBySkus($skus, 0);

            foreach ($feedMap as $sku => $feedItem) {
                $supplierQty = $feedItem['supplier_qty'] ?? 0;
                $supplierQtyRaw = (string)($feedItem['supplier_qty_raw'] ?? '');

                $productRow = $productsBySku[$sku] ?? null;
                if ($productRow !== null) {
                    ++$matchedRows;
                }

                $decision = $this->decisionEngine->evaluate(
                    (string)$sku,
                    $supplierQty,
                    $supplierQtyRaw,
                    $productRow,
                    $supplier,
                    $policy
                );

                $willImportRow = $decision->getIsGoingToImport() && is_array($decision->getImportRow());

                $reportBuffer[] = $this->buildReportRowArray(
                    $runId,
                    $supplierId,
                    $supplierName,
                    $productRow,
                    (string)$sku,
                    (string)$supplierQty,
                    $decision->getCategory(),
                    $decision->getDecisionCode(),
                    $decision->getActionCode(),
                    $decision->getInformation(),
                    $willImportRow
                );

                if (count($reportBuffer) >= self::REPORT_FLUSH_THRESHOLD) {
                    $reportsWritten += $this->reportBulkWriter->insertMany($reportBuffer);
                    $reportBuffer = [];
                }

                if ($decision->getCategory() === 'error') {
                    ++$errorRows;
                } elseif ($decision->getCategory() === 'warning') {
                    ++$warningRows;
                } elseif ($decision->getCategory() === 'missing') {
                    ++$missingRows;
                }

                if ($decision->getIsGoingToImport()) {
                    $row = $decision->getImportRow();
                    if (is_array($row)) {
                        $importRows[] = $row;
                        ++$updatedRows;
                    }
                } elseif (!in_array($decision->getCategory(), ['error', 'warning', 'missing'], true)) {
                    ++$skippedRows;
                }
            }

            // Flush any remaining report rows before we touch the catalog importer.
            if ($reportBuffer !== []) {
                $reportsWritten += $this->reportBulkWriter->insertMany($reportBuffer);
                $reportBuffer = [];
            }

            if ($importRows) {
                $importRows = $this->normalizeImportRows($importRows);

                $this->importer->setBehavior(\Magento\ImportExport\Model\Import::BEHAVIOR_ADD_UPDATE);
                $this->importer->setEntityCode('catalog_product');
                $this->importer->setImportAdapterFactory($this->nestedArrayAdapterFactory);
                $ok = $this->importer->processImport($importRows);
                if (!$ok) {
                    // Validation failed means the catalog was NOT updated,
                    // so the "updated_rows" we counted are intended, not actual.
                    $importerValidationFailed = true;
                    $updatedRows = 0;

                    $this->logger->warning(
                        'SupplierInventory import run: catalog validation failed',
                        [
                            'supplier_id' => $supplierId,
                            'run_id' => $runId,
                            'import_row_count' => count($importRows),
                            'importer_log_trace' => $this->truncateForLog(
                                (string)$this->importer->getLogTrace(),
                                20000
                            ),
                        ]
                    );
                }
            }

            $finishedAt = $this->dateTime->gmtDate('Y-m-d H:i:s');
            $duration = max(0, strtotime($finishedAt) - strtotime($startedAt));

            $status = $this->resolveFinishedStatus(
                $totalFeedRows,
                $importerValidationFailed,
                $errorRows,
                $missingRows,
                $warningRows
            );

            $run->setFinishedAt($finishedAt);
            $run->setDurationSeconds($duration);
            $run->setStatus($status);
            $run->setMatchedRows($matchedRows);
            $run->setUpdatedRows($updatedRows);
            $run->setSkippedRows($skippedRows);
            $run->setWarningRows($warningRows);
            $run->setMissingRows($missingRows);
            $run->setErrorRows($errorRows);
            $run->setCreatedAt($startedAt);
            $run->setUpdatedAt($finishedAt);

            $this->importRunRepository->save($run);

            $this->emitFinishMetrics(
                $metricTags + ['status' => $status],
                microtime(true) - $startMicro,
                $matchedRows,
                $updatedRows,
                $skippedRows,
                $warningRows,
                $missingRows,
                $errorRows
            );

            $this->logger->info(
                'SupplierInventory import run: finished',
                [
                    'supplier_id' => $supplierId,
                    'run_id' => $runId,
                    'status' => $status,
                    'total_feed_rows' => $totalFeedRows,
                    'matched_rows' => $matchedRows,
                    'updated_rows' => $updatedRows,
                    'skipped_rows' => $skippedRows,
                    'warning_rows' => $warningRows,
                    'missing_rows' => $missingRows,
                    'error_rows' => $errorRows,
                    'reports_written' => $reportsWritten,
                    'duration_seconds' => $duration,
                ]
            );
        } catch (\Throwable $e) {
            // Make sure whatever we already decided still ends up in the report table.
            if ($reportBuffer !== []) {
                try {
                    $reportsWritten += $this->reportBulkWriter->insertMany($reportBuffer);
                } catch (\Throwable $flushError) {
                    $this->logger->warning(
                        'SupplierInventory import run: failed to flush remaining report rows',
                        ['exception' => $flushError, 'supplier_id' => $supplierId, 'run_id' => $runId]
                    );
                }
                $reportBuffer = [];
            }

            $finishedAt = $this->dateTime->gmtDate('Y-m-d H:i:s');
            $duration = max(0, strtotime($finishedAt) - strtotime($startedAt));

            $run->setFinishedAt($finishedAt);
            $run->setDurationSeconds($duration);
            $run->setStatus(RunStatus::FAILED);
            $run->setMatchedRows($matchedRows);
            $run->setUpdatedRows($updatedRows);
            $run->setSkippedRows($skippedRows);
            $run->setWarningRows($warningRows);
            $run->setMissingRows($missingRows);
            $run->setErrorRows($errorRows);
            $run->setCreatedAt($startedAt);
            $run->setUpdatedAt($finishedAt);

            try {
                $this->importRunRepository->save($run);
            } catch (\Throwable $inner) {
                $this->logger->error(
                    sprintf(
                        'SupplierInventory import run: failed to persist failed run supplier_id=%d run_id=%d',
                        $supplierId,
                        $runId
                    ),
                    ['exception' => $inner]
                );
            }

            $this->metrics->increment(
                'supplier_import.run.failed',
                1,
                $metricTags + ['status' => RunStatus::FAILED]
            );
            $this->metrics->timing('supplier_import.run.duration_seconds', microtime(true) - $startMicro, $metricTags);

            // Single source of truth for the failure log. Upstream CLI/Cron
            // handlers should NOT re-log this exception.
            $this->logger->error(
                'SupplierInventory import run: failed',
                [
                    'exception' => $e,
                    'supplier_id' => $supplierId,
                    'run_id' => $runId,
                    'matched_rows' => $matchedRows,
                    'updated_rows' => $updatedRows,
                    'skipped_rows' => $skippedRows,
                    'warning_rows' => $warningRows,
                    'missing_rows' => $missingRows,
                    'error_rows' => $errorRows,
                    'reports_written' => $reportsWritten,
                ]
            );

            throw $e;
        }
    }

    /**
     * Decide the final run status once the loop completes without exception.
     *
     * Order matters: an empty feed and an importer validation failure overrule
     * per-SKU counters because nothing actually reached the catalog in those cases.
     */
    private function resolveFinishedStatus(
        int $totalFeedRows,
        bool $importerValidationFailed,
        int $errorRows,
        int $missingRows,
        int $warningRows
    ): string {
        if ($totalFeedRows === 0) {
            return RunStatus::FAILED;
        }

        if ($importerValidationFailed) {
            return RunStatus::VALIDATION_FAILED;
        }

        if ($errorRows > 0 || $missingRows > 0) {
            return RunStatus::COMPLETED_WITH_ERRORS;
        }

        if ($warningRows > 0) {
            return RunStatus::COMPLETED_WITH_WARNINGS;
        }

        return RunStatus::SUCCESS;
    }

    /**
     * @param array<string, scalar|null> $tags
     */
    private function emitFinishMetrics(
        array $tags,
        float $durationSeconds,
        int $matchedRows,
        int $updatedRows,
        int $skippedRows,
        int $warningRows,
        int $missingRows,
        int $errorRows
    ): void {
        $this->metrics->timing('supplier_import.run.duration_seconds', $durationSeconds, $tags);
        $this->metrics->increment('supplier_import.run.finished', 1, $tags);
        $this->metrics->gauge('supplier_import.run.matched_rows', (float)$matchedRows, $tags);
        $this->metrics->gauge('supplier_import.run.updated_rows', (float)$updatedRows, $tags);
        $this->metrics->gauge('supplier_import.run.skipped_rows', (float)$skippedRows, $tags);
        $this->metrics->gauge('supplier_import.run.warning_rows', (float)$warningRows, $tags);
        $this->metrics->gauge('supplier_import.run.missing_rows', (float)$missingRows, $tags);
        $this->metrics->gauge('supplier_import.run.error_rows', (float)$errorRows, $tags);
    }

    /**
     * Build a fm_supplier_import_reports row as a plain column => value array.
     * Bypassing the data model / extensible converter keeps the hot loop
     * allocation-light for large feeds.
     *
     * @param array<string, mixed>|null $productRow
     * @return array<string, mixed>
     */
    private function buildReportRowArray(
        int $runId,
        int $supplierId,
        string $supplierName,
        ?array $productRow,
        string $sku,
        string $supplierQty,
        string $category,
        string $decisionCode,
        string $actionCode,
        string $information,
        bool $willImportRow
    ): array {
        $productId = null;
        $storeQty = null;
        if ($productRow !== null) {
            $productId = isset($productRow['product_id']) ? (int)$productRow['product_id'] : null;
            $storeQty = isset($productRow['qty']) ? (string)$productRow['qty'] : null;
        }

        $status = $this->mapReportStatus($category, $willImportRow);

        $isMissing = $category === 'missing' ? 1 : 0;
        $isError = $category === 'error' ? 1 : 0;
        $isWarning = $category === 'warning' ? 1 : 0;
        $isSkipped = (!$willImportRow && $isError === 0 && $isWarning === 0 && $isMissing === 0) ? 1 : 0;

        $now = $this->dateTime->gmtDate('Y-m-d H:i:s');

        return [
            'run_id' => $runId,
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'product_id' => $productId,
            'sku' => $sku,
            'status' => $status,
            'store_qty' => $storeQty,
            'supplier_qty' => $supplierQty,
            'is_skipped' => $isSkipped,
            'is_error' => $isError,
            'is_warning' => $isWarning,
            'is_missing' => $isMissing,
            'decision_code' => $decisionCode !== '' ? $decisionCode : null,
            'action_code' => $actionCode !== '' ? $actionCode : null,
            'information' => $information !== '' ? $information : null,
            'timestamp_last_ran' => $now,
            'timestamp_last_update' => $willImportRow ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function mapReportStatus(string $category, bool $willImportRow): string
    {
        if ($category === 'error') {
            return 'error';
        }

        if ($category === 'missing') {
            return 'missing';
        }

        if ($category === 'warning') {
            return 'warning';
        }

        if ($willImportRow) {
            return 'updated';
        }

        return 'skipped';
    }

    /**
     * Magento's import source validation requires every row to expose the same column set.
     * If different rows contain different keys (even if values are empty), validation can fail with:
     * "Error in data structure: entity values are mixed".
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function normalizeImportRows(array $rows): array
    {
        $allKeys = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            foreach (array_keys($row) as $key) {
                if (is_int($key)) {
                    continue;
                }

                $allKeys[(string)$key] = true;
            }
        }

        $keys = array_keys($allKeys);
        sort($keys);

        $normalized = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $out = [];
            foreach ($keys as $key) {
                $out[$key] = array_key_exists($key, $row) ? $row[$key] : '';
            }

            $normalized[] = $out;
        }

        return $normalized;
    }

    private function truncateForLog(string $value, int $maxLen): string
    {
        if ($maxLen <= 0) {
            return '';
        }

        if (strlen($value) <= $maxLen) {
            return $value;
        }

        return substr($value, 0, $maxLen) . '…(truncated)';
    }
}
