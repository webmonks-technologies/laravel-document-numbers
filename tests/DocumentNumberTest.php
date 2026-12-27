<?php

declare(strict_types=1);

namespace Webmonks\DocumentNumbers\Tests;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use Webmonks\DocumentNumbers\DocumentNumber;
use Webmonks\DocumentNumbers\DocumentNumbersServiceProvider;

final class DocumentNumberTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [DocumentNumbersServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', 'mem');
        $app['config']->set('database.connections.mem', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate')->run();
    }

    public function test_counts_up_and_restarts_each_financial_year(): void
    {
        $march = new DateTimeImmutable('2026-03-31');
        $april = new DateTimeImmutable('2026-04-01');

        self::assertSame('INV2526/00001', DocumentNumber::next('company:1', 'INV{FY}/{SEQ:5}', $march));
        self::assertSame('INV2526/00002', DocumentNumber::next('company:1', 'INV{FY}/{SEQ:5}', $march));
        self::assertSame('INV2627/00001', DocumentNumber::next('company:1', 'INV{FY}/{SEQ:5}', $april));
        self::assertSame('INV2526/00003', DocumentNumber::next('company:1', 'INV{FY}/{SEQ:5}', $march));
        self::assertSame('INV2526/00001', DocumentNumber::next('company:2', 'INV{FY}/{SEQ:5}', $march));
        self::assertSame('INV2526/4', DocumentNumber::next('company:1', 'INV{FY}/{SEQ}', $march), 'padding change keeps the counter');
        self::assertSame('Q/2025-26/2026-03/1', DocumentNumber::next('company:1', 'Q/{FY-}/{YYYY}-{MM}/{SEQ}', $march));
    }

    public function test_rollback_returns_the_number(): void
    {
        DB::beginTransaction();
        DocumentNumber::next('a', 'X{SEQ}');
        DB::rollBack();

        self::assertSame('X1', DocumentNumber::next('a', 'X{SEQ}'));
    }

    public function test_continues_an_existing_series_and_never_moves_back(): void
    {
        DocumentNumber::continueFrom(41, 'a', 'X{SEQ}');
        self::assertSame('X42', DocumentNumber::next('a', 'X{SEQ}'));
        DocumentNumber::continueFrom(10, 'a', 'X{SEQ}');
        self::assertSame('X43', DocumentNumber::next('a', 'X{SEQ}'));
    }

    public function test_pattern_needs_a_sequence(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DocumentNumber::next('a', 'INV{FY}');
    }
}
