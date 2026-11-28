<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DesignTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

class DesignTemplateController extends Controller
{
    public function index(): Response
    {
        $templates = DesignTemplate::with('creator:id,name')
            ->latest()
            ->get();

        return Inertia::render('Admin/DesignTemplates', [
            'templates' => $templates,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
            'category' => 'required|string|max:50',
            'design_md' => 'required_without:design_md_file|nullable|string',
            'design_md_file' => 'nullable|file|max:5120',
            'tailwind_v4' => 'nullable|string',
            'tailwind_v4_file' => 'nullable|file|max:5120',
            'css_variables' => 'nullable|string',
            'css_variables_file' => 'nullable|file|max:5120',
            'design_tokens' => 'nullable|string',
            'design_tokens_file' => 'nullable|file|max:5120',
            'screenshot' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,svg,mp4,webm,mov|max:51200', // Foto, GIF, atau Video (max 50MB)
        ]);

        $designMd = $validated['design_md'] ?? '';
        if ($request->hasFile('design_md_file')) {
            $designMd = File::get($request->file('design_md_file')->getRealPath());
        }

        $tailwindV4 = $validated['tailwind_v4'] ?? null;
        if ($request->hasFile('tailwind_v4_file')) {
            $tailwindV4 = File::get($request->file('tailwind_v4_file')->getRealPath());
        }

        $cssVariables = $validated['css_variables'] ?? null;
        if ($request->hasFile('css_variables_file')) {
            $cssVariables = File::get($request->file('css_variables_file')->getRealPath());
        }

        $designTokens = $validated['design_tokens'] ?? null;
        if ($request->hasFile('design_tokens_file')) {
            $designTokens = File::get($request->file('design_tokens_file')->getRealPath());
        }

        $screenshotPath = null;
        if ($request->hasFile('screenshot')) {
            $file = $request->file('screenshot');
            $filename = 'template_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destination = public_path('uploads/design-templates');
            File::ensureDirectoryExists($destination);
            $file->move($destination, $filename);
            $screenshotPath = '/uploads/design-templates/' . $filename;
        }

        $template = DesignTemplate::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'design_md' => $designMd,
            'tailwind_v4' => $tailwindV4,
            'css_variables' => $cssVariables,
            'design_tokens' => $designTokens,
            'screenshot_path' => $screenshotPath,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Template desain {$template->name} berhasil disimpan.",
            'template' => $template->load('creator:id,name'),
        ]);
    }

    public function update(Request $request, DesignTemplate $template): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
            'category' => 'required|string|max:50',
            'design_md' => 'required_without:design_md_file|nullable|string',
            'design_md_file' => 'nullable|file|max:5120',
            'tailwind_v4' => 'nullable|string',
            'tailwind_v4_file' => 'nullable|file|max:5120',
            'css_variables' => 'nullable|string',
            'css_variables_file' => 'nullable|file|max:5120',
            'design_tokens' => 'nullable|string',
            'design_tokens_file' => 'nullable|file|max:5120',
            'screenshot' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,svg,mp4,webm,mov|max:51200',
            'is_active' => 'nullable|boolean',
        ]);

        if ($request->hasFile('screenshot')) {
            // Hapus berkas screenshot / video lama jika ada
            if ($template->screenshot_path && File::exists(public_path($template->screenshot_path))) {
                File::delete(public_path($template->screenshot_path));
            }

            $file = $request->file('screenshot');
            $filename = 'template_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destination = public_path('uploads/design-templates');
            File::ensureDirectoryExists($destination);
            $file->move($destination, $filename);
            $template->screenshot_path = '/uploads/design-templates/' . $filename;
        }

        $template->name = $validated['name'];
        $template->description = $validated['description'] ?? null;
        $template->category = $validated['category'];

        if ($request->hasFile('design_md_file')) {
            $template->design_md = File::get($request->file('design_md_file')->getRealPath());
        } elseif (isset($validated['design_md'])) {
            $template->design_md = $validated['design_md'];
        }

        if ($request->hasFile('tailwind_v4_file')) {
            $template->tailwind_v4 = File::get($request->file('tailwind_v4_file')->getRealPath());
        } elseif (array_key_exists('tailwind_v4', $validated)) {
            $template->tailwind_v4 = $validated['tailwind_v4'];
        }

        if ($request->hasFile('css_variables_file')) {
            $template->css_variables = File::get($request->file('css_variables_file')->getRealPath());
        } elseif (array_key_exists('css_variables', $validated)) {
            $template->css_variables = $validated['css_variables'];
        }

        if ($request->hasFile('design_tokens_file')) {
            $template->design_tokens = File::get($request->file('design_tokens_file')->getRealPath());
        } elseif (array_key_exists('design_tokens', $validated)) {
            $template->design_tokens = $validated['design_tokens'];
        }

        if (isset($validated['is_active'])) {
            $template->is_active = (bool) $validated['is_active'];
        }
        $template->save();

        return response()->json([
            'status' => 'success',
            'message' => "Template desain {$template->name} berhasil diperbarui.",
            'template' => $template->fresh()->load('creator:id,name'),
        ]);
    }

    public function toggle(DesignTemplate $template): JsonResponse
    {
        $template->update(['is_active' => ! $template->is_active]);

        return response()->json([
            'status' => 'success',
            'message' => "Status template {$template->name} berhasil diperbarui.",
            'is_active' => $template->is_active,
        ]);
    }

    public function destroy(DesignTemplate $template): JsonResponse
    {
        $name = $template->name;
        if ($template->screenshot_path && File::exists(public_path($template->screenshot_path))) {
            File::delete(public_path($template->screenshot_path));
        }

        $template->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Template desain {$name} berhasil dihapus.",
        ]);
    }
}
