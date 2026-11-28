<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageSection;
use App\Services\ImageUploadService;
use App\Services\PageConfigService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageSectionController extends Controller
{
    public function index(PageConfigService $pageConfigService): Response
    {
        return Inertia::render('Admin/Settings/PageSettings', [
            'pageConfigs' => $pageConfigService->getAllPageConfigs(),
            'sections' => PageSection::orderBy('page_key')->orderBy('sort_order')->orderBy('id')->get(),
            'pagesMeta' => [
                ['key' => 'home', 'label' => 'Halaman Depan (Home)'],
                ['key' => 'articles', 'label' => 'Halaman Artikel'],
                ['key' => 'login', 'label' => 'Halaman Masuk (Login)'],
                ['key' => 'register', 'label' => 'Halaman Daftar (Register)'],
                ['key' => 'privacy', 'label' => 'Kebijakan Privasi'],
                ['key' => 'terms', 'label' => 'Syarat & Ketentuan'],
            ],
        ]);
    }

    public function updatePageConfig(
        Request $request,
        string $pageKey,
        PageConfigService $pageConfigService,
        ImageUploadService $uploader
    ): JsonResponse {
        $allowedPages = array_keys($pageConfigService->getDefaults());
        if (!in_array($pageKey, $allowedPages, true)) {
            return response()->json(['status' => 'error', 'message' => 'Halaman tidak valid.'], 404);
        }

        $current = $pageConfigService->getPageConfig($pageKey);

        $rawConfig = $request->input('config');
        if (is_string($rawConfig)) {
            $incoming = json_decode($rawConfig, true) ?? [];
        } elseif (is_array($rawConfig)) {
            $incoming = $rawConfig;
        } else {
            $incoming = $request->except(['_token', 'hero_image', 'banner_image', 'remove_hero_image', 'remove_banner_image']);
        }

        $merged = array_replace_recursive($current, $incoming);

        // Pastikan list array yang dikirim oleh admin menggantikan array lama secara utuh
        foreach (['hero_bullets', 'features_items', 'arch_steps', 'faq_items', 'testimonials_items', 'section_order'] as $arrKey) {
            if (array_key_exists($arrKey, $incoming) && is_array($incoming[$arrKey])) {
                $merged[$arrKey] = array_values($incoming[$arrKey]);
            }
        }

        // Bersihkan avatar_url terkomputasi sebelum menyimpan testimoni ke database
        if (!empty($merged['testimonials_items']) && is_array($merged['testimonials_items'])) {
            $merged['testimonials_items'] = array_map(function ($item) {
                if (is_array($item)) {
                    unset($item['avatar_url']);
                    $item['rating'] = max(1, min(5, (int) ($item['rating'] ?? 5)));
                }
                return $item;
            }, $merged['testimonials_items']);
        }

        // Tangani unggahan gambar hero atau banner halaman
        if ($request->boolean('remove_hero_image')) {
            $uploader->deleteImage($current['hero_image_path'] ?? null);
            $merged['hero_image_path'] = '';
        } elseif ($request->hasFile('hero_image')) {
            $uploader->deleteImage($current['hero_image_path'] ?? null);
            $merged['hero_image_path'] = $uploader->storeImage($request->file('hero_image'), 'pages', 'hero_' . $pageKey);
        }

        if ($request->boolean('remove_banner_image')) {
            $uploader->deleteImage($current['banner_image_path'] ?? null);
            $merged['banner_image_path'] = '';
        } elseif ($request->hasFile('banner_image')) {
            $uploader->deleteImage($current['banner_image_path'] ?? null);
            $merged['banner_image_path'] = $uploader->storeImage($request->file('banner_image'), 'pages', 'banner_' . $pageKey);
        }

        unset($merged['hero_image_path_url'], $merged['banner_image_path_url']);
        $pageConfigService->savePageConfig($pageKey, $merged);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan tampilan dan konten halaman berhasil disimpan.',
            'pageConfig' => $pageConfigService->getPageConfig($pageKey),
        ]);
    }

    public function resetPageConfig(string $pageKey, PageConfigService $pageConfigService): JsonResponse
    {
        $defaults = $pageConfigService->getDefaults();
        if (!isset($defaults[$pageKey])) {
            return response()->json(['status' => 'error', 'message' => 'Halaman tidak valid.'], 404);
        }

        $pageConfigService->savePageConfig($pageKey, $defaults[$pageKey]);

        return response()->json([
            'status' => 'success',
            'message' => 'Konfigurasi halaman dikembalikan ke pengaturan bawaan.',
            'pageConfig' => $pageConfigService->getPageConfig($pageKey),
        ]);
    }

    public function storeSection(Request $request, ImageUploadService $uploader, PageConfigService $pageConfigService): JsonResponse
    {
        $validated = $request->validate([
            'page_key' => 'required|in:home,articles,login,register,privacy,terms',
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:500',
            'content' => 'nullable|string',
            'bg_color' => 'nullable|string|max:30',
            'text_color' => 'nullable|string|max:30',
            'cta_text' => 'nullable|string|max:120',
            'cta_url' => 'nullable|string|max:255',
            'layout' => 'required|in:center,left-image,right-image,banner,cards',
            'sort_order' => 'nullable|integer|min:0',
            'is_visible' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:5120',
            'cards_json' => 'nullable|string',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $uploader->storeImage($request->file('image'), 'sections', 'sec');
        }

        $metadata = [];
        if (!empty($validated['cards_json'])) {
            $decoded = json_decode($validated['cards_json'], true);
            if (is_array($decoded)) {
                $metadata['cards'] = $decoded;
            }
        }

        $nextOrder = $validated['sort_order'] ?? ((int) PageSection::where('page_key', $validated['page_key'])->max('sort_order') + 1);

        $section = PageSection::create([
            'page_key' => $validated['page_key'],
            'section_key' => 'custom_' . time(),
            'title' => $validated['title'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'content' => $validated['content'] ?? null,
            'image_path' => $imagePath,
            'bg_color' => ($validated['bg_color'] ?? '') ?: '#ffffff',
            'text_color' => ($validated['text_color'] ?? '') ?: '#0f172a',
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'layout' => $validated['layout'],
            'sort_order' => $nextOrder,
            'is_visible' => $request->has('is_visible') ? $request->boolean('is_visible') : true,
            'metadata' => $metadata ?: null,
        ]);

        // Sinkronkan section_order halaman agar section baru ikut terdaftar
        $cfg = $pageConfigService->getPageConfig($validated['page_key']);
        $order = $cfg['section_order'] ?? [];
        if (is_array($order)) {
            $customKey = 'custom_' . $section->id;
            if (!in_array($customKey, $order, true)) {
                $order[] = $customKey;
                $cfg['section_order'] = array_values($order);
                unset($cfg['hero_image_path_url'], $cfg['banner_image_path_url']);
                $pageConfigService->savePageConfig($validated['page_key'], $cfg);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Section kustom baru berhasil ditambahkan ke halaman.',
            'section' => $section->fresh(),
        ]);
    }

    public function updateSection(Request $request, PageSection $section, ImageUploadService $uploader): JsonResponse
    {
        $validated = $request->validate([
            'page_key' => 'required|in:home,articles,login,register,privacy,terms',
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:500',
            'content' => 'nullable|string',
            'bg_color' => 'nullable|string|max:30',
            'text_color' => 'nullable|string|max:30',
            'cta_text' => 'nullable|string|max:120',
            'cta_url' => 'nullable|string|max:255',
            'layout' => 'required|in:center,left-image,right-image,banner,cards',
            'sort_order' => 'nullable|integer|min:0',
            'is_visible' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:5120',
            'remove_image' => 'nullable|boolean',
            'cards_json' => 'nullable|string',
        ]);

        $imagePath = $section->image_path;
        if ($request->boolean('remove_image')) {
            $uploader->deleteImage($section->image_path);
            $imagePath = null;
        } elseif ($request->hasFile('image')) {
            $uploader->deleteImage($section->image_path);
            $imagePath = $uploader->storeImage($request->file('image'), 'sections', 'sec');
        }

        $metadata = $section->metadata ?? [];
        if (array_key_exists('cards_json', $validated)) {
            $decoded = json_decode((string) $validated['cards_json'], true);
            $metadata['cards'] = is_array($decoded) ? $decoded : [];
        }

        $section->update([
            'page_key' => $validated['page_key'],
            'title' => $validated['title'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'content' => $validated['content'] ?? null,
            'image_path' => $imagePath,
            'bg_color' => ($validated['bg_color'] ?? '') ?: '#ffffff',
            'text_color' => ($validated['text_color'] ?? '') ?: '#0f172a',
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'layout' => $validated['layout'],
            'sort_order' => $validated['sort_order'] ?? $section->sort_order,
            'is_visible' => $request->has('is_visible') ? $request->boolean('is_visible') : $section->is_visible,
            'metadata' => $metadata ?: null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Section kustom berhasil diperbarui.',
            'section' => $section->fresh(),
        ]);
    }

    public function destroySection(PageSection $section, ImageUploadService $uploader, PageConfigService $pageConfigService): JsonResponse
    {
        $pageKey = $section->page_key;
        $customKey = 'custom_' . $section->id;
        $uploader->deleteImage($section->image_path);
        $section->delete();

        $cfg = $pageConfigService->getPageConfig($pageKey);
        if (!empty($cfg['section_order']) && is_array($cfg['section_order'])) {
            $cfg['section_order'] = array_values(array_filter(
                $cfg['section_order'],
                fn ($key) => $key !== $customKey
            ));
            unset($cfg['hero_image_path_url'], $cfg['banner_image_path_url']);
            $pageConfigService->savePageConfig($pageKey, $cfg);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Section berhasil dihapus.',
        ]);
    }

    public function reorderSections(Request $request, string $pageKey, PageConfigService $pageConfigService): JsonResponse
    {
        $defaults = $pageConfigService->getDefaults();
        if (!isset($defaults[$pageKey])) {
            return response()->json(['status' => 'error', 'message' => 'Halaman tidak valid.'], 404);
        }

        $validated = $request->validate([
            'order' => 'required|array|min:1',
            'order.*' => 'required|string|max:80',
        ]);

        $order = array_values(array_unique(array_filter($validated['order'], fn ($v) => is_string($v) && $v !== '')));

        $current = $pageConfigService->getPageConfig($pageKey);
        $current['section_order'] = $order;
        unset($current['hero_image_path_url'], $current['banner_image_path_url']);
        if (!empty($current['testimonials_items']) && is_array($current['testimonials_items'])) {
            $current['testimonials_items'] = array_map(function ($item) {
                if (is_array($item)) {
                    unset($item['avatar_url']);
                }
                return $item;
            }, $current['testimonials_items']);
        }
        $pageConfigService->savePageConfig($pageKey, $current);

        // Perbarui sort_order untuk setiap custom_<id>
        foreach ($order as $idx => $itemKey) {
            if (str_starts_with($itemKey, 'custom_')) {
                $secId = (int) substr($itemKey, 7);
                if ($secId > 0) {
                    PageSection::where('id', $secId)
                        ->where('page_key', $pageKey)
                        ->update(['sort_order' => $idx + 1]);
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Urutan section halaman berhasil disimpan.',
            'section_order' => $order,
        ]);
    }

    public function uploadTestimonialAvatar(Request $request, ImageUploadService $uploader): JsonResponse
    {
        $request->validate([
            'avatar' => 'required|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $path = $uploader->storeImage($request->file('avatar'), 'testimonials', 'avatar');

        return response()->json([
            'status' => 'success',
            'path' => $path,
            'url' => '/storage/' . $path,
        ]);
    }
}
