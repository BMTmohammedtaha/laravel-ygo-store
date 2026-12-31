<?php

namespace App\Contracts;

use App\Data\CardImportRow;

interface CardImportSource
{
    /** @return iterable<CardImportRow> */
    public function rows(string $absolutePath): iterable;
}
