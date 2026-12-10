<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception levée lorsqu'une règle métier de gestion de stock n'est pas respectée.
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 422,
    ) {
        parent::__construct($message, $statusCode);
    }
}
