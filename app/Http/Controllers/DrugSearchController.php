<?php

namespace App\Http\Controllers;

use App\Services\RxNormService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DrugSearchController extends Controller
{
    public function __construct(
        private RxNormService $rxNormService
    ) {}

    /**
     * Search for drugs (public endpoint)
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'drug_name' => 'required|string|min:2|max:255',
        ]);

        $drugName = $validated['drug_name'];
        
        // Search for drugs using RxNorm API
        $searchResults = $this->rxNormService->searchDrugs($drugName, 'SBD');
        
        // Get top 5 results
        $topResults = array_slice($searchResults, 0, 5);
        
        $results = [];
        
        foreach ($topResults as $result) {
            if (!isset($result['rxcui'])) {
                continue;
            }
            
            $rxcui = $result['rxcui'];
            
            // Get history status for ingredient and dosage form information
            $historyData = $this->rxNormService->getRxcuiHistoryStatus($rxcui);
            
            $results[] = [
                'rxcui' => $rxcui,
                'drug_name' => $result['name'] ?? null,
                'ingredient_base_names' => $historyData['base_names'] ?? [],
                'dosage_form' => $historyData['dose_form_group_names'] ?? [],
            ];
        }
        
        return response()->json([
            'message' => 'Search completed',
            'results' => $results,
        ]);
    }
}
