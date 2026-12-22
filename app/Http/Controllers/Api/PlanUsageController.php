<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Billing\PlanUsageService;
use Illuminate\Http\Request;

class PlanUsageController extends Controller
{
    public function show(Request $request, PlanUsageService $usage)
    {
        return $this->ok($usage->summary($request->user()->user));
    }
}
