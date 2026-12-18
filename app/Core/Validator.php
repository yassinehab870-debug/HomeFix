<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use InvalidArgumentException;

/**
 * Reusable server-side validator (rubric: data validation).
 *
 * Rules are given per field as "rule|rule:arg" strings or arrays that may contain
 * closures: fn(mixed $value, array $data): ?string returning an error message or null.
 * Only the first failing rule per field is reported.
 *
 * Supported rules: required, nullable, string, email, egyptian_phone, person_name, password,
 * min_length:n, max_length:n, integer, numeric, min:n, max:n, between:a,b, in:a,b,c,
 * same:field, image, max_file_size:kb, max_files:n
 */
final class Validator
{
    public const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Largest accepted photo side in pixels (stops "decompression bomb" images). */
    public const MAX_IMAGE_SIDE = 8000;

    private const IMAGE_TYPES = ['image/jpeg' => IMAGETYPE_JPEG, 'image/png' => IMAGETYPE_PNG, 'image/webp' => IMAGETYPE_WEBP];

    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $labels   Human labels per field (default: "full_name" → "Full name").
     * @param array<string, string> $messages Custom messages keyed "field.rule".
     * @param array<string, mixed>  $files    Raw $_FILES entries keyed by field.
     */
    public function __construct(
        private array $data,
        private array $labels = [],
        private array $messages = [],
        private array $files = []
    ) {
    }

    /**
     * @param array<string, mixed>                          $data
     * @param array<string, string|array<int, string|Closure>> $rules
     * @param array<string, string>                         $labels
     * @param array<string, string>                         $messages
     * @param array<string, mixed>                          $files
     */
    public static function make(
        array $data,
        array $rules,
        array $labels = [],
        array $messages = [],
        array $files = []
    ): self {
        $validator = new self($data, $labels, $messages, $files);
        $validator->run($rules);
        return $validator;
    }

    /** @param array<string, string|array<int, string|Closure>> $rules */
    public function run(array $rules): self
    {
        foreach ($rules as $field => $fieldRules) {
            $list = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;
            $value = $this->valueFor($field, $list);

            if (in_array('nullable', $list, true) && self::isEmpty($value)) {
                continue;
            }
            foreach ($list as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }
                $error = $this->check($field, $rule, $value);
                if ($error !== null) {
                    $this->errors[$field] = $error;
                    break;
                }
            }
        }
        return $this;
    }

    /**
     * Cross-field check run after the per-field rules. The callable returns field => message;
     * a field that already has an error keeps its first one.
     *
     * @param callable(array<string, mixed>): array<string, string> $check
     */
    public function after(callable $check): self
    {
        $this->errors += $check($this->data);
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string, string> First error message per field. */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @throws ValidationException */
    public function throwIfFailed(): void
    {
        if ($this->fails()) {
            throw new ValidationException($this->errors, $this->data);
        }
    }

    /** @param array<int, string|Closure> $rules */
    private function valueFor(string $field, array $rules): mixed
    {
        $raw = false;
        foreach ($rules as $rule) {
            if (!is_string($rule)) {
                continue;
            }
            if ($rule === 'image' || str_starts_with($rule, 'max_file')) {
                return self::normalizeFiles($this->files[$field] ?? null);
            }
            // Passwords are compared exactly as typed: never trimmed.
            if ($rule === 'password' || str_starts_with($rule, 'same:')) {
                $raw = true;
            }
        }
        $value = $this->data[$field] ?? null;
        return is_string($value) && !$raw ? trim($value) : $value;
    }

    private function check(string $field, string|Closure $rule, mixed $value): ?string
    {
        if ($rule instanceof Closure) {
            return self::isEmpty($value) ? null : $rule($value, $this->data);
        }

        [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
        $label = $this->label($field);

        if ($name !== 'required' && self::isEmpty($value)) {
            return null;
        }

        $error = match ($name) {
            'required'       => self::isEmpty($value) ? "{$label} is required." : null,
            'string'         => is_string($value) ? null : "{$label} must be text.",
            'email'          => filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? null : 'Please enter a valid email address.',
            'egyptian_phone' => is_string($value) && preg_match('/^01[0-9]{9}$/', $value) === 1
                ? null : 'Phone must be 11 digits starting with 01 (e.g. 01012345678).',
            'person_name'    => self::personNameError((string) $value),
            'password'       => self::passwordStrengthError((string) $value),
            'min_length'     => mb_strlen((string) $value) >= (int) $arg ? null : "{$label} must be at least {$arg} characters.",
            'max_length'     => mb_strlen((string) $value) <= (int) $arg ? null : "{$label} must not exceed {$arg} characters.",
            'integer'        => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "{$label} must be a whole number.",
            'numeric'        => is_numeric($value) ? null : "{$label} must be a number.",
            'min'            => is_numeric($value) && (float) $value >= (float) $arg ? null : "{$label} must be at least {$arg}.",
            'max'            => is_numeric($value) && (float) $value <= (float) $arg ? null : "{$label} must not exceed {$arg}.",
            'between'        => self::betweenError($label, $value, (string) $arg),
            'in'             => in_array((string) $value, explode(',', (string) $arg), true) ? null : "Please select a valid {$this->lowerLabel($field)}.",
            'same'           => $value === ($this->data[(string) $arg] ?? null) ? null : "{$label} does not match.",
            'image'          => self::imageError($label, $value),
            'max_file_size'  => self::fileSizeError($label, $value, (int) $arg),
            'max_files'      => is_array($value) && count($value) <= (int) $arg ? null : "You can upload at most {$arg} files.",
            default          => throw new InvalidArgumentException("Unknown validation rule '{$name}'."),
        };

        return $error === null ? null : ($this->messages["{$field}.{$name}"] ?? $error);
    }

    private function label(string $field): string
    {
        return $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }

    private function lowerLabel(string $field): string
    {
        return mb_strtolower($this->label($field));
    }

    public static function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    /** Phase 1 rule kept verbatim (Phase 1 config/security.php validate_password_strength). */
    public static function passwordStrengthError(string $password): ?string
    {
        return match (true) {
            strlen($password) < 8                    => 'Password must be at least 8 characters long.',
            preg_match('/[A-Z]/', $password) !== 1   => 'Password must contain at least one uppercase letter (A-Z).',
            preg_match('/[a-z]/', $password) !== 1   => 'Password must contain at least one lowercase letter (a-z).',
            preg_match('/[0-9]/', $password) !== 1   => 'Password must contain at least one digit (0-9).',
            preg_match('/[\W_]/', $password) !== 1   => 'Password must contain at least one special character (e.g. @, #, !, $).',
            default                                  => null,
        };
    }

    /** Phase 1 rule kept verbatim (Phase 1 config/security.php validate_full_name). */
    public static function personNameError(string $name): ?string
    {
        $length = mb_strlen($name);
        return match (true) {
            $length < 2                                          => 'Full name must be at least 2 characters long.',
            $length > 100                                        => 'Full name must not exceed 100 characters.',
            preg_match('/^[\p{L}\s\-\.\']+$/u', $name) !== 1     => 'Full name may only contain letters, spaces, hyphens, and periods.',
            default                                              => null,
        };
    }

    private static function betweenError(string $label, mixed $value, string $arg): ?string
    {
        [$min, $max] = array_map('floatval', array_pad(explode(',', $arg), 2, '0'));
        if (!is_numeric($value) || (float) $value < $min || (float) $value > $max) {
            return sprintf('%s must be between %s and %s.', $label, self::num($min), self::num($max));
        }
        return null;
    }

    private static function num(float $n): string
    {
        return floor($n) === $n ? (string) (int) $n : (string) $n;
    }

    private static function imageError(string $label, mixed $files): ?string
    {
        if (!is_array($files)) {
            return "{$label} must be an image.";
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        foreach ($files as $file) {
            $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                return 'One of the files is too large. Each photo must be 5 MB or smaller.';
            }
            if ($error !== UPLOAD_ERR_OK) {
                return 'One of the files failed to upload. Please try again.';
            }
            $path = (string) $file['tmp_name'];
            $mime = is_file($path) ? $finfo->file($path) : false;
            if (!in_array($mime, self::IMAGE_MIME_TYPES, true)) {
                return 'Only JPG, PNG or WebP images are allowed.';
            }
            // The header must parse as the same image type, with sane dimensions.
            $info = @getimagesize($path);
            if ($info === false || $info[2] !== self::IMAGE_TYPES[$mime] || $info[0] < 1 || $info[1] < 1) {
                return 'One of the files is not a valid image.';
            }
            if ($info[0] > self::MAX_IMAGE_SIDE || $info[1] > self::MAX_IMAGE_SIDE) {
                return sprintf('Images may be at most %d × %d pixels.', self::MAX_IMAGE_SIDE, self::MAX_IMAGE_SIDE);
            }
        }
        return null;
    }

    private static function fileSizeError(string $label, mixed $files, int $maxKb): ?string
    {
        if (!is_array($files)) {
            return null;
        }
        foreach ($files as $file) {
            if ((int) ($file['size'] ?? 0) > $maxKb * 1024) {
                return sprintf('Each file must be %s MB or smaller.', self::num($maxKb / 1024));
            }
        }
        return null;
    }

    /**
     * Turn a single or multiple $_FILES entry into a list of uploaded files, skipping empty slots.
     *
     * @return array<int, array{name: string, type: string, tmp_name: string, error: int, size: int}>
     */
    public static function normalizeFiles(mixed $entry): array
    {
        if (!is_array($entry) || !isset($entry['name'])) {
            return [];
        }
        $files = [];
        if (is_array($entry['name'])) {
            foreach (array_keys($entry['name']) as $i) {
                $files[] = [
                    'name' => (string) $entry['name'][$i],
                    'type' => (string) ($entry['type'][$i] ?? ''),
                    'tmp_name' => (string) ($entry['tmp_name'][$i] ?? ''),
                    'error' => (int) ($entry['error'][$i] ?? UPLOAD_ERR_NO_FILE),
                    'size' => (int) ($entry['size'][$i] ?? 0),
                ];
            }
        } else {
            $files[] = [
                'name' => (string) $entry['name'],
                'type' => (string) ($entry['type'] ?? ''),
                'tmp_name' => (string) ($entry['tmp_name'] ?? ''),
                'error' => (int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($entry['size'] ?? 0),
            ];
        }
        return array_values(array_filter($files, static fn (array $f): bool => $f['error'] !== UPLOAD_ERR_NO_FILE));
    }
}
