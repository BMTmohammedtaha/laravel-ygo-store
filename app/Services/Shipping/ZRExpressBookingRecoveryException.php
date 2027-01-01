<?php

namespace App\Services\Shipping;

use RuntimeException;
use Throwable;

class ZRExpressBookingRecoveryException extends RuntimeException
{
    public function __construct(
        public readonly string $parcelId,
        string $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }
}
