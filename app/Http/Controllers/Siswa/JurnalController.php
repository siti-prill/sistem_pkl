<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\JurnalRequest;
use App\Models\Absen;
use App\Models\JurnalHarian;
use App\Models\PenempatanPkl;
use Illuminate\Http\Request;

class JurnalController extends Controller
{
    public function index(Request $request)
    {
        $siswa = auth()->user()->siswa;

        if (!$siswa) {
            return redirect()->route('dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        $penempatan = PenempatanPkl::where('siswa_id', $siswa->id)
            ->where('status', 'aktif')
            ->first();

        if (!$penempatan) {
            session()->flash('error', 'Anda belum memiliki penempatan PKL aktif.');
            return view('siswa.jurnal.index', [
                'jurnals'    => collect([]),
                'absens'     => collect([]),
                'penempatan' => null,
            ]);
        }

        $query = JurnalHarian::with('komentarJurnal.guru')
            ->where('penempatan_id', $penempatan->id);

        if ($request->has('tanggal') && $request->tanggal != '') {
            $query->whereDate('tanggal', $request->tanggal);
        }

        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        $jurnals = $query->orderBy('tanggal', 'desc')->paginate(10);

        $absenQuery = Absen::where('penempatan_id', $penempatan->id);

        if ($request->has('tanggal') && $request->tanggal != '') {
            $absenQuery->whereDate('tanggal', $request->tanggal);
        }

        $absens = $absenQuery->orderBy('tanggal', 'desc')->get();

        return view('siswa.jurnal.index', compact('jurnals', 'penempatan', 'absens'));
    }

    public function create()
    {
        $siswa = auth()->user()->siswa;

        if (!$siswa) {
            return redirect()->route('dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        $penempatan = PenempatanPkl::where('siswa_id', $siswa->id)
            ->where('status', 'aktif')
            ->first();

        if (!$penempatan) {
            return redirect()->route('siswa.jurnal.index')
                ->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        return view('siswa.jurnal.create', compact('penempatan'));
    }

    public function store(JurnalRequest $request)
    {
        $siswa = auth()->user()->siswa;

        if (!$siswa) {
            abort(403, 'Data siswa tidak ditemukan.');
        }

        $penempatan = PenempatanPkl::where('siswa_id', $siswa->id)
            ->where('status', 'aktif')
            ->first();

        if (!$penempatan) {
            return redirect()->route('siswa.jurnal.index')
                ->with('error', 'Anda belum memiliki penempatan PKL aktif.');
        }

        $data = $request->validated();
        $data['penempatan_id'] = $penempatan->id;
        $data['status'] = $request->input('status') === 'submitted' ? 'submitted' : 'draft';
        $data['dokumentasi'] = !empty($data['dokumentasi']) ? $data['dokumentasi'] : null;

        $exists = JurnalHarian::where('penempatan_id', $penempatan->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Jurnal untuk tanggal ini sudah ada.');
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
                JurnalHarian::create($data);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withInput()->with('error', 'Jurnal untuk tanggal ini sudah ada.');
        }

        $pesan = $data['status'] === 'submitted'
            ? 'Jurnal berhasil dikirim ke guru pembimbing.'
            : 'Jurnal berhasil disimpan sebagai draft.';

        return redirect()->route('siswa.jurnal.index')->with('success', $pesan);
    }

    public function show(JurnalHarian $jurnal)
    {
        $this->authorizeJurnal($jurnal);
        return view('siswa.jurnal.show', compact('jurnal'));
    }

    public function edit(JurnalHarian $jurnal)
    {
        $this->authorizeJurnal($jurnal);

        if ($jurnal->status == 'submitted') {
            return redirect()->route('siswa.jurnal.index')
                ->with('error', 'Jurnal yang sudah disubmit tidak dapat diedit.');
        }

        return view('siswa.jurnal.edit', compact('jurnal'));
    }

    public function update(JurnalRequest $request, JurnalHarian $jurnal)
    {
        $this->authorizeJurnal($jurnal);

        if ($jurnal->status == 'submitted') {
            return redirect()->route('siswa.jurnal.index')
                ->with('error', 'Jurnal yang sudah disubmit tidak dapat diupdate.');
        }

        $data = $request->validated();
        unset($data['penempatan_id'], $data['status']);
        $data['dokumentasi'] = !empty($data['dokumentasi']) ? $data['dokumentasi'] : null;

        $jurnal->update($data);

        return redirect()->route('siswa.jurnal.index')->with('success', 'Jurnal berhasil diupdate.');
    }

    public function destroy(JurnalHarian $jurnal)
    {
        $this->authorizeJurnal($jurnal);

        if ($jurnal->status == 'submitted') {
            return redirect()->route('siswa.jurnal.index')
                ->with('error', 'Jurnal yang sudah disubmit tidak dapat dihapus.');
        }

        $jurnal->delete();

        return redirect()->route('siswa.jurnal.index')->with('success', 'Jurnal berhasil dihapus.');
    }

    public function submit(Request $request, JurnalHarian $jurnal)
    {
        $this->authorizeJurnal($jurnal);

        if ($jurnal->status == 'submitted') {
            return back()->with('error', 'Jurnal sudah disubmit.');
        }

        $jurnal->update(['status' => 'submitted']);

        return redirect()->route('siswa.jurnal.index')->with('success', 'Jurnal berhasil disubmit.');
    }

    public function dokumentasi(JurnalHarian $jurnal)
    {
        return app(\App\Http\Controllers\JurnalDokumentasiController::class)($jurnal);
    }

    private function authorizeJurnal($jurnal)
    {
        $siswa = auth()->user()->siswa;

        if (!$siswa) {
            abort(403, 'Data siswa tidak ditemukan.');
        }

        $penempatan = PenempatanPkl::where('siswa_id', $siswa->id)->first();

        if (!$penempatan) {
            abort(403, 'Penempatan PKL tidak ditemukan.');
        }

        if ($jurnal->penempatan_id != $penempatan->id) {
            abort(403, 'Anda tidak memiliki akses ke jurnal ini.');
        }
    }
}
