<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;

/**
 * The product upload file (ProductController), read as plain rows.
 *
 * The controller takes the rows from Excel::toArray() and checks and saves
 * them itself, so nothing is done with them here.
 */
class ProductImport implements ToArray
{
    public function array(array $array): void
    {
    }
}
