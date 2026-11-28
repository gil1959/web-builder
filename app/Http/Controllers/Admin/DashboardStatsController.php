<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Project;
use App\Models\PushSubscription;
use App\Models\Transaction;
use App\Models\User;
use App\Services\VisitorTrackingService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardStatsController extends Controller
{
    public function index(VisitorTrackingService $visitorService): Response
    {
        $totalRevenue = (int) Transaction::where('status', 'paid')->sum('total_amount');
        $monthlyRevenue = (int) Transaction::where('status', 'paid')
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('total_amount');
        $pendingPaymentsCount = Transaction::whereIn('status', ['waiting_verification', 'pending', 'unpaid'])->count();

        $totalUsers = User::count();
        $proUsersCount = User::where('plan', 'pro')->count();
        $newUsersToday = User::whereDate('created_at', today())->count();

        $totalProjects = Project::count();
        $publishedArticles = Article::where('is_published', true)->count();
        $totalArticles = Article::count();
        $pushSubscribers = PushSubscription::where('is_active', true)->count();

        $traffic = $visitorService->getStats();

        $recentTransactions = Transaction::with(['user:id,name,email', 'plan:id,name'])
            ->latest()
            ->take(6)
            ->get();

        $recentUsers = User::select('id', 'name', 'email', 'role', 'plan', 'ai_credits', 'avatar_path', 'google_avatar', 'created_at')
            ->latest()
            ->take(5)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_revenue' => $totalRevenue,
                'monthly_revenue' => $monthlyRevenue,
                'pending_payments_count' => $pendingPaymentsCount,
                'total_users' => $totalUsers,
                'pro_users_count' => $proUsersCount,
                'new_users_today' => $newUsersToday,
                'total_projects' => $totalProjects,
                'published_articles' => $publishedArticles,
                'total_articles' => $totalArticles,
                'push_subscribers' => $pushSubscribers,
            ],
            'traffic' => $traffic,
            'recentTransactions' => $recentTransactions,
            'recentUsers' => $recentUsers,
        ]);
    }
}
