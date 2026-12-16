<?php

namespace App\Console\Commands;

use DateTimeImmutable;
use DateTimeZone;
use Faker\Factory;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Number;
use Random\Engine\Mt19937;
use Random\Randomizer;

#[Signature('investors:generate-csv
    {path : Where to write the CSV file}
    {--rows=10000 : Number of investment rows to write}
    {--seed= : Seed for a reproducible file (random if omitted)}')]
#[Description('Generate a CSV of fake investors and investments in the same format as the sample file')]
class GenerateInvestorsCsv extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $rows = $this->positiveInt($this->option('rows'));
        $seed = $this->option('seed') === null ? random_int(1, PHP_INT_MAX) : $this->positiveInt($this->option('seed'));

        if ($rows === null || $seed === null) {
            $this->components->error('--rows and --seed must be whole numbers of 1 or more.');

            return self::FAILURE;
        }

        $path = $this->argument('path');
        $stream = @fopen($path, 'w');

        if ($stream === false) {
            $this->components->error("Can't write to {$path}.");

            return self::FAILURE;
        }

        $started = microtime(true);

        try {
            $investors = $this->write($stream, $rows, $seed);
        } finally {
            fclose($stream);
        }

        clearstatcache(true, $path);

        $this->components->info("Wrote {$path}");
        $this->components->twoColumnDetail('Investment rows', Number::format($rows));
        $this->components->twoColumnDetail('Investors', Number::format($investors));
        $this->components->twoColumnDetail('File size', Number::fileSize(filesize($path), precision: 1));
        $this->components->twoColumnDetail('Seed', (string) $seed);
        $this->components->twoColumnDetail('Time', Number::format(microtime(true) - $started, precision: 2).' s');

        return self::SUCCESS;
    }

    /**
     * Write the header and $rows investment rows, one row at a time so memory
     * stays flat. Each investor gets 1–5 investments on different dates.
     *
     * @param  resource  $stream
     * @return int The number of investors written.
     */
    private function write($stream, int $rows, int $seed): int
    {
        $faker = Factory::create(config('app.faker_locale'));
        $faker->seed($seed);
        $random = new Randomizer(new Mt19937($seed));

        // A fixed window (roughly the sample's), not one relative to today,
        // so a seed gives the same file whenever it's run.
        $firstDate = new DateTimeImmutable('2024-01-01', new DateTimeZone('UTC'));
        $days = 639;

        fwrite($stream, "investor_id,name,age,investment_amount,investment_date\n");

        for ($investorId = 1001, $written = 0; $written < $rows; $investorId++) {
            $investments = min($random->getInt(1, 5), $rows - $written);
            $name = $faker->name();
            $age = $random->getInt(25, 70);

            $offsets = [];
            while (count($offsets) < $investments) {
                $offsets[$random->getInt(0, $days - 1)] = true;
            }
            ksort($offsets);

            foreach (array_keys($offsets) as $offset) {
                $pence = $random->getInt(5_000_000, 100_000_000);
                // Like the sample: 2 decimal places, or 1 when the last is a zero (65339.2).
                $amount = rtrim(sprintf('%d.%02d', intdiv($pence, 100), $pence % 100), '0');
                $amount .= str_ends_with($amount, '.') ? '0' : '';

                fwrite($stream, implode(',', [
                    $investorId,
                    $this->csvField($name),
                    $age,
                    $amount,
                    $firstDate->modify("+{$offset} days")->format('d-m-Y'),
                ])."\n");
            }

            $written += $investments;
        }

        return $investorId - 1001;
    }

    /**
     * Quote a field only when it needs it. fputcsv() would also quote any
     * field with a space, putting quotes around every name, unlike the sample.
     */
    private function csvField(string $field): string
    {
        return strpbrk($field, ",\"\r\n") === false ? $field : '"'.str_replace('"', '""', $field).'"';
    }

    private function positiveInt(mixed $value): ?int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? null : $int;
    }
}
