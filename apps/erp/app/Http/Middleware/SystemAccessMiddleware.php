<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SystemAccessMiddleware
{
    public static function getMenuKeyFromPath(string $path): ?string
    {
        $path = trim($path, '/');
        if ($path === 'dashboard') {
            return 'performance_outlet';
        }
        if ($path === 'profile') {
            return 'my_profile';
        }
        if ($path === 'complaints/inbox') {
            return 'complaints_inbox';
        }

        // Employee routes: e.g. employee/payslip -> my_payslip, employee/attendance -> my_attendance_daily
        if (str_starts_with($path, 'employee/')) {
            $sub = substr($path, 9); // strip 'employee/'
            if ($sub === 'attendance') {
                return 'my_attendance_daily';
            }
            if ($sub === 'attendance-history') {
                return 'my_attendance_history';
            }
            if (in_array($sub, ['forgot-attendance', 'sick-attendance', 'leave-attendance'])) {
                $subName = str_replace('-', '_', $sub);
                $cleanSub = str_replace('_attendance', '', $subName);
                return 'my_attendance_' . $cleanSub;
            }
            if ($sub === 'recruitment-requests' || $sub === 'recruitment-request') {
                return 'my_recruitment_request';
            }
            return 'my_' . str_replace('-', '_', $sub);
        }

        // Manager routes: e.g. manager/finance -> manager_finance, manager/approvals -> approvals_expense
        if (str_starts_with($path, 'manager/')) {
            $sub = substr($path, 8); // strip 'manager/'
            if ($sub === 'finance') {
                return 'manager_finance';
            }
            if ($sub === 'approvals') {
                return 'approvals_expense';
            }
            if ($sub === 'attendance-approvals') {
                return 'approvals_attendance';
            }
            if ($sub === 'mutation-approvals') {
                return 'approvals_mutation';
            }
            if ($sub === 'leave') {
                return 'manager_leave_approve';
            }
            return str_replace(['/', '-'], '_', $sub);
        }


        // Owner routes
        if (str_starts_with($path, 'owner/')) {
            $sub = substr($path, 6); // strip 'owner/'
            if ($sub === 'finance') {
                return 'finance_overview';
            }
            if (str_starts_with($sub, 'finance/')) {
                $finSub = substr($sub, 8);
                if ($finSub === 'ledger') {
                    return 'finance_ledger';
                }
                if ($finSub === 'profit-loss') {
                    return 'finance_profit_loss';
                }
                if ($finSub === 'report') {
                    return 'finance_report';
                }
                if ($finSub === 'expense-master') {
                    return 'mgmt_expense_master';
                }
                if ($finSub === 'expense-limits') {
                    return 'mgmt_expense_limits';
                }
                if ($finSub === 'brand-expense-limits') {
                    return 'mgmt_brand_expense_limits';
                }
            }
            if ($sub === 'approvals') {
                return 'approvals_expense';
            }
            if ($sub === 'attendance-approvals') {
                return 'approvals_attendance';
            }
            if ($sub === 'attendance-recap') {
                return 'mgmt_attendance_recap';
            }
            if ($sub === 'payroll') {
                return 'payroll';
            }
            if ($sub === 'kpi') {
                return 'kpi_analytics';
            }
            if ($sub === 'system-access') {
                return 'mgmt_system_access';
            }
            if ($sub === 'complaints') {
                return 'owner_complaints';
            }
            if ($sub === 'shifts') {
                return 'mgmt_shifts';
            }
            if ($sub === 'outlet-targets') {
                return 'owner_outlet_targets';
            }
            if ($sub === 'leave') {
                return 'mgmt_leave_overview';
            }
            if ($sub === 'leave/settings') {
                return 'mgmt_leave_settings';
            }
            if ($sub === 'product-catalogs') {
                return 'product_catalogs';
            }

            
            // Upload reports
            if (str_starts_with($sub, 'upload-report/')) {
                $repSub = substr($sub, 14);
                if (in_array($repSub, ['ipos', 'ipos-laba'])) {
                    return 'sales_reports_laba';
                }
                if ($repSub === 'ipos-detail') {
                    return 'sales_reports_detail';
                }
                if ($repSub === 'otomax') {
                    return 'upload_otomax';
                }
                if ($repSub === 'tarik-tunai') {
                    return 'upload_tarik_tunai';
                }
                if ($repSub === 'other-income') {
                    return 'upload_other_income';
                }
            }

            // Performance
            if ($sub === 'performance-sales') {
                return 'performance_sales';
            }
            if ($sub === 'performance-product') {
                return 'performance_product';
            }

            // Others
            if (in_array($sub, ['mutation-approvals', 'mutation-flow-config', 'employee-mutations'])) {
                if ($sub === 'mutation-approvals') return 'approvals_mutation';
                if ($sub === 'mutation-flow-config') return 'mgmt_mutation_flow';
                if ($sub === 'employee-mutations') return 'mgmt_employee_mutations';
            }

            // Default owner fallback: mgmt_something
            return 'mgmt_' . str_replace('-', '_', $sub);
        }

        // Asset Management
        if ($path === 'assets') {
            return 'mgmt_asset_management';
        }

        // CS Sales Visit
        if ($path === 'cs/sales-visit') {
            return 'cs_sales_visit';
        }

        // Universal Approval routes: e.g. approvals/expense -> approvals_expense
        if (str_starts_with($path, 'approvals/')) {
            $sub = substr($path, 10);
            return 'approvals_' . str_replace('-', '_', $sub);
        }

        return null;
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Check if employee is inactive or contract has expired (only for non-owners)
        if (!$user->isOwner() && $user->employee) {
            $emp = $user->employee;
            $isExpired = !empty($emp->contract_end_date) && \Carbon\Carbon::parse($emp->contract_end_date)->endOfDay()->isPast();
            if (!$emp->is_active || $isExpired) {
                if ($isExpired && $emp->is_active) {
                    $emp->update(['is_active' => false]);
                }
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('error', 'Akun Anda telah dinonaktifkan karena masa kontrak berakhir.');
            }
        }

        // Owner always has full bypass access
        if ($user->isOwner()) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        $menuKey = self::getMenuKeyFromPath($path);

        // Halaman Saldo & Pengajuan Cuti Saya (/employee/leave) 100% Bebas Diakses oleh Semua User
        if ($path === 'employee/leave' || $menuKey === 'my_leave') {
            return $next($request);
        }

        if ($menuKey) {
            // Evaluasi hak akses dinamis membuka halaman
            if (!$user->hasPageAction($menuKey, 'view')) {
                abort(403, 'Akses Ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.');
            }
        }

        return $next($request);
    }
}
