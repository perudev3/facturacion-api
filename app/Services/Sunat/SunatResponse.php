<?php

namespace App\Services\Sunat;

use App\Enums\DocumentStatus;

/** Resultado normalizado de una operación con SUNAT. */
final class SunatResponse
{
    public function __construct(
        public readonly DocumentStatus $status,
        public readonly ?string $code = null,
        public readonly ?string $description = null,
        public readonly array $notes = [],
        public readonly ?string $cdrZip = null,
        public readonly ?string $ticket = null,
    ) {}

    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'code' => $this->code,
            'description' => $this->description,
            'notes' => $this->notes,
            'ticket' => $this->ticket,
        ];
    }
}
