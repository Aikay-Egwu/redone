<?php

namespace App\Rules;

use App\Support\Recurrence\RecurrenceRule;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * Ensures the submitted RRULE subset can be parsed by the recurrence engine,
 * surfacing the parser message so the user knows exactly what went wrong.
 */
class ValidRecurrenceRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The recurrence rule must be a string.');

            return;
        }

        try {
            RecurrenceRule::parse($value);
        } catch (InvalidArgumentException $e) {
            $fail($e->getMessage());
        }
    }
}
