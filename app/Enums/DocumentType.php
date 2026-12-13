<?php

namespace App\Enums;

/**
 * Catálogo 01 de SUNAT - Tipos de comprobante soportados por la API.
 */
enum DocumentType: string
{
    case FACTURA = '01';
    case BOLETA = '03';
    case NOTA_CREDITO = '07';
    case NOTA_DEBITO = '08';
    case GUIA_REMISION = '09';

    public function label(): string
    {
        return match ($this) {
            self::FACTURA => 'FACTURA ELECTRÓNICA',
            self::BOLETA => 'BOLETA DE VENTA ELECTRÓNICA',
            self::NOTA_CREDITO => 'NOTA DE CRÉDITO ELECTRÓNICA',
            self::NOTA_DEBITO => 'NOTA DE DÉBITO ELECTRÓNICA',
            self::GUIA_REMISION => 'GUÍA DE REMISIÓN REMITENTE ELECTRÓNICA',
        };
    }

    public function isNote(): bool
    {
        return in_array($this, [self::NOTA_CREDITO, self::NOTA_DEBITO], true);
    }

    /**
     * Prefijo obligatorio de la serie: F (facturas y sus notas), B (boletas y sus notas), T (guías).
     */
    public function seriePrefix(?self $affected = null): string
    {
        return match ($this) {
            self::FACTURA => 'F',
            self::BOLETA => 'B',
            self::GUIA_REMISION => 'T',
            self::NOTA_CREDITO, self::NOTA_DEBITO => $affected === self::BOLETA ? 'B' : 'F',
        };
    }
}
