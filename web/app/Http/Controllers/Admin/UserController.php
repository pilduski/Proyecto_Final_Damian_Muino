<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserPasswordRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de usuarios para el administrador (panel web).
 *
 * Salvaguardas críticas:
 *  - Un admin NO puede operar sobre su propia cuenta (bloquear, degradar, borrar)
 *    para evitar quedarse fuera. Edita datos básicos sí, pero no rol ni estado.
 *  - El último admin del sistema NO puede ser degradado ni eliminado.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->orderBy('name');

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = $request->input('role')) {
            if (in_array($role, ['admin', 'user'], true)) {
                $query->where('role', $role);
            }
        }

        if ($status = $request->input('status')) {
            if ($status === 'blocked') {
                $query->where('is_blocked', true);
            } elseif ($status === 'active') {
                $query->where('is_blocked', false);
            }
        }

        $users = $query->withCount('reservations')->paginate(15)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $request->only(['q', 'role', 'status']),
        ]);
    }

    public function edit(User $usuario): View
    {
        return view('admin.users.edit', ['user' => $usuario]);
    }

    public function update(UpdateUserRequest $request, User $usuario): RedirectResponse
    {
        $data = $request->validated();

        // Salvaguarda: si pretende degradar a un admin, comprobar que no sea el último.
        if ($usuario->isAdmin() && $data['role'] === 'user' && $this->isLastAdmin($usuario)) {
            return back()->withInput()->withErrors([
                'role' => 'No puedes degradar al último administrador del sistema.',
            ]);
        }

        // Salvaguarda: el admin actual no puede cambiarse el rol a sí mismo.
        if ($usuario->id === $request->user()->id && $data['role'] !== 'admin') {
            return back()->withInput()->withErrors([
                'role' => 'No puedes cambiar tu propio rol. Pide a otro administrador que lo haga.',
            ]);
        }

        $usuario->update($data);

        return redirect()->route('admin.usuarios.edit', $usuario)
            ->with('status', 'Datos del usuario actualizados.');
    }

    public function updatePassword(UpdateUserPasswordRequest $request, User $usuario): RedirectResponse
    {
        $usuario->update(['password' => $request->input('password')]);

        return redirect()->route('admin.usuarios.edit', $usuario)
            ->with('status', "Contraseña de {$usuario->name} cambiada correctamente.");
    }

    public function block(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->id === $request->user()->id) {
            return back()->withErrors(['block' => 'No puedes bloquearte a ti mismo.']);
        }

        if ($usuario->isAdmin() && $this->isLastAdmin($usuario)) {
            return back()->withErrors(['block' => 'No puedes bloquear al último administrador.']);
        }

        $usuario->update([
            'is_blocked' => true,
            'blocked_at' => now(),
        ]);

        // Invalidar todas sus sesiones activas en BD (driver "database").
        DB::table('sessions')->where('user_id', $usuario->id)->delete();

        return back()->with('status', "{$usuario->name} ha sido bloqueado. No podrá iniciar sesión.");
    }

    public function unblock(Request $request, User $usuario): RedirectResponse
    {
        $usuario->update([
            'is_blocked' => false,
            'blocked_at' => null,
        ]);

        return back()->with('status', "{$usuario->name} ha sido desbloqueado.");
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->id === $request->user()->id) {
            return back()->withErrors(['destroy' => 'No puedes eliminar tu propia cuenta.']);
        }

        if ($usuario->isAdmin() && $this->isLastAdmin($usuario)) {
            return back()->withErrors(['destroy' => 'No puedes eliminar al último administrador.']);
        }

        $usuario->delete();

        return redirect()->route('admin.usuarios.index')
            ->with('status', "Usuario {$usuario->name} eliminado.");
    }

    /** ¿Este admin es el único admin que queda? */
    private function isLastAdmin(User $user): bool
    {
        return $user->isAdmin()
            && User::where('role', 'admin')->where('id', '!=', $user->id)->count() === 0;
    }
}
