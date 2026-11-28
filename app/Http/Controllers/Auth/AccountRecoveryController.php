<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountRecoveryController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/AccountRecovery');
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|min:3',
        ]);

        $users = User::where('name', 'like', '%' . $validated['name'] . '%')
            ->select('id', 'name', 'email')
            ->limit(5)
            ->get()
            ->map(function ($u) {
                // Masking email for privacy: a***i@domain.com
                $parts = explode('@', $u->email);
                $name = $parts[0];
                $domain = $parts[1] ?? '';
                $masked = substr($name, 0, 1) . str_repeat('*', max(3, strlen($name) - 2)) . substr($name, -1);
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'masked_email' => $masked . '@' . $domain,
                ];
            });

        return response()->json([
            'status' => 'success',
            'results' => $users,
        ]);
    }
}

