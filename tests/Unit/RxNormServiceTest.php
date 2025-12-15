<?php

namespace Tests\Unit;

use App\Services\RxNormService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RxNormServiceTest extends TestCase
{
    use RefreshDatabase;

    private RxNormService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new RxNormService();
        Cache::flush();
    }

    public function test_search_drugs_returns_results(): void
    {
        Http::fake([
            'rxnav.nlm.nih.gov/REST/drugs*' => Http::response([
                'drugGroup' => [
                    'conceptGroup' => [
                        [
                            'conceptProperties' => [
                                [
                                    'rxcui' => '123456',
                                    'name' => 'Aspirin 325 MG Oral Tablet',
                                    'tty' => 'SBD',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $results = $this->service->searchDrugs('aspirin');

        $this->assertIsArray($results);
        $this->assertNotEmpty($results);
        $this->assertEquals('123456', $results[0]['rxcui']);
    }

    public function test_search_drugs_caches_results(): void
    {
        Http::fake([
            'rxnav.nlm.nih.gov/REST/drugs*' => Http::response([
                'drugGroup' => [
                    'conceptGroup' => [
                        [
                            'conceptProperties' => [
                                [
                                    'rxcui' => '123456',
                                    'name' => 'Aspirin 325 MG Oral Tablet',
                                    'tty' => 'SBD',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // First call
        $this->service->searchDrugs('aspirin');
        
        // Second call should use cache
        $this->service->searchDrugs('aspirin');

        // Should only make one HTTP request
        Http::assertSentCount(1);
    }

    public function test_get_rxcui_history_status_returns_data(): void
    {
        Http::fake([
            'rxnav.nlm.nih.gov/REST/rxcui/123456/historystatus*' => Http::response([
                'rxcuiStatusHistory' => [
                    'definitionalFeatures' => [
                        'ingredientAndStrength' => [
                            ['baseName' => 'Aspirin'],
                        ],
                        'doseFormGroupConcept' => [
                            ['doseFormGroupName' => 'Oral Tablet'],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = $this->service->getRxcuiHistoryStatus('123456');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('base_names', $result);
        $this->assertArrayHasKey('dose_form_group_names', $result);
        $this->assertContains('Aspirin', $result['base_names']);
    }

    public function test_validate_rxcui_returns_true_for_valid_rxcui(): void
    {
        Http::fake([
            'rxnav.nlm.nih.gov/REST/rxcui/123456/properties*' => Http::response([
                'properties' => [
                    'name' => 'Aspirin 325 MG Oral Tablet',
                ],
            ], 200),
        ]);

        $result = $this->service->validateRxcui('123456');

        $this->assertTrue($result);
    }

    public function test_validate_rxcui_returns_false_for_invalid_rxcui(): void
    {
        Http::fake([
            'rxnav.nlm.nih.gov/REST/rxcui/invalid/properties*' => Http::response([], 404),
        ]);

        $result = $this->service->validateRxcui('invalid');

        $this->assertFalse($result);
    }

    public function test_get_drug_properties_returns_data(): void
    {
        Http::fake([
            'rxnav.nlm.nih.gov/REST/rxcui/123456/properties*' => Http::response([
                'properties' => [
                    'name' => 'Aspirin 325 MG Oral Tablet',
                    'rxcui' => '123456',
                ],
            ], 200),
        ]);

        $result = $this->service->getDrugProperties('123456');

        $this->assertIsArray($result);
        $this->assertEquals('Aspirin 325 MG Oral Tablet', $result['name']);
    }
}

