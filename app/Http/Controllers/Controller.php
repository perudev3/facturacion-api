<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200)
    {
        return response()->json(array_filter([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], fn ($v) => $v !== null), $status);
    }
}
