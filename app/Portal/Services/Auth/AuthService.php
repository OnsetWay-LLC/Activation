<?php

namespace App\Portal\Services\Auth;

use App\Models\RegistrationUser;

class AuthService
{
    public function login(
        string $email,
        string $password
    ): array {

        $credentials = [
            'email' => strtolower(trim($email)),
            'password' => $password,
        ];


        $registrationUser =
            RegistrationUser::query()
                ->where(
                    'email',
                    $credentials['email']
                )
                ->first();


        if (! $registrationUser) {
            abort(
                401,
                'Invalid email or password.'
            );
        }


        if (! $registrationUser->email_verified_at) {
            abort(
                403,
                'Please verify your email address before logging in.'
            );
        }


        $token = auth('client-api')
            ->attempt($credentials);


        if (! $token) {
            abort(
                401,
                'Invalid email or password.'
            );
        }


        return [
            'token' => $token,

            'user' =>
                auth('client-api')->user(),
        ];
    }


    public function me(): RegistrationUser
    {
        $user = auth('client-api')->user();

        if (! $user) {
            abort(
                401,
                'Unauthenticated.'
            );
        }

        return $user;
    }


    public function refresh(): string
    {
        return auth('client-api')
            ->refresh();
    }


    public function logout(): void
    {
        auth('client-api')
            ->logout();
    }
}