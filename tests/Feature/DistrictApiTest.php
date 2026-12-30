<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistrictApiTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    private User $operator;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);

        $province = Province::create(['code' => 'JATIM', 'name' => 'Jawa Timur']);
        $this->city = City::create([
            'province_id' => $province->id,
            'code' => '35.78',
            'name' => 'Kota Surabaya',
        ]);
    }

    public function test_daftar_district_per_city_hanya_berisi_milik_city_itu(): void
    {
        $lain = City::create([
            'province_id' => $this->city->province_id,
            'code' => '35.73',
            'name' => 'Kota Malang',
        ]);
        District::create(['city_id' => $this->city->id, 'code' => '35.78.01', 'name' => 'Karang Pilang']);
        District::create(['city_id' => $lain->id, 'code' => '35.73.01', 'name' => 'Kedungkandang']);

        $this->actingAs($this->user, 'api')
            ->getJson("/api/cities/{$this->city->id}/districts")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', '35.78.01');
    }

    public function test_daftar_district_dari_city_yang_tidak_ada_dibalas_404(): void
    {
        $this->actingAs($this->user, 'api')
            ->getJson('/api/cities/999/districts')
            ->assertNotFound();
    }

    public function test_user_biasa_tidak_boleh_menambah_district_tapi_operator_boleh(): void
    {
        $body = ['city_id' => $this->city->id, 'code' => '35.78.02', 'name' => 'Wonocolo'];

        $this->actingAs($this->user, 'api')
            ->postJson('/api/districts', $body)
            ->assertForbidden();

        $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', $body)
            ->assertCreated()
            ->assertJsonPath('data.code', '35.78.02');
    }

    public function test_district_dengan_city_yang_tidak_ada_dibalas_422(): void
    {
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', ['city_id' => 999, 'code' => '99.99.99', 'name' => 'X'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['city_id']);
    }
}