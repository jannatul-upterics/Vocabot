<?php

namespace App\Services;

use Aws\Route53\Route53Client;
use RuntimeException;

class Route53ManagementService
{
    private Route53Client $client;

    public function __construct()
    {
        $this->client = new Route53Client([
            'version' => '2013-04-01',
            'region' => config('services.route53.region'),
            'credentials' => [
                'key' => config('services.route53.key'),
                'secret' => config('services.route53.secret'),
            ],
        ]);
    }

    /**
     * API 1: Get all DNS records for a domain.
     */
    public function getRecords(string $domain): array
    {
        $domain = $this->normalizeDomain($domain);

        $hostedZone = $this->findHostedZone($domain);
        $zoneId = basename($hostedZone['Id']);

        $records = [];

        $paginator = $this->client->getPaginator(
            'ListResourceRecordSets',
            [
                'HostedZoneId' => $zoneId,
            ]
        );

        foreach ($paginator as $page) {
            foreach ($page['ResourceRecordSets'] as $record) {
                $records[] = $record;
            }
        }

        return [
            'domain' => $domain,
            'hosted_zone_id' => $zoneId,
            'records' => $records,
        ];
    }

    /**
     * API 2: Add a new DNS record.
     */
    public function addRecord(
        string $domain,
        string $name,
        string $type,
        int $ttl,
        array $values
    ): array {
        $domain = $this->normalizeDomain($domain);
        $name = $this->normalizeRecordName($name);
        $type = strtoupper(trim($type));

        $this->validateRecordName($domain, $name);
        $this->validateRecordType($type);
        $this->validateRecordValues($values);
        $this->validateTtl($ttl);

        $hostedZone = $this->findHostedZone($domain);
        $zoneId = basename($hostedZone['Id']);

        $result = $this->client->changeResourceRecordSets([
            'HostedZoneId' => $zoneId,
            'ChangeBatch' => [
                'Changes' => [
                    [
                        'Action' => 'CREATE',
                        'ResourceRecordSet' => [
                            'Name' => $name,
                            'Type' => $type,
                            'TTL' => $ttl,
                            'ResourceRecords' => $this->formatValues(
                                $values
                            ),
                        ],
                    ],
                ],
            ],
        ]);

        return [
            'message' => 'DNS record creation submitted.',
            'change_id' => $result['ChangeInfo']['Id'],
            'status' => $result['ChangeInfo']['Status'],
        ];
    }

    /**
     * API 3: Edit an existing DNS record.
     *
     * oldValues are checked before updating.
     * If the record does not exist or its values do not match,
     * the method returns an error instead of creating a record.
     */
    public function editRecord(
        string $domain,
        string $name,
        string $type,
        int $ttl,
        array $values,
        array $oldValues
    ): array {
        $domain = $this->normalizeDomain($domain);
        $name = $this->normalizeRecordName($name);
        $type = strtoupper(trim($type));

        $this->validateRecordName($domain, $name);
        $this->validateRecordType($type);
        $this->validateRecordValues($values);
        $this->validateRecordValues($oldValues);
        $this->validateTtl($ttl);

        $hostedZone = $this->findHostedZone($domain);
        $zoneId = basename($hostedZone['Id']);

        $existingRecord = $this->findRecordSet(
            $zoneId,
            $name,
            $type
        );

        if ($existingRecord === null) {
            throw new RuntimeException(
                'DNS record does not exist. Cannot edit a missing record.'
            );
        }

        if (isset($existingRecord['AliasTarget'])) {
            throw new RuntimeException(
                'Alias records are not supported by this edit API.'
            );
        }

        $currentValues = $this->extractRecordValues(
            $existingRecord
        );

        if (
            $this->sortValues($currentValues) !==
            $this->sortValues($oldValues)
        ) {
            throw new RuntimeException(
                'The existing DNS record values do not match old_values.'
            );
        }

        $result = $this->client->changeResourceRecordSets([
            'HostedZoneId' => $zoneId,
            'ChangeBatch' => [
                'Changes' => [
                    [
                        'Action' => 'UPSERT',
                        'ResourceRecordSet' => [
                            'Name' => $name,
                            'Type' => $type,
                            'TTL' => $ttl,
                            'ResourceRecords' => $this->formatValues(
                                $values
                            ),
                        ],
                    ],
                ],
            ],
        ]);

        return [
            'message' => 'DNS record update submitted.',
            'change_id' => $result['ChangeInfo']['Id'],
            'status' => $result['ChangeInfo']['Status'],
        ];
    }

    /**
     * API 4: Delete an existing DNS record.
     *
     * The supplied TTL and values must match the existing record.
     */
    public function deleteRecord(
        string $domain,
        string $name,
        string $type,
        int $ttl,
        array $values
    ): array {
        $domain = $this->normalizeDomain($domain);
        $name = $this->normalizeRecordName($name);
        $type = strtoupper(trim($type));

        $this->validateRecordName($domain, $name);
        $this->validateRecordType($type);
        $this->validateRecordValues($values);
        $this->validateTtl($ttl);

        $hostedZone = $this->findHostedZone($domain);
        $zoneId = basename($hostedZone['Id']);

        $existingRecord = $this->findRecordSet(
            $zoneId,
            $name,
            $type
        );

        if ($existingRecord === null) {
            throw new RuntimeException(
                'DNS record does not exist. Cannot delete a missing record.'
            );
        }

        if (isset($existingRecord['AliasTarget'])) {
            throw new RuntimeException(
                'Alias records are not supported by this delete API.'
            );
        }

        $currentValues = $this->extractRecordValues(
            $existingRecord
        );

        $currentTtl = (int) $existingRecord['TTL'];

        if (
            $currentTtl !== $ttl ||
            $this->sortValues($currentValues) !==
            $this->sortValues($values)
        ) {
            throw new RuntimeException(
                'The supplied TTL or values do not match the existing DNS record.'
            );
        }

        $result = $this->client->changeResourceRecordSets([
            'HostedZoneId' => $zoneId,
            'ChangeBatch' => [
                'Changes' => [
                    [
                        'Action' => 'DELETE',
                        'ResourceRecordSet' => [
                            'Name' => $name,
                            'Type' => $type,
                            'TTL' => $ttl,
                            'ResourceRecords' => $this->formatValues(
                                $values
                            ),
                        ],
                    ],
                ],
            ],
        ]);

        return [
            'message' => 'DNS record deletion submitted.',
            'change_id' => $result['ChangeInfo']['Id'],
            'status' => $result['ChangeInfo']['Status'],
        ];
    }

    /**
     * Find the hosted zone matching the exact domain.
     */
    private function findHostedZone(string $domain): array
    {
        $result = $this->client->listHostedZonesByName([
            'DNSName' => $domain . '.',
        ]);

        foreach ($result['HostedZones'] as $zone) {
            if (
                strtolower(rtrim($zone['Name'], '.')) === $domain
            ) {
                return $zone;
            }
        }

        throw new RuntimeException(
            "Hosted zone not found for {$domain}."
        );
    }

    /**
     * Find an existing standard DNS record set by name and type.
     */
    private function findRecordSet(
        string $zoneId,
        string $name,
        string $type
    ): ?array {
        $result = $this->client->listResourceRecordSets([
            'HostedZoneId' => $zoneId,
            'StartRecordName' => $name,
            'StartRecordType' => $type,
            'MaxItems' => '1',
        ]);

        $records = $result['ResourceRecordSets'] ?? [];

        if (empty($records)) {
            return null;
        }

        $record = $records[0];

        if (
            strtolower(rtrim($record['Name'], '.')) !==
                strtolower(rtrim($name, '.')) ||
            strtoupper($record['Type']) !== $type
        ) {
            return null;
        }

        return $record;
    }

    /**
     * Convert Route 53 record values into a plain array of strings.
     */
    private function extractRecordValues(array $record): array
    {
        return array_map(
            fn (array $item) => $item['Value'],
            $record['ResourceRecords'] ?? []
        );
    }

    /**
     * Format values for the AWS SDK.
     */
    private function formatValues(array $values): array
    {
        return array_map(
            fn (string $value) => [
                'Value' => trim($value),
            ],
            $values
        );
    }

    /**
     * Sort values for comparison.
     */
    private function sortValues(array $values): array
    {
        $values = array_map(
            fn ($value) => trim((string) $value),
            $values
        );

        sort($values, SORT_STRING);

        return $values;
    }

    /**
     * Normalize a domain name.
     */
    private function normalizeDomain(string $domain): string
    {
        return strtolower(
            rtrim(trim($domain), '.')
        );
    }

    /**
     * Normalize a DNS record name.
     */
    private function normalizeRecordName(string $name): string
    {
        return strtolower(
            rtrim(trim($name), '.')
        ) . '.';
    }

    /**
     * Ensure the record belongs to the specified domain.
     */
    private function validateRecordName(
        string $domain,
        string $name
    ): void {
        $nameWithoutDot = rtrim($name, '.');

        if (
            $nameWithoutDot !== $domain &&
            !str_ends_with(
                $nameWithoutDot,
                '.' . $domain
            )
        ) {
            throw new RuntimeException(
                'Record name must belong to the specified domain.'
            );
        }
    }

    /**
     * Validate supported DNS record types.
     */
    private function validateRecordType(string $type): void
    {
        $allowedTypes = [
            'A',
            'AAAA',
            'CNAME',
            'MX',
            'TXT',
            'NS',
            'SRV',
            'CAA',
            'PTR',
            'SPF',
        ];

        if (!in_array($type, $allowedTypes, true)) {
            throw new RuntimeException(
                'Unsupported DNS record type.'
            );
        }
    }

    /**
     * Validate record values.
     */
    private function validateRecordValues(array $values): void
    {
        if (empty($values)) {
            throw new RuntimeException(
                'At least one record value is required.'
            );
        }

        foreach ($values as $value) {
            if (
                !is_string($value) ||
                trim($value) === ''
            ) {
                throw new RuntimeException(
                    'Record values must be non-empty strings.'
                );
            }
        }
    }

    /**
     * Validate TTL.
     */
    private function validateTtl(int $ttl): void
    {
        if ($ttl < 1) {
            throw new RuntimeException(
                'TTL must be greater than zero.'
            );
        }
    }
}
