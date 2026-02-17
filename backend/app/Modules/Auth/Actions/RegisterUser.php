<?php

namespace App\Modules\Auth\Actions;

use App\Modules\Auth\Events\UserRegistered;
use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Hash;

final readonly class RegisterUser
{
    public function execute(string $name, string $email, string $password): User
    {
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        UserRegistered::dispatch($user);

        return $user;
    }
}
