<?php

namespace App\Http\Controllers;

use App\Models\PengajuanSpj;
use App\Models\PengaturanAplikasi;
use App\Services\Spj\SpjDocumentService;
use App\Services\Spj\SpjWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpjPrintController extends Controller
{
    /**
     * Preview interaktif dokumen SPJ dalam format HTML A4 (mencegah auto-download)
     */
    public function preview(Request $request, PengajuanSpj $record): View
    {
        abort_if(
            $record->status === 'ditolak',
            403,
            'Dokumen tidak dapat dilihat karena pengajuan SPJ telah ditolak permanen.'
        );

        $record->loadMissing([
            'bidang',
            'kegiatan',
            'subKegiatan',
            'details.kodeRekening',
            'details.masterBarang.satuan',
            'user',
            'pptk',
            'ppk',
            'pa',
            'bendahara',
            'masterToko',
        ]);

        $pengaturan = PengaturanAplikasi::first();
        $totalNominal = $record->total_nilai_realisasi ?: $record->total_nilai_rencana;
        $terbilang = SpjWorkflowService::terbilang((float) $totalNominal);
        $tipe = (string) $request->query('tipe', 'semua');

        return view('pdf.spj-dokumen', [
            'spj' => $record,
            'pengaturan' => $pengaturan,
            'totalNominal' => $totalNominal,
            'terbilang' => $terbilang,
            'tipeDokumen' => $tipe ?: 'semua',
            'isPreview' => true,
        ]);
    }

    /**
     * Download / Stream file PDF resmi menggunakan DomPDF
     */
    public function print(Request $request, PengajuanSpj $record, SpjDocumentService $documentService): Response
    {
        abort_if(
            $record->status === 'ditolak',
            403,
            'Dokumen tidak dapat dicetak karena pengajuan SPJ telah ditolak permanen.'
        );

        $tipe = (string) $request->query('tipe', 'semua');
        $pdf = $documentService->generatePdf($record, $tipe);
        $prefix = match ($tipe) {
            'pesanan' => 'SURAT-PESANAN-',
            'kwitansi' => 'KWITANSI-',
            'npd' => 'NPD-',
            default => 'SPJ-LENGKAP-',
        };
        $filename = $prefix . str_replace(['/', '\\'], '-', $record->nomor_pengajuan) . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Stream lampiran SPJ secara inline tanpa ekstensi .pdf di URL agar tidak dicegat download manager (IDM).
     * Mendukung ?mode=base64 agar PDF.js dapat merender dokumen via JSON tanpa pernah dicegat oleh ekstensi browser (IDM).
     */
    public function attachment(PengajuanSpj $record, string $field): \Symfony\Component\HttpFoundation\Response
    {
        $column = match ($field) {
            'nota' => 'file_nota_penjual',
            'kwitansi' => 'file_kwitansi',
            'foto' => 'file_dokumentasi_barang',
            'ekatalog' => 'file_ekatalog_bundel',
            default => null,
        };

        $path = $column
            ? $record->{$column}
            : data_get((array) ($record->dokumen_syarat_files ?? []), $field);
        abort_if(empty($path), 404);

        $disk = Storage::disk('public')->exists($path)
            ? 'public'
            : (Storage::disk('local')->exists($path) ? 'local' : null);

        abort_if($disk === null, 404);

        $mime = Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream';

        if (request()->query('mode') === 'base64') {
            return response()->json([
                'mime' => $mime,
                'data' => base64_encode(Storage::disk($disk)->get($path)),
            ]);
        }

        return Storage::disk($disk)->response($path, basename($path), [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Unggah langsung dokumen syarat SPJ yang masih kosong dari panel pratinjau (Drag & Drop).
     */
    public function uploadSyarat(PengajuanSpj $record): \Illuminate\Http\JsonResponse
    {
        /** @var \App\Models\User|null $user */
        $user = \Illuminate\Support\Facades\Auth::user();
        abort_unless($user && ($user->id === $record->user_id || $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])), 403);
        abort_unless(in_array($record->status, ['draft', 'diajukan', 'menunggu_realisasi', 'revisi_pptk'], true), 422, 'Status SPJ tidak mengizinkan unggah berkas.');

        $field = (string) request()->input('field', '');
        $isFotoField = $field === 'foto';
        if (str_starts_with($field, 'syarat_')) {
            $syaratId = (int) str_replace('syarat_', '', $field);
            $syarat = \App\Models\MasterSyaratBelanja::find($syaratId);
            if ($syarat && (str_contains(strtolower($syarat->nama_syarat), 'foto') || str_contains(strtolower($syarat->nama_syarat), 'dokumentasi'))) {
                $isFotoField = true;
            }
        }

        request()->validate([
            'field' => ['required', 'string', 'max:64'],
            'file' => $isFotoField
                ? ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
                : ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'file.max' => $isFotoField ? 'Ukuran foto maksimal 2 MB.' : 'Ukuran berkas maksimal 10 MB.',
            'file.image' => 'Foto barang hanya boleh berupa gambar (JPG/PNG/WEBP).',
            'file.mimes' => $isFotoField ? 'Foto barang hanya mendukung JPG, PNG, atau WEBP.' : 'Format berkas harus PDF, JPG, PNG, atau WEBP.',
        ]);

        $uploadedFile = request()->file('file');
        $dir = str_starts_with($field, 'syarat_') ? "spj/syarat-{$record->id}" : 'spj/lampiran';
        $path = $uploadedFile->store($dir, 'public');

        $updates = [];
        if ($field === 'nota') {
            $updates['file_nota_penjual'] = $path;
        } elseif ($field === 'foto') {
            $updates['file_dokumentasi_barang'] = $path;
        } elseif ($field === 'ekatalog') {
            $updates['file_ekatalog_bundel'] = $path;
        } elseif ($field === 'kwitansi') {
            $updates['file_kwitansi'] = $path;
        } else {
            $syaratFiles = (array) ($record->dokumen_syarat_files ?? []);
            $syaratFiles[$field] = $path;
            $updates['dokumen_syarat_files'] = $syaratFiles;
        }

        $record->update($updates);

        $ext = strtolower((string) $uploadedFile->getClientOriginalExtension());
        $mode = $ext === 'pdf' ? 'pdf' : 'image';

        return response()->json([
            'ok' => true,
            'field' => $field,
            'url' => route('admin.pengajuan-spj.lampiran', ['record' => $record, 'field' => $field]),
            'mode' => $mode,
        ]);
    }
}
