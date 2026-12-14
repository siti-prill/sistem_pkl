<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absen;
use App\Models\PenempatanPkl;
use Illuminate\Http\Request;

class AbsensiController extends Controller
{
    private function getPenempatanAktif()
    {
        $siswa = auth()->user()->siswa;

        if (!$siswa) {
            return null;
        }

        return PenempatanPkl::where('siswa_id', $siswa->id)
            ->where('status', 'aktif')
            ->first();
    }

    public function index()
    {
        $penempatan = $this->getPenempatanAktif();

        if (!$penempatan) {
            return view('siswa.absensi.index', [
                'absens'     => collect([]),
                'penempatan' => null,
            ])->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        $absens = Absen::where('penempatan_id', $penempatan->id)
            ->orderByDesc('tanggal')
            ->paginate(10);

        return view('siswa.absensi.index', compact('absens', 'penempatan'));
    }

    public function create()
    {
        $penempatan = $this->getPenempatanAktif();

        if (!$penempatan) {
            return redirect()->route('siswa.jurnal.index')
                ->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        return view('siswa.absensi.create', compact('penempatan'));
    }

    public function store(Request $request)
    {
        $penempatan = $this->getPenempatanAktif();

        if (!$penempatan) {
            return redirect()->route('siswa.jurnal.index')
                ->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        $validated = $request->validate([
            'tanggal'     => 'required|date',
            'status'      => 'required|in:sakit,izin',
            'keterangan'  => 'required|string',
            'dokumentasi' => 'nullable|url',
        ]);

        $validated['penempatan_id'] = $penempatan->id;

        $exists = Absen::where('penempatan_id', $penempatan->id)
            ->whereDate('tanggal', $validated['tanggal'])
            ->exists();

        if ($exists) {
            return back()->withInput()
                ->withErrors(['tanggal' => 'Sudah ada absensi di tanggal tersebut.']);
        }

        Absen::create($validated);

        // Setelah simpan, arahkan ke index jurnal agar absensi tampil di sana
        return redirect()->route('siswa.jurnal.index')
            ->with('success', 'Absensi berhasil disimpan.');
    }

    public function edit(Absen $absen)
    {
        $this->authorizeAbsen($absen);

        return view('siswa.absensi.edit', compact('absen'));
    }

    public function update(Request $request, Absen $absen)
    {
        $this->authorizeAbsen($absen);

        $validated = $request->validate([
            'tanggal'     => 'required|date',
            'status'      => 'required|in:sakit,izin',
            'keterangan'  => 'required|string',
            'dokumentasi' => 'nullable|url',
        ]);

        $exists = Absen::where('penempatan_id', $absen->penempatan_id)
            ->whereDate('tanggal', $validated['tanggal'])
            ->where('id', '!=', $absen->id)
            ->exists();

        if ($exists) {
            return back()->withInput()
                ->withErrors(['tanggal' => 'Sudah ada absensi di tanggal tersebut.']);
        }

        $absen->update($validated);

        return redirect()->route('siswa.jurnal.index')
            ->with('success', 'Absensi berhasil diperbarui.');
    }

    public function destroy(Absen $absen)
    {
        $this->authorizeAbsen($absen);

        $absen->delete();

        return redirect()->route('siswa.jurnal.index')
            ->with('success', 'Absensi berhasil dihapus.');
    }

    private function authorizeAbsen(Absen $absen)
    {
        $siswa = auth()->user()->siswa;

        if (!$siswa) {
            abort(403, 'Data siswa tidak ditemukan.');
        }

        $penempatan = PenempatanPkl::where('siswa_id', $siswa->id)->first();

        if (!$penempatan) {
            abort(403, 'Penempatan PKL tidak ditemukan.');
        }

        if ($absen->penempatan_id != $penempatan->id) {
            abort(403, 'Anda tidak memiliki akses ke absensi ini.');
        }
    }
}
