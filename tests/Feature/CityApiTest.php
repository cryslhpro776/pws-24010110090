<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityApiTest extends TestCase
{
    use RefreshDatabase;

    private Province $province;

    private User $admin;

    private User $operator;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);
        $this->province = Province::create(['code' => 'JATIM', 'name' => 'Jawa Timur']);
    }

    private function buatCity(string $code = '35.78', string $name = 'Kota Surabaya'): City
    {
        return City::create([
            'province_id' => $this->province->id,
            'code' => $code,
            'name' => $name,
        ]);
    }

    public function test_daftar_wilayah_tanpa_token_dibalas_401(): void
    {
        $this->getJson('/api/cities')->assertUnauthorized();
        $this->getJson('/api/districts')->assertUnauthorized();
    }

    public function test_user_biasa_bisa_melihat_daftar_dan_detail_city(): void
    {
        $city = $this->buatCity();

        $this->actingAs($this->user, 'api')
            ->getJson('/api/cities')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->user, 'api')
            ->getJson("/api/cities/{$city->id}")
            ->assertOk()
            ->assertJsonPath('data.province.code', 'JATIM');
    }

    public function test_user_biasa_tidak_boleh_menambah_mengubah_dan_menghapus_city(): void
    {
        $city = $this->buatCity();

        $this->actingAs($this->user, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '35.73',
                'name' => 'Kota Malang',
            ])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->patchJson("/api/cities/{$city->id}", ['name' => 'Baru'])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->deleteJson("/api/cities/{$city->id}")
            ->assertForbidden();

        $this->assertDatabaseMissing('cities', ['code' => '35.73']);
        $this->assertDatabaseHas('cities', ['id' => $city->id, 'name' => 'Kota Surabaya']);
    }

    public function test_operator_bisa_menambah_city(): void
    {
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '35.73',
                'name' => 'Kota Malang',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', '35.73');

        $this->assertDatabaseHas('cities', ['code' => '35.73']);
    }

    public function test_city_yang_masih_punya_district_ditolak_dengan_409(): void
    {
        $city = $this->buatCity();
        District::create(['city_id' => $city->id, 'code' => '35.78.01', 'name' => 'Karang Pilang']);

        $this->actingAs($this->operator, 'api')
            ->deleteJson("/api/cities/{$city->id}")
            ->assertStatus(409)
            ->assertJson(['message' => 'City still has districts.']);

        $this->assertNotSoftDeleted($city);
    }

    public function test_province_yang_masih_punya_city_ditolak_dengan_409(): void
    {
        $this->buatCity();

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$this->province->id}")
            ->assertStatus(409)
            ->assertJson(['message' => 'Province still has cities.']);

        $this->assertNotSoftDeleted($this->province);
    }
}