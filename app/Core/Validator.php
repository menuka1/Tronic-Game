<?php
namespace App\Core;

/**
 * Validator::check($_POST, ['email' => 'required|email|max:190'])
 * Returns only the validated keys (trimmed strings; '' becomes null).
 */
final class Validator
{
    public static function check(array $input, array $rules, array $labels = []): array
    {
        $out = [];
        $errors = [];
        foreach ($rules as $field => $spec) {
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $raw = $input[$field] ?? null;
            $value = is_string($raw) ? trim($raw) : '';
            if (str_starts_with($field, 'password') && is_string($raw)) {
                $value = $raw;
            }
            $parts = explode('|', $spec);
            if ($value === '') {
                if (in_array('required', $parts, true)) {
                    $errors[$field] = "$label is required.";
                }
                $out[$field] = null;
                continue;
            }
            foreach ($parts as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $bad = match ($name) {
                    'email' => filter_var($value, FILTER_VALIDATE_EMAIL) === false ? "$label must be a valid email address." : null,
                    'int' => preg_match('/^-?\d{1,9}$/', $value) !== 1 ? "$label must be a whole number." : null,
                    'decimal' => !is_numeric($value) ? "$label must be a number." : null,
                    'min' => mb_strlen($value) < (int) $arg ? "$label must be at least $arg characters." : null,
                    'max' => mb_strlen($value) > (int) $arg ? "$label must be at most $arg characters." : null,
                    'gte' => (float) $value < (float) $arg ? "$label must be at least $arg." : null,
                    'lte' => (float) $value > (float) $arg ? "$label must be at most $arg." : null,
                    'in' => !in_array($value, explode(',', (string) $arg), true) ? "$label has an invalid value." : null,
                    'phone' => preg_match('/^\+?[0-9 ()-]{7,20}$/', $value) !== 1 ? "$label must be a valid phone number." : null,
                    'date' => strtotime($value) === false ? "$label must be a valid date." : null,
                    default => null,
                };
                if ($bad !== null) {
                    $errors[$field] = $bad;
                    break;
                }
            }
            $out[$field] = $value;
        }
        if ($errors) {
            throw new UserError(implode(' ', $errors), $errors);
        }
        return $out;
    }
}
