<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case REGISTERED = 'registered'; // XML generado y firmado, aún no enviado
    case PENDING = 'pending';       // en cola de envío / ticket en proceso
    case ACCEPTED = 'accepted';     // CDR con código 0
    case OBSERVED = 'observed';     // aceptado con observaciones (código >= 4000)
    case REJECTED = 'rejected';     // rechazado (códigos 2000 - 3999): no tiene validez
    case ERROR = 'error';           // excepción / sin respuesta (códigos 0100 - 1999): se puede reenviar
    case IN_SUMMARY = 'in_summary'; // boleta informada en un resumen diario pendiente
    case VOIDING = 'voiding';       // baja/anulación en proceso
    case VOIDED = 'voided';         // anulado y aceptado por SUNAT

    public function label(): string
    {
        return match ($this) {
            self::REGISTERED => 'Registrado',
            self::PENDING => 'Pendiente',
            self::ACCEPTED => 'Aceptado',
            self::OBSERVED => 'Aceptado con observaciones',
            self::REJECTED => 'Rechazado',
            self::ERROR => 'Error de envío',
            self::IN_SUMMARY => 'En resumen diario',
            self::VOIDING => 'En proceso de baja',
            self::VOIDED => 'Anulado',
        };
    }

    public function isAccepted(): bool
    {
        return in_array($this, [self::ACCEPTED, self::OBSERVED], true);
    }

    /** Estados en los que el comprobante todavía puede (re)enviarse a SUNAT. */
    public function canBeSent(): bool
    {
        return in_array($this, [self::REGISTERED, self::PENDING, self::ERROR], true);
    }

    /**
     * Interpreta el código de respuesta de SUNAT según el manual del programador.
     */
    public static function fromSunatCode(int $code): self
    {
        return match (true) {
            $code === 0 => self::ACCEPTED,
            $code >= 4000 => self::OBSERVED,
            $code >= 2000 => self::REJECTED,
            default => self::ERROR,
        };
    }
}
