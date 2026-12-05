<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * KPI Cards — statistik utama dashboard
     */
    public function getKpiStats(): array
    {
        $assets = Asset::withoutGlobalScope('department');

        $total = $assets->count();
        $baik = (clone $assets)->where('condition', 'Baik')->count();
        $rusak = (clone $assets)->where('condition', 'Rusak')->count();
        $disposal = (clone $assets)->where('condition', 'Disposal')->count();

        $totalValue = (clone $assets)->sum('acquisition_cost');
        $totalDepreciation = (clone $assets)->sum('depreciation');
        $bookValue = $totalValue - $totalDepreciation;

        // Aset baru bulan ini
        $now = Carbon::now();
        $newThisMonth = (clone $assets)
            ->whereYear('acquisition_date', $now->year)
            ->whereMonth('acquisition_date', $now->month)
            ->count();

        // Aset baru bulan lalu (untuk komparasi)
        $lastMonth = Carbon::now()->subMonth();
        $newLastMonth = (clone $assets)
            ->whereYear('acquisition_date', $lastMonth->year)
            ->whereMonth('acquisition_date', $lastMonth->month)
            ->count();

        $monthChange = $newLastMonth > 0
            ? round(($newThisMonth - $newLastMonth) / $newLastMonth * 100, 1)
            : ($newThisMonth > 0 ? 100 : 0);

        // Transfer bulan ini
        $transfersThisMonth = AssetHistory::whereYear('transfer_date', $now->year)
            ->whereMonth('transfer_date', $now->month)
            ->count();

        return [
            'total'              => $total,
            'baik'               => $baik,
            'rusak'              => $rusak,
            'disposal'           => $disposal,
            'baik_pct'           => $total > 0 ? round($baik / $total * 100, 1) : 0,
            'rusak_pct'          => $total > 0 ? round($rusak / $total * 100, 1) : 0,
            'disposal_pct'       => $total > 0 ? round($disposal / $total * 100, 1) : 0,
            'total_value'        => $totalValue,
            'book_value'         => $bookValue,
            'total_depreciation' => $totalDepreciation,
            'new_this_month'     => $newThisMonth,
            'month_change'       => $monthChange,
            'transfers_this_month' => $transfersThisMonth,
        ];
    }

    /**
     * Data chart — Aset berdasarkan kondisi (Donut)
     */
    public function getConditionChart(): array
    {
        $data = Asset::withoutGlobalScope('department')
            ->select('condition', DB::raw('count(*) as total'))
            ->groupBy('condition')
            ->get();

        return [
            'labels' => $data->pluck('condition')->toArray(),
            'data'   => $data->pluck('total')->toArray(),
            'colors' => ['#1cc88a', '#e74a3b', '#858796'],
        ];
    }

    /**
     * Data chart — Aset per departemen (Horizontal Bar)
     */
    public function getDepartmentChart(): array
    {
        $data = Asset::withoutGlobalScope('department')
            ->select('asset_owner', DB::raw('count(*) as total'))
            ->groupBy('asset_owner')
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $data->pluck('asset_owner')->toArray(),
            'data'   => $data->pluck('total')->toArray(),
        ];
    }

    /**
     * Data chart — Aset per kategori (Pie)
     */
    public function getCategoryChart(): array
    {
        $data = Asset::withoutGlobalScope('department')
            ->select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $colors = [
            '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e',
            '#e74a3b', '#858796', '#5a5c69', '#2e59d9',
            '#17a673', '#2c9faf', '#d1d3de', '#e0e5ec',
        ];

        return [
            'labels' => $data->pluck('category')->toArray(),
            'data'   => $data->pluck('total')->toArray(),
            'colors' => array_slice($colors, 0, $data->count()),
        ];
    }

    /**
     * Data chart — Trend aset baru per bulan (Line, 12 bulan terakhir)
     */
    public function getMonthlyTrend(): array
    {
        $start = Carbon::now()->subMonths(11)->startOfMonth();
        $end = Carbon::now()->endOfMonth();

        $rows = Asset::withoutGlobalScope('department')
            ->selectRaw("date_trunc('month', acquisition_date) as month, count(*) as total")
            ->whereBetween('acquisition_date', [$start, $end])
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Convert ke array dengan key format 'Y-m' agar Cocok
        $data = [];
        foreach ($rows as $row) {
            $key = Carbon::parse($row->getAttribute('month'))->format('Y-m');
            $data[$key] = $row->getAttribute('total');
        }

        $labels = [];
        $values = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $key = $date->format('Y-m');
            $labels[] = $date->format('M Y');
            $values[] = $data[$key] ?? 0;
        }

        return [
            'labels' => $labels,
            'data'   => $values,
        ];
    }

    /**
     * Data chart — Total nilai akuisisi per kategori (Bar)
     */
    public function getValueByCategory(): array
    {
        $data = Asset::withoutGlobalScope('department')
            ->select('category', DB::raw('sum(acquisition_cost) as total_value'))
            ->groupBy('category')
            ->orderByDesc('total_value')
            ->get();

        return [
            'labels' => $data->pluck('category')->toArray(),
            'data'   => $data->pluck('total_value')->map(fn($v) => round($v / 1000000, 2))->toArray(),
        ];
    }

    /**
     * Top 5 aset dengan depresiasi tertinggi
     */
    public function getTopDepreciation(): array
    {
        return Asset::withoutGlobalScope('department')
            ->select('asset_number', 'asset_name', 'acquisition_cost', 'depreciation', 'category')
            ->where('acquisition_cost', '>', 0)
            ->orderByDesc('depreciation')
            ->limit(5)
            ->get()
            ->map(fn($a) => [
                'number'   => $a->asset_number,
                'name'     => $a->asset_name,
                'cost'     => $a->acquisition_cost ?? 0,
                'depr'     => $a->depreciation ?? 0,
                'category' => $a->category,
                'pct'      => $a->acquisition_cost > 0 ? round(($a->depreciation ?? 0) / $a->acquisition_cost * 100, 1) : 0,
            ])
            ->toArray();
    }

    /**
     * Transfer activity — jumlah transfer per bulan (6 bulan terakhir)
     */
    public function getTransferTrend(): array
    {
        $labels = [];
        $values = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $labels[] = $date->format('M Y');

            $count = AssetHistory::whereYear('transfer_date', $date->year)
                ->whereMonth('transfer_date', $date->month)
                ->count();

            $values[] = $count;
        }

        return [
            'labels' => $labels,
            'data'   => $values,
        ];
    }

    /**
     * Ringkasan data mentah untuk AI
     */
    public function getDataSummaryForAi(): string
    {
        $kpi = $this->getKpiStats();
        $condition = $this->getConditionChart();
        $departments = $this->getDepartmentChart();
        $categories = $this->getCategoryChart();
        $trend = $this->getMonthlyTrend();
        $topDepr = $this->getTopDepreciation();

        $summary = "RINGKASAN DATA ASET GUM:\n";
        $summary .= "- Total Aset: {$kpi['total']}\n";
        $summary .= "- Kondisi: Baik {$kpi['baik']} ({$kpi['baik_pct']}%), Rusak {$kpi['rusak']} ({$kpi['rusak_pct']}%), Disposal {$kpi['disposal']} ({$kpi['disposal_pct']}%)\n";
        $summary .= "- Total Nilai Akuisisi: Rp " . number_format($kpi['total_value'], 0, ',', '.') . "\n";
        $summary .= "- Nilai Buku: Rp " . number_format($kpi['book_value'], 0, ',', '.') . "\n";
        $summary .= "- Aset Baru Bulan Ini: {$kpi['new_this_month']} ({$kpi['month_change']}% vs bulan lalu)\n";
        $summary .= "- Transfer Bulan Ini: {$kpi['transfers_this_month']}\n\n";

        $summary .= "DISTRIBUSI PER DEPARTEMEN:\n";
        foreach ($departments['labels'] as $i => $dept) {
            $summary .= "- {$dept}: {$departments['data'][$i]} aset\n";
        }

        $summary .= "\nDISTRIBUSI PER KATEGORI:\n";
        foreach ($categories['labels'] as $i => $cat) {
            $summary .= "- {$cat}: {$categories['data'][$i]} aset\n";
        }

        $summary .= "\nTREND 6 BULAN TERAKHIR (Jumlah Aset Baru):\n";
        $len = count($trend['labels']);
        for ($i = max(0, $len - 6); $i < $len; $i++) {
            $summary .= "- {$trend['labels'][$i]}: {$trend['data'][$i]} aset baru\n";
        }

        $summary .= "\nTOP 5 ASET DEPRESIASI TERTINGGI:\n";
        foreach ($topDepr as $a) {
            $summary .= "- {$a['number']} ({$a['name']}): Rp " . number_format($a['depr'], 0, ',', '.') . " ({$a['pct']}% dari Rp " . number_format($a['cost'], 0, ',', '.') . ")\n";
        }

        return $summary;
    }
}
