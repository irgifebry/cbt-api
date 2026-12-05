<?php

namespace Tests\Feature;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_membuat_peserta_dan_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Peserta Baru',
            'email' => 'peserta-baru@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'instruktur',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'peserta');

        $this->assertIsString($response->json('data.token'));
        $this->assertNotSame('', $response->json('data.token'));
        $this->assertDatabaseHas('users', [
            'email' => 'peserta-baru@example.test',
            'role' => 'peserta',
        ]);
        $this->assertTrue(Hash::check('rahasia123', User::whereEmail('peserta-baru@example.test')->firstOrFail()->password));
    }

    public function test_register_request_membuang_role_dari_payload_json(): void
    {
        $request = RegisterRequest::create(
            '/api/register',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name' => 'Peserta Baru',
                'email' => 'peserta-baru@example.test',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'role' => 'instruktur',
            ], JSON_THROW_ON_ERROR)
        );

        // Sebelum disiapkan, role dari payload JSON masih terbaca.
        $this->assertSame('instruktur', $request->input('role'));

        $method = new \ReflectionMethod($request, 'prepareForValidation');
        $method->setAccessible(true);
        $method->invoke($request);

        $this->assertNull($request->input('role'));
        $this->assertSame('Peserta Baru', $request->input('name'));
    }

    public function test_login_salah_password(): void
    {
        User::create([
            'name' => 'Peserta Contoh',
            'email' => 'peserta@example.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'peserta@example.test',
            'password' => 'kata-sandi-salah',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_me_tanpa_token(): void
    {
        $response = $this->getJson('/api/me');

        $response->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_logout_mencabut_token_saat_ini(): void
    {
        $user = User::create([
            'name' => 'Peserta Contoh',
            'email' => 'peserta@example.test',
            'password' => Hash::make('rahasia123'),
        ]);

        // Token kedua milik user yang sama: logout tidak boleh mencabut token ini.
        $tokenLain = $user->createToken('cbt-web')->plainTextToken;

        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertOk()->json('data.token');

        $this->assertIsString($token);

        $this->withToken($token)->getJson('/api/me')->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->withToken($token)->postJson('/api/logout')->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        // Setiap permintaan HTTP nyata memakai instance aplikasi baru; dalam test
        // guard di-cache lintas permintaan sehingga perlu di-reset.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/me')->assertStatus(401)
            ->assertJsonPath('success', false);

        // Token lain tetap valid setelah token yang dipakai logout dicabut.
        $this->app['auth']->forgetGuards();

        $this->withToken($tokenLain)->getJson('/api/me')->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }
}
