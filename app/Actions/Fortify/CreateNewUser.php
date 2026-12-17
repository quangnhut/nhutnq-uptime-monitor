<?php

namespace App\Actions\Fortify;

use App\Enums\AlertChannelType;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user, with a team they own
     * and email alerts to their own address.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
            ]);

            $team = Team::create(['name' => Str::limit($input['name'], 240, '')."'s team"]);
            $team->users()->attach($user, ['role' => TeamRole::Owner]);
            $team->alertChannels()->create([
                'type' => AlertChannelType::Email,
                'config' => ['email' => $user->email],
                // No extra link: users cannot add monitors before they verify this address.
                'confirmed_at' => now(),
            ]);

            return $user;
        });
    }
}
