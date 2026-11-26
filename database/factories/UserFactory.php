<?php

namespace Database\Factories;

use App\Models\Office;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'office_id' => fn () => Office::firstOrCreate(['code' => 'test'], ['name' => 'Test Office'])->id,
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'must_change_password' => false,
            'is_active' => true,
        ];
    }

    /** A user of one of the seven TWG offices, with that office's role. Needs the OfficeSeeder to have run. */
    public function office(string $code): static
    {
        return $this->state(fn () => ['office_id' => Office::where('code', $code)->firstOrFail()->id])
            ->afterCreating(function (User $user) use ($code) {
                $user->assignRole(Office::DIRECTORY[$code][2]);
                if ($code === 'amia') {
                    $user->givePermissionTo('maps.upload');
                }
            });
    }
}
