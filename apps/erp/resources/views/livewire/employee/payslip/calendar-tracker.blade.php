<!-- Day-by-Day Salary Tracker List (2 Columns) -->
<div class="xl:col-span-2 space-y-4">
    <h3 class="text-sm font-black text-slate-800 tracking-tight flex items-center gap-2"><i data-lucide="calendar" class="w-4.5 h-4.5 text-slate-600"></i> Laporan Kehadiran & Pendapatan Harian</h3>
    
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-4 max-h-[600px] overflow-y-auto space-y-2.5">
        @foreach($calendarDays as $day)
            @php
                $status = $day['status'];
                $badgeClass = '';
                $wageText = '';
                $wageClass = '';

                $wageSub = null;
                $isNh = $day['is_nh'] ?? false;
                $nhPay = (float)($day['nh_pay'] ?? 0);
                $ovtPay = (float)($day['overtime_pay'] ?? 0);

                switch($status) {
                    case 'present':
                        if ($isNh) {
                            $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                            $wageText = '+Rp ' . number_format($nhPay, 0, ',', '.');
                            $wageClass = 'text-rose-600 font-black';
                        } else {
                            $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-100';
                            $dayTotal = $data['dailyRate'] + $ovtPay;
                            $wageText = '+Rp ' . number_format($dayTotal, 0, ',', '.');
                            $wageClass = 'text-emerald-600 font-black';
                        }
                        break;
                    case 'forgot_approved':
                        if ($isNh) {
                            $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                            $wageText = '+Rp ' . number_format($nhPay, 0, ',', '.');
                            $wageClass = 'text-rose-600 font-black';
                        } else {
                            $badgeClass = 'bg-indigo-50 text-indigo-700 border-indigo-100';
                            $dayTotal = $data['dailyRate'] + $ovtPay;
                            $wageText = '+Rp ' . number_format($dayTotal, 0, ',', '.');
                            $wageClass = 'text-indigo-600 font-black';
                        }
                        break;
                    case 'sick_approved':
                        $badgeClass = 'bg-amber-50 text-amber-700 border-amber-100';
                        $wageText = '+Rp ' . number_format($data['dailyRate'], 0, ',', '.');
                        $wageClass = 'text-amber-600 font-black';
                        break;
                    case 'leave_approved':
                        $badgeClass = 'bg-purple-50 text-purple-700 border-purple-100';
                        $wageText = '+Rp ' . number_format($data['dailyRate'], 0, ',', '.');
                        $wageClass = 'text-purple-600 font-black';
                        break;
                    case 'sunday':
                        $badgeClass = 'bg-slate-100 text-slate-500 border-slate-200/50';
                        $wageText = 'Hari Libur';
                        $wageClass = 'text-slate-400 font-bold';
                        break;
                    case 'holiday':
                        $badgeClass = 'bg-rose-50 text-rose-600 border-rose-100';
                        $wageText = 'Hari Libur';
                        $wageClass = 'text-slate-400 font-bold';
                        break;
                    case 'dayoff':
                        $badgeClass = 'bg-rose-50 text-rose-600 border-rose-100';
                        $wageText = 'Rp 0';
                        $wageClass = 'text-rose-600 font-black';
                        break;
                    case 'rejected':
                        $badgeClass = 'bg-red-50 text-red-700 border-red-100';
                        $wageText = 'Rp 0';
                        $wageClass = 'text-red-550 font-bold';
                        $wageSub = 'Absensi Ditolak';
                        break;
                    case 'tier1_pending':
                        $badgeClass = 'bg-blue-50 text-blue-700 border-blue-100';
                        $wageText = 'Rp 0';
                        $wageClass = 'text-blue-500 font-bold';
                        $wageSub = 'Menunggu Owner';
                        break;
                    case 'pending':
                        $badgeClass = 'bg-yellow-50 text-yellow-700 border-yellow-100';
                        $wageText = 'Rp 0';
                        $wageClass = 'text-yellow-650 font-bold';
                        $wageSub = 'Menunggu Approval';
                        break;
                    case 'absent':
                        $badgeClass = 'bg-red-50 text-red-600 border-red-100';
                        $wageText = 'Rp 0';
                        $wageClass = 'text-red-550 font-black';
                        $wageSub = 'Tidak Ada Absensi';
                        break;
                    case 'today_absent':
                        $badgeClass = 'bg-slate-50 text-slate-500 border-slate-200 border-dashed';
                        $wageText = 'Belum Absen';
                        $wageClass = 'text-slate-400 font-bold';
                        break;
                    case 'future':
                    default:
                        $badgeClass = 'bg-slate-50/40 text-slate-400 border-slate-200/50';
                        $wageText = '-';
                        $wageClass = 'text-slate-300 font-medium';
                        break;
                }
            @endphp

            <div class="flex items-center justify-between p-3 rounded-2xl border border-slate-100 hover:bg-slate-50/50 transition-colors text-xs font-semibold">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-slate-100 rounded-xl flex flex-col items-center justify-center font-black text-slate-700 leading-tight">
                        <span class="text-[9px] uppercase font-bold text-slate-400">{{ $day['date']->translatedFormat('D') }}</span>
                        <span>{{ $day['date']->day }}</span>
                    </div>
                    <div>
                        <div class="text-[10px] text-slate-400 font-bold">{{ $day['date']->translatedFormat('F Y') }}</div>
                        <div class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-black border {{ $badgeClass }} mt-0.5">
                            @if($isNh)
                                <span>🇮🇩 {{ $day['label'] }} (Libnas)</span>
                            @else
                                <span>{{ $day['label'] }}</span>
                            @endif
                        </div>
                        @if($day['attendance'] && \App\Helpers\ShiftHelper::getLateMinutes($day['attendance']->shift_name, $day['attendance']->clock_in, $day['attendance']->status) > 0)
                            @php
                                $lateMin = \App\Helpers\ShiftHelper::getLateMinutes($day['attendance']->shift_name, $day['attendance']->clock_in, $day['attendance']->status);
                                $latePenalty = \App\Helpers\ShiftHelper::calculateLatePenalty($lateMin);
                            @endphp
                            <div class="text-[9px] text-red-500 font-black mt-1 flex items-center gap-1">
                                <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Terlambat {{ $lateMin }} menit
                                @if($latePenalty > 0)
                                    <span class="text-slate-400 font-semibold">(Potong Rp {{ number_format($latePenalty, 0, ',', '.') }})</span>
                                @endif
                            </div>
                        @endif
                        @if($isNh && $nhPay > 0)
                            <div class="text-[9px] text-rose-600 font-black mt-1">
                                🇮🇩 Ekstra Libnas: +Rp {{ number_format($nhPay, 0, ',', '.') }}
                            </div>
                        @elseif($day['attendance'] && $day['attendance']->overtime_hours > 0)
                            <div class="text-[9px] text-emerald-600 font-black mt-1">
                                ⚡ Lembur: {{ $day['attendance']->overtime_hours }} Jam (+Rp {{ number_format($ovtPay, 0, ',', '.') }})
                            </div>
                        @endif
                    </div>
                </div>
                <div class="text-right">
                    <span class="font-mono {{ $wageClass }} block">{{ $wageText }}</span>
                    @if(!empty($wageSub))
                        <span class="text-[9px] text-slate-400 font-bold block mt-0.5">{{ $wageSub }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
