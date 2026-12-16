<?php

namespace App\Services;

use Generator;
use SplFileObject;

class InvestorCsvReader
{
    /**
     * @return Generator<int, list<string|null>>
     */
    public function rows(string $path): Generator
    {
        $file = new SplFileObject($path);
        $file->fgetcsv(escape: '');

        while (! $file->eof()) {
            $row = $file->fgetcsv(escape: '');

            if ($row === false || $row === [null]) {
                continue;
            }

            yield $row;
        }
    }
}
