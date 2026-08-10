<?php

namespace App\Services;

use App\Models\EmployeeOutletHistory;
use App\Models\MutationApprovalFlow;
use App\Models\MutationApprovalStep;
use App\Models\MutationApprovalLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;

class MutationApprovalService
{
    public static function findFlow(EmployeeOutletHistory $mutation)
    {
        $employee = $mutation->employee;
        $positionId = $employee?->position_id;
        $type = $mutation->mutation_type; // 'permanent' or 'backup'

        // 1. Try to find flow matching specific position and mutation type (or 'all')
        $flow = MutationApprovalFlow::where('is_active', true)
            ->where('position_id', $positionId)
            ->whereIn('mutation_type', [$type, 'all'])
            ->first();

        // 2. Try to find flow matching generic position (null) and specific mutation type (or 'all')
        if (!$flow) {
            $flow = MutationApprovalFlow::where('is_active', true)
                ->whereNull('position_id')
                ->whereIn('mutation_type', [$type, 'all'])
                ->first();
        }

        return $flow;
    }

    public static function initApproval(EmployeeOutletHistory $mutation)
    {
        $flow = self::findFlow($mutation);

        if (!$flow || $flow->steps->isEmpty()) {
            // No dynamic flow configured -> Auto Approve to keep it running smoothly
            $mutation->update([
                'status' => 'approved'
            ]);
            // Sync employee's active outlet automatically
            Artisan::call('app:sync-employee-outlets');
            return null;
        }

        // Set flow on the mutation history record
        $firstStep = $flow->steps->first();
        $mutation->update([
            'flow_id' => $flow->id,
            'current_step_order' => $firstStep->step_order,
            'status' => 'pending'
        ]);

        // Create log entry for the current step
        return MutationApprovalLog::create([
            'employee_outlet_history_id' => $mutation->id,
            'flow_id' => $flow->id,
            'step_order' => $firstStep->step_order,
            'status' => 'pending'
        ]);
    }

    public static function canApprove(EmployeeOutletHistory $mutation, $user)
    {
        if ($mutation->status !== 'pending' || !$mutation->flow_id) {
            return false;
        }

        // Owner/Direktur can always approve or take over any dynamic step!
        if ($user->isOwner()) {
            return true;
        }

        $currentStep = MutationApprovalStep::where('flow_id', $mutation->flow_id)
            ->where('step_order', $mutation->current_step_order)
            ->first();

        if (!$currentStep) {
            return false;
        }

        // Check if approver is Owner
        if ($currentStep->approver_role === 'owner') {
            return $user->isOwner();
        }

        // Check if approver matches the specific position of the user
        $userPositionId = $user->employee?->position_id;
        if ($currentStep->approver_position_id && $userPositionId == $currentStep->approver_position_id) {
            return true;
        }

        // Fallback for role 'manager' if user is manager/owner
        if ($currentStep->approver_role === 'manager' && ($user->role === 'manager' || $user->isOwner())) {
            return true;
        }

        return false;
    }

    public static function isOwnerStep(EmployeeOutletHistory $mutation)
    {
        if (!$mutation->flow_id || !$mutation->current_step_order) {
            return false;
        }

        $currentStep = MutationApprovalStep::where('flow_id', $mutation->flow_id)
            ->where('step_order', $mutation->current_step_order)
            ->first();

        if (!$currentStep) {
            return false;
        }

        return $currentStep->approver_role === 'owner';
    }

    public static function getCurrentStep(EmployeeOutletHistory $mutation)
    {
        return MutationApprovalLog::where('employee_outlet_history_id', $mutation->id)
            ->where('flow_id', $mutation->flow_id)
            ->where('step_order', $mutation->current_step_order)
            ->where('status', 'pending')
            ->first();
    }

    public static function processDecision($logId, $decision, $notes, $user)
    {
        $log = MutationApprovalLog::findOrFail($logId);
        $mutation = $log->employeeOutletHistory;

        if ($decision === 'approved') {
            $log->update([
                'status' => 'approved',
                'approved_by' => $user->id,
                'notes' => $notes,
                'decided_at' => now(),
            ]);

            // Find next step
            $nextStep = MutationApprovalStep::where('flow_id', $mutation->flow_id)
                ->where('step_order', '>', $mutation->current_step_order)
                ->orderBy('step_order', 'asc')
                ->first();

            $currentStepConfig = MutationApprovalStep::where('flow_id', $mutation->flow_id)
                ->where('step_order', $mutation->current_step_order)
                ->first();

            if (!$nextStep || ($currentStepConfig && $currentStepConfig->is_final)) {
                // Final approval reached
                if ($mutation->mutation_type === 'permanent') {
                    // Close predecessor's end_date
                    $prevHistory = EmployeeOutletHistory::where('employee_id', $mutation->employee_id)
                        ->where('id', '!=', $mutation->id)
                        ->where('mutation_type', 'permanent')
                        ->whereNull('end_date')
                        ->first();

                    if ($prevHistory) {
                        $prevHistory->update([
                            'end_date' => Carbon::parse($mutation->start_date)->subDay()->format('Y-m-d')
                        ]);
                    }
                }

                $mutation->update([
                    'status' => 'approved',
                    'current_step_order' => null
                ]);

                // Sync active outlet
                Artisan::call('app:sync-employee-outlets');
            } else {
                // Move to next step
                $mutation->update([
                    'current_step_order' => $nextStep->step_order
                ]);

                // Create next pending log
                MutationApprovalLog::create([
                    'employee_outlet_history_id' => $mutation->id,
                    'flow_id' => $mutation->flow_id,
                    'step_order' => $nextStep->step_order,
                    'status' => 'pending'
                ]);
            }
        } elseif ($decision === 'rejected') {
            $log->update([
                'status' => 'rejected',
                'approved_by' => $user->id,
                'notes' => $notes,
                'decided_at' => now(),
            ]);

            $mutation->update([
                'status' => 'rejected',
                'current_step_order' => null
            ]);
        } elseif ($decision === 'rollback') {
            $log->update([
                'status' => 'rollback',
                'approved_by' => $user->id,
                'notes' => $notes,
                'decided_at' => now(),
            ]);

            $mutation->update([
                'status' => 'rollback_hrd',
                'current_step_order' => null
            ]);
        }
    }
}
