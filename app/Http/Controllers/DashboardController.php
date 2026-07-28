<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\AiInsightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    protected AnalyticsService $analytics;
    protected AiInsightService $ai;

    public function __construct(AnalyticsService $analytics, AiInsightService $ai)
    {
        $this->analytics = $analytics;
        $this->ai = $ai;
    }

    /**
     * KPI stats untuk cards
     */
    public function stats(): JsonResponse
    {
        try {
            return response()->json($this->analytics->getKpiStats());
        } catch (\Exception $e) {
            Log::error('Dashboard stats error', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Gagal memuat data statistik'], 500);
        }
    }

    /**
     * Semua data chart sekaligus
     */
    public function charts(): JsonResponse
    {
        try {
            return response()->json([
                'condition'     => $this->analytics->getConditionChart(),
                'department'    => $this->analytics->getDepartmentChart(),
                'category'      => $this->analytics->getCategoryChart(),
                'monthly_trend' => $this->analytics->getMonthlyTrend(),
                'value_by_cat'  => $this->analytics->getValueByCategory(),
                'top_depr'      => $this->analytics->getTopDepreciation(),
                'transfer_trend'=> $this->analytics->getTransferTrend(),
            ]);
        } catch (\Exception $e) {
            Log::error('Dashboard charts error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['error' => 'Gagal memuat data chart', 'detail' => $e->getMessage()], 500);
        }
    }

    /**
     * AI-generated insight
     */
    public function aiInsight(): JsonResponse
    {
        try {
            return response()->json($this->ai->generateInsight());
        } catch (\Exception $e) {
            Log::error('Dashboard AI insight error', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Gagal memuat insight AI'], 500);
        }
    }
}
