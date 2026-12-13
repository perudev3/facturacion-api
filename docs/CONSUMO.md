# Cómo consumen la API tus aplicaciones

La API es HTTP + JSON. Cada aplicación (web, móvil, POS, ERP) usa **su propio token de empresa**:

```
Authorization: Bearer 12|xxxxxxxxxxxxxxxx
Accept: application/json
```

Crea un token por aplicación (`POST /api/companies/{id}/tokens`) y revócalo si se compromete. **Nunca pongas el token dentro de una app móvil o de un frontend público**: cualquiera podría extraerlo y emitir comprobantes a nombre de tu cliente. El token vive en el **backend** de cada aplicación; el frontend llama a tu backend y este llama a la API de facturación.

```
App Quasar/Vue ──► Backend Laravel de la app ──► API de Facturación ──► SUNAT
   (sin token)        (guarda el token en .env)
```

## 1. Desde un backend Laravel (lo recomendado)

`.env` del sistema cliente:
```env
FE_API_URL=https://api.tudominio.com/api/v1
FE_API_TOKEN=12|xxxxxxxx
```

`config/services.php`:
```php
'facturacion' => ['url' => env('FE_API_URL'), 'token' => env('FE_API_TOKEN')],
```

Servicio:
```php
use Illuminate\Support\Facades\Http;

class Facturacion
{
    private function http()
    {
        return Http::withToken(config('services.facturacion.token'))
            ->acceptJson()->timeout(90)->baseUrl(config('services.facturacion.url'));
    }

    public function emitirBoleta(Venta $venta): array
    {
        $res = $this->http()->post('/receipts', [
            'serie' => 'B001',
            'external_id' => (string) $venta->id,   // para cruzar con tu venta
            'cliente' => $venta->cliente_dni
                ? ['tipo_doc' => '1', 'num_doc' => $venta->cliente_dni, 'razon_social' => $venta->cliente_nombre]
                : null,
            'items' => $venta->detalles->map(fn ($d) => [
                'codigo' => $d->producto->codigo,
                'descripcion' => $d->producto->nombre,
                'cantidad' => $d->cantidad,
                'precio_unitario' => $d->precio,     // con IGV
            ])->all(),
        ]);

        if ($res->status() === 422) {
            throw new \DomainException($res->json('message').' '.json_encode($res->json('errors')));
        }

        $doc = $res->json('data');
        $venta->update([
            'cpe_id' => $doc['id'], 'cpe_numero' => $doc['numero'],
            'cpe_estado' => $doc['estado'], 'cpe_pdf' => $doc['enlaces']['pdf_ticket'],
        ]);

        return $doc;
    }
}
```

Para mostrar el PDF al usuario sin exponer el token, haz un endpoint en tu backend que pida el PDF a la API y lo devuelva:
```php
public function pdf(Venta $venta)
{
    $pdf = Http::withToken(config('services.facturacion.token'))
        ->get(config('services.facturacion.url')."/documents/{$venta->cpe_id}/pdf", ['formato' => 'ticket']);
    return response($pdf->body(), 200, ['Content-Type' => 'application/pdf']);
}
```

## 2. Desde Vue / Quasar / Capacitor

Tu app llama a **tu backend**, no a la API de facturación directamente:
```js
// POST a tu propio backend, que usa el token guardado en su .env
const { data } = await api.post(`/ventas/${ventaId}/emitir-comprobante`)
// data.estado === 'accepted' -> mostrar PDF
window.open(`${API}/ventas/${ventaId}/comprobante.pdf`, '_blank')
```

Si de verdad necesitas llamar directo desde una app interna (por ejemplo un POS que solo usa tu equipo), usa un token propio de esa caja, activa HTTPS, y limita el acceso por IP/firewall donde sea posible.

## 3. Cualquier otro sistema (curl, Python, Node)

```bash
curl -X POST https://api.tudominio.com/api/v1/receipts \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"serie":"B001","items":[{"descripcion":"Gaseosa","cantidad":1,"precio_unitario":3.5}]}'
```

## Buenas prácticas

- **Guarda el `id` y el `numero`** que devuelve la API en tu base de datos, junto con `estado`.
- **Usa `external_id`** con el id de tu venta: así puedes buscarla luego con `GET /v1/documents?external_id=...` y evitas emitir dos veces si tu app reintenta.
- **Revisa `data.estado`**:
  - `accepted` / `observed`: válido, imprime.
  - `error`: se guardó y se firmó pero SUNAT no respondió. No emitas otro: reintenta con `POST /v1/documents/{id}/send` (o deja que el cron `sunat:send-pending` lo haga).
  - `rejected`: SUNAT lo rechazó. Corrige los datos y emite uno nuevo (nuevo número).
- **Timeout alto (60–90 s)** al llamar, porque en modo `sync` la respuesta espera a SUNAT. Si tu app necesita respuesta inmediata, envía `"envio": "async"` y consulta el estado después.
- **Una serie por caja/punto de venta** (F001, F002...) evita bloqueos cuando varias cajas emiten a la vez.
- **Documentación interactiva:** `https://api.tudominio.com/docs`.
