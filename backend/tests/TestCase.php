<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.simulator_enabled' => true]);
        config(['airline.sample_data' => true]);
        config(['payments.mode' => 'gateway']);
        foreach (['ops', 'mysql', 'finance'] as $node) {
            if (config("database.connections.$node.database") !== 'airline_test' || config("database.connections.$node.username") !== 'airline_test') {
                throw new \RuntimeException('Refusing to modify a non-test database');
            }
        }
        $cleared = [];
        foreach (['ops', 'mysql', 'finance'] as $node) {
            $db = DB::connection($node);
            $identity = implode(':', [$db->getConfig('host'), $db->getConfig('port'), $db->getDatabaseName()]);
            if (isset($cleared[$identity])) continue;
            $cleared[$identity] = true;
            $schema = $db->getSchemaBuilder();
            $schema->disableForeignKeyConstraints();
            try {
                foreach ($schema->getTableListing('airline_test', schemaQualified: false) as $table) {
                    if ($table !== 'migrations') {
                        // Listings return physical names; bypass logical journal aliases.
                        $db->statement('TRUNCATE TABLE `'.str_replace('`', '``', $table).'`');
                    }
                }
            } finally {
                $schema->enableForeignKeyConstraints();
            }
        }
        $this->seed();
        if (Schema::connection('ops')->hasTable('infrastructure_types')) {
            DB::connection('ops')->table('infrastructure_types')->insertOrIgnore(array_values(\App\Support\InfrastructureCatalog::types()));
        }
    }
}
