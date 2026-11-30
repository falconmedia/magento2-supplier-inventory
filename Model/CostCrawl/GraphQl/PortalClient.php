<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\GraphQl;

use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalRequestPolicy;
use FalconMedia\SupplierInventory\Model\CostCrawl\Http\PortalTransport;
use JsonException;

/**
 * Minimal JSON GraphQL client for supplier portals running Magento 2.
 */
class PortalClient
{
    /** @var PortalTransport */
    private $transport;

    /**
     * @param PortalTransport $transport
     */
    public function __construct(PortalTransport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Run a query and return its "data" member.
     *
     * @param string $endpoint
     * @param string $query
     * @param array $variables
     * @param string|null $token Customer bearer token
     * @param PortalRequestPolicy $policy
     *
     * @return array
     * @throws PortalRequestException
     */
    public function execute(
        string $endpoint,
        string $query,
        array $variables,
        ?string $token,
        PortalRequestPolicy $policy
    ): array {
        try {
            $payload = json_encode(['query' => $query, 'variables' => (object)$variables], JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new PortalRequestException(PortalRequestException::REASON_INVALID_JSON, $e->getMessage(), 0, $e);
        }
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
        if ($token !== null && $token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $response = $this->transport->request('POST', $endpoint, ['headers' => $headers, 'body' => $payload], $policy);
        $status = $response->getStatusCode();
        $decoded = json_decode((string)$response->getBody(), true);

        // Magento answers GraphQL errors with HTTP 200 or 500 and a JSON body; prefer the GraphQL error.
        if (is_array($decoded) && !empty($decoded['errors']) && is_array($decoded['errors'])) {
            throw new PortalRequestException(
                PortalRequestException::REASON_GRAPHQL,
                $this->errorMessages($decoded['errors']),
                $status
            );
        }
        if ($status < 200 || $status >= 300) {
            throw new PortalRequestException(PortalRequestException::REASON_HTTP, 'HTTP status ' . $status, $status);
        }
        if (!is_array($decoded) || !isset($decoded['data']) || !is_array($decoded['data'])) {
            throw new PortalRequestException(
                PortalRequestException::REASON_INVALID_JSON,
                'Response has no data member',
                $status
            );
        }

        return $decoded['data'];
    }

    /**
     * Join GraphQL error messages with their category.
     *
     * @param array $errors
     *
     * @return string
     */
    private function errorMessages(array $errors): string
    {
        $messages = [];
        foreach ($errors as $error) {
            $message = is_array($error) ? (string)($error['message'] ?? '') : '';
            $category = is_array($error) ? (string)($error['extensions']['category'] ?? '') : '';
            $messages[] = $category !== '' ? $category . ': ' . $message : $message;
        }

        return implode('; ', $messages);
    }
}
