<?php

namespace App\Services\Cards;

use App\Contracts\CardImportSource;
use App\Data\CardImportRow;
use RuntimeException;

class CsvCardImportSource implements CardImportSource
{
    public function rows(string $absolutePath): iterable
    {
        if (strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION)) === 'json') {
            $contents = file_get_contents($absolutePath);
            $records = $contents === false ? null : json_decode($contents, true);
            if (! is_array($records)) {
                throw new RuntimeException('Card JSON must contain an array of records.');
            }
            foreach ($records as $index => $record) {
                if (is_array($record)) {
                    yield new CardImportRow($index + 1, $record);
                }
            }

            return;
        }

        $stream = fopen($absolutePath, 'rb');
        if (! is_resource($stream)) {
            throw new RuntimeException('Card CSV could not be opened.');
        }
        try {
            $headers = fgetcsv($stream, null, ',', '"', '');
            if (! is_array($headers)) {
                throw new RuntimeException('Card CSV header is missing.');
            }
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $line = 1;
            while (($values = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $line++;
                if ($values === [null]) {
                    continue;
                }
                if (count($values) > count($headers)) {
                    yield new CardImportRow($line, ['__error' => 'Row has more columns than the header.']);

                    continue;
                }
                $data = array_combine($headers, array_pad($values, count($headers), null));
                yield new CardImportRow($line, $data);
            }
        } finally {
            fclose($stream);
        }
    }
}
