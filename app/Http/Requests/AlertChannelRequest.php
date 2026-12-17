<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AlertChannelRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email', 'max:255', $this->notAddedYet(...)],
        ];
    }

    /**
     * Compare in PHP, because the stored addresses are encrypted.
     */
    private function notAddedYet(string $attribute, string $value, Closure $fail): void
    {
        $exists = $this->user()->currentTeam()->alertChannels
            ->contains(fn ($channel) => strcasecmp($channel->config['email'] ?? '', $value) === 0);

        if ($exists) {
            $fail('This address already receives alerts.');
        }
    }
}
