<?php

namespace App\Traits;

use App\Lib\DocumentJournal;

/**
 * A document that means something in the books.
 *
 * Saving it writes or restates its journal entry; deleting it reverses it.
 * What the entry actually says lives in `App\Lib\DocumentJournal`, keyed on
 * this model's class, so a document can post more than one entry — a sales
 * order posts both the invoice and the cost of the goods.
 *
 * Query-builder inserts, updates and deletes bypass this. When something has
 * to be written that way, `DocumentJournal::rebuild()` puts it right, and
 * `pending()` reports anything that has drifted.
 */
trait JournalisesDocument
{
    public static function bootJournalisesDocument(): void
    {
        // Checked before the write, posted after it. A new document has no id
        // until it is saved, so the entry can only be written on the way out —
        // but refusing it then would leave the row saved and the books behind.
        static::saving(fn ($row) => DocumentJournal::assertPostable($row));
        static::saved(fn ($row) => DocumentJournal::sync($row));
        static::deleting(fn ($row) => DocumentJournal::assertRemovable($row));
        static::deleted(fn ($row) => DocumentJournal::remove($row));
    }
}
