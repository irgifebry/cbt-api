<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'role:instruktur'])
            ->get('/api/_role-test/instruktur', fn () => response()->json(['success' => true]));

        Route::middleware(['auth:sanctum', 'role:instruktur,peserta'])
            ->get('/api/_role-test/semua', fn () => response()->json(['success' => true]));
    }

    private function buatUser(string $role): User
    {
        return User::create([
            'name' => 'Pengguna '.$role,
            'email' => $role.'-'.uniqid().'@example.test',
            'password' => Hash::make('rahasia123'),
            'role' => $role,
        ]);
    }

    public function test_tanpa_autentikasi_ditolak(): void
    {
        $this->getJson('/api/_role-test/instruktur')
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_peran_salah_ditolak(): void
    {
        Sanctum::actingAs($this->buatUser('peserta'));

        $this->getJson('/api/_role-test/instruktur')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Akses ditolak. Peran tidak memiliki izin untuk aksi ini.')
            ->assertJsonPath('errors', null);
    }

    public function test_peran_yang_diizinkan_lolos(): void
    {
        Sanctum::actingAs($this->buatUser('instruktur'));

        $this->getJson('/api/_role-test/instruktur')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_beberapa_peran_sekaligus(): void
    {
        Sanctum::actingAs($this->buatUser('peserta'));

        $this->getJson('/api/_role-test/semua')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_peran_tidak_dikenal_ditolak(): void
    {
        Sanctum::actingAs($this->buatUser('admin'));

        $this->getJson('/api/_role-test/semua')
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }
}
