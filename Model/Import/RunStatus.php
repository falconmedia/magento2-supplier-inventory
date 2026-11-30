<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Import;

/**
 * Machine-readable status values for fm_supplier_import_runs.status.
 *
 * Kept as a plain constants class so admin UI source models and the
 * processor can reference a single vocabulary.
 */
final class RunStatus
{
    /** Run is in progress. */
    public const RUNNING = 'running';

    /** Run finished without errors, warnings, missing rows or validation failures. */
    public const SUCCESS = 'success';

    /** Run finished, Magento import validation failed — nothing was written to catalog. */
    public const VALIDATION_FAILED = 'validation_failed';

    /** Run finished, but produced at least one error or missing row. */
    public const COMPLETED_WITH_ERRORS = 'completed_with_errors';

    /** Run finished, produced only warnings (no hard errors). */
    public const COMPLETED_WITH_WARNINGS = 'completed_with_warnings';

    /** Run aborted by an uncaught exception. */
    public const FAILED = 'failed';

    private function __construct()
    {
    }
}
