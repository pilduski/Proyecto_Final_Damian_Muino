<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Motorbike */
class MotorbikeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'model' => $this->model,
            'manufactured_at' => optional($this->manufactured_at)->toDateString(),
            'photo_url' => $this->photo_url,
            'is_broken' => (bool) $this->is_broken,
            'observations' => $this->observations,
        ];
    }
}
