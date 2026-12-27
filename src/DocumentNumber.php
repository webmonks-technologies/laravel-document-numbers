<?php

declare(strict_types=1);

namespace Webmonks\DocumentNumbers;

use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Pattern tokens: {FY} 2526, {FY-} 2025-26, {YYYY}, {YY}, {MM} and {SEQ} or {SEQ:5} (zero-padded).
 * The counter belongs to the series plus the pattern's date parts, so it restarts when they change.
 */
final class DocumentNumber
{
    /**
     * Claim the next number. Call it inside the transaction that saves the document:
     * the counter row stays locked until commit, and a rollback gives the number back.
     */
    public static function next(string $series, string $pattern, ?DateTimeInterface $date = null, int $fyStartMonth = 4): string
    {
        $resolved = self::resolve($pattern, $date, $fyStartMonth);

        $name = self::name($series, $resolved);

        $value = DB::transaction(static function () use ($name): int {
            self::upsert($name, 1, '%s + 1');

            return (int) DB::table('document_sequences')->where('name', $name)->value('value');
        });

        return preg_replace_callback('/\{SEQ(?::(\d{1,2}))?\}/', static function (array $m) use ($value): string {
            return str_pad((string) $value, (int) ($m[1] ?? 0), '0', STR_PAD_LEFT);
        }, $resolved);
    }

    /** Continue an existing series: the next number will be at least $lastUsed + 1. Never moves a counter back. */
    public static function continueFrom(int $lastUsed, string $series, string $pattern, ?DateTimeInterface $date = null, int $fyStartMonth = 4): void
    {
        $resolved = self::resolve($pattern, $date, $fyStartMonth);

        self::upsert(self::name($series, $resolved), $lastUsed, "case when %1\$s < {$lastUsed} then {$lastUsed} else %1\$s end");
    }

    private static function name(string $series, string $resolved): string
    {
        // Padding width is presentation only, so changing it must not restart the counter.
        $name = $series.'|'.preg_replace('/\{SEQ:\d{1,2}\}/', '{SEQ}', $resolved);
        if (strlen($name) > 191) {
            throw new InvalidArgumentException('Series and pattern are too long (191 bytes at most).');
        }

        return $name;
    }

    /**
     * One statement, so the row is locked for writing from the start. Reading or
     * inserting first and updating after makes parallel requests deadlock on MySQL.
     */
    private static function upsert(string $name, int $initial, string $update): void
    {
        $column = DB::connection()->getQueryGrammar()->wrap('document_sequences.value');

        DB::table('document_sequences')->upsert(
            [['name' => $name, 'value' => $initial]],
            ['name'],
            ['value' => DB::raw(sprintf($update, $column))]
        );
    }

    private static function resolve(string $pattern, ?DateTimeInterface $date, int $fyStartMonth): string
    {
        if (! preg_match('/\{SEQ(?::\d{1,2})?\}/', $pattern)) {
            throw new InvalidArgumentException('The pattern needs a {SEQ} token.');
        }
        if ($fyStartMonth < 1 || $fyStartMonth > 12) {
            throw new InvalidArgumentException('The financial year start month must be 1 to 12.');
        }

        $date = $date ?? now();
        $start = (int) $date->format('Y') - ((int) $date->format('n') < $fyStartMonth ? 1 : 0);
        $end = sprintf('%02d', ($start + ($fyStartMonth === 1 ? 0 : 1)) % 100);

        return strtr($pattern, [
            '{FY}' => sprintf('%02d', $start % 100).$end,
            '{FY-}' => $start.'-'.$end,
            '{YYYY}' => $date->format('Y'),
            '{YY}' => $date->format('y'),
            '{MM}' => $date->format('m'),
        ]);
    }
}
