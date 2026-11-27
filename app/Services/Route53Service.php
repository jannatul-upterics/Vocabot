<?php

namespace App\Services;

use Aws\Route53\Route53Client;
use RuntimeException;

class Route53Service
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

    public function getRecords(string $domain): array
    {
        $domain = strtolower(rtrim($domain, '.'));

        $result = $this->client->listHostedZonesByName([
            'DNSName' => $domain . '.',
        ]);

        $hostedZone = null;

        foreach ($result['HostedZones'] as $zone) {
            if (strtolower(rtrim($zone['Name'], '.')) === $domain) {
                $hostedZone = $zone;
                break;
            }
        }

        if (!$hostedZone) {
            throw new RuntimeException(
                "Hosted zone not found for {$domain}"
            );
        }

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
}
