<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Complaint;
use App\Models\ComplaintMember;
use App\Services\ComplaintService;

class MigrateComplaintMembers extends Command
{
    protected $signature = 'complaints:migrate-members';
    protected $description = 'Migrate old complaints target into complaint_members table';

    public function handle()
    {
        $complaints = Complaint::all();
        $this->info("Found " . $complaints->count() . " complaints.");
        $service = new ComplaintService();

        foreach ($complaints as $c) {
            $users = $service->resolveTargetUsers($c->target_type, $c->target_id);
            $count = 0;
            foreach ($users as $u) {
                ComplaintMember::firstOrCreate([
                    'complaint_id' => $c->id,
                    'user_id'      => $u->id,
                ]);
                $count++;
            }
            $this->line("Ticket {$c->ticket_no}: Added {$count} members.");
        }

        $this->info("Migration completed! Total members in DB: " . ComplaintMember::count());
    }
}
