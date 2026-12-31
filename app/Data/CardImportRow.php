<?php

namespace App\Data;

final readonly class CardImportRow
{
    /** @param array<string, mixed> $data */
    public function __construct(public int $rowNumber, public array $data) {}
}
