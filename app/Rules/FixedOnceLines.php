<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** A document's warehouse, purchase or booking stays as it is once it has lines: the lines were checked against it. */
class FixedOnceLines implements ValidationRule
{
    public function __construct(private string $table, private mixed $id, private string $lines, private string $key)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $id = is_object($this->id) ? $this->id->id : $this->id;
        if (! $id || ! DB::table($this->lines)->where($this->key, $id)->exists()) {
            return;
        }
        $column = str_contains($attribute, '.') ? substr($attribute, strrpos($attribute, '.') + 1) : $attribute;
        $saved = DB::table($this->table)->where('id', $id)->value($column);
        if ((string) $saved !== (string) $value) {
            $fail(__('This document already has lines, so :attribute stays as it is. Remove the lines first to change it.'));
        }
    }
}
