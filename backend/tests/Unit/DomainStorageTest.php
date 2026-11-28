<?php

namespace Tests\Unit;

use App\Database\DomainMySqlConnection;
use App\Support\DomainTableNames;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\TestCase;

class DomainStorageTest extends TestCase
{
    private function connection(string $node): DomainMySqlConnection
    {
        return new DomainMySqlConnection(fn () => throw new \RuntimeException('Unit tests must not connect'), 'airline', '', ['table_aliases' => DomainTableNames::aliases($node), 'version' => '8.4.0']);
    }

    public function test_domain_journals_keep_their_own_physical_tables(): void
    {
        foreach (['ops', 'finance', 'mysql'] as $node) {
            $db = $this->connection($node);
            foreach (['inbox', 'outbox', 'audit_logs'] as $table) {
                $name = $node === 'mysql' ? $table : $node.'_'.$table;
                $this->assertSame('select * from `'.$name.'`', $db->table($table)->toSql());
                $this->assertSame('select `log`.* from `'.$name.'` as `log`', $db->table($table.' as log')->select('log.*')->toSql());
                $this->assertSame($name, $db->getSchemaBuilder()->parseSchemaAndTable($table)[1]);
            }
        }
    }

    public function test_business_tables_keep_readable_unprefixed_names(): void
    {
        $ops = $this->connection('ops');
        $this->assertSame('select `f`.* from `flights` as `f` inner join `airports` as `a` on `a`.`code` = `f`.`origin`', $ops->table('flights as f')->join('airports as a', 'a.code', '=', 'f.origin')->select('f.*')->toSql());
        $this->assertSame('select * from `payments`', $this->connection('finance')->table('payments')->toSql());
        $this->assertSame('ops_outbox', $ops->physicalTable('ops_outbox'));
    }

    public function test_schema_create_and_drop_use_physical_journal_names(): void
    {
        $db = $this->connection('ops');
        $queries = $db->pretend(function () use ($db) {
            $db->getSchemaBuilder()->create('inbox', fn (Blueprint $table) => $table->uuid('id')->primary());
            $db->getSchemaBuilder()->dropIfExists('inbox');
        });
        $this->assertStringContainsString('create table `ops_inbox`', $queries[0]['query']);
        $this->assertSame('drop table if exists `ops_inbox`', $queries[1]['query']);
    }
}
