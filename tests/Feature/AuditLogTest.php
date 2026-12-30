<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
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

    public function test_perubahan_city_tercatat_di_audit_log(): void
    {
        $city = $this->buatCity();
        $log = $this->captureLog('audit');

        $this->actingAs($this->operator, 'api')
            ->patchJson("/api/cities/{$city->id}", ['name' => 'Surabaya Baru'])
            ->assertOk();

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame('city.updated', $lines[0]['message']);
        $this->assertSame($this->operator->id, $lines[0]['context']['user_id']);
        $this->assertSame($city->id, $lines[0]['context']['id']);
        $this->assertEquals(
            ['name' => ['old' => 'Kota Surabaya', 'new' => 'Surabaya Baru']],
            $lines[0]['context']['changes'],
        );
    }

    public function test_city_baru_tercatat_dengan_semua_kolom_dan_old_null(): void
    {
        $log = $this->captureLog('audit');

        $this->actingAs($this->operator, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '35.73',
                'name' => 'Kota Malang',
            ])
            ->assertCreated();

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame('city.created', $lines[0]['message']);
        $this->assertEquals([
            'province_id' => ['old' => null, 'new' => $this->province->id],
            'code' => ['old' => null, 'new' => '35.73'],
            'name' => ['old' => null, 'new' => 'Kota Malang'],
        ], $lines[0]['context']['changes']);
    }

    public function test_hapus_dan_pulihkan_city_menulis_tepat_dua_baris(): void
    {
        $city = $this->buatCity();
        $log = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/cities/{$city->id}")
            ->assertNoContent();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$city->id}/restore")
            ->assertOk();

        $lines = $this->logLines($log);
        $this->assertSame(
            ['city.deleted', 'city.restored'],
            array_column($lines, 'message'),
        );
        $this->assertNull($lines[0]['context']['changes']['name']['new']);
        $this->assertSame('Kota Surabaya', $lines[0]['context']['changes']['name']['old']);
    }

    public function test_province_dan_district_juga_tercatat(): void
    {
        $city = $this->buatCity();
        $log = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/provinces', ['code' => 'BLI', 'name' => 'Bali'])
            ->assertCreated();

        $district = District::create([
            'city_id' => $city->id,
            'code' => '35.78.01',
            'name' => 'Karang Pilang',
        ]);

        $this->actingAs($this->operator, 'api')
            ->patchJson("/api/districts/{$district->id}", ['name' => 'Karangpilang'])
            ->assertOk();

        $messages = array_column($this->logLines($log), 'message');
        $this->assertSame(['province.created', 'district.created', 'district.updated'], $messages);
    }

    public function test_request_yang_ditolak_tidak_menulis_audit_log(): void
    {
        $city = $this->buatCity();
        District::create(['city_id' => $city->id, 'code' => '35.78.01', 'name' => 'Karang Pilang']);
        $log = $this->captureLog('audit');

        // 403: user biasa
        $this->actingAs($this->user, 'api')
            ->patchJson("/api/cities/{$city->id}", ['name' => 'X'])
            ->assertForbidden();

        // 409: city masih punya district
        $this->actingAs($this->operator, 'api')
            ->deleteJson("/api/cities/{$city->id}")
            ->assertStatus(409);

        // 422: validasi gagal
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/cities', ['province_id' => 999, 'code' => '99.99', 'name' => 'X'])
            ->assertUnprocessable();

        $this->assertSame([], $this->logLines($log));
    }

    public function test_seeder_tidak_menulis_audit_log(): void
    {
        $log = $this->captureLog('audit');

        $this->seed();

        $this->assertSame([], $this->logLines($log));
    }
}