<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Services\PayslipDetailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;

class PayrollPrintController extends Controller
{
    public function printSlips(Request $request)
    {
        $token = $request->query('token');
        $ids   = $request->query('ids');
        $month = $request->query('month');
        $year  = $request->query('year');

        $query = Payroll::with(['employee.user', 'employee.position', 'employee.outlet']);

        if ($token) {
            try {
                $decrypted = Crypt::decrypt($token);
                if (is_array($decrypted)) {
                    $query->whereIn('id', $decrypted);
                } else {
                    $query->where('id', $decrypted);
                }
            } catch (\Exception $e) {
                abort(403, 'Akses Ditolak: Token slip gaji tidak valid atau telah kadaluarsa.');
            }
        } elseif ($ids) {
            // Khusus Owner/HRD yang menggunakan query IDs
            $user = Auth::user();
            if (!$user || (!$user->isOwner() && !str_contains(strtolower($user->employee?->position?->title ?? ''), 'hrd'))) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin mencetak slip gaji publik.');
            }
            $idArray = explode(',', $ids);
            $query->whereIn('id', $idArray);
        } else {
            if ($month) $query->where('month', (int)$month);
            if ($year)  $query->where('year', (int)$year);
        }

        $payrolls = $query->get();

        if ($payrolls->isEmpty()) {
            return response('Data slip gaji tidak ditemukan.', 404);
        }

        // Security Ownership Check untuk Employee non-Owner
        $user = Auth::user();
        if ($user && !$user->isOwner() && !str_contains(strtolower($user->employee?->position?->title ?? ''), 'hrd')) {
            $userEmployeeId = $user->employee->id ?? null;
            foreach ($payrolls as $p) {
                if ((int)$p->employee_id !== (int)$userEmployeeId) {
                    abort(403, 'Akses Ditolak: Anda hanya berhak mencetak slip gaji milik Anda sendiri.');
                }
            }
        }

        // Single Source of Truth Service
        $payslipService = app(PayslipDetailService::class);
        $payrollDetails = [];
        foreach ($payrolls as $payroll) {
            $payrollDetails[$payroll->id] = $payslipService->buildFullDetail($payroll);
        }

        return view('exports.payslips-pdf', [
            'payrolls'       => $payrolls,
            'payrollDetails' => $payrollDetails,
            'autoPrint'      => $request->query('autoprint', '1') === '1',
        ]);
    }
}
