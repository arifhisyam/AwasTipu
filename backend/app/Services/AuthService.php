<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Registration and token-based login (Laravel Sanctum personal access tokens). */
class AuthService
{
    /** @return array{user: User, token: string} */
    public function register(string $name, string $email, string $password): array
    {
        // role is not fillable, so every new account is a regular user.
        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);

        return ['user' => $user, 'token' => $this->issueToken($user)];
    }

    /**
     * @return array{user: User, token: string}
     *
     * @throws ValidationException with one generic message (does not reveal which field was wrong)
     */
    public function login(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        return ['user' => $user, 'token' => $this->issueToken($user)];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    private function issueToken(User $user): string
    {
        return $user->createToken('awastipu-web')->plainTextToken;
    }
}
