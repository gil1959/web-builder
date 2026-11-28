<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\Ai\MultiAiRouterService;
use App\Services\ImageUploadService;
use App\Services\SiteSettingService;
use App\Services\UrlSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    private function getCategories(): array
    {
        $defaults = [
            'Tutorial',
            'Panduan Android',
            'Bisnis Digital',
            'Berita & Update',
            'Tips Desain Web',
            'Kecerdasan Buatan',
        ];

        $existing = Article::whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->toArray();

        return array_values(array_unique(array_merge($defaults, $existing)));
    }

    public function index(Request $request): Response
    {
        $query = Article::with('author:id,name')->latest();

        if ($request->filled('search')) {
            $s = trim($request->query('search'));
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('slug', 'like', "%{$s}%")
                  ->orWhere('category', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->query('status') === 'published') {
            $query->where('is_published', true);
        } elseif ($request->query('status') === 'draft') {
            $query->where('is_published', false);
        }

        $articles = $query->paginate(12)->withQueryString();

        return Inertia::render('Admin/Articles/Index', [
            'articles' => $articles,
            'categories' => $this->getCategories(),
            'filters' => [
                'search' => $request->query('search', ''),
                'category' => $request->query('category', ''),
                'status' => $request->query('status', ''),
            ],
            'stats' => [
                'total' => Article::count(),
                'published' => Article::where('is_published', true)->count(),
                'draft' => Article::where('is_published', false)->count(),
                'total_views' => (int) Article::sum('views_count'),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Articles/Form', [
            'mode' => 'create',
            'article' => null,
            'categories' => $this->getCategories(),
        ]);
    }

    public function store(
        Request $request,
        ImageUploadService $uploader,
        SiteSettingService $settings,
        UrlSubmissionService $submitter
    ) {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:articles,slug',
            'content' => 'required|string',
            'category' => 'nullable|string|max:100',
            'thumbnail' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'seo_image' => 'nullable|image|mimes:png,jpg,jpeg|max:6144',
            'meta_keywords' => 'nullable|string|max:1000',
            'meta_description' => 'nullable|string|max:500',
            'social_title' => 'nullable|string|max:255',
            'social_description' => 'nullable|string|max:500',
            'is_published' => 'nullable|boolean',
        ]);

        $slug = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Article::generateUniqueSlug($validated['title']);

        if (Article::where('slug', $slug)->exists()) {
            $slug = Article::generateUniqueSlug($slug);
        }

        $thumbPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbPath = $uploader->storeImage($request->file('thumbnail'), 'articles/thumbnails', 'thumb');
        }

        $seoImagePath = null;
        if ($request->hasFile('seo_image')) {
            $seoImagePath = $uploader->storeResizedCover($request->file('seo_image'), 'articles/seo', 1180, 600, 'seo');
        }

        $isPublished = $request->boolean('is_published');
        $excerpt = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($validated['content']))), 190);

        $article = Article::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'content' => $validated['content'],
            'excerpt' => $excerpt,
            'category' => $validated['category'] ?: 'Umum',
            'thumbnail_path' => $thumbPath,
            'seo_image_path' => $seoImagePath,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'meta_description' => $validated['meta_description'] ?? $excerpt,
            'social_title' => $validated['social_title'] ?? $validated['title'],
            'social_description' => $validated['social_description'] ?? ($validated['meta_description'] ?? $excerpt),
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
            'author_id' => $request->user()->id,
        ]);

        if ($isPublished && $settings->getBool('submit_url', 'auto_submit_enabled', false)) {
            $submitter->submitUrls([url('/artikel/' . $article->slug)]);
        }

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'message' => 'Artikel berhasil disimpan.',
                'article' => $article->fresh(),
            ]);
        }

        return redirect()->route('admin.articles.index')->with('message', "Artikel \"{$article->title}\" berhasil disimpan.");
    }

    public function edit(Article $article): Response
    {
        return Inertia::render('Admin/Articles/Form', [
            'mode' => 'edit',
            'article' => $article,
            'categories' => $this->getCategories(),
        ]);
    }

    public function update(
        Request $request,
        Article $article,
        ImageUploadService $uploader,
        SiteSettingService $settings,
        UrlSubmissionService $submitter
    ) {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('articles', 'slug')->ignore($article->id)],
            'content' => 'required|string',
            'category' => 'nullable|string|max:100',
            'thumbnail' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'seo_image' => 'nullable|image|mimes:png,jpg,jpeg|max:6144',
            'remove_thumbnail' => 'nullable|boolean',
            'remove_seo_image' => 'nullable|boolean',
            'meta_keywords' => 'nullable|string|max:1000',
            'meta_description' => 'nullable|string|max:500',
            'social_title' => 'nullable|string|max:255',
            'social_description' => 'nullable|string|max:500',
            'is_published' => 'nullable|boolean',
        ]);

        $slug = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Article::generateUniqueSlug($validated['title'], $article->id);

        if (Article::where('slug', $slug)->where('id', '!=', $article->id)->exists()) {
            $slug = Article::generateUniqueSlug($slug, $article->id);
        }

        $thumbPath = $article->thumbnail_path;
        if ($request->boolean('remove_thumbnail')) {
            $uploader->deleteImage($article->thumbnail_path);
            $thumbPath = null;
        } elseif ($request->hasFile('thumbnail')) {
            $uploader->deleteImage($article->thumbnail_path);
            $thumbPath = $uploader->storeImage($request->file('thumbnail'), 'articles/thumbnails', 'thumb');
        }

        $seoImagePath = $article->seo_image_path;
        if ($request->boolean('remove_seo_image')) {
            $uploader->deleteImage($article->seo_image_path);
            $seoImagePath = null;
        } elseif ($request->hasFile('seo_image')) {
            $uploader->deleteImage($article->seo_image_path);
            $seoImagePath = $uploader->storeResizedCover($request->file('seo_image'), 'articles/seo', 1180, 600, 'seo');
        }

        $wasPublished = $article->is_published;
        $isPublished = $request->boolean('is_published');
        $excerpt = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($validated['content']))), 190);

        $article->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'content' => $validated['content'],
            'excerpt' => $excerpt,
            'category' => $validated['category'] ?: 'Umum',
            'thumbnail_path' => $thumbPath,
            'seo_image_path' => $seoImagePath,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'meta_description' => $validated['meta_description'] ?? $excerpt,
            'social_title' => $validated['social_title'] ?? $validated['title'],
            'social_description' => $validated['social_description'] ?? ($validated['meta_description'] ?? $excerpt),
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($article->published_at ?? now()) : null,
        ]);

        if (!$wasPublished && $isPublished && $settings->getBool('submit_url', 'auto_submit_enabled', false)) {
            $submitter->submitUrls([url('/artikel/' . $article->slug)]);
        }

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'message' => 'Artikel berhasil diperbarui.',
                'article' => $article->fresh(),
            ]);
        }

        return redirect()->route('admin.articles.index')->with('message', "Artikel \"{$article->title}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Article $article, ImageUploadService $uploader)
    {
        $title = $article->title;
        $uploader->deleteImage($article->thumbnail_path);
        $uploader->deleteImage($article->seo_image_path);
        $article->delete();

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'message' => "Artikel \"{$title}\" berhasil dihapus.",
            ]);
        }

        return redirect()->route('admin.articles.index')->with('message', "Artikel \"{$title}\" berhasil dihapus.");
    }

    public function generateAiContent(Request $request, MultiAiRouterService $aiRouter): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'keywords' => 'nullable|string|max:500',
        ]);

        $prompt = "Tuliskan artikel blog berbahasa Indonesia yang informatif, terstruktur, dan mendalam dengan judul: \"{$validated['title']}\".\n"
            . "Kategori: " . ($validated['category'] ?: 'Teknologi & Bisnis Digital') . "\n"
            . (!empty($validated['keywords']) ? "Kata kunci target: {$validated['keywords']}\n" : '')
            . "\nKembalikan HANYA format JSON valid tanpa markdown code fence dengan struktur:\n"
            . "{\n"
            . "  \"content_html\": \"<p>...</p><h2>...</h2><p>...</p><ul><li>...</li></ul><blockquote><p>...</p></blockquote>\",\n"
            . "  \"meta_description\": \"Ringkasan SEO 140-160 karakter\",\n"
            . "  \"meta_keywords\": \"kata1, kata2, kata3, kata4, kata5\",\n"
            . "  \"social_title\": \"Judul menarik untuk social share\",\n"
            . "  \"social_description\": \"Deskripsi ringkas untuk social share\"\n"
            . "}\n"
            . "ATURAN PENTING: DILARANG menggunakan emoji sama sekali. Gunakan tag HTML bersih (p, h2, h3, ul, ol, li, strong, em, blockquote).";

        try {
            $resp = $aiRouter->chatWithFailover([
                ['role' => 'user', 'content' => $prompt],
            ], [], 'Anda adalah penulis konten SEO profesional berbahasa Indonesia. Kembalikan output JSON murni tanpa emoji.');

            $raw = trim((string) ($resp['message']['content'] ?? ''));
            $raw = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $raw);
            $decoded = json_decode($raw, true);

            if (is_array($decoded) && !empty($decoded['content_html'])) {
                return response()->json([
                    'status' => 'success',
                    'content_html' => $decoded['content_html'],
                    'meta_description' => $decoded['meta_description'] ?? '',
                    'meta_keywords' => $decoded['meta_keywords'] ?? '',
                    'social_title' => $decoded['social_title'] ?? $validated['title'],
                    'social_description' => $decoded['social_description'] ?? '',
                ]);
            }

            // Fallback jika AI membalas HTML atau teks biasa
            $cleanHtml = str_contains($raw, '<p') ? $raw : '<p>' . nl2br(e($raw)) . '</p>';
            return response()->json([
                'status' => 'success',
                'content_html' => $cleanHtml,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghasilkan konten AI: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function uploadEditorImage(Request $request, ImageUploadService $uploader): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:png,jpg,jpeg,webp,gif|max:5120',
        ]);

        $path = $uploader->storeImage($request->file('image'), 'articles/editor', 'ed');

        return response()->json([
            'status' => 'success',
            'url' => '/storage/' . $path,
        ]);
    }
}
