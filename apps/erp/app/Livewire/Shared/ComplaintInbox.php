<?php

namespace App\Livewire\Shared;

use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Url;

class ComplaintInbox extends Component
{
    use WithFileUploads;

    public string $activeTab  = 'inbox';
    
    #[Url(keep: true)]
    public ?int   $detailId   = null;
    public string $replyMsg   = '';
    public        $replyFile;

    protected array $rules = [
        'replyMsg'  => 'required|string|min:5',
        'replyFile' => 'nullable|file|mimes:jpg,jpeg,png,pdf,xls,xlsx,csv|max:5120',
    ];

    public bool $hasNewReply = false;
    public int $totalRepliesCount = 0;

    public function openDetail(int $id): void
    {
        $complaint = Complaint::find($id);
        if ($complaint) {
            $user = Auth::user();
            
            // Periksa apakah user terdaftar sebagai member chat room ini (Owner dilewati karena pengawas global)
            $isMember = \App\Models\ComplaintMember::where('complaint_id', $complaint->id)
                ->where('user_id', $user->id)
                ->exists();
                
            if ($user->role !== 'owner' && !$isMember) {
                session()->flash('error', 'Anda tidak memiliki hak akses untuk melihat percakapan pesan ini.');
                $this->detailId = null;
                return;
            }

            $this->detailId = $id;
            $member = \App\Models\ComplaintMember::where('complaint_id', $complaint->id)
                ->where('user_id', $user->id)
                ->first();
            if ($member) {
                $member->update(['last_read_at' => now()]);
            }
            $this->totalRepliesCount = $complaint->replies()->count();
            $this->hasNewReply = false;
        }
    }

    public function closeDetail(): void
    {
        $this->detailId = null;
        $this->reset(['replyMsg', 'replyFile', 'hasNewReply', 'totalRepliesCount']);
    }

    public function startProcess(): void
    {
        if (!Auth::user()->hasPageAction('complaints_inbox', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memodifikasi pesan.');
        }

        if (!$this->detailId) return;
        $complaint = Complaint::findOrFail($this->detailId);
        (new ComplaintService())->startProcess($complaint, Auth::user());
        session()->flash('success', 'Keluhan kini dalam proses penanganan (On Process).');
    }

    public function completeComplaint(): void
    {
        if (!Auth::user()->hasPageAction('complaints_inbox', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memodifikasi pesan.');
        }

        if (!$this->detailId) return;
        $complaint = Complaint::findOrFail($this->detailId);
        $user = Auth::user();

        // 2-Step Resolution logic
        \Illuminate\Support\Facades\DB::transaction(function () use ($complaint, $user) {
            if ($user->role === 'owner') {
                // Owner can close directly
                $complaint->update([
                    'status' => 'closed',
                    'closed_at' => now(),
                    'responder_last_read_at' => now(),
                ]);

                \App\Models\ComplaintReply::create([
                    'complaint_id' => $complaint->id,
                    'author_id'    => $user->id,
                    'type'         => 'system',
                    'message'      => 'Keluhan telah diselesaikan secara final oleh Owner ' . $user->name . '.',
                ]);

                session()->flash('success', 'Keluhan telah diselesaikan.');
            } else {
                // Staf/pembuat mengajukan
                $complaint->update([
                    'status' => 'pending_close',
                    'responder_last_read_at' => now(),
                ]);

                \App\Models\ComplaintReply::create([
                    'complaint_id' => $complaint->id,
                    'author_id'    => $user->id,
                    'type'         => 'system',
                    'message'      => 'Keluhan diajukan selesai oleh ' . $user->name . '. Menunggu persetujuan final Owner.',
                ]);

                session()->flash('success', 'Penyelesaian keluhan berhasil diajukan. Menunggu persetujuan final Owner.');
            }
        });
    }

    public function approveClose(): void
    {
        if (!Auth::user()->hasPageAction('complaints_inbox', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memodifikasi pesan.');
        }

        if (!$this->detailId) return;
        $user = Auth::user();
        if ($user->role !== 'owner') {
            session()->flash('error', 'Hanya Owner yang memiliki wewenang untuk menyetujui penyelesaian akhir keluhan.');
            return;
        }

        $complaint = Complaint::findOrFail($this->detailId);
        \Illuminate\Support\Facades\DB::transaction(function () use ($complaint, $user) {
            $complaint->update([
                'status' => 'closed',
                'closed_at' => now(),
                'responder_last_read_at' => now(),
            ]);

            \App\Models\ComplaintReply::create([
                'complaint_id' => $complaint->id,
                'author_id'    => $user->id,
                'type'         => 'system',
                'message'      => 'Penyelesaian keluhan telah disetujui secara final dan ditutup oleh Owner ' . $user->name . '.',
            ]);
        });

        session()->flash('success', 'Keluhan berhasil disetujui selesai dan ditutup.');
    }

    public function rejectClose(): void
    {
        if (!Auth::user()->hasPageAction('complaints_inbox', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memodifikasi pesan.');
        }

        if (!$this->detailId) return;
        $user = Auth::user();
        if ($user->role !== 'owner') {
            session()->flash('error', 'Hanya Owner yang memiliki wewenang untuk menolak penyelesaian akhir keluhan.');
            return;
        }

        $complaint = Complaint::findOrFail($this->detailId);
        \Illuminate\Support\Facades\DB::transaction(function () use ($complaint, $user) {
            $complaint->update([
                'status' => 'in_progress',
                'responder_last_read_at' => now(),
            ]);

            \App\Models\ComplaintReply::create([
                'complaint_id' => $complaint->id,
                'author_id'    => $user->id,
                'type'         => 'system',
                'message'      => 'Pengajuan selesai ditolak oleh Owner ' . $user->name . '. Tiket dibuka kembali (On Process).',
            ]);
        });

        session()->flash('success', 'Pengajuan selesai ditolak. Tiket keluhan dibuka kembali.');
    }

    public function respond(): void
    {
        if (!Auth::user()->hasPageAction('complaints_inbox', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memodifikasi pesan.');
        }

        $this->validate();

        $complaint = Complaint::findOrFail($this->detailId);
        $user      = Auth::user();

        if ($complaint->status === 'open') {
            (new ComplaintService())->startProcess($complaint, $user);
        }

        if (!in_array($complaint->status, ['open', 'in_progress'])) {
            session()->flash('error', 'Pesan hanya dapat dikirim jika status keluhan adalah Open atau On Process.');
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

        // Keep detail open and reset message input
        $this->reset(['replyMsg', 'replyFile']);
        
        // Update last_read_at di complaint_members untuk user ini
        $member = \App\Models\ComplaintMember::where('complaint_id', $complaint->id)
            ->where('user_id', $user->id)
            ->first();
        if ($member) {
            $member->update(['last_read_at' => now()]);
        }
        $this->totalRepliesCount = $complaint->replies()->count();
        $this->hasNewReply = false;
    }

    public function render()
    {
        $user = Auth::user();

        $inboxComplaints = Complaint::with(['reporter.user', 'replies'])
            ->forResponder($user)
            ->whereIn('status', ['open', 'in_progress', 'pending_close'])
            ->latest()
            ->get();

        $handledComplaints = Complaint::with(['reporter.user', 'replies'])
            ->forResponder($user)
            ->whereIn('status', ['responded', 'pending_validation', 'closed'])
            ->latest()
            ->get();

        $detail = null;
        if ($this->detailId) {
            $complaintObj = Complaint::with(['reporter.user', 'outlet', 'replies.author'])->find($this->detailId);
            if ($complaintObj) {
                $isMember = \App\Models\ComplaintMember::where('complaint_id', $complaintObj->id)
                    ->where('user_id', $user->id)
                    ->exists();
                
                if ($user->role === 'owner' || $isMember) {
                    $detail = $complaintObj;
                } else {
                    // Blokir akses dan bersihkan variabel detailId
                    $this->detailId = null;
                    session()->flash('error', 'Anda tidak memiliki hak akses untuk melihat percakapan pesan ini.');
                }
            }
        }

        // Check if there is a new message in the currently opened chat room (for notification trigger)
        if ($detail) {
            $currentRepliesCount = $detail->replies()->count();
            if ($currentRepliesCount > $this->totalRepliesCount) {
                // Check if last message is NOT written by me
                $lastReply = $detail->replies()->latest()->first();
                if ($lastReply && $lastReply->author_id !== $user->id) {
                    $this->hasNewReply = true;
                }
                $this->totalRepliesCount = $currentRepliesCount;
            }
        }

        $employees = \App\Models\Employee::with('user')->get();

        return view('livewire.shared.complaint-inbox', compact('inboxComplaints', 'handledComplaints', 'detail', 'employees'));
    }
}
