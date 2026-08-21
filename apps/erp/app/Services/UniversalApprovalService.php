<?php

namespace App\Services;

use App\Models\ApprovalFlow;
use App\Models\ApprovalFlowStep;
use App\Models\ApprovalLog;
use App\Models\Permission;
use App\Models\PositionPermission;
use App\Models\UserPermission;
use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\RecruitmentRequest;
use App\Models\EmployeeOutletHistory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class UniversalApprovalService
{
    /**
     * Seed default approval flows for modules if empty
     */
    public static function seedDefaultFlows(?string $targetModule = null): void
    {
        $modules = $targetModule ? [$targetModule] : ['expense', 'purchase', 'recruitment', 'stock_opname', 'sales_visit'];

        $posSalesManager = \App\Models\Position::where('title', 'LIKE', '%MANAGER SALES%')->first()?->id
            ?? \App\Models\Position::where('title', 'LIKE', '%MANAGER%')->first()?->id ?? 14;

        $posHRD = \App\Models\Position::where('title', 'LIKE', '%HRD%')->first()?->id ?? 20;

        $posCS = \App\Models\Position::where('title', 'LIKE', '%CUSTOMER SERVICE%')->first()?->id ?? 13;

        $posDirector = \App\Models\Position::where('title', 'LIKE', '%DIREKTUR%')->first()?->id
            ?? \App\Models\Position::where('title', 'LIKE', '%OWNER%')->first()?->id ?? 21;

        $posPayment = \App\Models\Position::where('title', 'LIKE', '%PAYMENT%')->first()?->id ?? 18;

        $configs = [
            'expense' => [
                'name'  => 'Alur Standard Approval Beban Operasional',
                'desc'  => 'Persetujuan berjenjang permohonan pengeluaran beban (Manager -> Owner -> Payment)',
                'steps' => [
                    ['step_order' => 1, 'step_label' => 'Verifikasi Anggaran Manager', 'approver_type' => 'position', 'approver_position_id' => $posSalesManager, 'is_final_step' => false],
                    ['step_order' => 2, 'step_label' => 'Otorisasi Kas Owner', 'approver_type' => 'position', 'approver_position_id' => $posDirector, 'is_final_step' => false],
                    ['step_order' => 3, 'step_label' => 'Pencairan Dana Payment', 'approver_type' => 'position', 'approver_position_id' => $posPayment, 'is_final_step' => true],
                ]
            ],
            'purchase' => [
                'name'  => 'Alur Standard Approval Pembelian Barang',
                'desc'  => 'Persetujuan pengadaan barang & peralatan toko (Manager -> Owner -> Payment)',
                'steps' => [
                    ['step_order' => 1, 'step_label' => 'Verifikasi Kebutuhan Manager', 'approver_type' => 'position', 'approver_position_id' => $posSalesManager, 'is_final_step' => false],
                    ['step_order' => 2, 'step_label' => 'Otorisasi Pembelian Owner', 'approver_type' => 'position', 'approver_position_id' => $posDirector, 'is_final_step' => false],
                    ['step_order' => 3, 'step_label' => 'Pencairan Dana Pembelian Payment', 'approver_type' => 'position', 'approver_position_id' => $posPayment, 'is_final_step' => true],
                ]
            ],
            'recruitment' => [
                'name'  => 'Alur Standard Approval Penambahan Karyawan',
                'desc'  => 'Persetujuan rekrutmen SDM / staf baru cabang (HRD -> Owner)',
                'steps' => [
                    ['step_order' => 1, 'approver_type' => 'position', 'approver_position_id' => $posHRD, 'is_final_step' => false],
                    ['step_order' => 2, 'approver_type' => 'position', 'approver_position_id' => $posDirector, 'is_final_step' => true],
                ]
            ],
            'stock_opname' => [
                'name'  => 'Alur Standard Approval Stok Opname Harian',
                'desc'  => 'Persetujuan hasil verifikasi stok opname barang (Manager -> Owner)',
                'steps' => [
                    ['step_order' => 1, 'approver_type' => 'position', 'approver_position_id' => $posSalesManager, 'is_final_step' => false],
                    ['step_order' => 2, 'approver_type' => 'position', 'approver_position_id' => $posDirector, 'is_final_step' => true],
                ]
            ],
            'sales_visit' => [
                'name'  => 'Alur Standard Approval Kunjungan Sales Area',
                'desc'  => 'Persetujuan verifikasi setoran & kunjungan sales (CS -> Owner)',
                'steps' => [
                    ['step_order' => 1, 'approver_type' => 'position', 'approver_position_id' => $posCS, 'is_final_step' => false],
                    ['step_order' => 2, 'approver_type' => 'position', 'approver_position_id' => $posDirector, 'is_final_step' => true],
                ]
            ],
        ];

        foreach ($modules as $mod) {
            $existing = ApprovalFlow::where('module', $mod)->first();
            if ($targetModule && $existing && $existing->module === $targetModule) {
                // If user clicks Inisialisasi Flow Standar, refresh standard steps
                $existing->steps()->delete();
                $existing->update([
                    'name'        => $configs[$mod]['name'],
                    'description' => $configs[$mod]['desc'],
                    'is_active'   => true,
                ]);
                foreach ($configs[$mod]['steps'] as $st) {
                    $existing->steps()->create($st);
                }
                self::syncPermissionsForFlow($existing->fresh('steps'));
            } elseif (!$existing && isset($configs[$mod])) {
                $cfg = $configs[$mod];
                $flow = ApprovalFlow::create([
                    'module'      => $mod,
                    'name'        => $cfg['name'],
                    'description' => $cfg['desc'],
                    'is_active'   => true,
                ]);

                foreach ($cfg['steps'] as $st) {
                    $flow->steps()->create($st);
                }

                self::syncPermissionsForFlow($flow->fresh('steps'));
            }
        }
    }

    /**
     * Sync existing expenses to approval logs matching active flow steps
     */
    public static function syncExpenseApprovalLogs(): void
    {
        $flow = ApprovalFlow::with('steps')
            ->where('module', 'expense')
            ->where('is_active', true)
            ->first();

        if (!$flow || $flow->steps->isEmpty()) {
            return;
        }

        $steps = $flow->steps->sortBy('step_order')->values();
        $step1 = $steps[0] ?? null;
        $step2 = $steps[1] ?? $steps->last();
        $finalStep = $steps->last();

        // Sync Step 1 pending
        if ($step1) {
            $pendingExpenses = \App\Models\Expense::where('status', 'pending')
                ->whereDoesntHave('approvalLogs', fn($q) => $q->where('status', 'pending'))
                ->get();

            foreach ($pendingExpenses as $exp) {
                ApprovalLog::create([
                    'approvable_type'       => \App\Models\Expense::class,
                    'approvable_id'         => $exp->id,
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $step1->id,
                    'step_order'            => $step1->step_order,
                    'approver_position_id'  => $step1->approver_position_id,
                    'approver_user_id'      => $step1->approver_user_id,
                    'status'                => 'pending',
                ]);
            }
        }

        // Sync Step 2 (manager_approved)
        if ($step2) {
            $managerApproved = \App\Models\Expense::where('status', 'manager_approved')
                ->whereDoesntHave('approvalLogs', fn($q) => $q->where('status', 'pending'))
                ->get();

            foreach ($managerApproved as $exp) {
                ApprovalLog::create([
                    'approvable_type'       => \App\Models\Expense::class,
                    'approvable_id'         => $exp->id,
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $step2->id,
                    'step_order'            => $step2->step_order,
                    'approver_position_id'  => $step2->approver_position_id,
                    'approver_user_id'      => $step2->approver_user_id,
                    'status'                => 'pending',
                ]);
            }
        }

        // Sync Final Step / Payment Step (approved, awaiting payment)
        if ($finalStep) {
            $approvedAwaitingPayment = \App\Models\Expense::where('status', 'approved')
                ->whereDoesntHave('approvalLogs', fn($q) => $q->where('status', 'pending'))
                ->get();

            foreach ($approvedAwaitingPayment as $exp) {
                ApprovalLog::create([
                    'approvable_type'       => \App\Models\Expense::class,
                    'approvable_id'         => $exp->id,
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $finalStep->id,
                    'step_order'            => $finalStep->step_order,
                    'approver_position_id'  => $finalStep->approver_position_id,
                    'approver_user_id'      => $finalStep->approver_user_id,
                    'status'                => 'pending',
                ]);
            }
        }

        // Update any existing pending logs to match current flow step position/user if flow was edited
        foreach ($steps as $st) {
            ApprovalLog::where('approvable_type', \App\Models\Expense::class)
                ->where('status', 'pending')
                ->where('step_order', $st->step_order)
                ->update([
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $st->id,
                    'approver_position_id'  => $st->approver_type === 'position' ? $st->approver_position_id : null,
                    'approver_user_id'      => $st->approver_type === 'user' ? $st->approver_user_id : null,
                ]);
        }

        // Clean up: Any ApprovalLog whose Expense status is 'paid' or 'rejected' MUST NOT remain 'pending'
        ApprovalLog::where('approvable_type', \App\Models\Expense::class)
            ->where('status', 'pending')
            ->whereIn('approvable_id', \App\Models\Expense::whereIn('status', ['paid', 'rejected'])->pluck('id'))
            ->update(['status' => 'approved']);
    }

    /**
     * Sync existing stock opname reports to approval logs matching active flow steps
     */
    public static function syncStockOpnameApprovalLogs(): void
    {
        $flow = ApprovalFlow::with('steps')
            ->where('module', 'stock_opname')
            ->where('is_active', true)
            ->first();

        if (!$flow || $flow->steps->isEmpty()) {
            return;
        }

        $steps = $flow->steps->sortBy('step_order')->values();
        $step1 = $steps[0] ?? null;

        if ($step1) {
            $pendingReports = \App\Models\StockOpnameReport::where('status', 'pending')
                ->whereDoesntHave('approvalLogs', fn($q) => $q->where('status', 'pending'))
                ->get();

            foreach ($pendingReports as $rep) {
                ApprovalLog::create([
                    'approvable_type'       => \App\Models\StockOpnameReport::class,
                    'approvable_id'         => $rep->id,
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $step1->id,
                    'step_order'            => $step1->step_order,
                    'approver_position_id'  => $step1->approver_position_id,
                    'approver_user_id'      => $step1->approver_user_id,
                    'status'                => 'pending',
                ]);
            }
        }

        // Update any existing pending logs to match current flow step position/user if flow was edited
        foreach ($steps as $st) {
            ApprovalLog::where('approvable_type', \App\Models\StockOpnameReport::class)
                ->where('status', 'pending')
                ->where('step_order', $st->step_order)
                ->update([
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $st->id,
                    'approver_position_id'  => $st->approver_type === 'position' ? $st->approver_position_id : null,
                    'approver_user_id'      => $st->approver_type === 'user' ? $st->approver_user_id : null,
                ]);
        }
    }

    /**
     * Sync existing sales visits to approval logs matching active flow steps
     */
    public static function syncSalesVisitApprovalLogs(): void
    {
        $flow = ApprovalFlow::with('steps')
            ->where('module', 'sales_visit')
            ->where('is_active', true)
            ->first();

        if (!$flow || $flow->steps->isEmpty()) {
            return;
        }

        $steps = $flow->steps->sortBy('step_order')->values();
        $step1 = $steps[0] ?? null;

        if ($step1) {
            $pendingVisits = \App\Models\SalesVisit::whereIn('status', ['pending', 'pending_cs', 'pending_manager', 'pending_owner'])
                ->whereDoesntHave('approvalLogs', fn($q) => $q->where('status', 'pending'))
                ->get();

            foreach ($pendingVisits as $vis) {
                ApprovalLog::create([
                    'approvable_type'       => \App\Models\SalesVisit::class,
                    'approvable_id'         => $vis->id,
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $step1->id,
                    'step_order'            => $step1->step_order,
                    'approver_position_id'  => $step1->approver_position_id,
                    'approver_user_id'      => $step1->approver_user_id,
                    'status'                => 'pending',
                ]);

                $vis->update([
                    'status'             => 'pending',
                    'current_step_order' => $step1->step_order,
                ]);
            }
        }

        // Re-align existing pending logs if flow step modified
        foreach ($steps as $st) {
            ApprovalLog::where('approvable_type', \App\Models\SalesVisit::class)
                ->where('status', 'pending')
                ->where('step_order', $st->step_order)
                ->update([
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $st->id,
                    'approver_position_id'  => $st->approver_type === 'position' ? $st->approver_position_id : null,
                    'approver_user_id'      => $st->approver_type === 'user' ? $st->approver_user_id : null,
                ]);
        }
    }

    /**
     * Sync existing purchase requests to approval logs matching active flow steps
     */
    public static function syncPurchaseApprovalLogs(): void
    {
        $flow = ApprovalFlow::with('steps')
            ->where('module', 'purchase')
            ->where('is_active', true)
            ->first();

        if (!$flow || $flow->steps->isEmpty()) {
            return;
        }

        $steps = $flow->steps->sortBy('step_order')->values();

        // Re-align all existing approval logs (both pending and history) if flow steps were updated/recreated
        foreach ($steps as $st) {
            ApprovalLog::where('approvable_type', \App\Models\PurchaseRequest::class)
                ->where('approval_flow_id', $flow->id)
                ->where('step_order', $st->step_order)
                ->update([
                    'approval_flow_step_id' => $st->id,
                    'approver_position_id'  => $st->approver_type === 'position' ? $st->approver_position_id : null,
                    'approver_user_id'      => $st->approver_type === 'user' ? $st->approver_user_id : null,
                ]);
        }

        // Clean up: Any PurchaseRequest whose status is 'paid' or 'rejected' MUST NOT remain 'pending' in ApprovalLog
        ApprovalLog::where('approvable_type', \App\Models\PurchaseRequest::class)
            ->where('status', 'pending')
            ->whereIn('approvable_id', \App\Models\PurchaseRequest::whereIn('status', ['paid', 'rejected'])->pluck('id'))
            ->update(['status' => 'approved']);
    }

    /**
     * Map module name to permission code in system_access
     */
    public static function getPermissionCode(string $module): string
    {
        return match ($module) {
            'expense'      => 'approvals_expense',
            'purchase'     => 'approvals_purchase',
            'recruitment'  => 'approvals_recruitment',
            'stock_opname' => 'approvals_stock_opname',
            'sales_visit'  => 'approvals_sales_visit',
            default        => 'approvals_' . $module,
        };
    }

    /**
     * Auto-sync permissions for all approvers in a flow
     */
    public static function syncPermissionsForFlow(ApprovalFlow $flow): void
    {
        $permCode = self::getPermissionCode($flow->module);

        $permission = Permission::firstOrCreate(
            ['menu_key' => $permCode],
            [
                'menu_name'         => 'Approval ' . ucfirst(str_replace('_', ' ', $flow->module)),
                'category'          => 'approval',
                'allowed_roles'     => [],
                'allowed_positions' => [],
                'allowed_users'     => [],
            ]
        );

        $allowedPositions = [];
        $allowedUsers     = [];

        foreach ($flow->steps as $step) {
            if ($step->approver_type === 'position' && $step->approver_position_id) {
                $allowedPositions[(string)$step->approver_position_id] = 'full';
            } elseif ($step->approver_type === 'user' && $step->approver_user_id) {
                $allowedUsers[(string)$step->approver_user_id] = 'full';
            }

            // Delegasi per-step
            if ($step->delegate_position_id) {
                $allowedPositions[(string)$step->delegate_position_id] = 'full';
            }
            if ($step->delegate_user_id) {
                $allowedUsers[(string)$step->delegate_user_id] = 'full';
            }
        }

        // Delegasi flow level (backward compatibility)
        if ($flow->cs_delegate_position_id) {
            $allowedPositions[(string)$flow->cs_delegate_position_id] = 'full';
        }
        if ($flow->cs_delegate_user_id) {
            $allowedUsers[(string)$flow->cs_delegate_user_id] = 'full';
        }
        if ($flow->payment_delegate_position_id) {
            $allowedPositions[(string)$flow->payment_delegate_position_id] = 'full';
        }
        if ($flow->payment_delegate_user_id) {
            $allowedUsers[(string)$flow->payment_delegate_user_id] = 'full';
        }

        $permission->update([
            'allowed_positions' => $allowedPositions,
            'allowed_users'     => $allowedUsers,
        ]);
    }

    /**
     * Initialize approval flow for an approvable model
     */
    public static function initApproval(Model $approvable, string $module, float $amount = 0): bool
    {
        return DB::transaction(function () use ($approvable, $module, $amount) {
            // Find best matching active flow
            $flow = ApprovalFlow::with('steps')
                ->where('module', $module)
                ->where('is_active', true)
                ->where(function ($q) use ($approvable) {
                    if (isset($approvable->outlet_id) && $approvable->outlet_id) {
                        $q->where('outlet_id', $approvable->outlet_id)->orWhereNull('outlet_id');
                    }
                })
                ->where(function ($q) use ($amount) {
                    $q->whereNull('min_amount')->orWhere('min_amount', '<=', $amount);
                })
                ->where(function ($q) use ($amount) {
                    $q->whereNull('max_amount')->orWhere('max_amount', '>=', $amount);
                })
                ->orderByRaw('outlet_id IS NOT NULL DESC')
                ->orderByRaw('min_amount IS NOT NULL DESC')
                ->first();

            if (!$flow || $flow->steps->isEmpty()) {
                // If no custom flow exists, auto-approve or assign to default
                $approvable->update([
                    'status' => 'approved',
                    'current_step_order' => 1,
                ]);
                return true;
            }

            self::syncPermissionsForFlow($flow);

            // Bersihkan semua log lama untuk approvable ini sebelum inisialisasi ulang agar tidak terjadi duplikasi card
            ApprovalLog::where('approvable_type', get_class($approvable))
                ->where('approvable_id', $approvable->id)
                ->delete();

            $applicantUser = $approvable->createdUser ?? $approvable->employee?->user ?? (method_exists($approvable, 'user') ? $approvable->user : null);
            $applicantPosId = $approvable->createdEmployee?->position_id ?? $approvable->employee?->position_id;

            $steps = $flow->steps->sortBy('step_order')->values();
            $targetStepIndex = 0;

            // Check Auto-Skip ONLY for Step 1 if applicant is the step 1 approver
            foreach ($steps as $idx => $step) {
                // Auto-skip ONLY applies to Step 1 (idx === 0)
                if ($idx !== 0) {
                    break;
                }

                $isSelf = false;
                if ($step->approver_type === 'position' && $step->approver_position_id && $applicantPosId == $step->approver_position_id) {
                    $isSelf = true;
                } elseif ($step->approver_type === 'user' && $step->approver_user_id && $applicantUser && $applicantUser->id == $step->approver_user_id) {
                    $isSelf = true;
                }

                // Jangan auto-skip jika step ini memiliki Delegasi Pengganti (karena delegasi bertugas memverifikasi)
                $hasDelegate = !empty($step->delegate_position_id) || !empty($step->delegate_user_id);
                if ($hasDelegate) {
                    $isSelf = false;
                }

                if ($isSelf && $idx === $targetStepIndex) {
                    // Create skipped log
                    ApprovalLog::create([
                        'approvable_type'       => get_class($approvable),
                        'approvable_id'         => $approvable->id,
                        'approval_flow_id'      => $flow->id,
                        'approval_flow_step_id' => $step->id,
                        'step_order'            => $step->step_order,
                        'approver_position_id'  => $step->approver_position_id,
                        'approver_user_id'      => $step->approver_user_id,
                        'status'                => 'skipped',
                        'notes'                 => 'Auto-Skipped: Applicant is Step ' . $step->step_order . ' Approver',
                        'action_by'             => $applicantUser?->id,
                        'action_at'             => now(),
                    ]);
                    $targetStepIndex++;
                } else {
                    break;
                }
            }

            if ($targetStepIndex >= $steps->count()) {
                // All steps skipped! Auto approve
                $approvable->update([
                    'status'             => 'approved',
                    'current_step_order' => $steps->last()->step_order,
                ]);
                return true;
            }

            $activeStep = $steps[$targetStepIndex];

            // Create pending log for active step
            ApprovalLog::create([
                'approvable_type'       => get_class($approvable),
                'approvable_id'         => $approvable->id,
                'approval_flow_id'      => $flow->id,
                'approval_flow_step_id' => $activeStep->id,
                'step_order'            => $activeStep->step_order,
                'approver_position_id'  => $activeStep->approver_position_id,
                'approver_user_id'      => $activeStep->approver_user_id,
                'status'                => 'pending',
            ]);

            $approvable->update([
                'status'             => 'pending',
                'current_step_order' => $activeStep->step_order,
            ]);

            return true;
        });
    }

    /**
     * Process decision (approve / reject) by user
     */
    public static function processDecision(int $logId, string $decision, ?string $notes, User $user): bool
    {
        return DB::transaction(function () use ($logId, $decision, $notes, $user) {
            $log = ApprovalLog::with(['flow.steps', 'approvable'])->findOrFail($logId);
            if ($log->status !== 'pending') {
                return false;
            }

            $approvable = $log->approvable;
            if (!$approvable) {
                return false;
            }

            $log->update([
                'status'    => $decision === 'approve' ? 'approved' : 'rejected',
                'notes'     => $notes ?: ($decision === 'approve' ? 'Disetujui' : 'Ditolak'),
                'action_by' => $user->id,
                'action_at' => now(),
            ]);

            if ($decision === 'reject') {
                $approvable->update(['status' => 'rejected']);
                return true;
            }

            // Check if final step
            $flow = $log->flow;
            if (!$flow) {
                $approvable->update(['status' => 'approved']);
                return true;
            }

            $steps = $flow->steps->sortBy('step_order')->values();
            
            // Match by approval_flow_step_id or fallback to step_order
            $currentStepIndex = $steps->search(fn($s) => $log->approval_flow_step_id ? $s->id == $log->approval_flow_step_id : $s->step_order == $log->step_order);

            $isFinalStep = false;
            if ($log->step) {
                $isFinalStep = (bool)$log->step->is_final_step;
            } elseif ($currentStepIndex !== false) {
                $isFinalStep = (bool)$steps[$currentStepIndex]->is_final_step || ($currentStepIndex >= $steps->count() - 1);
            }

            if ($currentStepIndex === false || $isFinalStep || $currentStepIndex >= $steps->count() - 1) {
                if (get_class($approvable) === \App\Models\Expense::class) {
                    $approvable->update([
                        'status'  => 'paid',
                        'paid_at' => $approvable->paid_at ?: now(),
                        'paid_by' => $approvable->paid_by ?: $user->id,
                    ]);
                } elseif (get_class($approvable) === \App\Models\PurchaseRequest::class) {
                    $approvable->update([
                        'status'  => 'paid',
                        'paid_at' => $approvable->paid_at ?: now(),
                        'paid_by' => $approvable->paid_by ?: $user->id,
                    ]);
                } elseif (get_class($approvable) === \App\Models\RecruitmentRequest::class) {
                    try {
                        self::provisionApprovedRecruitment($approvable);
                        $approvable->update(['status' => 'approved']);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error("Gagal melakukan provisioning karyawan baru untuk RecruitmentRequest #{$approvable->id}: " . $e->getMessage(), [
                            'exception' => $e
                        ]);
                        throw new \Exception("Gagal membuat Akun User/Karyawan baru di database: " . $e->getMessage());
                    }
                } elseif (get_class($approvable) === \App\Models\StockOpnameReport::class) {
                    $approvable->update([
                        'status'      => 'reviewed',
                        'reviewed_by' => $user->id,
                        'reviewed_at' => now(),
                    ]);
                    if (method_exists($approvable, 'recordRevision')) {
                        $approvable->recordRevision('reviewed', $user->id);
                    }
                } elseif (get_class($approvable) === \App\Models\SalesVisit::class) {
                    $approvable->update([
                        'status'               => 'approved',
                        'approved_by_owner_id' => $user->id,
                        'approved_at'          => now(),
                    ]);
                } else {
                    $approvable->update(['status' => 'approved']);
                }
                return true;
            }

            // Move to next step
            $nextStep = $steps[$currentStepIndex + 1];

            ApprovalLog::create([
                'approvable_type'       => get_class($approvable),
                'approvable_id'         => $approvable->id,
                'approval_flow_id'      => $flow->id,
                'approval_flow_step_id' => $nextStep->id,
                'step_order'            => $nextStep->step_order,
                'approver_position_id'  => $nextStep->approver_position_id,
                'approver_user_id'      => $nextStep->approver_user_id,
                'status'                => 'pending',
            ]);

            $approvable->update([
                'status'             => 'pending',
                'current_step_order' => $nextStep->step_order,
            ]);

            return true;
        });
    }

    /**
     * Rollback dinamis: Sistem memeriksa alur approval yang sedang aktif dan memundurkan tiket tepat 1 step ke approver sebelumnya
     */
    public static function rollbackOneStep(int $approvableId, string $approvableType, User $user, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($approvableId, $approvableType, $user, $reason) {
            $approvable = $approvableType::with('approvalLogs')->findOrFail($approvableId);

            $mod = 'expense';
            if ($approvableType === \App\Models\PurchaseRequest::class) {
                $mod = 'purchase';
            } elseif ($approvableType === \App\Models\StockOpnameReport::class) {
                $mod = 'stock_opname';
            } elseif ($approvableType === \App\Models\SalesVisit::class) {
                $mod = 'sales_visit';
            }

            // Cari Flow aktif yang berlaku untuk permohonan ini
            $flow = ApprovalFlow::with('steps')
                ->where('module', $mod)
                ->where('is_active', true)
                ->first();

            if (!$flow || $flow->steps->isEmpty()) {
                return self::rollbackToCreator($approvableId, $approvableType, $user, $reason);
            }

            $sortedSteps = $flow->steps->sortBy('step_order')->values();

            // Dapatkan step order aktif saat ini
            $currentPendingLog = ApprovalLog::where('approvable_type', $approvableType)
                ->where('approvable_id', $approvableId)
                ->where('status', 'pending')
                ->orderBy('step_order', 'desc')
                ->first();

            $currentStepOrder = $currentPendingLog ? $currentPendingLog->step_order : (int)$approvable->current_step_order;

            // Cari index step saat ini di dalam flow
            $currentIndex = $sortedSteps->search(fn($s) => $s->step_order == $currentStepOrder);
            if ($currentIndex === false) {
                // Fallback pencarian index berbasis step_order terdekat
                $currentIndex = $sortedSteps->filter(fn($s) => $s->step_order <= $currentStepOrder)->keys()->last() ?? 0;
            }

            // Jika tiket sedang berada di Step 1 (posisi paling awal dalam flow) -> Rollback kembali ke Pengaju
            if ($currentIndex <= 0) {
                return self::rollbackToCreator($approvableId, $approvableType, $user, $reason);
            }

            // Dapatkan Step Sebelumnya yang sah di dalam alur approval
            $prevStep = $sortedSteps[$currentIndex - 1];

            // Hapus log pending saat ini dan step setelahnya
            ApprovalLog::where('approvable_type', $approvableType)
                ->where('approvable_id', $approvableId)
                ->where('step_order', '>=', $currentStepOrder)
                ->delete();

            $notesMsg = 'Rollback mundur ke Step ' . $prevStep->step_order . ' (' . ($prevStep->step_label ?: $prevStep->position?->title) . ') oleh ' . $user->name;
            if ($reason) {
                $notesMsg .= ': ' . $reason;
            }

            // Cari apakah sudah ada log untuk step sebelumnya
            $prevLog = ApprovalLog::where('approvable_type', $approvableType)
                ->where('approvable_id', $approvableId)
                ->where('step_order', $prevStep->step_order)
                ->first();

            if ($prevLog) {
                $prevLog->update([
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $prevStep->id,
                    'approver_position_id'  => $prevStep->approver_position_id,
                    'approver_user_id'      => $prevStep->approver_user_id,
                    'status'                => 'pending',
                    'notes'                 => $notesMsg,
                    'action_by'             => null,
                    'action_at'             => null,
                ]);
            } else {
                // Buat log pending baru untuk step sebelumnya
                ApprovalLog::create([
                    'approvable_type'       => $approvableType,
                    'approvable_id'         => $approvableId,
                    'approval_flow_id'      => $flow->id,
                    'approval_flow_step_id' => $prevStep->id,
                    'step_order'            => $prevStep->step_order,
                    'approver_position_id'  => $prevStep->approver_position_id,
                    'approver_user_id'      => $prevStep->approver_user_id,
                    'status'                => 'pending',
                    'notes'                 => $notesMsg,
                ]);
            }

            $updateData = [
                'status'             => 'pending',
                'current_step_order' => $prevStep->step_order,
                'is_rollback'        => true,
                'rollback_notes'     => $reason ?: $notesMsg,
            ];

            if ($approvableType === \App\Models\Expense::class || $approvableType === \App\Models\PurchaseRequest::class) {
                $updateData['paid_at'] = null;
                $updateData['paid_by'] = null;
            }

            $approvable->update($updateData);

            return true;
        });
    }

    /**
     * Rollback a decision: mundur tepat 1 step ke step log ini
     */
    public static function rollbackDecision(int $logId, User $user, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($logId, $user, $reason) {
            $log = ApprovalLog::with(['approvable', 'step'])->findOrFail($logId);
            $approvable = $log->approvable;
            if (!$approvable) {
                return false;
            }

            return self::rollbackOneStep($approvable->id, get_class($approvable), $user, $reason);
        });
    }

    /**
     * Rollback penuh ke Pengaju / Reset ke Step 1
     */
    public static function rollbackToCreator(int $approvableId, string $approvableType, User $user, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($approvableId, $approvableType, $user, $reason) {
            $approvable = $approvableType::findOrFail($approvableId);

            $mod = 'expense';
            if ($approvableType === \App\Models\PurchaseRequest::class) {
                $mod = 'purchase';
            } elseif ($approvableType === \App\Models\StockOpnameReport::class) {
                $mod = 'stock_opname';
            } elseif ($approvableType === \App\Models\SalesVisit::class) {
                $mod = 'sales_visit';
            }

            // Cari Flow aktif
            $flow = ApprovalFlow::with('steps')
                ->where('module', $mod)
                ->where('is_active', true)
                ->first();

            $step1 = $flow?->steps->sortBy('step_order')->first();

            // Hapus SEMUA log persetujuan agar tiket bersih dan kembali menjadi draft milik pengaju
            ApprovalLog::where('approvable_type', $approvableType)
                ->where('approvable_id', $approvableId)
                ->delete();

            $notesMsg = 'Rollback dikembalikan ke Pengaju untuk direvisi oleh ' . $user->name;
            if ($reason) {
                $notesMsg .= ': ' . $reason;
            }

            $updateData = [
                'status'             => 'pending_revision',
                'current_step_order' => 1,
                'is_rollback'        => true,
                'rollback_notes'     => $reason ?: $notesMsg,
            ];

            if ($approvableType === \App\Models\Expense::class || $approvableType === \App\Models\PurchaseRequest::class) {
                $updateData['paid_at'] = null;
                $updateData['paid_by'] = null;
            }

            $approvable->update($updateData);

            return true;
        });
    }

    /**
     * Check if a user can approve the current pending step of an approvable model
     */
    public static function canUserApprove(User $user, Model $approvable, string $module): bool
    {
        if ($user->isOwner()) {
            return true;
        }

        $pendingLog = ApprovalLog::where('approvable_type', get_class($approvable))
            ->where('approvable_id', $approvable->id)
            ->where('status', 'pending')
            ->orderBy('step_order', 'asc')
            ->first();

        if (!$pendingLog) {
            return false;
        }

        // 1. Direct step approver
        if ($pendingLog->approver_user_id && $pendingLog->approver_user_id == $user->id) {
            return true;
        }

        $posId = $user->employee?->position_id;
        if ($pendingLog->approver_position_id && $posId && $pendingLog->approver_position_id == $posId) {
            return true;
        }

        // 2. Step-Level Emergency Delegate (Per-Step Delegasi Cuti)
        if ($pendingLog->step) {
            if ($pendingLog->step->delegate_user_id && $pendingLog->step->delegate_user_id == $user->id) {
                return true;
            }
            if ($pendingLog->step->delegate_position_id && $posId && $pendingLog->step->delegate_position_id == $posId) {
                return true;
            }
        }

        // 3. Fallback Flow-Level CS Delegation (khusus sales_visit backward-compatibility)
        if ($module === 'sales_visit' && $pendingLog->flow) {
            $flow = $pendingLog->flow;
            $approverPosName = strtolower($pendingLog->position?->title ?? '');
            if (str_contains($approverPosName, 'customer service') || $user->role === 'cs') {
                if ($flow->cs_delegate_user_id && $flow->cs_delegate_user_id == $user->id) {
                    return true;
                }
                if ($flow->cs_delegate_position_id && $posId && $flow->cs_delegate_position_id == $posId) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get count of pending approval logs for a user
     */
    public static function getPendingCountForUser(User $user, ?string $module = null): int
    {
        try {
            $posId = $user->employee?->position_id;

            return ApprovalLog::where('status', 'pending')
                ->where(function ($q) use ($user, $posId) {
                    // 1. Direct step approver
                    $q->where('approver_user_id', $user->id);
                    if ($posId) {
                        $q->orWhere('approver_position_id', $posId);
                    }

                    // 2. Step-Level Delegations (Per-step)
                    $q->orWhereHas('step', function ($stQ) use ($user, $posId) {
                        $stQ->where('delegate_user_id', $user->id);
                        if ($posId) {
                            $stQ->orWhere('delegate_position_id', $posId);
                        }
                    });
                })
                ->when($module, function ($q) use ($module) {
                    $q->whereHas('flow', fn($f) => $f->where('module', $module));
                })
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Auto-Provision User, Employee, and EmployeeOutletHistory when a RecruitmentRequest gets final approval
     */
    public static function provisionApprovedRecruitment(RecruitmentRequest $rr): void
    {
        if (!$rr->candidate_name || !$rr->candidate_email) {
            throw new \Exception("Nama dan Email calon karyawan wajib diisi!");
        }

        // If created_user_id exists, check if user is still active in DB
        if ($rr->created_user_id) {
            $existingUser = User::withTrashed()->find($rr->created_user_id);
            if ($existingUser && !$existingUser->trashed()) {
                // User already exists and active, no need to re-create
                return;
            }
        }

        // Determine user role from department
        $dept = Department::find($rr->department_id);
        $role = 'employee';
        if ($dept) {
            $deptName = strtoupper($dept->name);
            if (str_contains($deptName, 'HRD')) {
                $role = 'DEP HRD';
            } elseif (str_contains($deptName, 'FINANCE') || str_contains($deptName, 'KEUANGAN')) {
                $role = 'DEP FINANCE';
            } elseif (str_contains($deptName, 'PAYMENT')) {
                $role = 'DEP PAYMENT';
            } elseif (str_contains($deptName, 'STORE') || str_contains($deptName, 'CREW')) {
                $role = 'DEP CREW STORE';
            }
        }

        // Check duplicate email (if active user exists, throw error; if trashed, restore it)
        $existingUser = User::withTrashed()->where('email', $rr->candidate_email)->first();
        if ($existingUser) {
            if (!$existingUser->trashed()) {
                throw new \Exception("Email calon karyawan '{$rr->candidate_email}' sudah terdaftar pada user lain!");
            }
            $existingUser->restore();
            $existingUser->update([
                'name'     => $rr->candidate_name,
                'password' => Hash::make($rr->candidate_password ?: '12345678'),
                'role'     => $role,
            ]);
            $newUser = $existingUser;
        } else {
            // 1. Create User Account
            $newUser = User::create([
                'name'     => $rr->candidate_name,
                'email'    => $rr->candidate_email,
                'password' => Hash::make($rr->candidate_password ?: '12345678'),
                'role'     => $role,
            ]);
        }

        // Check duplicate employee code if provided (if active emp exists, throw error; if trashed, restore it)
        $empCodeToUse = $rr->employee_code ?: ('EMP-' . date('Ym') . '-' . str_pad($newUser->id, 4, '0', STR_PAD_LEFT));
        $existingEmp = Employee::withTrashed()->where('employee_code', $empCodeToUse)->first();
        if ($existingEmp && $existingEmp->user_id !== $newUser->id) {
            if (!$existingEmp->trashed()) {
                throw new \Exception("Kode Karyawan '{$empCodeToUse}' sudah digunakan oleh karyawan lain!");
            }
            $existingEmp->restore();
            $existingEmp->update([
                'user_id'                => $newUser->id,
                'outlet_id'              => $rr->outlet_id,
                'position_id'            => $rr->position_id,
                'nik'                    => $rr->nik ?: ('NIK-' . date('Ymd') . rand(100, 999)),
                'phone_number'           => $rr->phone_number ?: '-',
                'gender'                 => $rr->gender ?: 'male',
                'employment_status'      => $rr->employment_status ?: 'contract',
                'join_date'              => $rr->join_date ?: now(),
                'contract_end'           => $rr->contract_end,
                'place_of_birth'         => $rr->place_of_birth,
                'date_of_birth'          => $rr->date_of_birth,
                'marital_status'         => $rr->marital_status ?: 'single',
                'religion'               => $rr->religion,
                'blood_type'             => $rr->blood_type,
                'full_address'           => $rr->full_address,
                'npwp'                   => $rr->npwp,
                'bpjs_number'            => $rr->bpjs_number,
                'bank_name'              => $rr->bank_name,
                'bank_acc'               => $rr->bank_acc,
                'has_bpjs'               => (bool)$rr->has_bpjs,
                'bpjs_deduction'         => $rr->bpjs_deduction,
                'custom_salary'          => $rr->custom_salary,
                'working_days'           => $rr->working_days ?: 26,
                'emergency_contact_name' => $rr->emergency_contact_name,
                'emergency_contact'      => $rr->emergency_contact,
                'doc_ktp'                => $rr->doc_ktp,
                'doc_kk'                 => $rr->doc_kk,
                'doc_npwp'               => $rr->doc_npwp_file,
                'doc_contract'           => $rr->doc_contract_file,
                'is_active'              => true,
            ]);
            $newEmployee = $existingEmp;
        } else {
            // 2. Create Employee Record
            $newEmployee = Employee::create([
                'user_id'                => $newUser->id,
                'employee_code'          => $empCodeToUse,
                'outlet_id'              => $rr->outlet_id,
                'position_id'            => $rr->position_id,
                'nik'                    => $rr->nik ?: ('NIK-' . date('Ymd') . rand(100, 999)),
                'phone_number'           => $rr->phone_number ?: '-',
                'gender'                 => $rr->gender ?: 'male',
                'employment_status'      => $rr->employment_status ?: 'contract',
                'join_date'              => $rr->join_date ?: now(),
                'contract_end'           => $rr->contract_end,
                'place_of_birth'         => $rr->place_of_birth,
                'date_of_birth'          => $rr->date_of_birth,
                'marital_status'         => $rr->marital_status ?: 'single',
                'religion'               => $rr->religion,
                'blood_type'             => $rr->blood_type,
                'full_address'           => $rr->full_address,
                'npwp'                   => $rr->npwp,
                'bpjs_number'            => $rr->bpjs_number,
                'bank_name'              => $rr->bank_name,
                'bank_acc'               => $rr->bank_acc,
                'has_bpjs'               => (bool)$rr->has_bpjs,
                'bpjs_deduction'         => $rr->bpjs_deduction,
                'custom_salary'          => $rr->custom_salary,
                'working_days'           => $rr->working_days ?: 26,
                'emergency_contact_name' => $rr->emergency_contact_name,
                'emergency_contact'      => $rr->emergency_contact,
                'doc_ktp'                => $rr->doc_ktp,
                'doc_kk'                 => $rr->doc_kk,
                'doc_npwp'               => $rr->doc_npwp_file,
                'doc_contract'           => $rr->doc_contract_file,
                'is_active'              => true,
            ]);
        }

        // 3. Create EmployeeOutletHistory (Mutasi Penempatan Cabang Aktif)
        if ($rr->outlet_id) {
            EmployeeOutletHistory::create([
                'employee_id'   => $newEmployee->id,
                'outlet_id'     => $rr->outlet_id,
                'mutation_type' => 'penempatan_awal',
                'start_date'    => $rr->join_date ?: now(),
                'status'        => 'approved',
                'notes'         => 'Penempatan awal cabang aktif via Rekrutmen Karyawan Baru (Approved)',
            ]);
        }

        // 4. Link back created user & employee
        $rr->update([
            'created_user_id'     => $newUser->id,
            'created_employee_id' => $newEmployee->id,
        ]);
    }
}
