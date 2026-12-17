<?php

namespace App\Support;

use App\Http\Requests\Admin\Crm\PartyRequest;
use App\Lib\Audit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Importing lists from a CSV file (design 7.16, plan step S56): parties, exchange rates, HS codes, colours, sizes
 * and ports.
 *
 * Each file is checked first and nothing is saved until every row is right; then all rows go in together, or none.
 * Rows only add: a row whose code is already in the system is a problem to fix, never a silent change.
 * The file is kept privately (storage/app/imports), never in the public folder.
 */
class Import
{
    public const DIR = 'imports';

    public const MAX_ROWS = 2000;

    /** type => [label, columns: header => [required?, help]] */
    public const TYPES = [
        'parties' => ['Parties (buyers, factories and others)', [
            'type' => [true, 'buyer, factory, forwarder, cnf, bank, lab, inspection, agent, hotel, transport or service'],
            'code' => [true, 'Short code, capital letters and numbers, e.g. HM-SE'],
            'company_name' => [true, 'Company name'],
            'contact_person' => [true, 'Contact person'],
            'email' => [false, 'Email (optional)'],
            'mobile' => [false, 'Mobile with country code, e.g. +8801711222333 (optional)'],
            'country' => [false, 'Country name as in the country list (optional)'],
            'currency' => [false, 'Currency code, e.g. USD (optional)'],
            'address' => [false, 'Address (optional)'],
        ]],
        'exchange_rates' => ['Exchange rates', [
            'currency' => [true, 'Currency code, e.g. USD'],
            'rate_date' => [true, 'Date, YYYY-MM-DD'],
            'rate' => [true, 'Taka for one unit'],
            'buy_rate' => [false, 'Bank buying rate (blank: same as rate)'],
            'sell_rate' => [false, 'Bank selling rate (blank: same as rate)'],
        ]],
        'hs_codes' => ['HS codes', [
            'code' => [true, 'HS code, e.g. 6109.10.00'],
            'description' => [false, 'Description'],
            'uom' => [false, 'Unit code as in the unit list, e.g. PCS (optional)'],
        ]],
        'colors' => ['Colours', [
            'code' => [true, 'Colour code'],
            'name' => [true, 'Colour name'],
            'pantone' => [false, 'Pantone number (optional)'],
        ]],
        'sizes' => ['Sizes', [
            'code' => [true, 'Size code, e.g. M'],
            'name' => [true, 'Size name'],
            'sort' => [false, 'Order in lists, a whole number (optional)'],
        ]],
        'ports' => ['Ports', [
            'code' => [true, 'Port code, e.g. BDCGP'],
            'name' => [true, 'Port name'],
            'country' => [false, 'Country name as in the country list (optional)'],
            'type' => [false, 'sea, air or land (optional)'],
        ]],
    ];

    /** Two example rows for each template. */
    public const EXAMPLES = [
        'parties' => [['buyer', 'CM-01', 'Costa Moda SL', 'Lucia Gomez', 'orders@example.com', '+34611222333', 'Spain', 'USD', 'Madrid']],
        'exchange_rates' => [['USD', '2026-12-01', '122.50', '122.00', '123.00']],
        'hs_codes' => [['6109.10.00', 'T-shirts of cotton, knitted', 'PCS']],
        'colors' => [['NAVY', 'Navy Blue', '19-3832 TCX']],
        'sizes' => [['XL', 'Extra Large', '5']],
        'ports' => [['BDCGP', 'Chattogram', 'Bangladesh', 'sea']],
    ];

    public const STAGES = ['checked' => 'Checked, ready to import', 'has_errors' => 'Has problems', 'imported' => 'Imported'];

    public static function template(string $type): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, array_keys(self::TYPES[$type][1]), ',', '"', '\\');
        foreach (self::EXAMPLES[$type] ?? [] as $row) {
            fputcsv($out, $row, ',', '"', '\\');
        }
        rewind($out);

        return "\xEF\xBB\xBF" . stream_get_contents($out);
    }

    /**
     * Reads a CSV file into rows keyed by header.
     *
     * @return array [rows, problem or null]
     */
    public static function read(string $path, string $type): array
    {
        $fh = @fopen($path, 'r');
        if (! $fh) {
            return [[], __('The file could not be read.')];
        }
        $head = fgetcsv($fh, null, ',', '"', '\\');
        if (! $head) {
            return [[], __('The file is empty.')];
        }
        $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $head[0]);
        $head = array_map(fn ($h) => strtolower(trim((string) $h)), $head);
        $want = array_keys(self::TYPES[$type][1]);
        $missing = array_diff(array_keys(array_filter(self::TYPES[$type][1], fn ($c) => $c[0])), $head);
        $extra = array_diff(array_filter($head), $want);
        if ($missing || $extra) {
            fclose($fh);

            return [[], trim(($missing ? __('Missing columns: :c.', ['c' => implode(', ', $missing)]) . ' ' : '')
                . ($extra ? __('Columns not known: :c.', ['c' => implode(', ', $extra)]) . ' ' : '') . __('Use the template for this list.'))];
        }
        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($fh, null, ',', '"', '\\')) !== false) {
            $line++;
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;   // a blank line
            }
            if (count($rows) >= self::MAX_ROWS) {
                fclose($fh);

                return [[], __('A file can hold at most :n rows. Split it into smaller files.', ['n' => self::MAX_ROWS])];
            }
            $row = ['_line' => $line];
            foreach ($want as $col) {
                $i = array_search($col, $head, true);
                $v = $i === false ? null : trim((string) ($cells[$i] ?? ''));
                $row[$col] = $v === '' ? null : $v;
            }
            $rows[] = $row;
        }
        fclose($fh);

        return $rows ? [$rows, null] : [[], __('The file has a header but no rows.')];
    }

    /**
     * Checks every row and turns it into the values to save.
     *
     * @return array [records, errors: list of "Row n: message"]
     */
    public static function check(string $type, array $rows): array
    {
        $records = [];
        $errors = [];
        $seen = [];
        $lookup = fn (string $table, string $col) => DB::table($table)->whereNull('deleted_at')->get(['id', $col])
            ->mapWithKeys(fn ($r) => [strtolower(trim((string) $r->{$col})) => $r->id]);
        $countries = $lookup('countries', 'name');
        $currencies = $lookup('currencies', 'code');
        $uoms = $lookup('uoms', 'code');

        foreach ($rows as $row) {
            $n = $row['_line'];
            $data = [];
            $rules = [];
            $refs = [];
            $key = null;
            switch ($type) {
                case 'parties':
                    $data = [
                        'type' => strtolower((string) $row['type']), 'code' => strtoupper((string) $row['code']), 'company_name' => $row['company_name'],
                        'name' => $row['contact_person'], 'email' => $row['email'] ? strtolower($row['email']) : null,
                        'mobile' => $row['mobile'] ? preg_replace('/[\s\-()]+/', '', $row['mobile']) : null, 'address' => $row['address'],
                    ];
                    $rules = [
                        'type' => ['required', Rule::in(PartyRequest::NEW_TYPES)],
                        'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9\-\/_.]*$/', Rule::unique('users', 'code')],
                        'company_name' => ['required', 'string', 'min:2', 'max:191'],
                        'name' => ['required', 'string', 'min:2', 'max:191'],
                        'email' => ['nullable', 'email:rfc', 'max:191', Rule::unique('users', 'email')],
                        'mobile' => ['nullable', 'string', 'max:20', 'regex:/^\+?\d{7,15}$/', Rule::unique('users', 'mobile')],
                        'address' => ['nullable', 'string', 'max:500'],
                    ];
                    $refs = ['country_id' => [$row['country'], $countries, 'country'], 'currency_id' => [$row['currency'], $currencies, 'currency']];
                    $key = ['code:' . $data['code'], $data['email'] ? 'email:' . $data['email'] : null, $data['mobile'] ? 'mobile:' . $data['mobile'] : null];
                    break;
                case 'exchange_rates':
                    $data = ['rate_date' => $row['rate_date'], 'rate' => $row['rate'], 'buy_rate' => $row['buy_rate'] ?? $row['rate'], 'sell_rate' => $row['sell_rate'] ?? $row['rate']];
                    $rules = [
                        'rate_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . now()->addDays(7)->toDateString()],
                        'rate' => ['required', 'numeric', 'gt:0', 'max:100000'], 'buy_rate' => ['required', 'numeric', 'gt:0', 'max:100000'],
                        'sell_rate' => ['required', 'numeric', 'gt:0', 'max:100000'],
                    ];
                    $refs = ['currency_id' => [$row['currency'], $currencies, 'currency', true]];
                    $key = ['rate:' . strtolower((string) $row['currency']) . '|' . $row['rate_date']];
                    break;
                case 'hs_codes':
                    $data = ['code' => $row['code'], 'description' => $row['description']];
                    $rules = ['code' => ['required', 'string', 'max:191', 'regex:/^\d{4}(\.?\d{2}){0,3}$/', Rule::unique('hs_codes', 'code')], 'description' => ['nullable', 'string', 'max:191']];
                    $refs = ['uom_id' => [$row['uom'], $uoms, 'unit']];
                    $key = ['code:' . $data['code']];
                    break;
                case 'colors':
                    $data = ['code' => strtoupper((string) $row['code']), 'name' => $row['name'], 'pantone' => $row['pantone']];
                    $rules = ['code' => ['required', 'string', 'max:30', Rule::unique('colors', 'code')], 'name' => ['required', 'string', 'max:191'], 'pantone' => ['nullable', 'string', 'max:191']];
                    $key = ['code:' . $data['code']];
                    break;
                case 'sizes':
                    $data = ['code' => strtoupper((string) $row['code']), 'name' => $row['name'], 'sort' => $row['sort']];
                    $rules = ['code' => ['required', 'string', 'max:30', Rule::unique('sizes', 'code')], 'name' => ['required', 'string', 'max:191'], 'sort' => ['nullable', 'integer', 'min:0', 'max:9999']];
                    $key = ['code:' . $data['code']];
                    break;
                case 'ports':
                    $data = ['code' => strtoupper((string) $row['code']), 'name' => $row['name'], 'type' => $row['type'] ? strtolower($row['type']) : null];
                    $rules = ['code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9]{2,30}$/', Rule::unique('ports', 'code')], 'name' => ['required', 'string', 'max:191'],
                        'type' => ['nullable', Rule::in(['sea', 'air', 'land'])]];
                    $refs = ['country_id' => [$row['country'], $countries, 'country']];
                    $key = ['code:' . $data['code']];
                    break;
            }

            $v = Validator::make($data, $rules, [
                'code.unique' => __('The code :v is already in the system.', ['v' => $data['code'] ?? '']),
                'email.unique' => __('The email is already used by another party.'),
                'mobile.unique' => __('The mobile is already used by another party.'),
            ], array_combine(array_keys($rules), array_map(fn ($k) => str_replace('_', ' ', $k === 'name' && $type === 'parties' ? 'contact person' : $k), array_keys($rules))));
            $problems = $v->errors()->all();

            foreach ($refs as $field => $ref) {
                [$text, $map, $label] = $ref;
                $needed = $ref[3] ?? false;
                if ($text === null || $text === '') {
                    if ($needed) {
                        $problems[] = __('The :l is missing.', ['l' => __($label)]);
                    }
                    $data[$field] = null;

                    continue;
                }
                $id = $map[strtolower(trim($text))] ?? null;
                if (! $id) {
                    $problems[] = __('":v" is not in the :l list.', ['v' => $text, 'l' => __($label)]);
                }
                $data[$field] = $id;
            }
            if ($type === 'exchange_rates' && ! $problems && DB::table('exchange_rates')
                ->where('currency_id', $data['currency_id'])->where('rate_date', $data['rate_date'])->exists()) {
                $problems[] = __('This currency already has a rate on :d.', ['d' => $data['rate_date']]);
            }
            if ($type === 'exchange_rates' && ! $problems && (int) $data['currency_id'] === (int) Finance::baseCurrencyId()) {
                $problems[] = __('The taka is the home currency; it has no exchange rate.');
            }
            foreach (array_filter((array) $key) as $k) {
                if (isset($seen[$k])) {
                    $problems[] = __('The same :what is on row :r too.', ['what' => Str::before($k, ':') === 'rate' ? __('currency and date') : __(Str::before($k, ':')), 'r' => $seen[$k]]);
                }
                $seen[$k] ??= $n;
            }

            foreach (array_unique($problems) as $p) {
                $errors[] = __('Row :n: :p', ['n' => $n, 'p' => $p]);
            }
            $records[] = $data;
        }

        return [$records, $errors];
    }

    /** Saves all records of a checked import together; nothing is saved when one fails. Returns the count. */
    public static function save(string $type, array $records, int $by): int
    {
        return DB::transaction(function () use ($type, $records, $by) {
            $now = now();
            foreach ($records as $r) {
                if ($type === 'parties') {
                    $u = new User();
                    foreach (['type', 'code', 'company_name', 'name', 'email', 'mobile', 'country_id', 'currency_id', 'address'] as $f) {
                        $u->{$f} = $r[$f] ?? null;
                    }
                    $u->credit_limit = 0;
                    $u->is_bonded = 0;
                    $u->password = bcrypt(Str::random(32));   // parties do not sign in from here
                    $u->save();

                    continue;
                }
                DB::table($type)->insert($r + ['status' => 'Active', 'entry_id' => $by, 'created_at' => $now, 'updated_at' => $now]
                    + ($type === 'exchange_rates' ? ['source' => 'import'] : []));
            }

            return count($records);
        });
    }

    /** Checks the stored file of an import again and records the result on its row. */
    public static function recheck(object $import): array
    {
        $path = Storage::disk('local')->path($import->file_path);
        [$rows, $problem] = is_file($path) ? self::read($path, $import->type) : [[], __('The stored file is gone. Upload it again.')];
        [$records, $errors] = $problem ? [[], [$problem]] : self::check($import->type, $rows);
        DB::table('data_imports')->where('id', $import->id)->update([
            'rows_total' => count($rows), 'errors' => $errors ? json_encode(array_slice($errors, 0, 500)) : null,
            'stage' => $errors ? 'has_errors' : 'checked', 'updated_at' => now(),
        ]);

        return [$rows, $records, $errors];
    }

    public static function audit(object $import, string $event): void
    {
        $m = new class extends \Illuminate\Database\Eloquent\Model {};
        $m = $m->setTable('data_imports')->newFromBuilder((array) $import)->setTable('data_imports');
        Audit::record($event, $m, null, ['type' => $import->type, 'file' => $import->original_name, 'rows' => $import->rows_total]);
    }
}
