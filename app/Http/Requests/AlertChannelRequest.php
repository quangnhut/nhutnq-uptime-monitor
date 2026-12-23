<?php

namespace App\Http\Requests;

use App\Enums\AlertChannelType;
use App\Rules\PublicUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'type' => ['required', Rule::enum(AlertChannelType::class)],
            ...match ($this->enum('type', AlertChannelType::class)) {
                AlertChannelType::Email => [
                    'email' => ['bail', 'required', 'string', 'email', 'max:255', $this->notAddedYet(...)],
                ],
                AlertChannelType::Telegram => [
                    // The token becomes part of a URL, so accept nothing but its exact format.
                    'bot_token' => ['required', 'string', 'regex:/^\d{1,20}:[A-Za-z0-9_-]{30,100}$/D'],
                    'chat_id' => ['bail', 'required', 'string', 'regex:/^(-?\d{1,20}|@\w{5,32})$/D', $this->notAddedYet(...)],
                ],
                AlertChannelType::Webhook => [
                    'webhook_url' => ['bail', 'required', 'string', 'max:2048', 'url:https', new PublicUrl, $this->notAddedYet(...)],
                ],
                null => [],
            },
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bot_token.regex' => 'This is not a bot token. It looks like 123456:ABC-DEF...',
            'chat_id.regex' => 'Enter a number such as -1001234567890, or a channel name such as @mychannel.',
            'webhook_url.url' => 'Enter a URL that starts with https://',
        ];
    }

    /**
     * Get the settings to store for the channel.
     *
     * @return array<string, string>
     */
    public function config(): array
    {
        return $this->safe()->except('type');
    }

    /**
     * Compare in PHP, because the stored settings are encrypted.
     */
    private function notAddedYet(string $attribute, string $value, Closure $fail): void
    {
        $exists = $this->user()->currentTeam()->alertChannels
            ->contains(fn ($channel) => strcasecmp($channel->config[$attribute] ?? '', $value) === 0);

        if ($exists) {
            $fail('This destination already receives alerts.');
        }
    }
}
