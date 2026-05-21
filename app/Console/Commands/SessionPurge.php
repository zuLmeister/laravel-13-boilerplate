<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class SessionPurge extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'session:purge {--days=90 : Retention days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Purge revoked or expired sessions older than the given number of days';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        $this->info("Purging sessions older than {$days} days...");

        $threshold = Carbon::now()->subDays($days);

        // Delete sessions that were revoked before threshold
        $revokedDeleted = DB::table('sessions')
            ->whereNotNull('revoked_at')
            ->where('revoked_at', '<', $threshold)
            ->delete();

        // Delete sessions with last_activity older than threshold (last_activity stored as unix timestamp)
        $ts = $threshold->getTimestamp();
        $expiredDeleted = DB::table('sessions')
            ->where('last_activity', '<', $ts)
            ->delete();

        $this->info("Deleted {$revokedDeleted} revoked sessions and {$expiredDeleted} expired sessions.");

        return 0;
    }
}
