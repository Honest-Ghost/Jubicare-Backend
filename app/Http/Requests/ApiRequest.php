<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Base for every JSON body. Mirrors the contract's strict objects: any field that is not
 * declared in rules() is rejected with 422 VALIDATION_ERROR (no silent mass assignment).
 * RBAC is enforced by the `role` middleware, so authorize() is always true here.
 */
abstract class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $allowed = $this->allowedPaths();
            foreach ($this->unknownPaths($this->all(), '', $allowed) as $path) {
                $v->errors()->add($path, 'Unknown field.');
            }
            foreach ($this->extraChecks() as $field => $message) {
                $v->errors()->add($field, $message);
            }
        });
    }

    /** Cross-field rules (refinements). Return [field => message] for each failure. */
    protected function extraChecks(): array
    {
        return [];
    }

    /** @return array<string, true> every rule key and each of its parent paths */
    private function allowedPaths(): array
    {
        $paths = [];
        foreach (array_keys($this->rules()) as $key) {
            $parts = explode('.', $key);
            for ($i = 1; $i <= count($parts); $i++) {
                $paths[implode('.', array_slice($parts, 0, $i))] = true;
            }
        }

        return $paths;
    }

    /** @return list<string> */
    private function unknownPaths(array $input, string $prefix, array $allowed): array
    {
        $unknown = [];
        foreach ($input as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
            if (! isset($allowed[$path])) {
                $unknown[] = $path;

                continue;
            }
            if (! is_array($value)) {
                continue;
            }
            if (array_is_list($value)) {
                foreach ($value as $item) {
                    if (is_array($item) && ! array_is_list($item) && isset($allowed["{$path}.*"])) {
                        $unknown = [...$unknown, ...$this->unknownPaths($item, "{$path}.*", $allowed)];
                    }
                }
            } elseif ($this->hasChildren($path, $allowed)) {
                $unknown = [...$unknown, ...$this->unknownPaths($value, $path, $allowed)];
            }
        }

        return $unknown;
    }

    private function hasChildren(string $path, array $allowed): bool
    {
        foreach (array_keys($allowed) as $key) {
            if (str_starts_with($key, $path.'.')) {
                return true;
            }
        }

        return false;
    }
}
