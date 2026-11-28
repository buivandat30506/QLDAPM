<?php

// Explicit, local-only supplementary examples. Never run on the Docker source.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

foreach (['ops' => 'airline_ops', 'mysql' => 'airline_commerce', 'finance' => 'airline_finance'] as $node => $schema) {
    if (! app()->environment('local') || config("database.connections.$node.host") !== '127.0.0.1' || DB::connection($node)->getDatabaseName() !== $schema) {
        throw new RuntimeException('Only the dedicated local XAMPP databases are allowed.');
    }
}
$ops = DB::connection('ops');
$db = DB::connection('mysql');
$key = 'xampp-migration-samples-v1';
if ($ops->table('demo_installations')->where('id', $key)->exists()) {
    echo "Samples already installed.\n";
    exit;
}
$note = 'XAMPP migration: dữ liệu mẫu bổ sung, không phải giao dịch gốc';
$now = now();
$past = now()->subYears(2)->startOfDay();
$uuid = fn () => (string) Str::uuid();
$insert = function ($conn, $table, $data) use ($note) {
    $conn->table($table)->insert($data);
};
$stamp = ['created_at' => $now, 'updated_at' => $now];
$change = $uuid();
$ops->beginTransaction();
$db->beginTransaction();
try {
    // Dedicated disabled identity, aircraft and historical flight isolate examples.
    $user = $db->table('users')->insertGetId(['name' => 'XAMPP Migration Sample (disabled)', 'email' => 'xampp.sample@airline.invalid', 'password' => Hash::make(Str::random(64)), 'disabled_at' => $now, 'role' => 'passenger'] + $stamp);
    $aircraft = $ops->table('aircraft')->insertGetId(['registration' => 'XAMPP-SAMPLE', 'type' => 'Migration sample - inactive', 'capacity' => 1, 'status' => 'RETIRED']);
    $base = $ops->table('flights')->where('status', 'ARRIVED')->first();
    if (! $base) throw new RuntimeException('A historical flight template is required.');
    $flight = $ops->table('flights')->insertGetId(['number' => 'XAMPP-SAMPLE', 'origin' => $base->origin, 'destination' => $base->destination, 'aircraft_id' => $aircraft, 'departure' => $past, 'arrival' => $past->copy()->addHours(2), 'status' => 'ARRIVED', 'gate' => $base->gate, 'actual_departure' => $past, 'actual_arrival' => $past->copy()->addHours(2), 'demo_source' => 'xampp-migration', 'sale_price' => 0]);
    $ops->table('airport_areas')->insert(['airport_code' => $base->origin, 'code' => 'XAMPP-SAMPLE', 'name' => $note, 'type' => 'ZONE', 'active' => false, 'metadata' => json_encode(['sample' => $key])] + $stamp);
    $ops->table('flight_changes')->insert(['id' => $change, 'flight_id' => $flight, 'kind' => 'AIRCRAFT', 'status' => 'REJECTED', 'source_version' => 1, 'previous_status' => 'ARRIVED', 'before_data' => json_encode(['aircraft_id' => $aircraft]), 'after_data' => json_encode(['aircraft_id' => $aircraft]), 'reason' => $note, 'created_by' => $user] + $stamp);
    $ops->table('change_reservations')->insert(['change_id' => $change, 'aircraft_id' => $aircraft, 'flight_id' => $flight, 'starts_at' => $past, 'ends_at' => $past->copy()->addHours(2)]);
    $ops->table('flight_actual_events')->insert(['flight_id' => $flight, 'type' => 'ARRIVED', 'event_time' => $past->copy()->addHours(2), 'source' => 'XAMPP_SAMPLE', 'reason' => $note, 'created_by' => $user] + $stamp);
    $ops->table('inbox')->insert(['id' => $uuid(), 'received_at' => $now]);
    $reservation = $uuid(); $passenger = $uuid(); $booking = $uuid();
    $inventory = (array) $db->table('inventory')->first();
    $inventory = array_merge($inventory, ['flight_id' => $flight, 'capacity' => 1, 'price' => 0, 'status' => 'CLOSED', 'manual_closed' => true, 'frozen_change_id' => null, 'seat_layout' => null]);
    $db->table('inventory')->insert($inventory);
    $db->table('reservations')->insert(['id' => $reservation, 'reference' => 'XMPDEMO1', 'user_id' => $user, 'trip_type' => 'ONE_WAY', 'idempotency_key' => $key, 'request_hash' => hash('sha256', $key), 'total_amount' => 0, 'expires_at' => $past] + $stamp);
    $db->table('reservation_passengers')->insert(['id' => $passenger, 'reservation_id' => $reservation, 'position' => 1, 'name' => 'XAMPP Sample Passenger']);
    $db->table('bookings')->insert(['id' => $booking, 'reference' => 'XMPDEMO2', 'user_id' => $user, 'flight_id' => $flight, 'idempotency_key' => $key, 'status' => 'CANCELLED', 'amount' => 0, 'expires_at' => $past, 'seat' => null, 'reservation_id' => $reservation, 'passenger_id' => $passenger] + $stamp);
    $db->table('aircraft_change_receipts')->insert(['change_id' => $change, 'flight_id' => $flight, 'target_aircraft_id' => $aircraft, 'fence_version' => 1, 'old_capacity' => 1, 'old_status' => 'CLOSED', 'new_capacity' => 1, 'requested_capacity' => 1, 'departure' => $past, 'flight_number' => 'XAMPP-SAMPLE', 'status' => 'ABORTED', 'reason' => $note] + $stamp);
    $db->table('seat_reassignments')->insert(['change_id' => $change, 'booking_id' => $booking, 'old_seat' => '1A', 'new_seat' => '1A', 'created_at' => $now]);
    $db->table('airport_status_authorities')->insert(['user_id' => $user, 'position' => 'AIRPORT_DIRECTOR', 'airport_scope' => $base->origin, 'active' => false, 'reason' => $note] + $stamp);
    $db->table('boarding_manifests')->insert(['id' => $uuid(), 'flight_id' => $flight, 'version' => 1, 'fingerprint' => hash('sha256', $key), 'snapshot' => json_encode(['sample' => $key, 'passengers' => []]), 'created_by' => $user, 'created_at' => $now]);
    $db->table('booking_changes')->insert(['request_id' => $uuid(), 'booking_id' => $booking, 'flight_id' => $flight, 'created_at' => $now]);
    $db->table('passenger_assistance_requests')->insert(['id' => $uuid(), 'reservation_id' => $reservation, 'passenger_id' => $passenger, 'type' => 'WHEELCHAIR', 'status' => 'RESOLVED', 'notes' => $note, 'resolved_at' => $now] + $stamp);
    $db->table('passenger_document_verifications')->insert(['id' => $uuid(), 'reservation_passenger_id' => $passenger, 'document_type' => 'PASSPORT', 'document_hash' => hash('sha256', $key), 'status' => 'REJECTED', 'result' => $note, 'verified_by' => $user, 'verified_at' => $now] + $stamp);
    $db->table('passenger_revisions')->insert(['id' => $uuid(), 'reservation_id' => $reservation, 'passenger_id' => $passenger, 'requested_by' => $user, 'fingerprint' => hash('sha256', $key), 'before_data' => json_encode(['name' => 'XAMPP Sample Passenger']), 'after_data' => json_encode(['name' => 'XAMPP Sample Passenger']), 'status' => 'REJECTED', 'reason' => $note, 'decision_note' => $note] + $stamp);
    $db->table('recovery_offers')->insert(['id' => $uuid(), 'booking_id' => $booking, 'flight_id' => $flight, 'target_flight_id' => $flight, 'fare_class' => 'ECONOMY', 'quoted_amount' => 0, 'fingerprint' => hash('sha256', $key), 'status' => 'EXPIRED', 'reason' => $note, 'created_by' => $user, 'expires_at' => $past] + $stamp);
    $db->table('reservation_ancillaries')->insert(['id' => $uuid(), 'reservation_id' => $reservation, 'booking_id' => $booking, 'type' => 'BAGGAGE', 'quantity' => 1, 'amount' => 0, 'status' => 'CANCELLED', 'idempotency_key' => $key, 'metadata' => json_encode(['sample' => $key])] + $stamp);
    $db->table('email_verifications')->insert(['user_id' => $user, 'code_hash' => Hash::make(Str::random(32)), 'attempts' => 5, 'expires_at' => $now->copy()->subDay()] + $stamp);
    $db->table('password_reset_tokens')->insert(['email' => 'xampp.sample@airline.invalid', 'token' => Hash::make(Str::random(64)), 'created_at' => $now->copy()->subDays(2)]);
    $db->table('sessions')->insert(['id' => 'xampp-sample-expired', 'user_id' => null, 'ip_address' => '127.0.0.1', 'user_agent' => $note, 'payload' => base64_encode(serialize([])), 'last_activity' => $now->copy()->subDays(2)->timestamp]);
    $db->table('cache')->insert(['key' => $key, 'value' => serialize($note), 'expiration' => $now->copy()->addYear()->timestamp]);
    $db->table('cache_locks')->insert(['key' => $key, 'owner' => $key, 'expiration' => $now->copy()->subDay()->timestamp]);
    // Isolated queue is never consumed by the normal mail/default workers.
    $payload = json_encode(['uuid' => $uuid(), 'displayName' => $key, 'job' => 'Illuminate\\Queue\\CallQueuedHandler@call', 'data' => ['commandName' => App\Jobs\XamppSample::class, 'command' => serialize(new App\Jobs\XamppSample)]]);
    $db->table('jobs')->insert(['queue' => 'xampp-sample-only', 'payload' => $payload, 'attempts' => 0, 'available_at' => $now->copy()->addYears(5)->timestamp, 'created_at' => $now->timestamp]);
    $db->table('failed_jobs')->insert(['uuid' => $uuid(), 'connection' => 'database', 'queue' => 'xampp-sample-only', 'payload' => $payload, 'exception' => $note.'; example record only, no runtime failure', 'failed_at' => $now]);
    $db->table('job_batches')->insert(['id' => $uuid(), 'name' => $key, 'total_jobs' => 0, 'pending_jobs' => 0, 'failed_jobs' => 0, 'failed_job_ids' => '[]', 'options' => serialize([]), 'created_at' => $now->timestamp, 'finished_at' => $now->timestamp]);
    $ops->table('demo_installations')->insert(['id' => $key, 'run_id' => $uuid(), 'status' => 'COMPLETED', 'summary' => json_encode(['sample' => true, 'note' => $note, 'user_id' => $user, 'aircraft_id' => $aircraft, 'flight_id' => $flight, 'reservation_id' => $reservation, 'booking_id' => $booking, 'change_id' => $change], JSON_UNESCAPED_UNICODE)] + $stamp);
    $db->commit();
    $ops->commit();
    echo "Supplementary samples installed; original records preserved.\n";
} catch (Throwable $error) {
    $db->rollBack(); $ops->rollBack(); throw $error;
}
