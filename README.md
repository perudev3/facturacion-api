# API de Facturación Electrónica SUNAT (Laravel 12 + Greenter)

API REST **multiempresa** para emitir comprobantes electrónicos en Perú (UBL 2.1). La pueden consumir POS, webs, apps móviles (Quasar/Capacitor), ERPs o cualquier sistema que haga HTTP + JSON.

| Comprobante | Código | Canal SUNAT |
|---|---|---|
| Factura | 01 | SOAP `sendBill` (CDR inmediato) |
| Boleta de venta | 03 | `sendBill` individual o Resumen Diario |
| Nota de crédito | 07 | `sendBill` / Resumen Diario (si afecta boleta) |
| Nota de débito | 08 | `sendBill` / Resumen Diario (si afecta boleta) |
| Guía de remisión remitente | 09 | API REST GRE 2022 (ticket) |
| Resumen diario de boletas | RC | `sendSummary` (ticket) |
| Comunicación de baja | RA | `sendSummary` (ticket) |

**Incluye:** cálculo de impuestos con las reglas de redondeo de SUNAT (gravado, exonerado, inafecto, exportación, gratuitos, ICBPER y descuentos por ítem), importe en letras (leyenda 1000), forma de pago contado/crédito con cuotas, detracciones (SPOT), firma digital, almacenamiento de XML y CDR, PDF A4 y ticket de 80 mm con QR y hash, reintentos automáticos, colas y tareas programadas.

---

## 1. Requisitos

- PHP 8.2+ con extensiones `soap`, `openssl`, `dom`, `zip`, `gd`, `mbstring`
- Composer 2
- MySQL 8 / MariaDB 10.6 (o SQLite para pruebas)

```bash
# Ubuntu / Debian
sudo apt install php8.3-soap php8.3-xml php8.3-zip php8.3-gd php8.3-mbstring php8.3-mysql
```

## Documentación adicional

- **Swagger / OpenAPI:** `/docs` (archivo fuente: `docs/openapi.yaml`)
- Cómo consumirla desde tus apps: `docs/CONSUMO.md`
- Despliegue en hosting: `docs/DEPLOY.md`

## 2. Instalación

```bash
composer install
php artisan sunat:install
php artisan serve
```

`sunat:install` te pregunta el motor (MySQL, MariaDB, PostgreSQL o SQLite), el **nombre de la base de datos**, el servidor, el puerto, el usuario y la contraseña. Luego:

1. crea la base de datos si no existe (utf8mb4 en MySQL);
2. guarda los datos en `.env` (crea el `.env` si falta);
3. genera `APP_KEY` si está vacía;
4. migra las tablas, crea la empresa demo y su certificado de prueba.

Sin preguntas (útil en scripts o despliegues):

```bash
php artisan sunat:install --db=mi_facturacion --user=root --password=secreto
php artisan sunat:install --connection=pgsql --host=10.0.0.5 --port=5432 --db=facturas_prod --user=postgres --password=secreto --no-seed
php artisan sunat:install --db=mi_facturacion --fresh     # borra y recrea todas las tablas
```

Opciones: `--connection`, `--host`, `--port`, `--db`, `--user`, `--password`, `--fresh`, `--no-seed`, `--no-demo-cert`.

El seeder imprime el **token de empresa**. Con él ya puedes emitir:

```bash
curl -X POST http://localhost:8000/api/v1/invoices \
  -H "Authorization: Bearer TU_TOKEN" -H "Content-Type: application/json" \
  -d '{"serie":"F001","cliente":{"tipo_doc":"6","num_doc":"20100047218","razon_social":"BANCO DE CREDITO DEL PERU"},
       "items":[{"codigo":"P001","descripcion":"Laptop","cantidad":2,"precio_unitario":59}]}'
```

En beta SUNAT responde con un CDR real (código `0` = aceptado).

### Colas y tareas programadas (producción)

```bash
php artisan queue:work --tries=5          # con QUEUE_CONNECTION=database y SUNAT_SEND_MODE=async
* * * * * cd /ruta/proyecto && php artisan schedule:run >> /dev/null 2>&1   # crontab
```

| Comando | Frecuencia | Qué hace |
|---|---|---|
| `sunat:send-pending` | cada 10 min | Reenvía comprobantes con error de comunicación |
| `sunat:check-tickets` | cada 5 min | Consulta tickets de resúmenes, bajas y guías |
| `sunat:daily-summary` | 01:00 | Resumen de boletas del día anterior (si `SUNAT_BOLETAS_BY_SUMMARY=true`) |
| `sunat:certificates-expiring` | 08:00 | Avisa certificados por vencer |

---

## 3. Arquitectura

```
app/
├── Enums/                 DocumentType, DocumentStatus (interpreta códigos SUNAT), Environment
├── Http/
│   ├── Controllers/Api/   Panel (empresas, certificados, series, tokens) y API v1 de emisión
│   ├── Middleware/        EnsureCompanyToken / EnsureUserToken
│   ├── Requests/          Validación por tipo de comprobante (catálogos, RUC módulo 11, DNI...)
│   └── Resources/         Respuestas JSON uniformes
├── Jobs/                  SendDocumentToSunat (reintentos con backoff), CheckTicketStatus
├── Models/                Company (tokenable), Branch, Series, Document, Despatch, Summary, Voided...
├── Rules/                 Ruc, IdentityDocument
└── Services/
    ├── Billing/           Lógica de negocio: TaxCalculator, AmountInWords, DocumentService,
    │                      SummaryService, VoidedService, DespatchService, SeriesResolver
    ├── Sunat/             Integración Greenter: GreenterFactory, SunatService, ResponseParser,
    │   └── Builders/      Eloquent → modelos Greenter (Invoice, Note, Despatch, Summary, Voided)
    └── Pdf/               Representación impresa (dompdf + QR)
config/sunat.php           IGV, ICBPER, plazos, endpoints y catálogos SUNAT
```

**Decisiones clave**

- **Dos tipos de token (Sanctum).** El *usuario del panel* administra sus empresas; cada *empresa* emite tokens para sus sistemas (un token por POS, app o ERP, revocables por separado). Un token de empresa solo ve sus propios comprobantes.
- **Correlativos sin saltos.** La serie se bloquea con `SELECT ... FOR UPDATE` y el XML se firma dentro de la misma transacción: si la firma falla, el número no se consume.
- **El cliente de la API envía lo mínimo.** Basta `precio_unitario` (con IGV) o `valor_unitario` (sin IGV); la API calcula valor de venta, IGV, ICBPER, totales y leyendas.
- **Estados según el manual de SUNAT:** excepción 0100–1999 → `error` (reintentable); 2000–3999 → `rejected` (no se reenvía, se emite otro número); CDR 0 → `accepted`; CDR ≥ 4000 → `observed` (válido).
- **Credenciales cifradas.** Certificado, clave SOL y secretos GRE se guardan con el cast `encrypted` (APP_KEY). El .pfx original no se conserva.
- **Archivos legales.** XML firmados y CDR en `storage/app/private/sunat/{ruc}/`. Respáldalos: SUNAT exige conservarlos.

---

## 4. Endpoints

Todas las respuestas son JSON `{ success, message, data }`. Errores de validación: HTTP 422 con `errors`.

### Panel (token de usuario)

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/api/auth/register` · `/api/auth/login` | Obtiene token de usuario |
| GET/POST | `/api/companies` | Lista / crea empresa (crea el establecimiento 0000) |
| GET/PUT/DELETE | `/api/companies/{id}` | Ver / actualizar (entorno, clave SOL, GRE) / eliminar |
| POST | `/api/companies/{id}/certificate` | Sube `.pfx`/`.p12` + `password`, o `.pem` (multipart) |
| POST | `/api/companies/{id}/logo` | Logo para el PDF |
| GET/POST/PUT/DELETE | `/api/companies/{id}/branches` | Establecimientos anexos |
| GET/POST/PUT | `/api/companies/{id}/series` | Series por tipo (`correlativo` = último emitido, útil al migrar) |
| GET/POST/DELETE | `/api/companies/{id}/tokens` | Tokens de integración |
| GET | `/api/catalogs/{nombre}` | Catálogos SUNAT (público) |

### Emisión v1 (token de empresa)

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/api/v1/invoices` | Factura |
| POST | `/api/v1/receipts` | Boleta |
| POST | `/api/v1/credit-notes` | Nota de crédito |
| POST | `/api/v1/debit-notes` | Nota de débito |
| GET | `/api/v1/documents` | Filtros: `tipo, estado, serie, desde, hasta, cliente, external_id` |
| GET | `/api/v1/documents/{id}` | Detalle |
| GET | `/api/v1/documents/find/{tipo}/{F001-25}` | Buscar por número |
| GET | `/api/v1/documents/{id}/xml` · `/cdr` · `/pdf?formato=a4\|ticket` | Archivos |
| POST | `/api/v1/documents/{id}/send` | Reenviar (solo si quedó en error) |
| POST | `/api/v1/documents/{id}/void` | Anular (`motivo`): RA para facturas, RC estado 3 para boletas |
| POST | `/api/v1/documents/{id}/consult-cdr` | Recuperar CDR (producción) |
| POST/GET | `/api/v1/summaries` · `/{id}/status` | Resumen diario (`fecha`) |
| POST/GET | `/api/v1/voided` · `/{id}/status` | Baja de varios documentos |
| POST/GET | `/api/v1/despatches` · `/{id}/status` · `/{id}/pdf` | Guías de remisión |
| GET | `/api/v1/company` | Datos y series de la empresa del token |

Parámetro opcional en toda emisión: `"envio": "sync" | "async" | "none"` (por defecto `SUNAT_SEND_MODE`).

---

## 5. Ejemplos de payload

### Factura al crédito con detracción, ítem gratuito y bolsa (ICBPER)

```json
{
  "serie": "F001",
  "fecha_emision": "2026-12-10",
  "moneda": "PEN",
  "external_id": "VENTA-1050",
  "cliente": { "tipo_doc": "6", "num_doc": "20100047218", "razon_social": "BANCO DE CREDITO DEL PERU", "direccion": "AV. CENTENARIO 156, LIMA" },
  "forma_pago": {
    "tipo": "Credito",
    "cuotas": [
      { "monto": 1038.40, "fecha_pago": "2027-01-10" },
      { "monto": 1038.40, "fecha_pago": "2027-02-10" }
    ]
  },
  "detraccion": { "codigo": "037", "porcentaje": 12, "cuenta_banco": "00-000-123456", "medio_pago": "001" },
  "guias": [ { "tipo": "09", "numero": "T001-15" } ],
  "items": [
    { "codigo": "SRV01", "descripcion": "Servicio de mantenimiento", "unidad": "ZZ", "cantidad": 1, "valor_unitario": 2000 },
    { "codigo": "OBS01", "descripcion": "Llavero de regalo", "cantidad": 1, "valor_unitario": 5, "tipo_afectacion": "13" }
  ],
  "observaciones": "Orden de compra 4500123"
}
```
Total 2 360.00 → detracción 12 % = 283.20 → monto neto pendiente 2 076.80. **Las cuotas deben sumar el neto pendiente**; si no cuadran, la API responde 422 indicando el monto exacto que espera.

### Boleta (cliente anónimo si es menor a S/ 700)

```json
{
  "serie": "B001",
  "items": [
    { "descripcion": "Gaseosa 500ml", "cantidad": 3, "precio_unitario": 3.50 },
    { "descripcion": "Bolsa plástica", "cantidad": 1, "precio_unitario": 0.10, "icbper": true },
    { "descripcion": "Libro escolar", "cantidad": 1, "precio_unitario": 45, "tipo_afectacion": "20" }
  ]
}
```

### Nota de crédito (devolución por ítem)

```json
{
  "serie": "FC01",
  "documento_afectado": { "tipo": "01", "numero": "F001-25" },
  "motivo": { "codigo": "07", "descripcion": "DEVOLUCION DE 1 UNIDAD" },
  "cliente": { "tipo_doc": "6", "num_doc": "20100047218", "razon_social": "BANCO DE CREDITO DEL PERU" },
  "items": [ { "descripcion": "Laptop", "cantidad": 1, "precio_unitario": 59 } ]
}
```

### Guía de remisión (transporte privado)

```json
{
  "serie": "T001",
  "destinatario": { "tipo_doc": "6", "num_doc": "20100047218", "razon_social": "BANCO DE CREDITO DEL PERU" },
  "traslado": { "motivo": "01", "modalidad": "02", "fecha": "2026-12-11", "peso_total": 25.5, "unidad_peso": "KGM", "bultos": 2 },
  "partida": { "ubigeo": "200101", "direccion": "AV. GRAU 123, PIURA" },
  "llegada": { "ubigeo": "150101", "direccion": "AV. CENTENARIO 156, LIMA" },
  "vehiculo": { "placa": "ABC123" },
  "conductores": [ { "tipo_doc": "1", "num_doc": "44556677", "licencia": "Q44556677", "nombres": "JUAN", "apellidos": "PEREZ LOPEZ" } ],
  "items": [ { "codigo": "P001", "descripcion": "Laptop", "unidad": "NIU", "cantidad": 2 } ]
}
```

### Respuesta típica

```json
{
  "success": true,
  "message": "Comprobante emitido y aceptado por SUNAT.",
  "data": {
    "id": "9d7c...uuid",
    "numero": "F001-1",
    "totales": { "op_gravadas": 100.0, "igv": 18.0, "total": 118.0 },
    "estado": "accepted",
    "sunat": { "codigo": "0", "descripcion": "La Factura numero F001-1, ha sido aceptada", "observaciones": [] },
    "hash": "8Xg1...=",
    "qr": "20000000001|01|F001|1|18.00|118.00|2026-12-10|6|20100047218|8Xg1...=|",
    "enlaces": { "xml": "...", "cdr": "...", "pdf_a4": "...", "pdf_ticket": "..." }
  }
}
```

---

## 6. Paso a producción

1. Certificado digital real (.pfx) de una entidad acreditada ante INDECOPI, o el certificado gratuito de SUNAT.
2. Usuario SOL **secundario** con perfil de emisión electrónica.
3. Para guías: genera `client_id` y `client_secret` en SUNAT Operaciones en Línea → Credenciales API.
4. `PUT /api/companies/{id}` con `environment: production`, `sol_user`, `sol_pass`, `gre_client_id`, `gre_client_secret`.
5. Sube el certificado y crea series **nuevas** (no reutilices las de pruebas).
6. Activa la cola y el cron.

**Plazos SUNAT a tener en cuenta:** facturas y notas hasta 3 días calendario; resúmenes de boletas y comunicaciones de baja hasta 7 días (la API valida estos plazos).

## 7. Pruebas

```bash
php artisan test
```
Los tests de flujo generan y firman XML reales con Greenter y un certificado autofirmado, sin conectarse a SUNAT.

## 8. Notas

- Las credenciales GRE de prueba en `config/sunat.php` son las que publica Greenter para su entorno de pruebas. Si cambian, actualízalas ahí.
- Un `.pfx` con cifrado antiguo (RC2) puede fallar con OpenSSL 3. Conviértelo con `openssl pkcs12 -in cert.pfx -nodes -legacy -out cert.pem` y sube el `.pem`.
- Para la tasa reducida de restaurantes/hoteles (MYPE), envía `porcentaje_igv` por ítem.
