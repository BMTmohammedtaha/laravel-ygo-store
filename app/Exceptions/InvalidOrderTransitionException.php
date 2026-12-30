<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidOrderTransitionException extends RuntimeException
{
    public function __construct(string $message = 'This order cannot transition to the requested status.')
    {
        parent::__construct($message);
    }
}
