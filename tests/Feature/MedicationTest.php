<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDrug;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MedicationTest extends TestCase
{
    use RefreshDatabase;

    private function authenticateUser(): User
    {
        $user = User::factory()->create();
        return $user;
    }

    public function test_unauthenticated_user_cannot_add_drug(): void
    {
        $response = $this->postJson('/api/medications', [
            'rxcui' => '123456',
        ]);

        $response->assertStatus(401);
    }

    public function test_user_can_add_drug_to_medication_list(): void
    {
        $user = $this->authenticateUser();
        $token = $user->createToken('test-token')->plainTextToken;

        Http::fake([
            'rxnav.nlm.nih.gov/REST/rxcui/123456/properties*' => Http::response([
                'properties' => [
                    'name' => 'Aspirin 325 MG Oral Tablet',
                ],
            ], 200),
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

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/medications', [
                'rxcui' => '123456',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'drug' => ['id', 'rxcui', 'drug_name', 'base_names', 'dose_form_group_names'],
            ]);

        $this->assertDatabaseHas('user_drugs', [
            'user_id' => $user->id,
            'rxcui' => '123456',
        ]);
    }

    public function test_user_cannot_add_invalid_rxcui(): void
    {
        $user = $this->authenticateUser();
        $token = $user->createToken('test-token')->plainTextToken;

        Http::fake([
            'rxnav.nlm.nih.gov/REST/rxcui/invalid/properties*' => Http::response([], 404),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/medications', [
                'rxcui' => 'invalid',
            ]);

        $response->assertStatus(422);
    }

    public function test_user_cannot_add_duplicate_drug(): void
    {
        $user = $this->authenticateUser();
        $token = $user->createToken('test-token')->plainTextToken;

        UserDrug::factory()->create([
            'user_id' => $user->id,
            'rxcui' => '123456',
        ]);

        Http::fake([
            'rxnav.nlm.nih.gov/REST/rxcui/123456/properties*' => Http::response([
                'properties' => [
                    'name' => 'Aspirin 325 MG Oral Tablet',
                ],
            ], 200),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/medications', [
                'rxcui' => '123456',
            ]);

        $response->assertStatus(409);
    }

    public function test_user_can_delete_drug_from_medication_list(): void
    {
        $user = $this->authenticateUser();
        $token = $user->createToken('test-token')->plainTextToken;

        $userDrug = UserDrug::factory()->create([
            'user_id' => $user->id,
            'rxcui' => '123456',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/medications/123456');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Drug deleted successfully']);

        $this->assertDatabaseMissing('user_drugs', [
            'id' => $userDrug->id,
        ]);
    }

    public function test_user_cannot_delete_nonexistent_drug(): void
    {
        $user = $this->authenticateUser();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/medications/999999');

        $response->assertStatus(404);
    }

    public function test_user_can_get_all_their_drugs(): void
    {
        $user = $this->authenticateUser();
        $token = $user->createToken('test-token')->plainTextToken;

        UserDrug::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/medications');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'drugs' => [
                    '*' => ['id', 'rxcui', 'drug_name', 'base_names', 'dose_form_group_names'],
                ],
            ])
            ->assertJsonCount(3, 'drugs');
    }

    public function test_user_only_sees_their_own_drugs(): void
    {
        $user1 = $this->authenticateUser();
        $user2 = User::factory()->create();

        $token1 = $user1->createToken('test-token')->plainTextToken;

        UserDrug::factory()->count(2)->create([
            'user_id' => $user1->id,
        ]);

        UserDrug::factory()->count(3)->create([
            'user_id' => $user2->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->getJson('/api/medications');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'drugs');
    }
}

