<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Throwable;

class TenantResolver
{
    protected ?int $cachedWebsiteId = null;

    /**
     * Resolve the active website/tenant ID for Vocabot.
     */
    public function getWebsiteId(): int
    {
        if ($this->cachedWebsiteId !== null) {
            return $this->cachedWebsiteId;
        }

        // 1. Explicit configuration or environment
        $envId = config('codebasehub.website_id') ?: env('CODEBASEHUB_WEBSITE_ID', env('TENANT_WEBSITE_ID'));
        if (! empty($envId) && is_numeric($envId) && (int) $envId > 0) {
            try {
                if (DB::connection('codebasehub')->table('websites')->where('id', (int) $envId)->exists()) {
                    $this->cachedWebsiteId = (int) $envId;

                    return $this->cachedWebsiteId;
                }
            } catch (Throwable) {
                $this->cachedWebsiteId = (int) $envId;

                return $this->cachedWebsiteId;
            }
        }

        // 2. Resolve via CodeBaseHub database matching domain/host or website name
        try {
            $host = Request::getHost();
            $httpHost = Request::getHttpHost();

            $website = DB::connection('codebasehub')->table('websites')
                ->where(function ($query) use ($host, $httpHost) {
                    $query->where('domain', $httpHost)
                        ->orWhere('domain', $host)
                        ->orWhere('domain', 'like', "%{$host}%")
                        ->orWhere('slug', 'vocabot')
                        ->orWhere('website_name', 'Vocabot');
                })
                ->orderByRaw("CASE WHEN website_name = 'Vocabot' OR slug = 'vocabot' THEN 1 ELSE 2 END")
                ->first();

            if ($website) {
                $this->cachedWebsiteId = (int) $website->id;

                return $this->cachedWebsiteId;
            }
        } catch (Throwable) {
            // codebasehub connection not available or in isolated test environment
        }

        // 3. Fallback to default Vocabot website ID in CodeBaseHub
        $this->cachedWebsiteId = 1;

        return $this->cachedWebsiteId;
    }
}
