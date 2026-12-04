<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PengajuanIzin;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PersetujuanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $isAdminOrKadis = $user->hasAnyRole(['super_admin', 'admin_kepegawaian', 'pa']);

        $query = PengajuanIzin::query()
            ->with(['user:id,name,nip,atasan_id', 'jenisIzin:id,nama,kategori'])
            ->where('status', 'menunggu')
            ->whereHas('jenisIzin', fn ($q) => $q->where('kategori', 'cuti'))
            ->latest('id');

        if (! $isAdminOrKadis) {
            $query->whereHas('user', fn($q) => $q->where('atasan_id', $user->id));
        }

        $items = $query->limit(30)->get()->map(fn(PengajuanIzin $item): array => [
            'id' => $item->id,
            'nama' => $item->user?->name ?? 'Pegawai',
            'nip' => $item->user?->nip ?? '-',
            'jenis' => $item->jenisIzin?->nama ?? 'Pengajuan',
            'kategori' => $item->jenisIzin?->kategori ?? 'izin',
            'tanggal_mulai' => $item->tanggal_mulai?->format('d/m/Y'),
            'tanggal_selesai' => $item->tanggal_selesai?->format('d/m/Y'),
            'jumlah_hari' => (int) $item->jumlah_hari,
            'alasan' => $item->alasan,
        ]);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function approve(Request $request, PengajuanIzin $pengajuanIzin): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $wasApproved = $pengajuanIzin->status === 'disetujui';

        $pengajuanIzin->update([
            'status' => 'disetujui',
            'disetujui_oleh' => $user->id,
            'disetujui_at' => now(),
            'catatan_atasan' => $request->input('catatan'),
        ]);

        // Kurangi sisa_cuti pegawai otomatis jika kategori adalah cuti
        if (! $wasApproved && $pengajuanIzin->jenisIzin?->kategori === 'cuti' && $pengajuanIzin->user) {
            $pemohon = $pengajuanIzin->user;
            $sisaBaru = max(0, (int) ($pemohon->sisa_cuti ?? 12) - (int) $pengajuanIzin->jumlah_hari);
            $pemohon->update(['sisa_cuti' => $sisaBaru]);
        }

        if ($pengajuanIzin->user) {
            PushNotificationService::sendToUsers(
                [$pengajuanIzin->user],
                'Pengajuan Izin Disetujui',
                "Pengajuan izin Anda telah disetujui oleh {$user->name}.",
                ['type' => 'persetujuan', 'id' => (string) $pengajuanIzin->id],
                'success'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil disetujui.',
        ]);
    }

    public function reject(Request $request, PengajuanIzin $pengajuanIzin): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $pengajuanIzin->update([
            'status' => 'ditolak',
            'disetujui_oleh' => $user->id,
            'disetujui_at' => now(),
            'catatan_atasan' => $request->input('catatan', 'Ditolak melalui aplikasi mobile.'),
        ]);

        if ($pengajuanIzin->user) {
            PushNotificationService::sendToUsers(
                [$pengajuanIzin->user],
                'Pengajuan Izin Ditolak',
                "Pengajuan izin Anda ditolak oleh {$user->name}.",
                ['type' => 'persetujuan', 'id' => (string) $pengajuanIzin->id],
                'danger'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil ditolak.',
        ]);
    }

    public function returnIzin(Request $request, PengajuanIzin $pengajuanIzin): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $catatan = trim((string) $request->input('catatan', ''));
        $oleh = 'Dikembalikan oleh ' . ($user->name ?? 'Pimpinan');
        $pesan = $catatan !== '' ? "{$catatan} ({$oleh})" : $oleh;

        $pengajuanIzin->update([
            'status' => 'menunggu',
            'disetujui_oleh' => null,
            'disetujui_at' => null,
            'catatan_atasan' => $pesan,
        ]);

        if ($pengajuanIzin->user) {
            PushNotificationService::sendToUsers(
                [$pengajuanIzin->user],
                'Pengajuan Izin Dikembalikan',
                "Pengajuan izin Anda dikembalikan: {$pesan}",
                ['type' => 'persetujuan', 'id' => (string) $pengajuanIzin->id],
                'warning'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil dikembalikan.',
        ]);
    }
}
