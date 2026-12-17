<?php

namespace App\Rules;

use App\Monitoring\BlockedAddressException;
use App\Monitoring\PublicHost;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Gives early feedback in forms. DNS can change later, so the job checks again.
 */
class PublicUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $publicHost = app(PublicHost::class);

        try {
            $publicHost->addresses($publicHost->normalize((string) parse_url($value, PHP_URL_HOST)));
        } catch (BlockedAddressException) {
            $fail('The :attribute must point to a public website.');
        }
    }
}
