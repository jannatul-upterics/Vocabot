<?php

namespace App\Services\CodeBaseHub;

use Throwable;

class CodeBaseHubRequestException extends CodeBaseHubException
{
    public function __construct(
        string $message,
        protected ?int $statusCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * Get the HTTP status code associated with the failed request, if available.
     */
    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }
}
