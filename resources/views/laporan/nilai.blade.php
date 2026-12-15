@extends('layouts.app')

@section('title', 'Laporan Nilai PKL')
@section('page-title', 'Laporan Nilai PKL')
@section('page-subtitle', 'Rekapitulasi nilai PKL siswa')

@section('content')
<div class="animate-fadeIn">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-file-alt text-primary me-2"></i>Laporan Nilai PKL</h4>
            <p class="text-muted mb-0">Rekapitulasi nilai PKL siswa</p>
        </div>
        <div class="d-flex gap-2 mt-2 mt-sm-0">
            <a href="{{ route('laporan.raport.pdf', request()->all()) }}" class="btn btn-success">
                <i class="fas fa-file-pdf me-2"></i> Cetak Raport
            </a>
            <a href="{{ route('laporan.nilai.pdf', request()->all()) }}" class="btn btn-danger">
                <i class="fas fa-file-pdf me-2"></i> Cetak PDF
            </a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('laporan.nilai') }}" class="row g-3 align-items-end">
                @if(in_array(auth()->user()->role, ['admin', 'guru', 'industri']))
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="form-label">Siswa</label>
                        <select name="siswa_id" class="form-select">
                            <option value="">Semua Siswa</option>
                            @foreach($siswas as $siswa)
                                <option value="{{ $siswa->id }}" {{ request('siswa_id') == $siswa->id ? 'selected' : '' }}>
                                    {{ $siswa->nama_siswa }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="fas fa-search me-2"></i> Filter
                        </button>
                        @if(request()->filled('siswa_id'))
                            <a href="{{ route('laporan.nilai') }}" class="btn btn-outline-secondary" title="Reset">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Siswa</th>
                            <th>NIS</th>
                            <th>Industri</th>
                            <th>Penilai</th>
                            <th>Aspek Penilaian</th>
                            <th>Nilai</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($nilais as $index => $nilai)
                            <tr>
                                <td>{{ $nilais->firstItem() + $index }}</td>
                                <td class="fw-semibold">{{ $nilai->penempatan->siswa->nama_siswa ?? '-' }}</td>
                                <td>{{ $nilai->penempatan->siswa->nis ?? '-' }}</td>
                                <td>{{ $nilai->penempatan->industri->nama_perusahaan ?? '-' }}</td>
                                <td>
                                    @if($nilai->role_penilai == 'industri')
                                        <span class="badge bg-success">Industri</span>
                                    @else
                                        <span class="badge bg-primary">Guru</span>
                                    @endif
                                </td>
                                <td>{{ $nilai->aspek_penilaian }}</td>
                                <td><span class="fw-bold text-primary">{{ $nilai->nilai }}</span></td>
                                <td>{{ $nilai->tanggal_penilaian ? \Carbon\Carbon::parse($nilai->tanggal_penilaian)->format('d/m/Y') : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                    Tidak ada data nilai
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($nilais->hasPages())
            <div class="card-footer">
                {{ $nilais->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
