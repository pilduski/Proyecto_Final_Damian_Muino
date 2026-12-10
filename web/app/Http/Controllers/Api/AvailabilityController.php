<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Resources\MotorbikeResource;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AvailabilityController extends Controller
{
    use ApiResponses;

    /**
     * GET /api/availability?date=YYYY-MM-DD&time=HH:MM
     * Motos libres, plazas y si el turno está lleno.
     */
    public function index(Request $request, AvailabilityService $availability): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'time' => ['required', Rule::in(config('motocross.slot_times'))],
        ]);

        $result = $availability->forSlot($validated['date'], $validated['time']);

        return $this->ok([
            'date' => $result['date'],
            'time' => $result['time'],
            'weekday_valid' => $result['weekday_valid'],
            'time_valid' => $result['time_valid'],
            'max_per_slot' => $result['max_per_slot'],
            'taken' => $result['taken'],
            'free_slots' => $result['free_slots'],
            'is_full' => $result['is_full'],
            'available_motorbikes' => MotorbikeResource::collection($result['available_motorbikes']),
        ]);
    }

    /** GET /api/calendar: ocupación de los próximos fines de semana. */
    public function calendar(AvailabilityService $availability): JsonResponse
    {
        return $this->ok($availability->calendar());
    }
}
