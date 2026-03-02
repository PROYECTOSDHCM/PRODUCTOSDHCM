<?php

namespace App\Http\Controllers;

use App\Models\Trade;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user   = $request->user();
        $trades = Trade::forUser($user)->orderBy('traded_at')->get();

        $totalTrades  = $trades->count();
        $closedTrades = $trades->whereNotNull('profit_loss');

        $winRate     = $closedTrades->count() > 0
            ? round($closedTrades->where('profit_loss', '>', 0)->count() / $closedTrades->count() * 100, 1)
            : 0;

        $totalProfit = $closedTrades->sum('profit_loss');

        $maxDrawdown = $this->calculateMaxDrawdown($closedTrades->pluck('profit_loss')->toArray());

        $recentTrades = Trade::forUser($user)
            ->orderByDesc('traded_at')
            ->limit(5)
            ->get();

        // Equity curve — suma acumulada de P/L sobre trades cerrados
        $equity     = 0;
        $equityData = $closedTrades->sortBy('traded_at')
            ->map(function ($trade) use (&$equity) {
                $equity = round($equity + $trade->profit_loss, 2);
                return ['date' => $trade->traded_at->format('d/m/Y'), 'equity' => $equity];
            })->values();

        // Wins vs losses agrupados por mes
        $monthlyStats = $closedTrades
            ->groupBy(fn ($t) => $t->traded_at->format('Y-m'))
            ->map(fn ($g, $m) => [
                'month'  => $m,
                'wins'   => $g->where('profit_loss', '>', 0)->count(),
                'losses' => $g->where('profit_loss', '<=', 0)->count(),
            ])
            ->sortKeys()->values();

        // Distribución de pares (todos los trades, abiertos y cerrados)
        $pairDistribution = $trades
            ->groupBy('currency_pair')
            ->map(fn ($g, $p) => ['pair' => $p, 'count' => $g->count()])
            ->sortByDesc('count')->values();

        return view('dashboard', compact(
            'totalTrades',
            'winRate',
            'totalProfit',
            'maxDrawdown',
            'recentTrades',
            'equityData',
            'monthlyStats',
            'pairDistribution'
        ));
    }

    private function calculateMaxDrawdown(array $plValues): float
    {
        if (empty($plValues)) {
            return 0;
        }

        $cumulative = 0;
        $peak       = 0;
        $maxDrawdown = 0;

        foreach ($plValues as $pl) {
            $cumulative += $pl;
            if ($cumulative > $peak) {
                $peak = $cumulative;
            }
            $drawdown = $peak - $cumulative;
            if ($drawdown > $maxDrawdown) {
                $maxDrawdown = $drawdown;
            }
        }

        return $maxDrawdown;
    }
}
