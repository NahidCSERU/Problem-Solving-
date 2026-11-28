<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class OfficeEmail implements ValidationRule
{
    /**
     * Validate that the email address belongs to the configured office domain.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = ltrim(strtolower(trim((string) config('psms.office_email_domain'))), '@');

        if ($domain === '') {
            return;
        }

        if (! str_ends_with(strtolower((string) $value), '@'.$domain)) {
            $fail('The :attribute must be an official office email address ending with @'.$domain.'.');
        }
    }
}
