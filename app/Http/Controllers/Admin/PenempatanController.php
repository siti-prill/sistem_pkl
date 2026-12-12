<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PenempatanRequest;
use App\Models\PenempatanPkl;
use App\Models\Siswa;
use App\Models\Guru;
use App\Models\Industri;
use App\Models\PengajuanPkl;
use Illuminate\Http\Request;

class PenempatanController extends Controller
{
    // ❌ FUNGSI index() DIHAPUS
    
    // ❌ FUNGSI create() DIHAPUS

    /**
     * Fungsi store() tetap dipertahankan. 
     * Pastikan form yang memanggil method ini (misal dari halaman detail pengajuan) 
     * mengirimkan 'pengajuan_id'.
     */
    public function store(Request $request)
    {
        // Form create mandiri hanya mengirim pengajuan_id (tanpa siswa_id),
        // jadi isi otomatis siswa_id dari data pengajuan sebelum validasi.
        if (! $request->filled('siswa_id') && $request->filled('pengajuan_id')) {
            $request->merge([
                'siswa_id' => PengajuanPkl::find($request->pengajuan_id)?->siswa_id,
            ]);
        }

        // Validasi input
        $request->validate([
            'pengajuan_id' => 'required|exists:pengajuan_pkl,id',
            'siswa_id' => 'required|exists:siswas,id',
            'industri_id' => 'required|string',
            'industri_lainnya' => 'nullable|string|max:255',
            'guru_id' => 'required|exists:gurus,id',
            'tanggal_mulai' => 'required|date|after_or_equal:today',
            'tanggal_selesai' => 'required|date|after:tanggal_mulai',
            'status' => 'required|in:aktif,selesai,batal',
        ], [
            'industri_id.required' => 'Industri wajib dipilih.',
        ]);

        $pengajuan = PengajuanPkl::findOrFail($request->pengajuan_id);

        if ($pengajuan->status != 'diterima' && $pengajuan->status != 'ditolak') {
            return back()->with('error', 'Pengajuan harus berstatus Diterima atau Ditolak untuk membuat penempatan.');
        }

        if ($pengajuan->penempatan_id) {
            return back()->with('error', 'Pengajuan ini sudah memiliki penempatan.');
        }

        if ($pengajuan->siswa_id != $request->siswa_id) {
            return back()->with('error', 'Data siswa tidak sesuai dengan pengajuan.');
        }

        try {
            $penempatan = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $pengajuan) {
                if ($request->industri_id === 'lainnya') {
                    $request->validate([
                        'industri_lainnya' => 'required|string|max:255',
                    ], [
                        'industri_lainnya.required' => 'Nama kota/daerah industri lainnya wajib diisi.',
                    ]);

                    $kategori = $pengajuan->siswa->kategori_jurusan ?? 'Semua';

                    $industri = Industri::create([
                        'kode_perusahaan' => 'LAINNYA-' . strtoupper(uniqid()),
                        'nama_perusahaan' => 'Industri di ' . $request->industri_lainnya,
                        'lokasi' => $request->industri_lainnya,
                        'alamat' => $request->industri_lainnya,
                        'no_telepon' => '-',
                        'email' => '-',
                        'bidang_usaha' => '-',
                        'jurusan' => $kategori,
                        'kategori' => $kategori,
                        'penanggung_jawab' => '-',
                        'kuota' => 1,
                        'status' => 'aktif',
                    ]);
                } else {
                    $request->validate([
                        'industri_id' => 'exists:industris,id',
                    ], [
                        'industri_id.exists' => 'Industri tidak valid.',
                    ]);

                    $industri = Industri::whereKey($request->industri_id)->lockForUpdate()->firstOrFail();

                    $penempatanAktif = PenempatanPkl::where('industri_id', $industri->id)
                        ->where('status', 'aktif')
                        ->count();

                    if ($penempatanAktif >= $industri->kuota) {
                        throw new \App\Exceptions\KuotaPenuhException('Kuota industri sudah penuh. Sisa kuota: 0');
                    }
                }

                $penempatan = PenempatanPkl::create([
                    'siswa_id' => $request->siswa_id,
                    'industri_id' => $industri->id,
                    'guru_id' => $request->guru_id,
                    'tanggal_mulai' => $request->tanggal_mulai,
                    'tanggal_selesai' => $request->tanggal_selesai,
                    'status' => $request->status,
                ]);

                $pengajuan->penempatan_id = $penempatan->id;
                $pengajuan->tempat_diterima = $industri->lokasi;
                $pengajuan->save();

                return $penempatan;
            });
        } catch (\App\Exceptions\KuotaPenuhException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pengajuan.show', $pengajuan->id)
            ->with('success', 'Penempatan berhasil dibuat untuk siswa ini.');
    }

    public function show(PenempatanPkl $penempatan)
    {
        return view('admin.penempatan.show', compact('penempatan'));
    }

    public function edit(PenempatanPkl $penempatan)
    {
        $siswas = Siswa::all();
        $gurus = Guru::all();
        $industris = Industri::where('status', 'aktif')->get();

        return view('admin.penempatan.edit', compact('penempatan', 'siswas', 'gurus', 'industris'));
    }

    public function update(PenempatanRequest $request, PenempatanPkl $penempatan)
    {
        $penempatan->update($request->validated());

        // ⚠️ PERUBAHAN: Redirect diubah karena admin.penempatan.index sudah tidak ada.
        // Opsi 1: Kembali ke halaman sebelumnya
        // return back()->with('success', 'Data penempatan PKL berhasil diupdate.');

        // Opsi 2: Arahkan ke detail pengajuan terkait
        $pengajuan = PengajuanPkl::where('penempatan_id', $penempatan->id)->first();
        if ($pengajuan) {
            return redirect()->route('admin.pengajuan.show', $pengajuan->id)
                ->with('success', 'Data penempatan PKL berhasil diupdate.');
        }

        // Fallback jika tidak ada pengajuan terkait (misal dibuat manual oleh admin)
        return redirect()->route('admin.dashboard')->with('success', 'Data penempatan PKL berhasil diupdate.');
    }

    public function destroy(int $id)
    {
        $penempatan = PenempatanPkl::findOrFail($id);
        $pengajuan = PengajuanPkl::where('penempatan_id', $id)->first();

        \Illuminate\Support\Facades\DB::transaction(function () use ($penempatan, $pengajuan, $id) {
            if ($pengajuan) {
                $pengajuan->penempatan_id = null;
                $pengajuan->status = 'pending';
                $pengajuan->tempat_diterima = null;
                $pengajuan->save();
            }
            $penempatan->delete();
        });

        // ⚠️ PERUBAHAN: Redirect diubah
        if ($pengajuan) {
            return redirect()->route('admin.pengajuan.show', $pengajuan->id)
                ->with('success', 'Penempatan berhasil dihapus. Status pengajuan dikembalikan ke Pending.');
        }

        // Fallback karena index sudah dihapus
        return redirect()->route('admin.dashboard')->with('success', 'Penempatan berhasil dihapus.');
    }
}
