<?php

namespace App\Http\Controllers\Admin;

use App\Exports\TemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\GuruImport;
use App\Imports\IndustriImport;
use App\Imports\SiswaImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ImportController extends Controller
{
    protected array $templates = [
        'guru' => ['nip', 'nama_guru', 'no_telepon', 'alamat', 'email', 'password'],
        'siswa' => ['nis', 'nama_siswa', 'jurusan', 'no_telepon', 'alamat', 'email', 'password'],
        'industri' => ['kode_perusahaan', 'nama_perusahaan', 'lokasi', 'alamat', 'no_telepon', 'email', 'bidang_usaha', 'kategori', 'penanggung_jawab', 'kuota', 'status', 'email_login', 'password'],
    ];

    public function template(string $type)
    {
        abort_unless(isset($this->templates[$type]), 404);

        ini_set('memory_limit', '256M');
        set_time_limit(60);
        // Gunakan SimpleXlsx (ringan) agar tidak kena memory limit PhpSpreadsheet.
        $headings = $this->templates[$type];
        return \App\Support\SimpleXlsx::download("template_{$type}.xlsx", [
            'widths' => array_fill(0, count($headings), 22),
            'rows' => [$headings],
            'styles' => [1 => array_fill(0, count($headings), 3)],
        ]);
    }

    public function importGuru(Request $request)
    {
        return $this->handleImport($request, new GuruImport(), 'admin.guru.index');
    }

    public function importSiswa(Request $request)
    {
        return $this->handleImport($request, new SiswaImport(), 'admin.siswa.index');
    }

    public function importIndustri(Request $request)
    {
        return $this->handleImport($request, new IndustriImport(), 'admin.industri.index');
    }

    protected function handleImport(Request $request, $import, string $redirect)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        // PhpSpreadsheet boros memori & lambat untuk file Excel besar/berformat.
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        Excel::import($import, $request->file('file'));

        return redirect()->route($redirect)
            ->with('success', "Import selesai. Berhasil: {$import->success}, Dilewati: {$import->skipped}.");
    }
}
