<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatusPageRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        $statusPage = $this->route('status_page');
        $team = $statusPage?->team ?? $this->user()->currentTeam();

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:63',
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/D',
                Rule::unique('status_pages')->ignore($statusPage),
            ],
            'monitors' => ['array', 'max:100'],
            // Without the team check, anyone could publish another team's monitors.
            'monitors.*' => ['integer', Rule::exists('monitors', 'id')->where('team_id', $team->id)],
            'positions' => ['array'],
            'positions.*' => ['nullable', 'integer', 'between:0,999'],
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
            'slug.regex' => 'Use only lowercase letters, numbers and single dashes.',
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
            'slug' => 'address',
            'positions.*' => 'position',
        ];
    }

    /**
     * Get the chosen monitors with their positions, ready for sync().
     *
     * @return array<int, array{position: int}>
     */
    public function monitorsToSync(): array
    {
        $positions = $this->validated('positions', []);

        return collect($this->validated('monitors', []))
            ->mapWithKeys(fn (int|string $id) => [(int) $id => ['position' => (int) ($positions[$id] ?? 0)]])
            ->all();
    }
}
