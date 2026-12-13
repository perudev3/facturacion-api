<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error de negocio de facturación. Se renderiza como JSON (ver bootstrap/app.php).
 */
class BillingException extends RuntimeException
{
    public function __construct(
        string $message,
        protected array $context = [],
        protected int $status = 422,
    ) {
        parent::__construct($message);
    }

    public function context(): array
    {
        return $this->context;
    }

    public function status(): int
    {
        return $this->status;
    }
}
