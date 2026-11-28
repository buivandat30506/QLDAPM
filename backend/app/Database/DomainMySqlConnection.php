<?php

namespace App\Database;

use App\Support\DomainTableNames;
use Illuminate\Database\MySqlConnection;

/** Logical module connections share one schema, retaining separate event journals. */
class DomainMySqlConnection extends MySqlConnection
{
    public function physicalTable(string $table): string
    {
        return DomainTableNames::resolve($table, $this->getConfig('table_aliases') ?? []);
    }

    public function table($table, $as = null)
    {
        return parent::table(is_string($table) ? $this->physicalTable($table) : $table, $as);
    }

    public function getSchemaBuilder()
    {
        if (is_null($this->schemaGrammar)) $this->useDefaultSchemaGrammar();

        return new DomainMySqlBuilder($this);
    }
}
