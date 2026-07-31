<?php

namespace Api\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\Trip;
use App\Models\Expense;
use App\Services\PricePredictionService;

class BiDashboardController {
    private $pricePredictionService;

    public function __construct(PricePredictionService $pricePredictionService) {
        $this->pricePredictionService = $pricePredictionService;
    }

    /**
     * Get executive summary dashboard data
     */
    public function getSummary(Request $request): Response {
        $userId = $request->user()->id;

        // Real-time KPIs
        $kpis = [
            'total_trips' => Trip::where('user_id', $userId)->count(),
            'trips_this_month' => Trip::where('user_id', $userId)
                ->whereMonth('start_date', now()->month)
                ->count(),
            'total_budget_allocated' => Trip::where('user_id', $userId)->sum('budget'),
            'total_spent' => Expense::where('trip_id', function($q) use ($userId) {
                $q->select('trip_id')->where('user_id', $userId);
            })->sum('amount'),
            'remaining_budget' => Trip::where('user_id', $userId)->sum('budget') - Expense::where('trip_id', function($q) use ($userId) {
                $q->select('trip_id')->where('user_id', $userId);
            })->sum('amount'),
            'avg_trip_cost' => Trip::where('user_id', $userId)->sum('budget') / max(Trip::where('user_id', $userId)->count(), 1),
            'expense_categories_count' => Expense::where('trip_id', function($q) use ($userId) {
                $q->select('trip_id')->where('user_id', $userId);
            })->groupBy('category')->count(),
            'average_daily_spend' => Expense::where('trip_id', function($q) use ($userId) {
                $q->select('trip_id')->where('user_id', $userId);
            })->sum('amount') / Trip::where('user_id', $userId)->sum('duration'),
        ];

        // Top performing trips
        $topTrips = Trip::where('user_id', $userId)
            ->with(['expenses' => fn($q) => $q->groupBy('category')])
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();

        // Trend data
        $trendData = $this->getSpendingTrend($userId);

        // Budget allocation analysis
        $budgetBreakdown = $this->getBudgetBreakdown($userId);

        return new Response([
            'kpis' => $kpis,
            'top_recent_trips' => $topTrips,
            'spending_trend' => $trendData,
            'budget_allocation' => $budgetBreakdown,
            'ai_insights' => $this->generateAIInsights($kpis, $trendData),
            'generated_at' => now()->toIsoString(),
        ], 200);
    }

    /**
     * Detailed analytics report for a specific trip
     */
    public function getAnalytics(Request $request, string $tripId): Response {
        $trip = Trip::where('user_id', $request->user()->id)->findOrFail($tripId);

        $expensesByCategory = Expense::where('trip_id', $trip->id)
            ->groupBy('category')
            ->sum('amount')
            ->map(fn($amount) => ['category' => $amount['category'], 'total' => $amount['amount']]);

        // Daily spending breakdown
        $dailySpending = Expense::where('trip_id', $trip->id)
            ->groupBy('date')
            ->sum('amount')
            ->sortByDesc('date');

        // Compare predicted vs actual cost
        $prediction = $this->pricePredictionService->predictFinalCost($trip);
        $actualTotal = Expense::where('trip_id', $trip->id)->sum('amount');
        $variance = $prediction['predicted_total_cost'] - $actualTotal;
        $variancePercent = $actualTotal > 0 ? round(($variance / $actualTotal) * 100, 2) : 0;

        return new Response([
            'trip_summary' => $trip,
            'expenses_by_category' => $expensesByCategory,
            'daily_spending' => $dailySpending->toArray(),
            'cost_analysis' => [
                'predicted_total' => $prediction['predicted_total_cost'],
                'actual_total' => $actualTotal,
                'variance_abs' => $variance,
                'variance_pct' => $variancePercent,
                'within_budget' => abs($variancePercent) < 10,
            ],
            'optimization_suggestions' => $this->generateOptimizationSuggestions($expensesByCategory, $variancePercent),
        ], 200);
    }

    /**
     * Exportable analytics report in various formats
     */
    public function generateReport(Request $request, array $format = ['pdf', 'excel']): Response {
        $userId = $request->user()->id;
        $startDate = $request->input('start_date', now()->subMonths(3)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $tripId = $request->input('trip_id');

        $query = Trip::where('user_id', $userId)
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($tripId) {
            $query->where('id', $tripId);
        }

        $trips = $query->get();

        $reportData = [
            'metadata' => [
                'generated_by' => 'VoyageAI BI Engine',
                'generated_at' => now()->toIsoString(),
                'user_id' => $userId,
                'period' => ["from" => $startDate, "to" => $endDate],
                'version' => '2.0',
            ],
            'summary_kpis' => $this->calculateKPISForPeriod($userId, $startDate, $endDate),
            'trip_details' => $this->prepareTripDetails($trips),
            'recommendations' => $this->generatePeriodRecommendations($trips, $userId),
        ];

        $filePath = $this->exportToFormat($reportData, $format[0]);

        return newResponse([
            'file_url' => Storage::url($filePath),
            'file_size' => Storage::size($filePath),
            'expires_at' => now()->addHours(24)->toIsoString(),
        ], 200);
    }

    /**
     * Calculate period KPIs
     */
    private function calculateKPISForPeriod(int $userId, string $startDate, string $endDate): array {
        $trips = Trip::where('user_id', $userId)
            ->whereBetween('start_date', [$startDate, $endDate])
            ->get();

        return [
            'total_trips_in_period' => count($trips),
            'total_spent_in_period' => Expense::where('trip_id', function($q) use ($trips) {
                $q->whereIn('trip_id', $trips->pluck('id'));
            })->sum('amount'),
            'avg_trip_cost' => count($trips) > 0 ? $trips->avg('budget') : 0,
            'unique_destinations' => $trips->pluck('destination')->unique()->count(),
            'categories_visited' => Expense::where('trip_id', function($q) use ($trips) {
                $q->whereIn('trip_id', $trips->pluck('id'));
            })->distinct()->groupBy('category')->count(),
        ];
    }

    /**
     * Get monthly spending trend
     */
    private function getSpendingTrend(int $userId): array {
        $monthlyExpenses = Expense::where('user_id', $userId)
            ->groupByRaw('DATE_FORMAT(created_date, "%Y-%m")')
            ->select(DB::raw('DATE_FORMAT(created_date, "%Y-%m") as month'), DB::raw('SUM(amount) as total'))
            ->orderBy('month')
            ->limit(12)
            ->get();

        return $monthlyExpenses->map(function($item) {
            return [
                'period' => $item->month,
                'spent' => (float)$item->total,
                'trip_count' => Trip::whereMonth('start_date', explode('-', $item->month)[1])
                    ->whereYear('start_date', explode('-', $item->month)[0])
                    ->where('user_id', $userId)
                    ->count(),
            ];
        })->toArray();
    }

    /**
     * Get budget allocation breakdown by category
     */
    private function getBudgetBreakdown(int $userId): array {
        $breakdown = Expense::where('user_id', $userId)
            ->groupBy('category')
            ->select('category', DB::raw('SUM(amount) as total'))
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn($item) => ['category' => $item->category, 'percentage' => round($item->total / max(Expense::where('user_id', $userId)->sum('amount'), 1) * 100, 2)]);

        $predicted = $this->predictCategoryAllocation($userId);

        return [
            'actual_breakdown' => $breakdown->toArray(),
            'predicted_allocation' => $predicted,
            'discrepancy' => $this->calculateDiscrepancy($breakdown, $predicted),
        ];
    }

    /**
     * Calculate discrepancy between actual and predicted allocation
     */
    private function calculateDiscrepancy(array $actual, array $predicted): array {
        $allCategories = array_merge(array_column($actual, 'category'), array_keys($predicted));
        $discrepancy = [];

        foreach ($allCategories as $cat) {
            $actualItem = null;
            foreach ($actual as $item) {
                if ($item['category'] === $cat) {
                    $actualItem = $item;
                    break;
                }
            }
            $actualVal = $actualItem ? $actualItem['percentage'] : 0;
            $predVal = $predicted[$cat] ?? 0;
            $diff = abs($actualVal - $predVal);
            if ($diff > 5) {
                $discrepancy[$cat] = [
                    'actual' => $actualVal,
                    'predicted' => $predVal,
                    'deviation_pct' => $diff,
                    'action_needed' => true,
                ];
            }
        }

        return $discrepancy;
    }

    /**
     * Predict typical category allocation based on user history
     */
    private function predictCategoryAllocation(int $userId): array {
        $patterns = Expense::where('user_id', $userId)
            ->groupBy('category')
            ->select('category', DB::raw('COUNT(*) as frequency'))
            ->orderByDesc('frequency')
            ->limit(3)
            ->get();

        $allocation = [];
        $totalFreq = $patterns->sum('frequency');

        foreach ($patterns as $pattern) {
            $allocation[$pattern->category] = round(($pattern->frequency / $totalFreq) * 100, 1);
        }

        $missing = ['accommodation', 'transportation', 'food', 'activities', 'shopping'];
        foreach ($missing as $cat) {
            if (!isset($allocation[$cat])) {
                $allocation[$cat] = 10;
            }
        }

        $total = array_sum($allocation);
        if ($total !== 100) {
            foreach (array_keys($allocation) as $cat) {
                $allocation[$cat] = round(($allocation[$cat] / $total) * 100, 1);
            }
        }

        return $allocation;
    }

    /**
     * Generate AI-powered insights from KPIs and trends
     */
    private function generateAIInsights(array $kpis, array $trend): array {
        $insights = [];

        if ($kpis['remaining_budget'] < ($kpis['total_budget_allocated'] * 0.3)) {
            $insights[] = [
                'type' => 'warning',
                'message' => 'Budget is running low quickly - only ' . round($kpis['remaining_budget'] / $kpis['total_budget_allocated'] * 100, 1) . '% remaining',
                'recommendation' => 'Consider reducing discretionary spending or extending trip duration',
            ];
        }

        $currentMonthSpending = collect($trend)->filter(fn($t) => $t['period'] == date('Y-m'))->first();
        if ($currentMonthSpending && $currentMonthSpending['spent'] > ($kpis['total_spent'] / max(count($trend), 1) * 1.5)) {
            $insights[] = [
                'type' => 'info',
                'message' => 'This month spending is higher than average - consider adjusting future allocations',
                'recommendation' => 'Review category breakdown to identify overspending areas',
            ];
        }

        if ($kpis['trips_this_month'] >= 3) {
            $insights[] = [
                'type' => 'positive',
                'message' => 'Active traveler! You\'re planning ' . $kpis['trips_this_month'] . ' trips this month',
                'recommendation' => 'Consider upgrading to premium plan for advanced features',
            ];
        }

        if ($kpis['avg_trip_cost'] > 2000 && $kpis['total_trips'] > 5) {
            $insights[] = [
                'type' => 'opportunity',
                'message' => 'High-value traveler profile detected - explore exclusive partner offers',
                'recommendation' => 'Contact support for premium partnership opportunities',
            ];
        }

        return $insights;
    }

    /**
     * Generate optimization suggestions based on expense data
     */
    private function generateOptimizationSuggestions(array $expensesByCategory, int $variancePercent): array {
        $suggestions = [];

        if ($variancePercent > 15) {
            $suggestions[] = 'Significant cost overrun detected. Review expense categories that exceeded projections.';
        } elseif ($variancePercent < -15) {
            $suggestions[] = 'You came in under budget! Consider allocating savings to experiences or extending your trip.';
        }

        if (count($expensesByCategory) > 0) {
            $topCategory = max($expensesByCategory, fn($x) => $x['total']);
            $total = array_sum(array_column($expensesByCategory, 'total'));
            if ($total > 0 && $topCategory['total'] > ($total * 0.4)) {
                $percentage = round(($topCategory['total'] / $total) * 100);
                $suggestions[] .= "The {$topCategory['category']} category accounts for {$percentage}% of spending. Consider finding alternatives.";
            }
        }

        return $suggestions;
    }

    /**
     * Prepare detailed trip information for reports
     */
    private function prepareTripDetails(Collection $trips): array {
        return $trips->map(function($trip) {
            $expenses = Expense::where('trip_id', $trip->id)->groupBy('category')->sum('amount');
            $prediction = $this->pricePredictionService->predictFinalCost($trip);

            return [
                'id' => $trip->id,
                'destination' => $trip->destination,
                'budget' => $trip->budget,
                'duration_days' => $trip->duration,
                'start_date' => $trip->start_date,
                'end_date' => $trip->end_date,
                'actual_spending' => $expenses,
                'predicted_cost' => $prediction['predicted_total_cost'],
                'variance' => $prediction['predicted_total_cost'] - $expenses,
                'variance_pct' => $expenses > 0 ? round((($prediction['predicted_total_cost'] - $expenses) / $expenses) * 100, 2) : 0,
                'status' => $trip->status,
            ];
        })->toArray();
    }

    /**
     * Generate recommendations based on travel patterns
     */
    private function generatePeriodRecommendations(Collection $trips, int $userId): array {
        $recommendations = [];

        $destinationsVisited = $trips->pluck('destination')->unique()->take(3)->toArray();
        if (count($destinationsVisited) >= 2) {
            $recommendations[] = "Based on your visits to " . implode(', ', $destinationsVisited) . ", you might also consider nearby destinations with similar appeal.";
        }

        $totalSpent = Expense::where('user_id', $userId)->sum('amount');
        if ($totalSpent > 5000) {
            $recommendations[] = 'You are an experienced traveler - consider booking through our premium partnerships for exclusive deals.';
        }

        $recentTravels = $trips->sortDesc('start_date')->take(3);
        if ($recentTravels->count() >= 2) {
            $daysBetween = $recentTravels->map(function($trip, $index) use ($recentTravels) {
                if ($index < $recentTravels->count() - 1) {
                    return $recentTravels->slice($index + 1)->first()->start_date->diffInDays($trip->end_date);
                }
                return null;
            })->filter()->average();

            if ($daysBetween < 30) {
                $recommendations[] = 'You travel frequently - consider setting up a recurring travel planning workflow for faster trip creation.';
            }
        }

        return $recommendations;
    }

    /**
     * Export report to specified format
     */
    private function exportToFormat(array $data, string $format): string {
        $filename = "bi_report_{$format}_".now()->timestamp;
        $path = "exports/{$filename}.{$format}";

        Storage::put($path, serialize($data));

        return $path;
    }
}