<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\AttendanceRule;
use App\Models\ApprovalWorkflow;
use App\Models\Employee;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\IOFactory;

class AttendanceSettings extends Component
{
    use WithFileUploads;

    public $rulesList = [];
    public $selectedRuleCode = null;
    public $positionsList = [];
    
    // Excel Files for Leave Import
    public $annualLeaveFile;
    public $renewLeaveFile;
    
    // Properties for editing workflows
    public $workflows = [];

    public function mount()
    {
        if (!Auth::user()->hasPageAction('owner_attendance_settings', 'view')) {
            abort(403, 'Unauthorized');
        }
        $this->positionsList = \App\Models\Position::select('id', 'title')->get()->toArray();
        $this->loadRules();
    }

    public function loadRules()
    {
        $this->rulesList = AttendanceRule::with('workflows')->get()->toArray();
    }

    public function toggleField($ruleId, $field)
    {
        if (!Auth::user()->hasPageAction('owner_attendance_settings', 'edit')) {
            abort(403, 'Unauthorized');
        }

        if (!in_array($field, ['requires_camera', 'requires_gps', 'requires_face_match', 'requires_attachment', 'requires_notes'])) {
            return;
        }

        $rule = AttendanceRule::find($ruleId);
        if ($rule) {
            $rule->$field = !$rule->$field;
            // Face match requires camera to be enabled
            if ($field === 'requires_face_match' && $rule->requires_face_match) {
                $rule->requires_camera = true;
            }
            // If camera is disabled, face match must be disabled
            if ($field === 'requires_camera' && !$rule->requires_camera) {
                $rule->requires_face_match = false;
            }
            $rule->save();
            $this->loadRules();
            $this->loadWorkflows();
            session()->flash('success', "Pengaturan {$rule->display_name} berhasil diperbarui.");
        }
    }

    public function selectRule($ruleCode)
    {
        $this->selectedRuleCode = $ruleCode;
        $this->loadWorkflows();
    }

    public function loadWorkflows()
    {
        if ($this->selectedRuleCode) {
            $this->workflows = ApprovalWorkflow::where('rule_code', $this->selectedRuleCode)
                ->orderBy('step_number', 'asc')
                ->get()
                ->toArray();
        }
    }

    public function addStep($ruleCode)
    {
        if (!Auth::user()->hasPageAction('owner_attendance_settings', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $latestStep = ApprovalWorkflow::where('rule_code', $ruleCode)
            ->orderBy('step_number', 'desc')
            ->first();

        $nextStepNumber = $latestStep ? $latestStep->step_number + 1 : 1;

        // Set previous step's is_final to false if we add a new step
        if ($latestStep) {
            $latestStep->update(['is_final' => false]);
        }

        ApprovalWorkflow::create([
            'rule_code' => $ruleCode,
            'step_number' => $nextStepNumber,
            'approver_role' => 'owner', // Default role
            'is_final' => true,
        ]);

        ApprovalWorkflow::syncPermissions();
        $this->loadRules();
        $this->loadWorkflows();
        session()->flash('success', "Langkah persetujuan baru berhasil ditambahkan.");
    }

    public function removeStep($workflowId)
    {
        if (!Auth::user()->hasPageAction('owner_attendance_settings', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $wf = ApprovalWorkflow::find($workflowId);
        if ($wf) {
            $ruleCode = $wf->rule_code;
            $wf->delete();

            // Reorder remaining steps
            $remaining = ApprovalWorkflow::where('rule_code', $ruleCode)
                ->orderBy('step_number', 'asc')
                ->get();

            foreach ($remaining as $index => $step) {
                $stepNumber = $index + 1;
                $isFinal = ($index === count($remaining) - 1);
                $step->update([
                    'step_number' => $stepNumber,
                    'is_final' => $isFinal,
                ]);
            }

            ApprovalWorkflow::syncPermissions();
            $this->loadRules();
            $this->loadWorkflows();
            session()->flash('success', "Langkah persetujuan berhasil dihapus.");
        }
    }

    public function updateApproverRole($workflowId, $role)
    {
        if (!Auth::user()->hasPageAction('owner_attendance_settings', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $wf = ApprovalWorkflow::find($workflowId);
        if ($wf) {
            if (is_numeric($role)) {
                $pos = \App\Models\Position::find($role);
                $wf->update([
                    'approver_role'        => strtolower($pos?->title ?? 'position'),
                    'approver_position_id' => (int) $role,
                    'approver_user_id'     => null,
                ]);
                $posName = $pos?->title ?? 'Jabatan Spesifik';
            } else {
                $wf->update([
                    'approver_role'        => $role,
                    'approver_position_id' => null,
                    'approver_user_id'     => null,
                ]);
                $posName = strtoupper($role);
            }

            ApprovalWorkflow::syncPermissions();
            $this->loadRules();
            $this->loadWorkflows();
            session()->flash('success', "Pemberi persetujuan berhasil diubah ke: " . $posName);
        }
    }

    public function importAnnualLeave()
    {
        if (!Auth::user()->hasPageAction('owner_attendance_settings', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $this->validate([
            'annualLeaveFile' => 'required|file|mimes:xlsx,xls|max:10240',
        ], [
            'annualLeaveFile.required' => 'File Excel wajib diunggah.',
            'annualLeaveFile.mimes' => 'Format file harus berupa Excel (.xlsx atau .xls).',
            'annualLeaveFile.max' => 'Ukuran file tidak boleh lebih dari 10MB.',
        ]);

        try {
            $filePath = $this->annualLeaveFile->getRealPath();
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            $imported = 0;
            // Headers: employee id, employee name, job position, branch, time off taken days, adjustment days, ending balance days
            for ($i = 2; $i <= count($rows); $i++) {
                $row = $rows[$i];
                $nik = trim($row['A'] ?? '');
                if (empty($nik)) continue;

                $employee = Employee::where('nik', $nik)->first();
                if (!$employee) continue;

                // ending balance days is column G
                $endingBalance = (int)($row['G'] ?? 0);

                $employee->update([
                    'leave_balance' => $endingBalance
                ]);

                $imported++;
            }

            $this->reset('annualLeaveFile');
            session()->flash('success', "Berhasil mengimpor Saldo Cuti Tahunan untuk {$imported} karyawan.");
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        }
    }

    public function importRenewLeave()
    {
        if (!Auth::user()->hasPageAction('owner_attendance_settings', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $this->validate([
            'renewLeaveFile' => 'required|file|mimes:xlsx,xls|max:10240',
        ], [
            'renewLeaveFile.required' => 'File Excel wajib diunggah.',
            'renewLeaveFile.mimes' => 'Format file harus berupa Excel (.xlsx atau .xls).',
            'renewLeaveFile.max' => 'Ukuran file tidak boleh lebih dari 10MB.',
        ]);

        try {
            $filePath = $this->renewLeaveFile->getRealPath();
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            $imported = 0;
            for ($i = 2; $i <= count($rows); $i++) {
                $row = $rows[$i];
                $nik = trim($row['A'] ?? '');
                if (empty($nik)) continue;

                $employee = Employee::where('nik', $nik)->first();
                if (!$employee) continue;

                $endingBalance = (int)($row['G'] ?? 0);

                $employee->update([
                    'renew_leave_balance' => $endingBalance
                ]);

                $imported++;
            }

            $this->reset('renewLeaveFile');
            session()->flash('success', "Berhasil mengimpor Saldo Cuti Pembaruan untuk {$imported} karyawan.");
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.owner.attendance-settings', [
            'positionsList' => $this->positionsList
        ]);
    }
}
