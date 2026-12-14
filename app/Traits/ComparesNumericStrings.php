<?php

namespace App\Traits;

/**
 * Money columns are DECIMAL (DB-02), so a model reads them back as strings such as "3000.00"
 * while a form posts "3000". Eloquent's stock check compares those as text and calls the row
 * changed, which made `isDirty()` / `wasChanged()` true on every unchanged amount (and the
 * audit log record a change that never happened). Two numeric strings that differ only in
 * trailing decimal zeros are the same value.
 */
trait ComparesNumericStrings
{
    public function originalIsEquivalent($key)
    {
        if (array_key_exists($key, $this->attributes) && array_key_exists($key, $this->original)) {
            $a = $this->attributes[$key];
            $o = $this->original[$key];

            if ((is_string($a) || is_string($o)) && is_numeric($a) && is_numeric($o)
                && (str_contains((string) $a, '.') || str_contains((string) $o, '.'))) {
                $norm = static function ($v) {
                    $v = (string) $v;

                    return str_contains($v, '.') ? rtrim(rtrim($v, '0'), '.') : $v;
                };

                if (! preg_match('/[eE]/', (string) $a.(string) $o)) {
                    return $norm($a) === $norm($o);
                }
            }
        }

        return parent::originalIsEquivalent($key);
    }
}
