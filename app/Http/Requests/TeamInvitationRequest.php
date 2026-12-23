<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class TeamInvitationRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email', 'max:255', $this->hasNoAccount(...), $this->notInvitedYet(...)],
        ];
    }

    /**
     * Invited people create their account from the invitation and have no team
     * of their own, so people who already have an account cannot join.
     */
    private function hasNoAccount(string $attribute, string $value, Closure $fail): void
    {
        if (User::query()->whereRaw('lower(email) = ?', [Str::lower($value)])->exists()) {
            $fail('This person already has an account. Only people without an account can be invited.');
        }
    }

    private function notInvitedYet(string $attribute, string $value, Closure $fail): void
    {
        $exists = $this->user()->currentTeam()->invitations()
            ->whereRaw('lower(email) = ?', [Str::lower($value)])
            ->exists();

        if ($exists) {
            $fail('This address is already invited.');
        }
    }
}
