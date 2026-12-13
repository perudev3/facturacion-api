<?php

// Solo se sobreescriben las claves necesarias; Laravel completa el resto con sus valores por defecto.
return [
    'name' => env('APP_NAME', 'Facturacion API'),
    'timezone' => env('APP_TIMEZONE', 'America/Lima'),
    'locale' => env('APP_LOCALE', 'es'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'es'),
    'faker_locale' => 'es_PE',
];
