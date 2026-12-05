<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiInsightService
{
    protected AnalyticsService $analytics;

    public function __construct(AnalyticsService $analytics)
    {
        $this->analytics = $analytics;
    }

    /**
     * Generate AI insight berdasarkan data aset
     * Mendukung: OpenAI, Gemini, Groq, 9router, atau fallback rule-based
     */
    public function generateInsight(): array
    {
        $provider = config('services.ai.provider', 'local');

        return match ($provider) {
            'openai'    => $this->callOpenAi(),
            'gemini'    => $this->callGemini(),
            'groq'      => $this->callGroq(),
            '9router'   => $this->callNineRouter(),
            default     => $this->localInsight(),
        };
    }

    /**
     * OpenAI API call
     */
    private function callOpenAi(): array
    {
        $apiKey = config('services.ai.openai_key');
        if (empty($apiKey)) {
            return $this->localInsight();
        }

        $model = config('services.ai.openai_model', 'gpt-4o-mini');

        return $this->callOpenAiCompatible(
            'https://api.openai.com/v1/chat/completions',
            $apiKey,
            $model,
            'AI (OpenAI)',
            'OpenAI'
        );
    }

    /**
     * Google Gemini API call — dengan fallback model
     */
    private function callGemini(): array
    {
        $apiKey = config('services.ai.gemini_key');
        if (empty($apiKey)) {
            return $this->localInsight();
        }

        $summary = $this->analytics->getDataSummaryForAi();
        $prompt = $this->buildPrompt($summary);

        // Model dicoba dari yang paling baru ke lama
        $models = [
            config('services.ai.gemini_model'),
            'gemini-2.5-flash',
            'gemini-2.0-flash',
            'gemini-2.5-pro',
            'gemini-1.5-pro',
        ];
        $models = array_unique(array_filter($models));

        $body = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => "Anda adalah analis aset perusahaan yang ahli dalam manajemen aset dan depresiasi. Berikan insight dalam bahasa Indonesia yang singkat, padat, dan actionable. Gunakan format bullet point.\n\n{$prompt}"],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature'     => 0.7,
                'maxOutputTokens' => 800,
            ],
        ];

        foreach ($models as $model) {
            try {
                $response = Http::withoutVerifying()->timeout(60)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    $body
                );

                if ($response->successful()) {
                    $text = $response->json('candidates.0.content.parts.0.text', '');
                    if (!empty($text)) {
                        Log::info("Gemini API sukses", ['model' => $model]);
                        return ['source' => "AI (Gemini {$model})", 'insight' => $text];
                    }
                }

                Log::warning('Gemini API model gagal', [
                    'model'  => $model,
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
            } catch (\Exception $e) {
                Log::warning('Gemini API exception', ['model' => $model, 'message' => $e->getMessage()]);
            }
        }

        // Semua model gagal, fallback ke local
        Log::warning('Semua Gemini model gagal, fallback ke local insight');
        return $this->localInsight();
    }

    /**
     * Groq API call — gratis & cepat (OpenAI-compatible)
     * Daftar: https://console.groq.com  →  API Keys
     */
    private function callGroq(): array
    {
        $apiKey = config('services.ai.groq_key');
        if (empty($apiKey)) {
            return $this->localInsight();
        }

        $model = config('services.ai.groq_model', 'llama-3.3-70b-versatile');

        return $this->callOpenAiCompatible(
            'https://api.groq.com/openai/v1/chat/completions',
            $apiKey,
            $model,
            "AI (Groq {$model})",
            'Groq'
        );
    }

    /**
     * 9router API call (OpenAI-compatible local/self-hosted router)
     */
    private function callNineRouter(): array
    {
        $baseUrl = rtrim((string) config('services.ai.ninerouter_url', 'http://localhost:20128/v1'), '/');
        if (empty($baseUrl)) {
            return $this->localInsight();
        }

        $endpoint = str_ends_with($baseUrl, '/chat/completions')
            ? $baseUrl
            : (str_ends_with($baseUrl, '/v1') ? "{$baseUrl}/chat/completions" : "{$baseUrl}/v1/chat/completions");

        $apiKey = config('services.ai.ninerouter_key');
        $model = config('services.ai.ninerouter_model', 'auto');

        return $this->callOpenAiCompatible(
            $endpoint,
            $apiKey,
            $model,
            "AI (9router {$model})",
            '9router'
        );
    }

    /**
     * Shared helper untuk provider yang kompatibel dengan OpenAI Chat Completions API
     */
    private function callOpenAiCompatible(
        string $endpoint,
        ?string $apiKey,
        string $model,
        string $sourceLabel,
        string $providerName
    ): array {
        $summary = $this->analytics->getDataSummaryForAi();
        $prompt = $this->buildPrompt($summary);

        $headers = ['Content-Type' => 'application/json'];
        if (!empty($apiKey)) {
            $headers['Authorization'] = "Bearer {$apiKey}";
        }

        try {
            $response = Http::withoutVerifying()->timeout(60)->withHeaders($headers)->post($endpoint, [
                'model'       => $model,
                'stream'      => false,
                'messages'    => [
                    ['role' => 'system', 'content' => 'Anda adalah analis aset perusahaan yang ahli dalam manajemen aset dan depresiasi. Berikan insight dalam bahasa Indonesia yang singkat, padat, dan actionable. Gunakan format bullet point.'],
                    ['role' => 'user',   'content' => $prompt],
                ],
                'max_tokens'  => 2500,
                'temperature' => 0.7,
            ]);

            if ($response->successful()) {
                $text = $this->extractOpenAiContent($response);
                if (!empty($text)) {
                    Log::info("{$providerName} API sukses", ['model' => $model]);
                    return ['source' => $sourceLabel, 'insight' => $text];
                }
            }

            Log::warning("{$providerName} API error", [
                'model'  => $model,
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return $this->localInsight();
        } catch (\Exception $e) {
            Log::error("{$providerName} API exception", ['model' => $model, 'message' => $e->getMessage()]);
            return $this->localInsight();
        }
    }

    /**
     * Ekstrak konten teks dari response JSON standar maupun SSE stream (data: {...})
     */
    private function extractOpenAiContent($response): string
    {
        $text = $response->json('choices.0.message.content', '');
        if (!empty($text)) {
            return $text;
        }

        $body = $response->body();
        if (!str_contains($body, 'data:')) {
            return '';
        }

        $chunks = [];
        foreach (preg_split("/\r\n|\n|\r/", $body) as $line) {
            $line = trim($line);
            if (!str_starts_with($line, 'data:')) {
                continue;
            }
            $payload = trim(substr($line, 5));
            if ($payload === '' || $payload === '[DONE]') {
                continue;
            }
            $decoded = json_decode($payload, true);
            $delta = $decoded['choices'][0]['delta']['content'] ?? '';
            if ($delta !== '') {
                $chunks[] = $delta;
            }
        }

        return implode('', $chunks);
    }

    /**
     * Rule-based insight lokal — tidak perlu API key
     */
    private function localInsight(): array
    {
        $kpi = $this->analytics->getKpiStats();
        $topDepr = $this->analytics->getTopDepreciation();
        $insights = [];

        // 1. Kondisi aset
        if ($kpi['rusak_pct'] > 15) {
            $insights[] = "⚠️ **Tingkat kerusakan tinggi** ({$kpi['rusak_pct']}%). Pertimbangkan audit menyeluruh terhadap aset yang rusak dan jadwalkan perbaikan/replacement.";
        } elseif ($kpi['rusak_pct'] > 5) {
            $insights[] = "ℹ️ Tingkat kerusakan normal ({$kpi['rusak_pct']}%). Monitor secara berkala.";
        } else {
            $insights[] = "✅ Kondisi aset sangat baik. Hanya {$kpi['rusak_pct']}% dalam kondisi rusak.";
        }

        // 2. Disposal
        if ($kpi['disposal_pct'] > 10) {
            $insights[] = "📋 **{$kpi['disposal']} aset sudah di-disposal** ({$kpi['disposal_pct']}%). Pastikan proses replacement sudah terencana.";
        }

        // 3. Pertumbuhan
        if ($kpi['month_change'] > 50) {
            $insights[] = "📈 **Pertumbuhan aset signifikan** bulan ini (+{$kpi['month_change']}%). Pastikan kapasitas penyimpanan dan pencatatan memadai.";
        } elseif ($kpi['month_change'] < -30) {
            $insights[] = "📉 Penambahan aset menurun ({$kpi['month_change']}% vs bulan lalu). Evaluasi apakah ada bottleneck pengadaan.";
        }

        // 4. Transfer activity
        if ($kpi['transfers_this_month'] > 10) {
            $insights[] = "🔄 **Aktivitas transfer tinggi** bulan ini ({$kpi['transfers_this_month']} kali). Pastikan semua dokumentasi transfer lengkap.";
        }

        // 5. Depresiasi
        if (!empty($topDepr)) {
            $highest = $topDepr[0];
            if ($highest['pct'] > 80) {
                $insights[] = "💰 **{$highest['name']}** sudah depresiasi {$highest['pct']}%. Pertimbangkan untuk di-disposal atau replacement.";
            }
        }

        // 6. Nilai buku
        $bookPct = $kpi['total_value'] > 0
            ? round($kpi['book_value'] / $kpi['total_value'] * 100, 1)
            : 0;
        if ($bookPct < 30) {
            $insights[] = "📊 **Nilai buku hanya {$bookPct}%** dari total nilai akuisisi. Portofolio aset membutuhkan penyegaran.";
        }

        $text = implode("\n\n", $insights);

        return ['source' => 'Local Analytics Engine', 'insight' => $text];
    }

    /**
     * Build prompt untuk AI
     */
    private function buildPrompt(string $summary): string
    {
        return <<<PROMPT
{$summary}

Berdasarkan data di atas, berikan:
1. Analisis kondisi kesehatan aset perusahaan
2. Identifikasi potensi masalah atau risiko
3. Rekomendasi tindakan yang harus diambil
4. Prediksi tren jika ada pola yang menarik

Jawab dalam bahasa Indonesia, gunakan format bullet point yang mudah dibaca.
PROMPT;
    }
}
