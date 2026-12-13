<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas programadas. En el servidor agrega al cron:
| * * * * * cd /ruta/proyecto && php artisan schedule:run >> /dev/null 2>&1
*/

// Reintenta cada 10 minutos los comprobantes que quedaron con error de comunicación
Schedule::command('sunat:send-pending')->everyTenMinutes()->withoutOverlapping();

// Consulta los tickets (resúmenes, bajas, guías) que siguen en proceso
Schedule::command('sunat:check-tickets')->everyFiveMinutes()->withoutOverlapping();

// Resumen diario automático de las boletas del día anterior (si trabajas por resumen)
Schedule::command('sunat:daily-summary')->dailyAt('01:00')->withoutOverlapping();

// Aviso de certificados por vencer
Schedule::command('sunat:certificates-expiring')->dailyAt('08:00');
