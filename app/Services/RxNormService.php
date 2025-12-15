<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RxNormService
{
    private const BASE_URL = 'https://rxnav.nlm.nih.gov/REST';
    private const CACHE_TTL = 3600; // 1 hour cache

    /**
     * Search for drugs using RxNorm getDrugs endpoint
     *
     * @param string $drugName
     * @param string $tty
     * @return array
     */
    public function searchDrugs(string $drugName, string $tty = 'SBD'): array
    {
        $cacheKey = "rxnorm_search_{$tty}_" . md5($drugName);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($drugName, $tty) {
            try {
                $response = Http::timeout(10)->get(self::BASE_URL . '/drugs.json', [
                    'name' => $drugName,
                    'tty' => $tty,
                ]);

                if (!$response->successful()) {
                    Log::error('RxNorm API error', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                    return [];
                }

                $data = $response->json();
                
                if (!isset($data['drugGroup']['conceptGroup'])) {
                    return [];
                }

                $results = [];
                foreach ($data['drugGroup']['conceptGroup'] as $conceptGroup) {
                    if (isset($conceptGroup['conceptProperties'])) {
                        foreach ($conceptGroup['conceptProperties'] as $concept) {
                            $results[] = [
                                'rxcui' => $concept['rxcui'] ?? null,
                                'name' => $concept['name'] ?? null,
                                'tty' => $concept['tty'] ?? null,
                            ];
                        }
                    }
                }

                return $results;
            } catch (\Exception $e) {
                Log::error('RxNorm search error', [
                    'message' => $e->getMessage(),
                    'drug_name' => $drugName,
                ]);
                return [];
            }
        });
    }

    /**
     * Get drug history status with ingredient and dosage form information
     *
     * @param string $rxcui
     * @return array
     */
    public function getRxcuiHistoryStatus(string $rxcui): array
    {
        $cacheKey = "rxnorm_history_{$rxcui}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($rxcui) {
            try {
                $response = Http::timeout(10)->get(self::BASE_URL . '/rxcui/' . $rxcui . '/historystatus.json');

                if (!$response->successful()) {
                    Log::error('RxNorm history API error', [
                        'rxcui' => $rxcui,
                        'status' => $response->status(),
                    ]);
                    return [
                        'base_names' => [],
                        'dose_form_group_names' => [],
                    ];
                }

                $data = $response->json();
                
                $baseNames = [];
                $doseFormGroupNames = [];

                if (isset($data['rxcuiStatusHistory']['definitionalFeatures']['ingredientAndStrength'])) {
                    foreach ($data['rxcuiStatusHistory']['definitionalFeatures']['ingredientAndStrength'] as $ingredient) {
                        if (isset($ingredient['baseName'])) {
                            $baseNames[] = $ingredient['baseName'];
                        }
                    }
                }

                if (isset($data['rxcuiStatusHistory']['definitionalFeatures']['doseFormGroupConcept'])) {
                    foreach ($data['rxcuiStatusHistory']['definitionalFeatures']['doseFormGroupConcept'] as $doseForm) {
                        if (isset($doseForm['doseFormGroupName'])) {
                            $doseFormGroupNames[] = $doseForm['doseFormGroupName'];
                        }
                    }
                }

                return [
                    'base_names' => array_unique($baseNames),
                    'dose_form_group_names' => array_unique($doseFormGroupNames),
                ];
            } catch (\Exception $e) {
                Log::error('RxNorm history error', [
                    'message' => $e->getMessage(),
                    'rxcui' => $rxcui,
                ]);
                return [
                    'base_names' => [],
                    'dose_form_group_names' => [],
                ];
            }
        });
    }

    /**
     * Validate if an rxcui exists
     *
     * @param string $rxcui
     * @return bool
     */
    public function validateRxcui(string $rxcui): bool
    {
        $cacheKey = "rxnorm_validate_{$rxcui}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($rxcui) {
            try {
                $response = Http::timeout(10)->get(self::BASE_URL . '/rxcui/' . $rxcui . '/properties.json');

                return $response->successful() && isset($response->json()['properties']);
            } catch (\Exception $e) {
                Log::error('RxNorm validation error', [
                    'message' => $e->getMessage(),
                    'rxcui' => $rxcui,
                ]);
                return false;
            }
        });
    }

    /**
     * Get drug properties by rxcui
     *
     * @param string $rxcui
     * @return array|null
     */
    public function getDrugProperties(string $rxcui): ?array
    {
        $cacheKey = "rxnorm_properties_{$rxcui}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($rxcui) {
            try {
                $response = Http::timeout(10)->get(self::BASE_URL . '/rxcui/' . $rxcui . '/properties.json');

                if (!$response->successful() || !isset($response->json()['properties'])) {
                    return null;
                }

                return $response->json()['properties'];
            } catch (\Exception $e) {
                Log::error('RxNorm properties error', [
                    'message' => $e->getMessage(),
                    'rxcui' => $rxcui,
                ]);
                return null;
            }
        });
    }
}

