<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the user's name and email address.
     *
     * A new address needs the current password, so a stolen session cannot take
     * over the account through a password reset, and it must be verified again.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $changesEmail = ($input['email'] ?? null) !== $user->email;

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'current_password' => [Rule::requiredIf($changesEmail), 'nullable', 'string', 'current_password:web'],
        ], [
            'current_password.required' => 'Enter your current password to change your email address.',
            'current_password.current_password' => 'This is not your current password.',
        ])->validateWithBag('updateProfileInformation');

        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
        ]);

        if ($changesEmail) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($changesEmail) {
            $user->sendEmailVerificationNotification();
        }
    }
}
