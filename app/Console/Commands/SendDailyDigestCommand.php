<?php

namespace App\Console\Commands;

use App\Models\Claim;
use App\Models\ClientFile;
use App\Models\Document;
use App\Models\GovQuery;
use App\Models\Task;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendDailyDigestCommand extends Command
{
    protected $signature = 'mis:daily-digest';

    protected $description = 'Compile and log/send daily MIS digest (today actions, overdue SLAs, open queries >7d, claims due <=15d, expiring certificates)';

    public function handle(): int
    {
        $users = User::where('is_active', true)
            ->whereNotIn('role', [User::ROLE_CLIENT])
            ->get();

        foreach ($users as $user) {
            $tasksToday = Task::where('user_id', $user->id)
                ->whereNull('done_on')
                ->whereDate('due_on', '<=', now())
                ->count();

            $overdueSla = ClientFile::with('currentStage')
                ->where('assigned_to', $user->id)
                ->where('status', 'active')
                ->get()
                ->filter(fn (ClientFile $f) => $f->isSlaOverdue())
                ->count();

            $openQueries7d = GovQuery::where('status', 'open')
                ->whereDate('raised_on', '<=', now()->subDays(7))
                ->whereHas('file', fn ($q) => $user->isPartnerOrAdmin() ? $q : $q->where('assigned_to', $user->id))
                ->count();

            $claimsDue15d = Claim::where('status', 'scheduled')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<=', now()->addDays(15))
                ->count();

            $expiringCerts = Document::whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', now()->addDays(30))
                ->count();

            $summary = "Digest for {$user->name} ({$user->email}): TasksDue={$tasksToday}, OverdueSLA={$overdueSla}, OpenQueries>7d={$openQueries7d}, ClaimsDue<=15d={$claimsDue15d}, ExpiringCerts={$expiringCerts}";
            $this->line($summary);
            Log::info($summary);
        }

        $this->info('Daily MIS digest processed for ' . $users->count() . ' user(s).');
        return self::SUCCESS;
    }
}
