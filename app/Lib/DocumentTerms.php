<?php

namespace App\Lib;

use App\Models\Setting\DocumentTerm;

/**
 * Moves terms between the library, the form and the document.
 *
 * Stored shape on a document: [['id' => 1|null, 'title' => '…', 'body' => '…'], …]
 */
class DocumentTerms
{
    /** The rows for a posted form: only ticked ones, in the order shown. */
    public static function fromInput(?array $input): array
    {
        $terms = [];

        foreach ($input ?? [] as $row) {
            $body = trim((string) ($row['body'] ?? ''));

            if (empty($row['on']) || $body === '') {
                continue;
            }

            $terms[] = [
                'id'    => empty($row['id']) ? null : (int) $row['id'],
                'title' => trim((string) ($row['title'] ?? '')),
                'body'  => $body,
            ];
        }

        return $terms;
    }

    /** What a new document starts with when nobody is asked to choose. */
    public static function defaults(string $type): array
    {
        return DocumentTerm::for($type)->where('is_default', true)->get()
            ->map(fn ($term) => ['id' => $term->id, 'title' => $term->title, 'body' => $term->body])
            ->all();
    }

    /**
     * Rows for the picker.
     *
     * @param  array|null  $saved  the document's own terms; null for a new document
     * @param  array|null  $old    input from a failed submit, which wins over both
     */
    public static function formRows(string $type, ?array $saved, bool $isNew, ?array $old = null): array
    {
        if ($old !== null) {
            return array_values(array_map(fn ($row) => [
                'id'    => $row['id'] ?? null,
                'title' => $row['title'] ?? '',
                'body'  => $row['body'] ?? '',
                'on'    => !empty($row['on']),
            ], $old));
        }

        $library = DocumentTerm::for($type)->get();

        // The document's own wording first, then whatever else could be added.
        $rows = array_map(fn ($term) => $term + ['on' => true], $saved ?? []);
        $used = array_filter(array_column($rows, 'id'));

        foreach ($library as $term) {
            if (in_array($term->id, $used)) {
                continue;
            }

            $rows[] = [
                'id'    => $term->id,
                'title' => $term->title,
                'body'  => $term->body,
                'on'    => $isNew && $term->is_default,
            ];
        }

        return $rows;
    }

    /** Validation rules for one terms field. */
    public static function rules(string $field = 'terms'): array
    {
        return [
            $field                  => 'nullable|array|max:30',
            $field . '.*.id'        => 'nullable|integer',
            $field . '.*.title'     => 'nullable|string|max:100',
            $field . '.*.body'      => "nullable|required_with:{$field}.*.on|string|max:2000",
        ];
    }
}
