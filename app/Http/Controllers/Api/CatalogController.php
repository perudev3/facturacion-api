<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

/** Catálogos SUNAT para que los clientes armen sus formularios. */
class CatalogController extends Controller
{
    public function index()
    {
        return $this->ok(array_keys(config('sunat.catalogs')));
    }

    public function show(string $name)
    {
        $catalog = config("sunat.catalogs.{$name}");
        abort_unless(is_array($catalog), 404, 'Catálogo no encontrado.');

        return $this->ok(collect($catalog)->map(fn ($label, $code) => ['codigo' => (string) $code, 'descripcion' => $label])->values());
    }
}
