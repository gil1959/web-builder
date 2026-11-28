<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BankAccountController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(BankAccount::latest()->get());
    }

    public function store(Request $request, ImageUploadService $uploader): JsonResponse
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:50',
            'account_number' => 'required|string|max:50',
            'account_holder' => 'required|string|max:100',
            'swift_code' => 'nullable|string|max:30',
            'is_active' => 'nullable|boolean',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:2048',
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $uploader->storeImage($request->file('logo'), 'banks', 'bank');
        }

        $bank = BankAccount::create([
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_holder' => $validated['account_holder'],
            'swift_code' => $validated['swift_code'] ?? null,
            'logo_path' => $logoPath,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Rekening {$bank->bank_name} berhasil ditambahkan.",
            'bank' => $bank->fresh(),
        ]);
    }

    public function update(Request $request, BankAccount $bankAccount, ImageUploadService $uploader): JsonResponse
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:50',
            'account_number' => 'required|string|max:50',
            'account_holder' => 'required|string|max:100',
            'swift_code' => 'nullable|string|max:30',
            'is_active' => 'nullable|boolean',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:2048',
            'remove_logo' => 'nullable|boolean',
        ]);

        $logoPath = $bankAccount->logo_path;
        if ($request->boolean('remove_logo')) {
            $uploader->deleteImage($bankAccount->logo_path);
            $logoPath = null;
        } elseif ($request->hasFile('logo')) {
            $uploader->deleteImage($bankAccount->logo_path);
            $logoPath = $uploader->storeImage($request->file('logo'), 'banks', 'bank');
        }

        $bankAccount->update([
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_holder' => $validated['account_holder'],
            'swift_code' => $validated['swift_code'] ?? null,
            'logo_path' => $logoPath,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $bankAccount->is_active,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Rekening {$bankAccount->bank_name} berhasil diperbarui.",
            'bank' => $bankAccount->fresh(),
        ]);
    }

    public function toggle(BankAccount $bankAccount): JsonResponse
    {
        $bankAccount->update(['is_active' => !$bankAccount->is_active]);

        return response()->json([
            'status' => 'success',
            'is_active' => $bankAccount->is_active,
        ]);
    }

    public function destroy(BankAccount $bankAccount, ImageUploadService $uploader): JsonResponse
    {
        $uploader->deleteImage($bankAccount->logo_path);
        $bankAccount->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Rekening bank berhasil dihapus.',
        ]);
    }
}
