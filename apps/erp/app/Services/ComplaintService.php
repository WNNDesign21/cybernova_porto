<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintReply;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ComplaintService
{
    /**
     * Buat tiket keluhan baru oleh karyawan.
     */
    public function create(Employee $reporter, array $data): Complaint
    {
        return DB::transaction(function () use ($reporter, $data) {
            $targets = $data['targets'] ?? []; // format array of: ['type' => '...', 'id' => ...]
            
            // Fallback backward compatibility
            $primaryTargetType = $data['target_type'] ?? ($targets[0]['type'] ?? 'employee');
            $primaryTargetId = (int) ($data['target_id'] ?? ($targets[0]['id'] ?? $reporter->id));

            $complaint = Complaint::create([
                'reporter_employee_id' => $reporter->id,
                'reporter_outlet_id'   => $reporter->outlet_id,
                'target_type'          => $primaryTargetType,
                'target_id'            => $primaryTargetId,
                'urgency'              => $data['urgency'],
                'subject'              => $data['subject'],
                'body'                 => $data['body'],
                'attachment_path'      => $data['attachment_path'] ?? null,
                'status'               => 'open',
            ]);

            // Catat multi-target ke tabel tujuan
            foreach ($targets as $tgt) {
                \App\Models\ComplaintDestination::create([
                    'complaint_id' => $complaint->id,
                    'target_type'  => $tgt['type'],
                    'target_id'    => $tgt['id'],
                ]);
            }

            ComplaintReply::create([
                'complaint_id' => $complaint->id,
                'author_id'    => $reporter->user->id,
                'type'         => 'system',
                'message'      => 'Tiket keluhan baru dibuat oleh ' . $reporter->user->name . '.',
            ]);

            // Masukkan pembuat keluhan sebagai member agar dapat menerima respon chat
            \App\Models\ComplaintMember::firstOrCreate([
                'complaint_id' => $complaint->id,
                'user_id'      => $reporter->user->id,
            ]);

            // Cari semua user terkait dari seluruh target destinasi dan daftarkan ke tabel members
            $resolvedUserIds = collect();
            foreach ($targets as $tgt) {
                $users = $this->resolveTargetUsers($tgt['type'], $tgt['id']);
                foreach ($users as $u) {
                    $resolvedUserIds->push($u->id);
                }
            }

            // Jika tidak ada target multi, resolve target tunggal utama
            if ($resolvedUserIds->isEmpty()) {
                $users = $this->resolveTargetUsers($primaryTargetType, $primaryTargetId);
                foreach ($users as $u) {
                    $resolvedUserIds->push($u->id);
                }
            }

            // Daftarkan semua ke complaint_members
            foreach ($resolvedUserIds->unique() as $uid) {
                \App\Models\ComplaintMember::firstOrCreate([
                    'complaint_id' => $complaint->id,
                    'user_id'      => $uid,
                ]);
            }

            return $complaint;
        });
    }

    /**
     * Responden (jabatan/departemen/karyawan yang dituju) merespon tiket.
     * Setelah direspon, otomatis eskalasi ke Owner untuk validasi.
     */
    public function respond(Complaint $complaint, User $responder, array $data): void
    {
        DB::transaction(function () use ($complaint, $responder, $data) {
            // Tambah balasan respon
            ComplaintReply::create([
                'complaint_id'    => $complaint->id,
                'author_id'       => $responder->id,
                'type'            => 'response',
                'message'         => $data['message'],
                'attachment_path' => $data['attachment_path'] ?? null,
            ]);

            // Catat log sistem eskalasi
            ComplaintReply::create([
                'complaint_id' => $complaint->id,
                'author_id'    => $responder->id,
                'type'         => 'system',
                'message'      => 'Keluhan telah direspon oleh ' . $responder->name . '. Menunggu validasi Direktur/Owner.',
            ]);

            // Update status tiket → pending validasi owner
            $complaint->update([
                'status'       => 'pending_validation',
                'responded_at' => now(),
            ]);
        });
    }

    /**
     * Owner memvalidasi: menutup tiket atau mengembalikan ke responden.
     */
    public function validate(Complaint $complaint, User $owner, string $action, ?string $note): void
    {
        DB::transaction(function () use ($complaint, $owner, $action, $note) {
            if ($action === 'close') {
                ComplaintReply::create([
                    'complaint_id' => $complaint->id,
                    'author_id'    => $owner->id,
                    'type'         => 'validation',
                    'message'      => $note ?: 'Penyelesaian keluhan telah divalidasi dan disetujui oleh ' . $owner->name . '.',
                ]);

                $complaint->update([
                    'status'    => 'closed',
                    'closed_at' => now(),
                ]);
            } elseif ($action === 'rollback') {
                ComplaintReply::create([
                    'complaint_id' => $complaint->id,
                    'author_id'    => $owner->id,
                    'type'         => 'rollback',
                    'message'      => $note ?: 'Dikembalikan oleh ' . $owner->name . '. Mohon ditindaklanjuti kembali.',
                ]);

                $complaint->update([
                    'status'       => 'in_progress',
                    'responded_at' => null,
                ]);
            }
        });
    }

    /**
     * Ubah status keluhan menjadi in_progress (On Process)
     */
    public function startProcess(Complaint $complaint, User $user): void
    {
        DB::transaction(function () use ($complaint, $user) {
            $complaint->update([
                'status' => 'in_progress',
                'responded_at' => now(),
                'responder_last_read_at' => now(),
            ]);

            ComplaintReply::create([
                'complaint_id' => $complaint->id,
                'author_id'    => $user->id,
                'type'         => 'system',
                'message'      => 'Keluhan sedang diproses (On Process) oleh ' . $user->name . '.',
            ]);
        });
    }

    /**
     * Ubah status keluhan menjadi closed (Selesai)
     */
    public function completeComplaint(Complaint $complaint, User $user): void
    {
        DB::transaction(function () use ($complaint, $user) {
            $isAuthorized = $user->isHrdOrSalesManagerOrOwner();

            if ($isAuthorized) {
                $complaint->update([
                    'status' => 'closed',
                    'closed_at' => now(),
                    'responder_last_read_at' => now(),
                ]);

                ComplaintReply::create([
                    'complaint_id' => $complaint->id,
                    'author_id'    => $user->id,
                    'type'         => 'system',
                    'message'      => 'Keluhan telah diselesaikan oleh ' . $user->name . '.',
                ]);
            } else {
                $complaint->update([
                    'status' => 'pending_close',
                    'responder_last_read_at' => now(),
                ]);

                ComplaintReply::create([
                    'complaint_id' => $complaint->id,
                    'author_id'    => $user->id,
                    'type'         => 'system',
                    'message'      => 'Keluhan diajukan selesai oleh ' . $user->name . '. Menunggu persetujuan Owner, HRD, atau Manager Sales.',
                ]);
            }
        });
    }

    /**
     * Tambahkan reply chat biasa
     */
    public function addReply(Complaint $complaint, User $user, array $data): ComplaintReply
    {
        return DB::transaction(function () use ($complaint, $user, $data) {
            $reply = ComplaintReply::create([
                'complaint_id'    => $complaint->id,
                'author_id'       => $user->id,
                'type'            => 'response',
                'message'         => $data['message'],
                'attachment_path' => $data['attachment_path'] ?? null,
            ]);

            // Update read timestamps
            $reporterUserId = $complaint->reporter?->user_id;
            if ($user->id === $reporterUserId) {
                $complaint->update([
                    'reporter_last_read_at' => now(),
                ]);
            } else {
                $complaint->update([
                    'responder_last_read_at' => now(),
                ]);
            }

            return $reply;
        });
    }

    /**
     * Resolve daftar User yang harus merespon tiket ini
     * (semua user ber-jabatan / ber-departemen / karyawan spesifik tersebut).
     */
    public function resolveTargetUsers(string $type, int $id): Collection
    {
        return match ($type) {
            'position'   => User::whereHas('employee', fn($q) => $q->where('position_id', $id)->where('is_active', true))->get(),
            'department' => User::whereHas('employee.position', fn($q) => $q->where('department_id', $id)->where('is_active', true))->get(),
            'employee'   => User::whereHas('employee', fn($q) => $q->where('id', $id)->where('is_active', true))->get(),
            'outlet'     => User::whereHas('employee', fn($q) => $q->where('outlet_id', $id)->where('is_active', true))->get(),
            default      => collect(),
        };
    }

    /**
     * Hitung jumlah tiket pending di inbox seorang user (untuk badge sidebar).
     */
    public function inboxBadgeCount(User $user): int
    {
        if ($user->isOwner()) {
            return Complaint::pendingValidation()->count();
        }

        return Complaint::forResponder($user)
            ->whereIn('status', ['open', 'in_progress'])
            ->count();
    }
}
