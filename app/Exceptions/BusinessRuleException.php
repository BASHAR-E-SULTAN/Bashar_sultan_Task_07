<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when a business rule is broken (for example: SLOT_ALREADY_BOOKED).
 * bootstrap/app.php converts it to the unified JSON error response.
 */
class BusinessRuleException extends Exception
{
    public function __construct(
        private string $errorCode,
        string $message,
        private int $status = 422
    ) {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getStatus(): int
    {
        return $this->status;
    }
}
