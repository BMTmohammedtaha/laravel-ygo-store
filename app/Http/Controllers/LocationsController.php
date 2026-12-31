<?php

namespace App\Http\Controllers;

use App\Models\Baladiya;
use App\Models\Wilaya;
use Illuminate\Http\JsonResponse;

class LocationsController extends Controller
{
    public function wilayas(): JsonResponse
    {
        return response()->json([
            'data' => Wilaya::query()
                ->orderBy('code')
                ->get(['id', 'code', 'name_fr', 'name_ar']),
        ]);
    }

    public function baladiyas(Wilaya $wilaya): JsonResponse
    {
        return response()->json([
            'data' => Baladiya::query()
                ->where('wilaya_id', $wilaya->id)
                ->orderBy('name_fr')
                ->get(['id', 'code', 'name_fr', 'name_ar']),
        ]);
    }
}
