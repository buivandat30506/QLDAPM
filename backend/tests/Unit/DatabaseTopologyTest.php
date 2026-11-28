<?php

namespace Tests\Unit;

use App\Http\Controllers\PortalController;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Mockery;

// Boot Laravel directly; these mocks never connect to or truncate a database.
class DatabaseTopologyTest extends TestCase
{
    public function test_three_schemas_on_one_mariadb_server_are_ready(): void
    {
        config(['database.topology' => 'single-server']);
        foreach (['ops', 'mysql', 'finance'] as $node) {
            $connection = Mockery::mock();
            $connection->shouldReceive('selectOne')->once()->with('SELECT @@hostname AS host, @@port AS port, DATABASE() AS db')->andReturn((object) ['host' => 'xampp', 'port' => 3306, 'db' => $node]);
            DB::shouldReceive('connection')->with($node)->andReturn($connection);
        }
        $response = app(PortalController::class)->health();
        $this->assertSame(200, $response->status());
        $this->assertSame('ok', $response->getData()->status);
    }

    public function test_duplicate_schema_mapping_is_rejected(): void
    {
        config(['database.topology' => 'single-server']);
        $connection = Mockery::mock();
        $connection->shouldReceive('selectOne')->times(3)->andReturn((object) ['host' => 'xampp', 'port' => 3306, 'db' => 'same']);
        DB::shouldReceive('connection')->andReturn($connection);
        $this->assertSame(503, app(PortalController::class)->health()->status());
    }

    public function test_distributed_mode_still_requires_three_server_identities(): void
    {
        config(['database.topology' => 'distributed']);
        foreach (['ops', 'mysql', 'finance'] as $node) {
            $connection = Mockery::mock();
            $connection->shouldReceive('selectOne')->once()->with('SELECT @@server_uuid AS uuid')->andReturn((object) ['uuid' => $node]);
            DB::shouldReceive('connection')->with($node)->andReturn($connection);
        }
        $this->assertSame(200, app(PortalController::class)->health()->status());
    }

    public function test_failed_connection_reports_degraded(): void
    {
        DB::shouldReceive('connection')->andThrow(new \RuntimeException('offline'));
        $response = app(PortalController::class)->health();
        $this->assertSame(503, $response->status());
        $this->assertSame('degraded', $response->getData()->status);
    }

    public function test_one_database_with_all_domain_tables_is_ready(): void
    {
        config(['database.topology' => 'single-database']);
        $connection = Mockery::mock();
        $connection->shouldReceive('selectOne')->times(3)->andReturn((object) ['host' => 'xampp', 'port' => 3306, 'db' => 'airline']);
        $schema = Mockery::mock();
        $schema->shouldReceive('hasTable')->times(12)->andReturn(true);
        $connection->shouldReceive('getSchemaBuilder')->times(3)->andReturn($schema);
        DB::shouldReceive('connection')->andReturn($connection);
        $this->assertSame(200, app(PortalController::class)->health()->status());
    }

    public function test_unified_mode_rejects_connections_to_different_databases(): void
    {
        config(['database.topology' => 'single-database']);
        foreach (['ops', 'mysql', 'finance'] as $node) {
            $connection = Mockery::mock();
            $connection->shouldReceive('selectOne')->once()->andReturn((object) ['host' => 'xampp', 'port' => 3306, 'db' => $node]);
            $schema = Mockery::mock();
            $schema->shouldReceive('hasTable')->times(4)->andReturn(true);
            $connection->shouldReceive('getSchemaBuilder')->once()->andReturn($schema);
            DB::shouldReceive('connection')->with($node)->andReturn($connection);
        }
        $this->assertSame(503, app(PortalController::class)->health()->status());
    }

    public function test_missing_unified_table_reports_degraded(): void
    {
        config(['database.topology' => 'single-database']);
        $connection = Mockery::mock();
        $connection->shouldReceive('selectOne')->once()->andReturn((object) ['host' => 'xampp', 'port' => 3306, 'db' => 'airline']);
        $schema = Mockery::mock();
        $schema->shouldReceive('hasTable')->once()->andReturn(false);
        $connection->shouldReceive('getSchemaBuilder')->once()->andReturn($schema);
        DB::shouldReceive('connection')->andReturn($connection);
        $this->assertSame(503, app(PortalController::class)->health()->status());
    }
}
