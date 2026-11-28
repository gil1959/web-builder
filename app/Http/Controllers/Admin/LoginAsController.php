<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginAsController extends Controller
{
    public function loginAs(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();

        if (!$admin || !$admin->isAdmin()) {
            abort(403, 'Hanya administrator yang diizinkan menggunakan fitur Login As.');
        }

        if ($admin->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat melakukan Login As ke akun Anda sendiri.');
        }

        $request->session()->put('impersonator_admin_id', $admin->id);
        $request->session()->put('impersonator_admin_name', $admin->name);

        Auth::login($user);

        return redirect()->route('dashboard')->with('message', "Anda sekarang masuk sebagai {$user->name} ({$user->email}).");
    }

    public function returnToAdmin(Request $request): RedirectResponse
    {
        $adminId = $request->session()->get('impersonator_admin_id');

        if (!$adminId) {
            return redirect()->route('dashboard')->with('error', 'Sesi impersonasi administrator tidak ditemukan.');
        }

        $admin = User::find($adminId);
        if (!$admin || !$admin->isAdmin()) {
            $request->session()->forget(['impersonator_admin_id', 'impersonator_admin_name']);
            return redirect()->route('login');
        }

        $request->session()->forget(['impersonator_admin_id', 'impersonator_admin_name']);
        Auth::login($admin);

        return redirect()->route('admin.users.index')->with('message', "Anda telah kembali ke akun Administrator ({$admin->name}).");
    }
}
