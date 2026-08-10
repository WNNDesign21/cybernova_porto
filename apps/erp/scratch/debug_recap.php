<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Employee;
use App\Services\AttendanceService;
use Carbon\Carbon;

$start = Carbon::create(2026, 7, 1)->startOfMonth();
$end   = Carbon::create(2026, 7, 1)->endOfMonth();
$today = Carbon::today();
$daysLapsed = (int)$start->diffInDays($today->min($end)) + 1;

echo "=== DEBUG REKAP JULI 2026 === Hari berlalu: {$daysLapsed}\n\n";
printf("%-30s | %4s %4s %4s %5s %4s %4s %4s | %5s %5s | %s\n",
    'Nama', 'H', 'S', 'I', 'DO', 'R', 'P', 'A', 'Vis', 'Full', 'Status');
echo str_repeat('-', 100) . "\n";

$employees = Employee::where('is_active', true)->with('user')->get();

foreach ($employees as $emp) {
    $effective = AttendanceService::getEffectiveAttendances($emp->id, $start, $end);
    $hadir=0; $sakit=0; $izin=0; $dayoff=0; $rejected=0; $pending=0; $occupied=[];

    foreach ($effective as $dk => $att) {
        $occupied[] = $dk;
        if ($att->approval_status === 'tier2_approved') {
            if (in_array($att->status, ['present','forgot'])) { $hadir++; }
            elseif ($att->status === 'sick')   { $sakit++;   }
            elseif ($att->status === 'leave')  { $izin++;    }
            elseif ($att->status === 'dayoff') { $dayoff++;  }
        } elseif ($att->approval_status === 'rejected') {
            $rejected++;
        } else {
            $pending++;
        }
    }

    $alfa = 0;
    $cur = $start->copy();
    while ($cur->lte($end)) {
        $ds = $cur->format('Y-m-d');
        if ($cur->lte($today) && !in_array($ds, $occupied)) { $alfa++; }
        $cur->addDay();
    }

    $visible  = $hadir + $sakit + $izin + $rejected + $pending + $alfa;
    $complete = $hadir + $sakit + $izin + $dayoff + $rejected + $pending + $alfa;
    $name     = substr($emp->user->name ?? 'N/A', 0, 30);
    $status   = ($complete == $daysLapsed) ? 'OK' : ('SELISIH=' . ($daysLapsed - $complete));

    printf("%-30s | %4d %4d %4d %5d %4d %4d %4d | %5d %5d | %s\n",
        $name, $hadir, $sakit, $izin, $dayoff, $rejected, $pending, $alfa,
        $visible, $complete, $status
    );
}

echo "\nKolom: H=Hadir | S=Sakit | I=Izin | DO=Dayoff | R=Rejected | P=Pending | A=Alfa\n";
echo "Vis=Total visible di UI (tanpa dayoff) | Full=Total termasuk dayoff\n";
