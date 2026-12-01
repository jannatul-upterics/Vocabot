<?php

namespace Tests\Feature;

use App\Services\Route53ManagementService;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
use Throwable;

class Route53ManagementApiTest extends TestCase
{
    public function test_route53_cname_to_txt_record_lifecycle(): void
    {
        $domain = 'vocabots.com';

        // Use a unique name to avoid touching an existing DNS record.
        $suffix = strtolower(bin2hex(random_bytes(4)));

        $recordName = "route53-api-test-{$suffix}.{$domain}";

        $cnameValue = 'example.com.';
        $updatedCnameValue = 'example.net.';
        $txtValue = '"route53-api-test"';
        $ttl = 300;

        $service = app(Route53ManagementService::class);

        try {
            /*
             * Step 1: Create a demo CNAME record.
             */
            $createCnameResponse = $this->postJson(
                '/api/route53-management/records',
                [
                    'domain' => $domain,
                    'name' => $recordName,
                    'type' => 'CNAME',
                    'ttl' => $ttl,
                    'values' => [$cnameValue],
                ]
            );

            $createCnameResponse->assertCreated();

            /*
             * Step 2: Validate that the CNAME record exists.
             */
            $recordsResponse = $this->getJson(
                '/api/route53-management/records?domain=' .
                urlencode($domain)
            );

            $recordsResponse->assertOk();

            $records = $recordsResponse->json('data.records');

            $cnameRecord = collect($records)->first(
                fn (array $record) =>
                    strtolower(rtrim($record['Name'], '.')) ===
                        strtolower($recordName) &&
                    strtoupper($record['Type']) === 'CNAME'
            );

            $this->assertNotNull(
                $cnameRecord,
                'The created CNAME record was not found.'
            );

            $this->assertSame(
                $cnameValue,
                $cnameRecord['ResourceRecords'][0]['Value']
            );

            /*
             * Step 3: Update the CNAME target using the PUT API.
             */
            $updateCnameResponse = $this->putJson(
                '/api/route53-management/records',
                [
                    'domain' => $domain,
                    'name' => $recordName,
                    'type' => 'CNAME',
                    'ttl' => $ttl,
                    'old_values' => [$cnameValue],
                    'values' => [$updatedCnameValue],
                ]
            );

            $updateCnameResponse->assertOk();

            /*
             * Step 4: Validate the updated CNAME target.
             */
            $updatedRecordsResponse = $this->getJson(
                '/api/route53-management/records?domain=' .
                urlencode($domain)
            );

            $updatedRecordsResponse->assertOk();

            $updatedRecords = $updatedRecordsResponse->json(
                'data.records'
            );

            $updatedCnameRecord = collect($updatedRecords)->first(
                fn (array $record) =>
                    strtolower(rtrim($record['Name'], '.')) ===
                        strtolower($recordName) &&
                    strtoupper($record['Type']) === 'CNAME'
            );

            $this->assertNotNull(
                $updatedCnameRecord,
                'The updated CNAME record was not found.'
            );

            $this->assertSame(
                $updatedCnameValue,
                $updatedCnameRecord['ResourceRecords'][0]['Value']
            );

            /*
             * Step 5: Delete the CNAME record.
             * Route 53 does not allow a CNAME and TXT record
             * to coexist at the same name.
             */
            $deleteCnameResponse = $this->deleteJson(
                '/api/route53-management/records',
                [
                    'domain' => $domain,
                    'name' => $recordName,
                    'type' => 'CNAME',
                    'ttl' => $ttl,
                    'values' => [$updatedCnameValue],
                ]
            );

            $deleteCnameResponse->assertOk();

            /*
             * Step 6: Create a TXT record using the same name.
             */
            $createTxtResponse = $this->postJson(
                '/api/route53-management/records',
                [
                    'domain' => $domain,
                    'name' => $recordName,
                    'type' => 'TXT',
                    'ttl' => $ttl,
                    'values' => [$txtValue],
                ]
            );

            $createTxtResponse->assertCreated();

            /*
             * Step 7: Validate that the TXT record exists.
             */
            $txtRecordsResponse = $this->getJson(
                '/api/route53-management/records?domain=' .
                urlencode($domain)
            );

            $txtRecordsResponse->assertOk();

            $txtRecords = $txtRecordsResponse->json(
                'data.records'
            );

            $txtRecord = collect($txtRecords)->first(
                fn (array $record) =>
                    strtolower(rtrim($record['Name'], '.')) ===
                        strtolower($recordName) &&
                    strtoupper($record['Type']) === 'TXT'
            );

            $this->assertNotNull(
                $txtRecord,
                'The created TXT record was not found.'
            );

            $this->assertSame(
                $txtValue,
                $txtRecord['ResourceRecords'][0]['Value']
            );

            /*
             * Step 8: Delete the TXT record.
             */
            $deleteTxtResponse = $this->deleteJson(
                '/api/route53-management/records',
                [
                    'domain' => $domain,
                    'name' => $recordName,
                    'type' => 'TXT',
                    'ttl' => $ttl,
                    'values' => [$txtValue],
                ]
            );

            $deleteTxtResponse->assertOk();

            /*
             * Step 9: Validate that the record no longer exists.
             */
            $finalRecordsResponse = $this->getJson(
                '/api/route53-management/records?domain=' .
                urlencode($domain)
            );

            $finalRecordsResponse->assertOk();

            $finalRecords = $finalRecordsResponse->json(
                'data.records'
            );

            $remainingRecord = collect($finalRecords)->first(
                fn (array $record) =>
                    strtolower(rtrim($record['Name'], '.')) ===
                    strtolower($recordName)
            );

            $this->assertNull(
                $remainingRecord,
                'The demo DNS record still exists after deletion.'
            );

            fwrite(
                STDOUT,
                PHP_EOL .
                "Route 53 demo record tested successfully: " .
                $recordName .
                PHP_EOL
            );
        } finally {
            /*
             * Safety cleanup:
             * If the test fails partway through, try to remove
             * any CNAME or TXT record created by this test.
             */
            try {
                $currentRecords = $service->getRecords(
                    $domain
                )['records'];

                foreach ($currentRecords as $record) {
                    $currentName = strtolower(
                        rtrim($record['Name'], '.')
                    );

                    if ($currentName !== strtolower($recordName)) {
                        continue;
                    }

                    $type = strtoupper($record['Type']);

                    if (!in_array($type, ['CNAME', 'TXT'], true)) {
                        continue;
                    }

                    if (
                        isset($record['AliasTarget']) ||
                        !isset($record['TTL']) ||
                        empty($record['ResourceRecords'])
                    ) {
                        continue;
                    }

                    $values = array_map(
                        fn (array $item) => $item['Value'],
                        $record['ResourceRecords']
                    );

                    $service->deleteRecord(
                        $domain,
                        $recordName,
                        $type,
                        (int) $record['TTL'],
                        $values
                    );
                }
            } catch (Throwable $exception) {
                Log::warning(
                    'Route 53 demo test cleanup failed.',
                    [
                        'record_name' => $recordName,
                        'error' => $exception->getMessage(),
                    ]
                );
            }
        }
    }
}

