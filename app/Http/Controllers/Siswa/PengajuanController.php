<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\PengajuanPkl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengajuanController extends Controller
{
    public function index()
    {
        $siswa = Auth::user()->siswa;

        if (!$siswa) {
            return view('siswa.pengajuan.index', ['pengajuan' => null, 'siswa' => null])
                ->with('error', 'Data siswa tidak ditemukan.');
        }

        $pengajuan = PengajuanPkl::where('siswa_id', $siswa->id)->latest()->first();

        return view('siswa.pengajuan.index', compact('pengajuan', 'siswa'));
    }

    public function create()
    {
        $siswa = Auth::user()->siswa;

        if (!$siswa) {
            return redirect()->route('siswa.pengajuan.index')
                ->with('error', 'Data siswa tidak ditemukan.');
        }

        // Cek apakah sudah punya pengajuan (kecuali yang ditolak, boleh ajukan ulang)
        $existing = PengajuanPkl::where('siswa_id', $siswa->id)->latest()->first();
        if ($existing && $existing->status != 'ditolak') {
            return redirect()->route('siswa.pengajuan.index')->with('info', 'Anda sudah mengajukan permohonan PKL.');
        }
        // Daftar jurusan untuk pilihan pengajuan.
        $jurusanList = collect([
            'Rekayasa Perangkat Lunak',
            'Teknik Komputer dan Jaringan',
            'Desain Komunikasi Visual',
            'Bisnis Daring dan Pemasaran',
        ]);

        // Daftar wilayah tetap untuk pilihan tempat PKL siswa.
        // Opsi "Lainnya" (isi sendiri) ditambahkan langsung di view.
        $wilayahList = ['Padang', 'Bukittinggi', 'Padang Panjang'];

        return view('siswa.pengajuan.create', compact('siswa', 'jurusanList', 'wilayahList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'pilihan_1'        => 'required|string|max:100',
            'pilihan_2'        => 'required|string|max:100',
            'no_telepon'       => 'required|string|max:20',
            'pekerjaan_orang_tua' => 'nullable|string|max:100',
            'penghasilan_ortu' => 'nullable',
            'alamat'           => 'nullable|string',
        ]);

        $siswa = Auth::user()->siswa;

        if (!$siswa) {
            return redirect()->route('siswa.pengajuan.index')
                ->with('error', 'Data siswa tidak ditemukan.');
        }

        if ($request->filled('alamat')) {
            $siswa->update([
                'alamat' => $request->alamat,
            ]);
        }

        // Cegah duplikat: hanya boleh punya 1 pengajuan aktif (pending/diterima).
        // Cek di server (bukan hanya di form create) agar tidak bisa di-bypass POST langsung.
        $existing = PengajuanPkl::where('siswa_id', $siswa->id)->latest()->first();
        if ($existing && $existing->status != 'ditolak') {
            return redirect()->route('siswa.pengajuan.index')
                ->with('info', 'Anda sudah mengajukan permohonan PKL.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $siswa) {
            // Update no_telepon di data siswa
            $siswa->update([
                'no_telepon' => $request->no_telepon,
            ]);

            // Simpan pengajuan
            PengajuanPkl::create([
                'siswa_id'         => $siswa->id,
                'pilihan_1'        => $request->pilihan_1,
                'pilihan_2'        => $request->pilihan_2,
                'jurusan'          => $siswa->jurusan,
                'pekerjaan_orang_tua' => $request->pekerjaan_orang_tua,
                'penghasilan_ortu' => $request->penghasilan_ortu,
                'alamat'           => $request->alamat,
                'status'           => 'pending',
            ]);
        });

        return redirect()->route('siswa.pengajuan.index')
            ->with('success', 'Pengajuan PKL berhasil dikirim!');
    }
}
