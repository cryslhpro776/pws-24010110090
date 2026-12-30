<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreTest extends TestCase
{
    use RefreshDatabase;

    private Province $province;

    private City $city;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = User::factory()->create(['role' => 'operator']);

        $this->province = Province::create(['code' => 'JATIM', 'name' => 'Jawa Timur']);
        $this->city = City::create([
            'province_id' => $this->province->id,
            'code' => '35.78',
            'name' => 'Kota Surabaya',
        ]);
    }

    public function test_operator_tidak_boleh_memulihkan_city(): void
    {
        $this->city->delete();

        $this->actingAs($this->operator, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertForbidden();

        $this->assertSoftDeleted($this->city);
    }

    public function test_admin_bisa_memulihkan_city(): void
    {
        $this->city->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.code', '35.78');

        $this->assertNotSoftDeleted($this->city);
    }

    public function test_city_dengan_province_terhapus_tidak_bisa_dipulihkan(): void
    {
        $this->city->delete();
        $this->province->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertStatus(409)
            ->assertJson(['message' => 'Province is deleted.']);
    }

    public function test_memulihkan_city_yang_tidak_terhapus_dibalas_404(): void
    {
        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertNotFound();
    }

    public function test_district_hanya_bisa_dipulihkan_admin_dan_city_harus_ada(): void
    {
        $district = District::create([
            'city_id' => $this->city->id,
            'code' => '35.78.01',
            'name' => 'Karang Pilang',
        ]);
        $district->delete();

        $this->actingAs($this->operator, 'api')
            ->postJson("/api/districts/{$district->id}/restore")
            ->assertForbidden();

        $this->city->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$district->id}/restore")
            ->assertStatus(409)
            ->assertJson(['message' => 'City is deleted.']);

        $this->city->restore();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$district->id}/restore")
            ->assertOk();

        $this->assertNotSoftDeleted($district);
    }
}