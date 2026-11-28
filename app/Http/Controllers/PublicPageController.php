<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\PageConfigService;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    public function privacy(PageConfigService $pageConfig): Response
    {
        $page = Page::where('slug', 'privacy-policy')->where('is_active', true)->firstOrFail();

        return Inertia::render('Public/PageView', [
            'page' => $page,
            'pageKey' => 'privacy',
            'pageConfig' => $pageConfig->getPageConfig('privacy'),
            'customSections' => $pageConfig->getVisibleSections('privacy'),
        ]);
    }

    public function terms(PageConfigService $pageConfig): Response
    {
        $page = Page::where('slug', 'terms-conditions')->where('is_active', true)->firstOrFail();

        return Inertia::render('Public/PageView', [
            'page' => $page,
            'pageKey' => 'terms',
            'pageConfig' => $pageConfig->getPageConfig('terms'),
            'customSections' => $pageConfig->getVisibleSections('terms'),
        ]);
    }
}
