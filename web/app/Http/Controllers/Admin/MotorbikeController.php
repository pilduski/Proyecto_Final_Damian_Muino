<?php

namespace App\Http\Controllers\Admin;

use App\Http\Concerns\ResolvesMotorbikePhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMotorbikeRequest;
use App\Http\Requests\UpdateMotorbikeRequest;
use App\Models\Motorbike;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * CRUD de motos para el administrador (web).
 */
class MotorbikeController extends Controller
{
    use ResolvesMotorbikePhoto;

    public function index(): View
    {
        $motorbikes = Motorbike::orderBy('name')->paginate(15);

        return view('admin.motorbikes.index', compact('motorbikes'));
    }

    public function create(): View
    {
        return view('admin.motorbikes.create');
    }

    public function store(StoreMotorbikeRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['photo', 'photo_url']);
        $data['is_broken'] = $request->boolean('is_broken');
        $data['photo'] = $this->resolvePhotoValue($request);

        Motorbike::create($data);

        return redirect()->route('admin.motos.index')->with('status', 'Moto creada correctamente.');
    }

    public function edit(Motorbike $moto): View
    {
        return view('admin.motorbikes.edit', ['motorbike' => $moto]);
    }

    public function update(UpdateMotorbikeRequest $request, Motorbike $moto): RedirectResponse
    {
        $data = $request->safe()->except(['photo', 'photo_url']);
        $data['is_broken'] = $request->boolean('is_broken');
        $data['photo'] = $this->resolvePhotoValue($request, $moto);

        $moto->update($data);

        return redirect()->route('admin.motos.index')->with('status', 'Moto actualizada correctamente.');
    }

    public function destroy(Motorbike $moto): RedirectResponse
    {
        $moto->delete();

        return redirect()->route('admin.motos.index')->with('status', 'Moto eliminada.');
    }
}
