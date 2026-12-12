<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_returns_token_and_creates_regular_user(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Siti',
            'email' => ' Siti@Contoh.TEST ',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin', // must be ignored
        ])->assertCreated()
            ->assertJsonPath('data.user.email', 'siti@contoh.test')
            ->assertJsonPath('data.user.is_admin', false)
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertSame(UserRole::User, User::where('email', 'siti@contoh.test')->first()->role);
    }

    public function test_register_validation_messages(): void
    {
        User::factory()->create(['email' => 'ada@contoh.test']);

        $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'ada@contoh.test',
            'password' => '123',
            'password_confirmation' => '456',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Nama wajib diisi.')
            ->assertJsonPath('errors.email.0', 'Email ini sudah terdaftar. Silakan masuk.')
            ->assertJsonStructure(['message', 'errors' => ['password']]);
    }

    public function test_login_and_me(): void
    {
        User::factory()->create(['email' => 'budi@contoh.test', 'password' => 'rahasia123']);

        $token = $this->postJson('/api/auth/login', ['email' => 'Budi@contoh.test', 'password' => 'rahasia123'])
            ->assertOk()
            ->json('data.token');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'budi@contoh.test');
    }

    public function test_wrong_password_gives_generic_message(): void
    {
        User::factory()->create(['email' => 'budi@contoh.test', 'password' => 'rahasia123']);

        $this->postJson('/api/auth/login', ['email' => 'budi@contoh.test', 'password' => 'salah'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');

        $this->postJson('/api/auth/login', ['email' => 'tidakada@contoh.test', 'password' => 'salah'])
            ->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');
    }

    public function test_logout_revokes_token(): void
    {
        User::factory()->create(['email' => 'budi@contoh.test', 'password' => 'rahasia123']);
        $token = $this->postJson('/api/auth/login', ['email' => 'budi@contoh.test', 'password' => 'rahasia123'])->json('data.token');

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertSame(0, PersonalAccessToken::count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_me_requires_login_with_friendly_message(): void
    {
        $this->getJson('/api/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Silakan masuk terlebih dahulu.']);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'x@contoh.test', 'password' => 'salah'])->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', ['email' => 'x@contoh.test', 'password' => 'salah'])->assertStatus(429);
    }
}
