<?php

namespace App\Livewire\Employee;

use App\Models\Complaint;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\ComplaintTitle;
use App\Services\ComplaintService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Url;

class ComplaintForm extends Component
{
    use WithFileUploads;

    // Form fields
    public string $subject      = '';
    public string $body         = '';
    public string $urgency      = 'medium';
    public string $target_type  = '';
    public string $target_id    = '';
    public string $targetSearch = '';
    public $attachment;

    public bool  $showForm      = false;
    public array $targetOptions = [];
    public array $selectedTargets = []; // menampung array of ['type' => ..., 'id' => ..., 'label' => ...]

    // Chat properties
    #[Url(as: 'detailId', keep: true)]
    public ?int $selectedComplaintId = null;
    public string $replyMsg = '';
    public $replyFile;

    protected array $rules = [
        'subject'     => 'required|string|min:5|max:200',
        'body'        => 'required|string|min:10',
        'urgency'     => 'required|in:low,medium,high,critical',
        'attachment'  => 'nullable|file|mimes:jpg,jpeg,png,pdf,xls,xlsx,csv|max:5120',
    ];

    // WhatsApp logic properties
    public bool   $showWaModal = false;
    public array  $waOptions   = [];

    // Target Notice Modal properties
    public bool   $showTargetNoticeModal = false;
    public string $autoTargetNoticeText  = '';

    public function updatedSubject($value): void
    {
        // Reset target sebelumnya saat judul berganti
        $this->selectedTargets = [];
        $this->showTargetNoticeModal = false;
        $this->autoTargetNoticeText = '';

        if (empty($value)) return;

        $title = ComplaintTitle::where('title', $value)->first(['id', 'message_template', 'target_position_ids', 'target_user_ids']);
        if ($title) {
            // Auto-fill Template Pesan ke kolom Isi Keluhan / Catatan
            if (!empty($title->message_template)) {
                $this->body = $title->message_template;
            }

            $labels = [];

            if (!empty($title->target_position_ids)) {
                $positions = Position::whereIn('id', $title->target_position_ids)->get(['id', 'title']);
                foreach ($positions as $pos) {
                    $targetVal = 'position_' . $pos->id;
                    $this->selectedTargets[] = [
                        'type'    => 'position',
                        'id'      => $pos->id,
                        'value'   => $targetVal,
                        'label'   => $pos->title,
                        'group'   => 'Jabatan',
                        'is_auto' => true,
                    ];
                    $labels[] = '"' . $pos->title . '"';
                }
            }

            if (!empty($title->target_user_ids)) {
                $users = \App\Models\User::whereIn('id', $title->target_user_ids)->get(['id', 'name']);
                foreach ($users as $u) {
                    $targetVal = 'user_' . $u->id;
                    $this->selectedTargets[] = [
                        'type'    => 'user',
                        'id'      => $u->id,
                        'value'   => $targetVal,
                        'label'   => $u->name,
                        'group'   => 'Karyawan',
                        'is_auto' => true,
                    ];
                    $labels[] = '"' . $u->name . '"';
                }
            }

            if (!empty($labels)) {
                $this->autoTargetNoticeText = implode(', ', $labels);
                $this->showTargetNoticeModal = true;
            }
        }
    }

    public function updatedTargetSearch(): void
    {
        $this->loadTargetOptions();
    }

    public function loadTargetOptions(): void
    {
        $search = trim($this->targetSearch);
        $opts   = [];

        // Cabang / Outlet
        $outlets = \App\Models\Outlet::when($search, fn($q) => $q->where('name', 'like', "%$search%"))
            ->limit(10)->get();
        foreach ($outlets as $o) {
            $opts[] = ['type' => 'outlet', 'id' => $o->id, 'label' => $o->name, 'group' => 'Cabang/Outlet'];
        }

        // Jabatan
        $positions = Position::when($search, fn($q) => $q->where('title', 'like', "%$search%"))
            ->limit(10)->get();
        foreach ($positions as $p) {
            $opts[] = ['type' => 'position', 'id' => $p->id, 'label' => $p->title, 'group' => 'Jabatan'];
        }

        // Departemen
        $departments = Department::when($search, fn($q) => $q->where('name', 'like', "%$search%"))
            ->limit(10)->get();
        foreach ($departments as $d) {
            $opts[] = ['type' => 'department', 'id' => $d->id, 'label' => $d->name, 'group' => 'Departemen'];
        }

        // Karyawan spesifik
        $employees = Employee::with('user')
            ->when($search, fn($q) => $q->whereHas('user', fn($u) => $u->where('name', 'like', "%$search%")))
            ->limit(10)->get();
        foreach ($employees as $e) {
            $opts[] = ['type' => 'employee', 'id' => $e->id, 'label' => $e->user->name ?? '-', 'group' => 'Karyawan'];
        }

        $this->targetOptions = $opts;
    }

    public function openWaTarget(int $complaintId): void
    {
        $complaint = Complaint::findOrFail($complaintId);
        $users = (new ComplaintService())->resolveTargetUsers($complaint->target_type, $complaint->target_id);

        $this->waOptions = [];
        foreach ($users as $u) {
            if ($u->employee && $u->employee->phone_number) {
                $this->waOptions[] = [
                    'name' => $u->name,
                    'phone' => $u->employee->phone_number,
                    'position' => optional($u->employee->position)->title ?? '-'
                ];
            }
        }

        if (count($this->waOptions) === 1) {
            $phone = preg_replace('/[^0-9]/', '', $this->waOptions[0]['phone']);
            if (str_starts_with($phone, '0')) {
                $phone = '62' . substr($phone, 1);
            }
            $this->dispatch('open-wa-link', url: "https://wa.me/{$phone}");
            return;
        }

        $this->showWaModal = true;
    }

    public function selectTarget(string $type, int $id): void
    {
        $label = collect($this->targetOptions)
            ->firstWhere(fn($o) => $o['type'] === $type && $o['id'] === $id);

        if ($label) {
            // Cgah duplikasi target
            $exists = collect($this->selectedTargets)
                ->contains(fn($t) => $t['type'] === $type && $t['id'] === $id);

            if (!$exists) {
                $this->selectedTargets[] = [
                    'type' => $type,
                    'id' => $id,
                    'label' => $label['label'],
                    'group' => $label['group'],
                ];
            }
        }

        $this->targetSearch = '';
        $this->targetOptions = [];
    }

    public function removeTarget(int $index): void
    {
        unset($this->selectedTargets[$index]);
        $this->selectedTargets = array_values($this->selectedTargets);
    }

    public function submitComplaint(): void
    {
        if (!Auth::user()->hasPageAction('my_complaints', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengirim pesan baru.');
        }

        $this->validate();

        if (empty($this->selectedTargets)) {
            session()->flash('error', 'Ditujukan Kepada wajib diisi minimal 1 tujuan.');
            return;
        }

        $user     = Auth::user();
        $employee = $user->employee;

        if (! $employee) {
            session()->flash('error', 'Data karyawan tidak ditemukan.');
            return;
        }

        $attachmentPath = null;
        if ($this->attachment) {
            $attachmentPath = \App\Helpers\ImageHelper::compressAndStore($this->attachment, 'complaints', 'public');
        }

        $service = new ComplaintService();
        $service->create($employee, [
            'targets'         => $this->selectedTargets,
            'urgency'         => $this->urgency,
            'subject'         => $this->subject,
            'body'            => $this->body,
            'attachment_path' => $attachmentPath,
        ]);

        session()->flash('success', 'Keluhan berhasil diajukan!');
        $this->reset(['subject', 'body', 'urgency', 'targetSearch', 'attachment', 'showForm', 'targetOptions', 'selectedTargets']);
    }

    public function openDetail(int $id): void
    {
        $complaint = Complaint::find($id);
        if ($complaint) {
            $user = Auth::user();
            $employeeId = $user->employee->id ?? 0;
            
            // Staf hanya boleh mengakses tiket buatan mereka sendiri
            if ($complaint->reporter_employee_id !== $employeeId) {
                session()->flash('error', 'Anda tidak memiliki hak akses untuk melihat percakapan pesan ini.');
                $this->selectedComplaintId = null;
                return;
            }

            $this->selectedComplaintId = $id;
            $complaint->update([
                'reporter_last_read_at' => now(),
            ]);
        }
    }

    public function closeDetail(): void
    {
        $this->selectedComplaintId = null;
        $this->reset(['replyMsg', 'replyFile']);
    }

    public function sendReply(): void
    {
        if (!Auth::user()->hasPageAction('my_complaints', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membalas pesan.');
        }

        $this->validate([
            'replyMsg' => 'required|string|min:5',
            'replyFile' => 'nullable|file|mimes:jpg,jpeg,png,pdf,xls,xlsx,csv|max:5120',
        ]);

        $complaint = Complaint::findOrFail($this->selectedComplaintId);
        $user = Auth::user();

        if ($complaint->status !== 'in_progress') {
            session()->flash('error', 'Pesan hanya dapat dikirim jika status keluhan adalah On Process.');
            return;
        }

        $attachmentPath = null;
        if ($this->replyFile) {
            $attachmentPath = \App\Helpers\ImageHelper::compressAndStore($this->replyFile, 'complaints/responses', 'public');
        }

        (new ComplaintService())->addReply($complaint, $user, [
            'message'         => $this->replyMsg,
            'attachment_path' => $attachmentPath,
        ]);

        $this->reset(['replyMsg', 'replyFile']);

        $complaint->update([
            'reporter_last_read_at' => now(),
        ]);
    }

    public function completeComplaint(): void
    {
        if (!Auth::user()->hasPageAction('my_complaints', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memodifikasi pesan.');
        }

        if (!$this->selectedComplaintId) return;
        $complaint = Complaint::findOrFail($this->selectedComplaintId);
        $user = Auth::user();

        (new ComplaintService())->completeComplaint($complaint, $user);

        session()->flash('success', 'Keluhan berhasil diajukan selesai.');
    }

    public function render()
    {
        $user = Auth::user();
        $myComplaints = Complaint::with(['replies'])
            ->activeForEmployee(optional($user->employee)->id ?? 0)
            ->latest()
            ->get();

        $detail = null;
        if ($this->selectedComplaintId) {
            $complaintObj = Complaint::with(['reporter.user', 'outlet', 'replies.author'])->find($this->selectedComplaintId);
            if ($complaintObj) {
                $employeeId = $user->employee->id ?? 0;
                if ($complaintObj->reporter_employee_id === $employeeId) {
                    $detail = $complaintObj;
                } else {
                    $this->selectedComplaintId = null;
                    session()->flash('error', 'Anda tidak memiliki hak akses untuk melihat percakapan pesan ini.');
                }
            }
        }

        $complaintTitles = ComplaintTitle::orderBy('title')->get();

        return view('livewire.employee.complaint-form', compact('myComplaints', 'detail', 'complaintTitles'));
    }
}
