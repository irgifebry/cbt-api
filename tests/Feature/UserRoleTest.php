<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_baru_berperan_peserta_dan_bisa_membuat_token(): void
    {
        $user = \App\Models\User::create([
            'name' => 'Peserta Contoh',
            'email' => 'peserta@example.test',
            'password' => bcrypt('rahasia123'),
        ]);
        $this->assertSame('peserta', $user->role);
        $this->assertTrue(method_exists($user, 'createToken'));
    }
}
