<?php

namespace App\Http\Controllers;

use App\Models\UserDrug;
use App\Services\RxNormService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MedicationController extends Controller
{
    public function __construct(
        private RxNormService $rxNormService
    ) {}

    /**
     * Add a drug to user's medication list
     */
    public function addDrug(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rxcui' => 'required|string',
        ]);

        $rxcui = $validated['rxcui'];
        $user = $request->user();

        // Validate rxcui exists
        if (!$this->rxNormService->validateRxcui($rxcui)) {
            return response()->json([
                'message' => 'Invalid rxcui provided',
            ], 422);
        }

        // Check if drug already exists for user
        $existingDrug = UserDrug::where('user_id', $user->id)
            ->where('rxcui', $rxcui)
            ->first();

        if ($existingDrug) {
            return response()->json([
                'message' => 'Drug already exists in your medication list',
            ], 409);
        }

        // Get drug properties and history
        $drugProperties = $this->rxNormService->getDrugProperties($rxcui);
        $historyData = $this->rxNormService->getRxcuiHistoryStatus($rxcui);

        $userDrug = UserDrug::create([
            'user_id' => $user->id,
            'rxcui' => $rxcui,
            'drug_name' => $drugProperties['name'] ?? null,
            'base_names' => $historyData['base_names'] ?? [],
            'dose_form_group_names' => $historyData['dose_form_group_names'] ?? [],
        ]);

        return response()->json([
            'message' => 'Drug added successfully',
            'drug' => [
                'id' => $userDrug->id,
                'rxcui' => $userDrug->rxcui,
                'drug_name' => $userDrug->drug_name,
                'base_names' => $userDrug->base_names,
                'dose_form_group_names' => $userDrug->dose_form_group_names,
            ],
        ], 201);
    }

    /**
     * Delete a drug from user's medication list
     */
    public function deleteDrug(Request $request, string $rxcui): JsonResponse
    {
        $user = $request->user();

        // Validate rxcui format
        if (empty($rxcui)) {
            return response()->json([
                'message' => 'Invalid rxcui provided',
            ], 422);
        }

        $userDrug = UserDrug::where('user_id', $user->id)
            ->where('rxcui', $rxcui)
            ->first();

        if (!$userDrug) {
            return response()->json([
                'message' => 'Drug not found in your medication list',
            ], 404);
        }

        $userDrug->delete();

        return response()->json([
            'message' => 'Drug deleted successfully',
        ]);
    }

    /**
     * Get all drugs from user's medication list
     */
    public function getUserDrugs(Request $request): JsonResponse
    {
        $user = $request->user();

        $drugs = UserDrug::where('user_id', $user->id)
            ->get()
            ->map(function ($drug) {
                return [
                    'id' => $drug->id,
                    'rxcui' => $drug->rxcui,
                    'drug_name' => $drug->drug_name,
                    'base_names' => $drug->base_names ?? [],
                    'dose_form_group_names' => $drug->dose_form_group_names ?? [],
                ];
            });

        return response()->json([
            'message' => 'Medication list retrieved successfully',
            'drugs' => $drugs,
        ]);
    }
}
