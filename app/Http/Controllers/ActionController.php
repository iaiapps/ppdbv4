<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class ActionController extends Controller
{
    // Function aktifkan akun
    public function activated(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['id']);
        $user->syncRoles('akun_aktif');
        return redirect()->route('user.index');
    }

    // Function terima
    public function accepted(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['id']);
        $user->syncRoles('akun_diterima');
        return $this->respondAction($request, $user, 'student.index');
    }

    // Function terima dengan catatan
    public function acceptedWithNote(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['id']);
        $user->syncRoles('akun_diterima_catatan');
        return $this->respondAction($request, $user, 'student.index');
    }

    // Function tolak
    public function rejected(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['id']);
        $user->syncRoles('akun_ditolak');
        return $this->respondAction($request, $user, 'student.index');
    }

    // Function undur diri
    public function retire(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['id']);
        $user->syncRoles('akun_mengundurkan_diri');
        return $this->respondAction($request, $user, 'student.index');
    }

    // Response untuk aksi dari halaman Students (AJAX atau redirect biasa)
    private function respondAction(Request $request, User $user, string $route)
    {
        if ($request->expectsJson()) {
            $user->unsetRelation('roles');

            return response()->json([
                'success' => true,
                'label' => $user->status_label,
            ]);
        }

        return redirect()->route($route);
    }

    // Function menonaktifkan akun
    public function notactive(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['id']);
        $user->syncRoles('akun_nonaktif');
        return redirect()->route('user.index');
    }
}
