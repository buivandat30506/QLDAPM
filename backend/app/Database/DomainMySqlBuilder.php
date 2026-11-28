<?php

namespace App\Database;

use Closure;
use Illuminate\Database\Schema\MySqlBuilder;

class DomainMySqlBuilder extends MySqlBuilder
{
    protected function createBlueprint($table, ?Closure $callback = null)
    {
        return parent::createBlueprint($this->connection->physicalTable($table), $callback);
    }

    public function parseSchemaAndTable($reference, $withDefaultSchema = null)
    {
        [$schema, $table] = parent::parseSchemaAndTable($reference, $withDefaultSchema);

        return [$schema, $this->connection->physicalTable($table)];
    }
}
