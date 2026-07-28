<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\AiInsightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        return response()->json($this->analytics->getKpiStats());
    }

    /**
     * Semua data chart sekaligus
     */
    public function charts(): JsonResponse
    {
        return response()->json([
            'condition'     => $this->analytics->getConditionChart(),
            'department'    => $this->analytics->getDepartmentChart(),
            'category'      => $this->analytics->getCategoryChart(),
            'monthly_trend' => $this->analytics->getMonthlyTrend(),
            'value_by_cat'  => $this->analytics->getValueByCategory(),
            'top_depr'      => $this->analytics->getTopDepreciation(),
            'transfer_trend'=> $this->analytics->getTransferTrend(),
        ]);
    }

    /**
     * AI-generated insight
     */
    public function aiInsight(): JsonResponse
    {
        return response()->json($this->ai->generateInsight());
    }
}
