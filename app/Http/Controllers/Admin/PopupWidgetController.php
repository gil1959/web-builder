<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PopupWidget;
use App\Services\ImageUploadService;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PopupWidgetController extends Controller
{
    public function index(): Response
    {
        $widget = PopupWidget::first() ?? PopupWidget::create([
            'is_enabled' => false,
            'name' => 'Default Popup',
            'title' => 'Promo & Pengumuman Spesial',
            'body_format' => 'html',
            'body_html' => '<p>Bangun aplikasi web full-stack hingga kompilasi APK Android dengan lebih cepat sekarang.</p>',
            'body_text' => '',
            'include_paths' => ['/'],
            'exclude_paths' => [],
            'show_on_mobile' => true,
            'show_on_desktop' => true,
            'delay_seconds' => 2,
            'frequency' => 'once_per_day',
        ]);

        return Inertia::render('Admin/PopupWidget', [
            'popup' => $widget,
        ]);
    }

    public function update(
        Request $request,
        ImageUploadService $uploader,
        SiteSettingService $settings
    ): JsonResponse {
        $widget = PopupWidget::firstOrFail();

        $validated = $request->validate([
            'is_enabled' => 'required|boolean',
            'name' => 'required|string|max:120',
            'title' => 'nullable|string|max:160',
            'body_format' => 'required|in:html,text',
            'body_html' => 'nullable|string',
            'body_text' => 'nullable|string',
            'image' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:4096',
            'remove_image' => 'nullable|boolean',
            'primary_button_text' => 'nullable|string|max:60',
            'primary_button_link' => 'nullable|string|max:255',
            'secondary_button_text' => 'nullable|string|max:60',
            'secondary_button_link' => 'nullable|string|max:255',
            'include_paths_text' => 'nullable|string',
            'exclude_paths_text' => 'nullable|string',
            'show_on_mobile' => 'required|boolean',
            'show_on_desktop' => 'required|boolean',
            'delay_seconds' => 'required|integer|min:0|max:120',
            'frequency' => 'required|in:always,once_per_session,once_per_day',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
        ]);

        $imagePath = $widget->image_path;
        if ($request->boolean('remove_image')) {
            $uploader->deleteImage($widget->image_path);
            $imagePath = null;
        } elseif ($request->hasFile('image')) {
            $uploader->deleteImage($widget->image_path);
            $imagePath = $uploader->storeImage($request->file('image'), 'popups', 'popup');
        }

        $widget->update([
            'is_enabled' => (bool) $validated['is_enabled'],
            'name' => trim($validated['name']),
            'title' => $validated['title'] ?? null,
            'body_format' => $validated['body_format'],
            'body_html' => $validated['body_format'] === 'html' ? ($validated['body_html'] ?? '') : $widget->body_html,
            'body_text' => $validated['body_format'] === 'text' ? ($validated['body_text'] ?? '') : $widget->body_text,
            'image_path' => $imagePath,
            'primary_button_text' => $validated['primary_button_text'] ?? null,
            'primary_button_link' => $validated['primary_button_link'] ?? null,
            'secondary_button_text' => $validated['secondary_button_text'] ?? null,
            'secondary_button_link' => $validated['secondary_button_link'] ?? null,
            'include_paths' => $this->linesToArray((string) ($validated['include_paths_text'] ?? '')),
            'exclude_paths' => $this->linesToArray((string) ($validated['exclude_paths_text'] ?? '')),
            'show_on_mobile' => (bool) $validated['show_on_mobile'],
            'show_on_desktop' => (bool) $validated['show_on_desktop'],
            'delay_seconds' => (int) $validated['delay_seconds'],
            'frequency' => $validated['frequency'],
            'start_at' => !empty($validated['start_at']) ? $validated['start_at'] : null,
            'end_at' => !empty($validated['end_at']) ? $validated['end_at'] : null,
        ]);

        $settings->clearCache();

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan Pop-Up berhasil disimpan.',
            'popup' => $widget->fresh(),
        ]);
    }

    private function linesToArray(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $v = trim((string) $line);
            if ($v === '') {
                continue;
            }
            if ($v[0] !== '/') {
                $v = '/' . $v;
            }
            if (strlen($v) > 1) {
                $v = rtrim($v, '/');
            }
            $out[] = $v;
        }
        return array_values(array_unique($out));
    }
}
