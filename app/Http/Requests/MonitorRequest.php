<?php

namespace App\Http\Requests;

use App\Rules\PublicUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MonitorRequest extends FormRequest
{
    /**
     * The check intervals a user can choose, in seconds.
     *
     * @var array<int, string>
     */
    public const INTERVALS = [
        60 => 'Every minute',
        300 => 'Every 5 minutes',
        900 => 'Every 15 minutes',
        3600 => 'Every hour',
    ];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'string', 'bail', 'max:2048', 'url:http,https', new PublicUrl],
            'interval_seconds' => ['required', 'integer', Rule::in(array_keys(self::INTERVALS))],
            // Stay well below the 60 second Horizon job timeout.
            'timeout_seconds' => ['required', 'integer', 'between:1,30'],
            'expected_status' => ['required', 'integer', 'between:200,599'],
            'keyword' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'url' => 'URL',
            'interval_seconds' => 'check interval',
            'timeout_seconds' => 'timeout',
        ];
    }
}
