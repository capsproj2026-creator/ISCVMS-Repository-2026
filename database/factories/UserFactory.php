<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : database/factories/UserFactory.php
| Class    : Database\Factories\UserFactory
| Other project classes used by this file:
|   App\Models\User  →  app/Models/User.php
| Public methods on this class: definition, unverified
|
|
| How to follow this file
| Class: Database\Factories\UserFactory.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Class: Database\Factories\UserFactory.
     *
     * definition — Define the model's default state.
     *
     * @return array<string, mixed>.
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Class: Database\Factories\UserFactory.
     *
     * unverified — Indicate that the model's email address should be unverified.
     * should be unverified.
     *
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
