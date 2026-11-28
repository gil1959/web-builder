<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Page;
use App\Services\PageConfigService;
use App\Services\SiteSettingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class PublicArticleController extends Controller
{
    public function index(Request $request, PageConfigService $pageConfig): Response
    {
        $query = Article::published()->with('author:id,name,avatar_path,google_avatar')->latest('published_at');

        if ($request->filled('search')) {
            $s = trim($request->query('search'));
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('excerpt', 'like', "%{$s}%")
                  ->orWhere('meta_keywords', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        $articles = $query->paginate(9)->withQueryString();

        $categories = Article::published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        return Inertia::render('Public/Articles', [
            'articles' => $articles,
            'categories' => $categories,
            'filters' => [
                'search' => $request->query('search', ''),
                'category' => $request->query('category', ''),
            ],
            'pageConfig' => $pageConfig->getPageConfig('articles'),
            'customSections' => $pageConfig->getVisibleSections('articles'),
        ]);
    }

    public function show(Request $request, Article $article, PageConfigService $pageConfig): Response
    {
        if (!$article->is_published && (!$request->user() || !$request->user()->isAdmin())) {
            abort(404);
        }

        $article->increment('views_count');
        $article->load('author:id,name,avatar_path,google_avatar,bio');

        $relatedArticles = Article::published()
            ->where('id', '!=', $article->id)
            ->when($article->category, fn ($q) => $q->where('category', $article->category))
            ->latest('published_at')
            ->take(3)
            ->get();

        if ($relatedArticles->count() < 3) {
            $extra = Article::published()
                ->where('id', '!=', $article->id)
                ->whereNotIn('id', $relatedArticles->pluck('id'))
                ->latest('published_at')
                ->take(3 - $relatedArticles->count())
                ->get();
            $relatedArticles = $relatedArticles->concat($extra);
        }

        return Inertia::render('Public/ArticleDetail', [
            'article' => $article,
            'relatedArticles' => $relatedArticles,
            'pageConfig' => $pageConfig->getPageConfig('articles'),
        ]);
    }

    public function sitemap(): HttpResponse
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0', 'lastmod' => now()->toAtomString()],
            ['loc' => url('/artikel'), 'priority' => '0.9', 'lastmod' => now()->toAtomString()],
            ['loc' => url('/kebijakan-privasi'), 'priority' => '0.5', 'lastmod' => now()->toAtomString()],
            ['loc' => url('/syarat-ketentuan'), 'priority' => '0.5', 'lastmod' => now()->toAtomString()],
        ];

        $articles = Article::published()->latest('published_at')->get(['slug', 'updated_at']);
        foreach ($articles as $art) {
            $urls[] = [
                'loc' => url('/artikel/' . $art->slug),
                'priority' => '0.8',
                'lastmod' => ($art->updated_at ?? now())->toAtomString(),
            ];
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . e($u['loc']) . "</loc>\n";
            $xml .= "    <lastmod>" . e($u['lastmod']) . "</lastmod>\n";
            $xml .= "    <priority>" . e($u['priority']) . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): HttpResponse
    {
        $content = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /dashboard\n\nSitemap: " . url('/sitemap.xml') . "\n";
        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function indexNowKey(string $key, SiteSettingService $settings): HttpResponse
    {
        $configured = trim((string) $settings->get('submit_url', 'indexnow_key', ''));
        if (empty($configured) || !hash_equals($configured, $key)) {
            abort(404);
        }

        return response($configured, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
