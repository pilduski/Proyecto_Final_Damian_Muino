<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Concerns\ApiResponses;
use App\Http\Concerns\ResolvesMotorbikePhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMotorbikeRequest;
use App\Http\Requests\UpdateMotorbikeRequest;
use App\Http\Resources\MotorbikeResource;
use App\Models\Motorbike;
use Illuminate\Http\JsonResponse;

/**
 * Gestión de motos para administradores vía API (/api/admin/motorbikes).
 * El rol admin lo garantiza el middleware "admin" en las rutas.
 */
class MotorbikeController extends Controller
{
    use ApiResponses, ResolvesMotorbikePhoto;

    /** POST /api/admin/motorbikes */
    public function store(StoreMotorbikeRequest $request): JsonResponse
    {
        $data = $request->safe()->except(['photo', 'photo_url']);
        $data['is_broken'] = $request->boolean('is_broken');
        $data['photo'] = $this->resolvePhotoValue($request);

        $motorbike = Motorbike::create($data);

        return $this->ok(new MotorbikeResource($motorbike), 'Moto creada', 201);
    }

    /** PUT/PATCH /api/admin/motorbikes/{motorbike} */
    public function update(UpdateMotorbikeRequest $request, Motorbike $motorbike): JsonResponse
    {
        $data = $request->safe()->except(['photo', 'photo_url']);
        $data['is_broken'] = $request->boolean('is_broken');
        $data['photo'] = $this->resolvePhotoValue($request, $motorbike);

        $motorbike->update($data);

        return $this->ok(new MotorbikeResource($motorbike->fresh()), 'Moto actualizada');
    }

    /** DELETE /api/admin/motorbikes/{motorbike} */
    public function destroy(Motorbike $motorbike): JsonResponse
    {
        $motorbike->delete();

        return $this->ok(null, 'Moto eliminada');
    }
}
