<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida el número de documento según su tipo (catálogo 06), leyendo el tipo
 * del campo hermano "tipo_doc".
 */
class IdentityDocument implements DataAwareRule, ValidationRule
{
    private array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $typeKey = preg_replace('/num_doc$/', 'tipo_doc', $attribute);
        $type = (string) data_get($this->data, $typeKey);
        $value = (string) $value;

        $ok = match ($type) {
            '6' => Ruc::isValid($value),
            '1' => (bool) preg_match('/^\d{8}$/', $value),
            '4' => (bool) preg_match('/^[A-Za-z0-9]{1,12}$/', $value),
            '7' => (bool) preg_match('/^[A-Za-z0-9]{1,12}$/', $value),
            default => mb_strlen($value) >= 1 && mb_strlen($value) <= 15,
        };

        if (! $ok) {
            $fail("El número de documento '{$value}' no es válido para el tipo {$type}.");
        }
    }
}
