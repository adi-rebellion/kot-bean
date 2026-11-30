<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OnlineSystemUserService
{
    public function userFor(Restaurant $restaurant): User
    {
        $email = sprintf('online-orders@%s.kotbean.internal', $restaurant->slug);

        $existing = User::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('email', $email)
            ->first();

        if ($existing) {
            return $existing;
        }

        $role = Role::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('slug', 'owner')
            ->first();

        return User::create([
            'restaurant_id' => $restaurant->id,
            'role_id' => $role?->id,
            'name' => 'Online Orders',
            'email' => $email,
            'password' => Hash::make(Str::password(32)),
            'is_active' => false,
        ]);
    }
}
