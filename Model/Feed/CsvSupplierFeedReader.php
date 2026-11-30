<?php

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\Feed;

use FalconMedia\SupplierInventory\Api\Data\SupplierInterface;
use FalconMedia\SupplierInventory\Api\SupplierFeedReaderInterface;
use League\Csv\Exception as CsvException;
use League\Csv\Reader;
use League\Csv\Statement;
use Psr\Log\LoggerInterface;

class CsvSupplierFeedReader implements SupplierFeedReaderInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function read(SupplierInterface $supplier): \Iterator
    {
        $csvFile = (string)$supplier->getSupplierFeedUrl();
        if ($csvFile === '') {
            return new \ArrayIterator([]);
        }

        // Prevent cached feeds when the endpoint supports query params.
        $csvUrl = $csvFile . (strpos($csvFile, '?') !== false ? '&' : '?') . date('YmdHis');
        $delimiter = (string)$supplier->getSupplierFeedSeparator();

        $csvContent = @file_get_contents($csvUrl);
        if ($csvContent === false) {
            $this->logger->warning(sprintf('Supplier feed reader: could not fetch csv url=%s', $csvUrl));
            return new \ArrayIterator([]);
        }

        try {
            $csv = Reader::createFromString($csvContent);
            $csv->setDelimiter($delimiter !== '' ? $delimiter : ',');
            $csv->setHeaderOffset(0);
        } catch (CsvException $e) {
            $this->logger->warning(
                sprintf('Supplier feed reader: invalid csv url=%s: %s', $csvUrl, $e->getMessage()),
                ['exception' => $e]
            );
            return new \ArrayIterator([]);
        }

        return (new Statement())->process($csv)->getRecords();
    }
}

