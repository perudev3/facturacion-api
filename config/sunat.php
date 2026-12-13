<?php

/*
|--------------------------------------------------------------------------
| Configuración SUNAT
|--------------------------------------------------------------------------
| Parámetros tributarios y catálogos oficiales (Anexo 8 - Catálogos de la
| R.S. 097-2012/SUNAT y modificatorias) usados para validar las peticiones
| y armar los comprobantes UBL 2.1.
*/

return [

    'igv' => (float) env('SUNAT_IGV', 18),          // porcentaje
    'icbper' => (float) env('SUNAT_ICBPER', 0.50),  // S/ por bolsa
    'timeout' => (int) env('SUNAT_TIMEOUT', 60),
    'send_mode' => env('SUNAT_SEND_MODE', 'sync'),   // sync | async | none
    'boletas_by_summary' => (bool) env('SUNAT_BOLETAS_BY_SUMMARY', false),

    // Monto a partir del cual una boleta exige identificar al cliente (DNI/CE/etc.)
    'boleta_identify_amount' => 700,

    // Plazo máximo (días calendario) para comunicar bajas y resúmenes
    'max_days_voided' => 7,
    'max_days_summary' => 7,

    'storage_path' => 'sunat',

    'gre' => [
        'beta' => [
            'auth' => env('SUNAT_GRE_BETA_AUTH', 'https://gre-test.nubefact.com/v1'),
            'cpe' => env('SUNAT_GRE_BETA_CPE', 'https://gre-test.nubefact.com/v1'),
            // Credenciales de prueba publicadas por Greenter para el entorno de pruebas GRE
            'client_id' => 'test-85e5b0ae-255c-4891-a595-0b98c65c9854',
            'client_secret' => 'test-Hty/M6QshYvPgItX2P0+Kw==',
        ],
        'production' => [
            'auth' => env('SUNAT_GRE_PROD_AUTH', 'https://api-seguridad.sunat.gob.pe/v1'),
            'cpe' => env('SUNAT_GRE_PROD_CPE', 'https://api-cpe.sunat.gob.pe/v1'),
        ],
    ],

    'catalogs' => [

        // Catálogo 01 - Tipo de documento
        'document_types' => [
            '01' => 'FACTURA',
            '03' => 'BOLETA DE VENTA',
            '07' => 'NOTA DE CRÉDITO',
            '08' => 'NOTA DE DÉBITO',
            '09' => 'GUÍA DE REMISIÓN REMITENTE',
            'RC' => 'RESUMEN DIARIO DE BOLETAS',
            'RA' => 'COMUNICACIÓN DE BAJA',
        ],

        // Catálogo 06 - Documento de identidad
        'identity_document_types' => [
            '0' => 'DOC.TRIB.NO.DOM.SIN.RUC',
            '1' => 'DNI',
            '4' => 'CARNET DE EXTRANJERÍA',
            '6' => 'RUC',
            '7' => 'PASAPORTE',
            'A' => 'CÉDULA DIPLOMÁTICA DE IDENTIDAD',
            'B' => 'DOC.IDENT.PAIS.RESIDENCIA-NO.D',
            '-' => 'VARIOS - VENTAS MENORES A S/.700.00 Y OTROS',
        ],

        // Catálogo 07 - Tipo de afectación del IGV
        'igv_affectation_types' => [
            '10' => 'Gravado - Operación Onerosa',
            '11' => 'Gravado - Retiro por premio',
            '12' => 'Gravado - Retiro por donación',
            '13' => 'Gravado - Retiro',
            '14' => 'Gravado - Retiro por publicidad',
            '15' => 'Gravado - Bonificaciones',
            '16' => 'Gravado - Retiro por entrega a trabajadores',
            '20' => 'Exonerado - Operación Onerosa',
            '21' => 'Exonerado - Transferencia gratuita',
            '30' => 'Inafecto - Operación Onerosa',
            '31' => 'Inafecto - Retiro por Bonificación',
            '32' => 'Inafecto - Retiro',
            '33' => 'Inafecto - Retiro por Muestras Médicas',
            '34' => 'Inafecto - Retiro por Convenio Colectivo',
            '35' => 'Inafecto - Retiro por premio',
            '36' => 'Inafecto - Retiro por publicidad',
            '37' => 'Inafecto - Transferencia gratuita',
            '40' => 'Exportación de Bienes o Servicios',
        ],

        // Catálogo 09 - Motivos de nota de crédito
        'credit_note_reasons' => [
            '01' => 'Anulación de la operación',
            '02' => 'Anulación por error en el RUC',
            '03' => 'Corrección por error en la descripción',
            '04' => 'Descuento global',
            '05' => 'Descuento por ítem',
            '06' => 'Devolución total',
            '07' => 'Devolución por ítem',
            '08' => 'Bonificación',
            '09' => 'Disminución en el valor',
            '10' => 'Otros Conceptos',
            '11' => 'Ajustes de operaciones de exportación',
            '12' => 'Ajustes afectos al IVAP',
            '13' => 'Corrección del monto neto pendiente de pago y/o fechas de vencimiento',
        ],

        // Catálogo 10 - Motivos de nota de débito
        'debit_note_reasons' => [
            '01' => 'Intereses por mora',
            '02' => 'Aumento en el valor',
            '03' => 'Penalidades/ otros conceptos',
            '11' => 'Ajustes de operaciones de exportación',
            '12' => 'Ajustes afectos al IVAP',
        ],

        // Catálogo 51 - Tipo de operación (los más usados)
        'operation_types' => [
            '0101' => 'Venta interna',
            '0102' => 'Venta Interna – Anticipos',
            '0104' => 'Venta Interna – Itinerante',
            '0112' => 'Venta Interna - Sustenta Gastos Deducibles Persona Natural',
            '0200' => 'Exportación de Bienes',
            '0401' => 'Ventas no domiciliados que no califican como exportación',
            '1001' => 'Operación Sujeta a Detracción',
            '2001' => 'Operación Sujeta a Percepción',
        ],

        // Catálogo 03 - Unidades de medida (selección frecuente, UN/ECE rec 20)
        'units' => [
            'NIU' => 'UNIDAD (BIENES)',
            'ZZ' => 'UNIDAD (SERVICIOS)',
            'KGM' => 'KILOGRAMO',
            'GRM' => 'GRAMO',
            'TNE' => 'TONELADA',
            'LTR' => 'LITRO',
            'MTR' => 'METRO',
            'MTK' => 'METRO CUADRADO',
            'MTQ' => 'METRO CÚBICO',
            'BX' => 'CAJA',
            'PK' => 'PAQUETE',
            'BG' => 'BOLSA',
            'DZN' => 'DOCENA',
            'GLL' => 'GALÓN',
            'HUR' => 'HORA',
            'DAY' => 'DÍA',
            'MON' => 'MES',
            'SET' => 'JUEGO',
            'PR' => 'PAR',
            'CEN' => 'CIENTO',
            'MIL' => 'MILLAR',
            'BLL' => 'BARRIL',
            'CA' => 'LATA',
            'BO' => 'BOTELLA',
        ],

        'currencies' => [
            'PEN' => 'SOLES',
            'USD' => 'DÓLARES AMERICANOS',
            'EUR' => 'EUROS',
        ],

        // Catálogo 59 - Medios de pago (para detracciones)
        'payment_methods' => [
            '001' => 'Depósito en cuenta',
            '003' => 'Transferencia de fondos',
            '005' => 'Tarjeta de débito',
            '006' => 'Tarjeta de crédito',
            '008' => 'Efectivo',
        ],

        // Catálogo 54 - Bienes y servicios sujetos a detracción (selección)
        'detraction_codes' => [
            '001' => 'Azúcar y melaza de caña',
            '004' => 'Recursos hidrobiológicos',
            '012' => 'Intermediación laboral y tercerización',
            '019' => 'Arrendamiento de bienes muebles',
            '020' => 'Mantenimiento y reparación de bienes muebles',
            '021' => 'Movimiento de carga',
            '022' => 'Otros servicios empresariales',
            '025' => 'Fabricación de bienes por encargo',
            '026' => 'Servicio de transporte de personas',
            '027' => 'Servicio de transporte de bienes',
            '030' => 'Contratos de construcción',
            '037' => 'Demás servicios gravados con el IGV',
        ],

        // Catálogo 20 - Motivos de traslado (GRE)
        'transfer_reasons' => [
            '01' => 'Venta',
            '02' => 'Compra',
            '04' => 'Traslado entre establecimientos de la misma empresa',
            '08' => 'Importación',
            '09' => 'Exportación',
            '13' => 'Otros',
            '14' => 'Venta sujeta a confirmación del comprador',
            '18' => 'Traslado emisor itinerante CP',
            '19' => 'Traslado a zona primaria',
        ],

        // Catálogo 18 - Modalidad de transporte
        'transport_modes' => [
            '01' => 'Transporte público',
            '02' => 'Transporte privado',
        ],

        // Catálogo 19 - Estado del ítem en resumen diario
        'summary_status' => [
            '1' => 'Adicionar',
            '2' => 'Modificar',
            '3' => 'Anulado',
        ],
    ],
];
