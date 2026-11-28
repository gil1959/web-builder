<?php

namespace App\Http\Controllers;

use App\Services\ImageUploadService;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isAdminScope = $user->isAdmin() && !$request->session()->has('impersonator_admin_id');

        return Inertia::render('Profile/Index', [
            'isAdminScope' => $isAdminScope,
            'profileUser' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'address' => $user->address ?? '',
                'city' => $user->city ?? '',
                'bio' => $user->bio ?? '',
                'avatar_url' => $user->avatar_url,
                'role' => $user->role,
                'plan' => $user->plan,
                'pending_email' => $user->pending_email,
                'profile_otp_action' => $user->profile_otp_action,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:120',
            'bio' => 'nullable|string|max:500',
        ]);

        $user->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Data profil Anda berhasil diperbarui.',
            'user' => $user->fresh(),
        ]);
    }

    public function updateAvatar(Request $request, ImageUploadService $uploader): JsonResponse
    {
        $user = $request->user();

        if ($request->boolean('remove')) {
            $uploader->deleteImage($user->avatar_path);
            $user->update(['avatar_path' => null]);

            return response()->json([
                'status' => 'success',
                'message' => 'Foto profil berhasil dihapus.',
                'avatar_url' => $user->fresh()->avatar_url,
            ]);
        }

        $request->validate([
            'avatar' => 'required|image|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'avatar.required' => 'Pilih gambar foto profil terlebih dahulu.',
            'avatar.image' => 'Berkas harus berupa gambar yang valid.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $uploader->deleteImage($user->avatar_path);
        $path = $uploader->storeResizedCover($request->file('avatar'), 'avatars', 300, 300, 'avatar_' . $user->id);
        $user->update(['avatar_path' => $path]);

        return response()->json([
            'status' => 'success',
            'message' => 'Foto profil berhasil diperbarui.',
            'avatar_url' => $user->fresh()->avatar_url,
        ]);
    }

    public function requestEmailChange(Request $request, SiteSettingService $settings): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'new_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'current_password' => 'required|string',
        ], [
            'new_email.unique' => 'Alamat email baru tersebut sudah terdaftar pada akun lain.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kata sandi saat ini tidak sesuai.',
            ], 422);
        }

        if (strtolower($validated['new_email']) === strtolower($user->email)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Alamat email baru sama dengan alamat email saat ini.',
            ], 422);
        }

        $settings->applyRuntimeConfigs();
        $otp = $user->sendProfileOtp('email', strtolower($validated['new_email']), strtolower($validated['new_email']));

        $isLocalOrLog = config('app.env') !== 'production' || config('mail.default') === 'log';

        return response()->json([
            'status' => 'success',
            'message' => "Kode OTP 6 digit telah dikirimkan ke {$validated['new_email']}. Masukkan kode OTP untuk menyelesaikan perubahan email.",
            'dev_otp' => $isLocalOrLog ? $otp : null,
        ]);
    }

    public function verifyEmailChange(Request $request): JsonResponse
    {
        $request->validate([
            'otp' => 'required|string|size:6',
        ]);

        $user = $request->user();

        if (!$user->verifyProfileOtp($request->otp, 'email') || empty($user->pending_email)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
            ], 422);
        }

        $newEmail = $user->pending_email;
        $user->update([
            'email' => $newEmail,
            'email_verified_at' => now(),
        ]);
        $user->clearProfileOtp();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('message', "Alamat email berhasil diubah ke {$newEmail}. Silakan masuk kembali menggunakan email baru Anda.");

        return response()->json([
            'status' => 'success',
            'message' => 'Alamat email berhasil diperbarui. Anda akan diarahkan ke halaman login.',
            'redirect' => '/login',
        ]);
    }

    public function requestPasswordChange(Request $request, SiteSettingService $settings): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kata sandi saat ini tidak sesuai.',
            ], 422);
        }

        $request->session()->put('pending_new_password_hash', Hash::make($validated['new_password']));

        $settings->applyRuntimeConfigs();
        $otp = $user->sendProfileOtp('password', null, $user->email);

        $isLocalOrLog = config('app.env') !== 'production' || config('mail.default') === 'log';

        return response()->json([
            'status' => 'success',
            'message' => "Kode OTP konfirmasi telah dikirimkan ke {$user->email}. Masukkan kode OTP untuk menyimpan kata sandi baru.",
            'dev_otp' => $isLocalOrLog ? $otp : null,
        ]);
    }

    public function verifyPasswordChange(Request $request): JsonResponse
    {
        $request->validate([
            'otp' => 'required|string|size:6',
        ]);

        $user = $request->user();
        $pendingHash = $request->session()->get('pending_new_password_hash');

        if (empty($pendingHash) || !$user->verifyProfileOtp($request->otp, 'password')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode OTP tidak valid, kedaluwarsa, atau sesi perubahan kata sandi telah berakhir.',
            ], 422);
        }

        $user->forceFill(['password' => $pendingHash])->save();
        $user->clearProfileOtp();
        $request->session()->forget('pending_new_password_hash');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('message', 'Kata sandi berhasil diperbarui. Silakan masuk kembali menggunakan kata sandi baru Anda.');

        return response()->json([
            'status' => 'success',
            'message' => 'Kata sandi berhasil diubah. Anda akan diarahkan ke halaman login.',
            'redirect' => '/login',
        ]);
    }
}
