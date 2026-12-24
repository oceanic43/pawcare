<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /** @return array<class-string, class-string> */
    protected function setUpTraits(): array
    {
        $this->assertIsolatedSqlite();

        return parent::setUpTraits();
    }

    protected function assertIsolatedSqlite(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertTrue(config('database.connections.sqlite.foreign_key_constraints'));
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame(['main' => ''], array_column(DB::select('PRAGMA database_list'), 'file', 'name'));
        $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
    }
}
