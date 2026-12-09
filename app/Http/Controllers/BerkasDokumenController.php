<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use App\Services\GoogleDriveService;
use Illuminate\Support\Facades\Storage;

class BerkasDokumenController extends Controller
{
    // Untuk tombol "Lihat": PDF tampil di browser
    public function tampil(Dokumen $dokumen)
    {
        return $this->kirim($dokumen, 'inline');
    }

    // Untuk tombol "Unduh": PDF terunduh
    public function unduh(Dokumen $dokumen)
    {
        return $this->kirim($dokumen, 'attachment');
    }

    private function kirim(Dokumen $dokumen, string $mode)
    {
        $nama = str_replace('"', '', $dokumen->nama_dokumen) . '.pdf';
        $header = [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => $mode . '; filename="' . $nama . '"',
        ];

        // Kalau file masih ada di server, pakai itu
        if ($dokumen->file_path && Storage::disk('public')->exists($dokumen->file_path)) {
            return response()->file(Storage::disk('public')->path($dokumen->file_path), $header);
        }

        // Kalau tidak ada, ambil dari Google Drive
        abort_unless($dokumen->drive_file_id, 404, 'File tidak ditemukan.');

        try {
            $isi = app(GoogleDriveService::class)->download($dokumen->drive_file_id);
        } catch (\Throwable $e) {
            \Log::error('Gagal ambil PDF dari Drive: ' . $e->getMessage());
            abort(503, 'File sedang tidak bisa diambil dari Google Drive. Coba lagi nanti.');
        }

        return response($isi, 200, $header);
    }
}