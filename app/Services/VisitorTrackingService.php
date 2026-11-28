<?php

namespace App\Services;

use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class VisitorTrackingService
{
    public function recordVisit(Request $request): void
    {
        if (!$request->isMethod('GET')) {
            return;
        }

        $path = ltrim($request->path(), '/');
        $ignoredPrefixes = [
            'admin',
            'api',
            'build',
            'storage',
            'workspaces',
            'live',
            'up',
            'push',
            'sw.js',
            'favicon.ico',
        ];

        foreach ($ignoredPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return;
            }
        }

        // Abaikan prefetch/asset
        if (preg_match('/\.(css|js|png|jpg|jpeg|gif|webp|svg|ico|woff2?|map)$/i', $path)) {
            return;
        }

        $ip = $request->ip() ?: '127.0.0.1';
        $today = now()->toDateString();

        try {
            $visitor = Visitor::where('ip_address', $ip)
                ->whereDate('visit_date', $today)
                ->first();

            if (!$visitor) {
                Visitor::create([
                    'ip_address' => $ip,
                    'visit_date' => $today,
                    'user_agent' => substr((string) $request->userAgent(), 0, 490),
                    'first_page_url' => substr($request->fullUrl(), 0, 490),
                    'hits' => 1,
                    'visited_at' => now(),
                ]);
            } else {
                $visitor->increment('hits');
                $visitor->update(['visited_at' => now()]);
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan request pengguna jika tabel belum ada atau terkunci
        }
    }

    public function getStats(): array
    {
        $today = now()->toDateString();
        $weekStart = now()->startOfWeek()->toDateString();

        $todayUnique = Visitor::whereDate('visit_date', $today)->count();
        $weekUnique = Visitor::whereDate('visit_date', '>=', $weekStart)->count();
        $totalUnique = Visitor::count();

        // Grafik 7 Hari Terakhir
        $chart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dateStr = $date->toDateString();
            $count = Visitor::whereDate('visit_date', $dateStr)->count();

            $chart[] = [
                'date' => $dateStr,
                'label' => $date->translatedFormat('d M'),
                'day' => $date->translatedFormat('D'),
                'visitors' => (int) $count,
            ];
        }

        return [
            'today' => (int) $todayUnique,
            'week' => (int) $weekUnique,
            'total' => (int) $totalUnique,
            'chart_7_days' => $chart,
        ];
    }
}
