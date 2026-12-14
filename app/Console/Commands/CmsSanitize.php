<?php

namespace App\Console\Commands;

use App\Lib\CmsText;
use App\Models\Setting\Frontend;
use Illuminate\Console\Command;

/**
 * Clean the website content that is already stored — B1 of docs/audit-2026-11-30.md.
 *
 *   php artisan cms:sanitize            dry run; says what it would change
 *   php artisan cms:sanitize --apply    writes it
 *
 * `App\Lib\CmsText` makes everything saved from now on safe. This is for the
 * rows saved before it existed, which went through
 * `htmlspecialchars_decode($purifier->purify($in))` — a pipeline that handed
 * `&lt;script&gt;` straight back as a live tag — or, on the cookie and
 * maintenance screens, through nothing at all.
 *
 * The rule per field, and it is the whole of the command:
 *
 *   - `sections.json` declares it rich  -> purified, formatting kept
 *   - `sections.json` declares it plain -> tags stripped, because that is what
 *     the form will do the next time somebody saves that section, and because a
 *     plain field's markup is already showing literally on the page
 *   - `sections.json` does not mention it -> purified, never stripped. These are
 *     the leftovers (`cookie.data`, `maintenance.data`, `policy_pages.details_ar`)
 *     and some of them are rendered raw, so flattening one would wreck a live
 *     page to fix nothing.
 */
class CmsSanitize extends Command
{
    protected $signature = 'cms:sanitize
        {--apply : Write the cleaned values instead of only reporting them}';

    protected $description = 'Purify the website content stored before App\Lib\CmsText existed';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $sections = $this->sections();

        $rows = Frontend::orderBy('id')->get();
        $this->line('Reading ' . $rows->count() . ' content row(s).');

        $changed = 0;
        $dangerous = 0;
        $table = [];

        foreach ($rows as $row) {
            [$key, $type] = array_pad(explode('.', (string) $row->data_keys), 2, null);
            $declared = $sections[$key][$type] ?? [];
            $values = json_decode(json_encode($row->data_values), true);

            if (!is_array($values)) {
                continue;
            }

            $clean = $values;
            $rowChanged = false;

            foreach ($values as $field => $value) {
                if (!is_string($value)) {
                    continue;
                }

                $declaredType = $declared[$field] ?? null;
                $cleaned = is_string($declaredType)
                    ? CmsText::sanitize($value, $declaredType)
                    : CmsText::html($value);          // undeclared: purify, never strip

                if ($cleaned === $value) {
                    continue;
                }

                $clean[$field] = $cleaned;
                $rowChanged = true;

                $runs = $this->couldRun($value);
                $dangerous += $runs ? 1 : 0;
                $table[] = [
                    $runs ? 'SCRIPT' : 'tidied',
                    $row->id . ' ' . $row->data_keys,
                    $field . ($declaredType ? " ({$declaredType})" : ' (undeclared)'),
                    $this->shorten($value) . '  ->  ' . $this->shorten($cleaned),
                ];
            }

            if (!$rowChanged) {
                continue;
            }

            $changed++;

            if ($apply) {
                $row->data_values = $clean;
                $row->save();
            }
        }

        if ($table) {
            $this->newLine();
            $this->table(['what', 'row', 'field', 'before -> after'], $table);
        }

        $this->newLine();
        $this->line('Rows needing a change: ' . $changed);
        $this->line('Values that could have run script: ' . $dangerous);

        if (!$apply) {
            $this->newLine();
            $this->warn('Dry run. Nothing was written — pass --apply.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->info($changed ? "Cleaned {$changed} row(s)." : 'Nothing to clean — the stored content is already safe.');

        return self::SUCCESS;
    }

    /** @return array<string,mixed> */
    private function sections(): array
    {
        $path = resource_path('views/sections.json');

        return is_file($path) ? (json_decode(file_get_contents($path), true) ?: []) : [];
    }

    /** Would a browser have run something in this value? */
    private function couldRun(string $value): bool
    {
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return (bool) preg_match('/<\s*(script|iframe|object|embed|svg|form)\b|\son[a-z]+\s*=|javascript\s*:/i', $decoded);
    }

    private function shorten(string $value): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value));

        return mb_strlen($value) > 44 ? mb_substr($value, 0, 44) . '…' : $value;
    }
}
