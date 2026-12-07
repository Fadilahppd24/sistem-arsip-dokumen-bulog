<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use App\Services\GoogleDriveService;
use Illuminate\Support\Facades\Storage;

class BerkasDokumenController extends Controller
{
    public function tampil(Dokumen $dokumen)
    {
        $nama = $dokumen->nama_dokumen . '.pdf';

        // 1. Kalau file masih ada di server, pakai itu.
        if (Storage::disk('public')->exists($dokumen->file_path)) {
            return response()->file(
                Storage::disk('public')->path($dokumen->file_path),
                ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $nama . '"']
            );
        }

        // 2. Kalau tidak, ambil dari Google Drive.
        abort_unless($dokumen->drive_file_id, 404, 'File tidak ditemukan.');

        $isi = app(GoogleDriveService::class)->download($dokumen->drive_file_id);

        return response($isi, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nama . '"',
        ]);
    }
}