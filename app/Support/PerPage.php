<?php

namespace App\Support;

/**
 * Rows-per-page choices for the list tables.
 *
 * Kept on a class, not only on the AjaxTable trait, because PHP 8.5
 * warns when a view reads a static property straight off a trait.
 */
class PerPage
{
    public const OPTIONS = [50, 100, 200, 500, 'All'];
}
