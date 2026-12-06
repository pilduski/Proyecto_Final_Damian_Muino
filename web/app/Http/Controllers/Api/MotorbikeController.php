<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Resources\MotorbikeResource;
use App\Models\Motorbike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MotorbikeController extends Controller
{
    use ApiResponses;

    /** GET /api/motorbikes — lista de motos. ?only_operational=1 filtra las operativas. */
    public function index(Request $request): JsonResponse
    {
        $motorbikes = Motorbike::query()
            ->when($request->boolean('only_operational'), fn ($q) => $q->operational())
            ->orderBy('name')
            ->get();

        return $this->ok(MotorbikeResource::collection($motorbikes));
    }

    /** GET /api/motorbikes/{motorbike} */
    public function show(Motorbike $motorbike): JsonResponse
    {
        return $this->ok(new MotorbikeResource($motorbike));
    }
}
