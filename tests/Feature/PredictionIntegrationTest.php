<?php

namespace Tests\Feature;

use Tests\TestCase;

class PredictionIntegrationTest extends TestCase
{
    public function test_dashboard_renders_with_ml_model_metadata(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('linearregression_v2_20261123_104848');
        $response->assertSee('SIPEKA_ML');
    }

    public function test_ml_health_endpoint_reports_pkl_and_h5_models(): void
    {
        $response = $this->getJson('/ml/health');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'healthy')
            ->assertJsonPath('ml_model_loaded', true)
            ->assertJsonPath('model_version', 'linearregression_v2_20261123_104848');

        $formats = $response->json('available_formats');
        $this->assertContains('pkl', $formats);
        $this->assertContains('h5', $formats);
    }

    public function test_ml_daily_and_summary_and_spot_endpoints_return_predictions(): void
    {
        $daily = $this->getJson('/ml/predict/daily?wilayah=Semua&timeframe=daily');
        $daily->assertStatus(200)
            ->assertJsonPath('satuan', 'm3')
            ->assertJsonPath('model_version', 'linearregression_v2_20261123_104848')
            ->assertJsonCount(37, 'data');

        $summary = $this->getJson('/ml/predict/summary?timeframe=daily');
        $summary->assertStatus(200)
            ->assertJsonCount(5);

        $spot = $this->getJson('/ml/predict/spot/1');
        $spot->assertStatus(200)
            ->assertJsonPath('spot_id', 1)
            ->assertJsonPath('satuan', 'm3')
            ->assertJsonStructure([
                'spot_id',
                'lps',
                'volume_prediksi_m3',
                'status_kedaruratan',
                'rekomendasi_truk',
                'forecast',
            ]);

        $titik = $this->getJson('/ml/predict/titik?titik=Sungai+Utan+Kayu+Jl+Pengayoman');
        $titik->assertStatus(200)
            ->assertJsonPath('model_version', 'linearregression_v2_20261123_104848')
            ->assertJsonStructure(['tanggal', 'titik_lokasi', 'prediksi_m3']);

        $spots = $this->getJson('/ml/spots');
        $spots->assertStatus(200)
            ->assertJsonPath('total', 963);

        // Test endpoint lazy-loading paginasi spot
        $paginated = $this->getJson('/ml/spots?offset=0&limit=12');
        $paginated->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('limit', 12)
            ->assertJsonPath('offset', 0)
            ->assertJsonPath('has_more', true)
            ->assertJsonCount(12, 'data');

        $filteredWil = $this->getJson('/ml/spots?wilayah=JAKARTA+PUSAT&limit=5');
        $filteredWil->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(5, 'data');
    }

    public function test_lazy_loading_spots_pagination_and_search(): void
    {
        // 1. Ambil halaman kedua (offset=12, limit=24)
        $chunk = $this->getJson('/ml/spots?offset=12&limit=24');
        $chunk->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('offset', 12)
            ->assertJsonPath('limit', 24)
            ->assertJsonPath('has_more', true)
            ->assertJsonCount(24, 'data')
            ->assertJsonStructure([
                'success',
                'total_all',
                'total',
                'offset',
                'limit',
                'has_more',
                'data' => [
                    '*' => [
                        'id_spot',
                        'wilayah_grup',
                        'lps',
                        'nama_koordinator',
                        'lat',
                        'lng',
                        'ml_prediksi_m3',
                        'ml_status',
                        'ml_truk',
                        'ml_beban_persen',
                    ],
                ],
            ]);

        // 2. Pencarian kata kunci (q=Saluran)
        $search = $this->getJson('/ml/spots?q=Saluran&limit=5');
        $search->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(5, 'data');
    }
}
