<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;

/** Harmless example for the explicitly requested populated XAMPP queue tables. */
final class XamppSample implements ShouldQueue
{
    public function handle(): void {}
}
