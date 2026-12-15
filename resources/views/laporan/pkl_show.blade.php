@extends('layouts.app')

@section('title', 'Laporan PKL - ' . ($penempatan->siswa->nama_siswa ?? 'Siswa'))
@section('page-title', 'Detail Laporan PKL')
@section('page-subtitle', 'Daftar nilai praktik kerja lapangan')

@section('content')
<div class="animate-fadeIn">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center">
            <a href="{{ route('laporan.pkl') }}" class="btn btn-outline-secondary me-3">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-1"><i class="fas fa-clipboard-list text-primary me-2"></i>Daftar Nilai Praktik Kerja Lapangan</h4>
                <p class="text-muted mb-0">Rekap nilai PKL siswa</p>
            </div>
        </div>
        <div class="d-flex gap-2 mt-2 mt-md-0">
            <a href="{{ route('laporan.nilai.cetak', $penempatan->id) }}" target="_blank" class="btn btn-danger">
                <i class="fas fa-file-pdf me-2"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.pkl.excel', $penempatan->id) }}" class="btn btn-success">
                <i class="fas fa-file-excel me-2"></i> Export Excel
            </a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" style="width: 170px;">Nama</td><td class="fw-semibold">: {{ $penempatan->siswa->nama_siswa ?? '-' }}</td></tr>
                        <tr><td class="text-muted">NIS</td><td class="fw-semibold">: {{ $penempatan->siswa->nis ?? '-' }}</td></tr>
                        <tr><td class="text-muted">Program Keahlian</td><td>: {{ $penempatan->siswa->jurusan ?? '-' }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" style="width: 170px;">Tempat PKL</td><td>: {{ $penempatan->industri->nama_perusahaan ?? '-' }}</td></tr>
                        <tr><td class="text-muted">Guru Pembimbing</td><td>: {{ $penempatan->guru->nama_guru ?? '-' }}</td></tr>
                        <tr><td class="text-muted">Periode</td><td>: {{ $penempatan->tanggal_mulai ? \Carbon\Carbon::parse($penempatan->tanggal_mulai)->format('d/m/Y') : '-' }} - {{ $penempatan->tanggal_selesai ? \Carbon\Carbon::parse($penempatan->tanggal_selesai)->format('d/m/Y') : '-' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold">A. Aspek Kejuruan</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 60px;">No</th>
                            <th>Komponen Penilaian</th>
                            <th class="text-center" style="width: 90px;">Angka</th>
                            <th class="text-center" style="width: 90px;">Huruf</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; $allKejuruanNilai = []; @endphp
                        @forelse($kejuruanRoot as $komponen)
                            <tr class="table-light">
                                <td class="text-center fw-semibold">{{ $no++ }}</td>
                                <td class="fw-semibold" colspan="3">{{ $komponen->nama_aspek }}</td>
                            </tr>
                            @foreach($komponen->children->where('is_active', true) as $child)
                                @php
                                    $existing = $nilais->get($child->nama_aspek);
                                    if ($existing) $allKejuruanNilai[] = $existing->nilai;
                                @endphp
                                <tr>
                                    <td></td>
                                    <td class="ps-4">{{ $child->nama_aspek }}</td>
                                    <td class="text-center fw-semibold">{{ $existing ? $existing->nilai : '-' }}</td>
                                    <td class="text-center">{{ $existing ? \App\Models\TemplatePenilaian::nilaiToHuruf($existing->nilai) : '-' }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Belum ada template aspek kejuruan.</td>
                            </tr>
                        @endforelse
                        <tr class="fw-semibold">
                            <td colspan="2">Jumlah</td>
                            <td class="text-center">{{ count($allKejuruanNilai) > 0 ? array_sum($allKejuruanNilai) : '-' }}</td>
                            <td></td>
                        </tr>
                        <tr class="fw-semibold">
                            <td colspan="2">Rata-rata</td>
                            <td class="text-center">{{ count($allKejuruanNilai) > 0 ? number_format(array_sum($allKejuruanNilai) / count($allKejuruanNilai), 1) : '-' }}</td>
                            <td class="text-center">
                                @if(count($allKejuruanNilai) > 0)
                                    {{ \App\Models\TemplatePenilaian::nilaiToHuruf((int)(array_sum($allKejuruanNilai) / count($allKejuruanNilai))) }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold">B. Aspek Sikap</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 60px;">No</th>
                            <th>Komponen Sikap</th>
                            <th class="text-center" style="width: 90px;">Angka</th>
                            <th class="text-center" style="width: 90px;">Huruf</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; $allSikapNilai = []; @endphp
                        @forelse($sikapItems as $item)
                            @php
                                $existing = $nilais->get($item->nama_aspek);
                                if ($existing) $allSikapNilai[] = $existing->nilai;
                            @endphp
                            <tr>
                                <td class="text-center">{{ $no++ }}</td>
                                <td>{{ $item->nama_aspek }}</td>
                                <td class="text-center fw-semibold">{{ $existing ? $existing->nilai : '-' }}</td>
                                <td class="text-center">{{ $existing ? \App\Models\TemplatePenilaian::nilaiToHuruf($existing->nilai) : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Belum ada template aspek sikap.</td>
                            </tr>
                        @endforelse
                        <tr class="fw-semibold">
                            <td colspan="2">Jumlah</td>
                            <td class="text-center">{{ count($allSikapNilai) > 0 ? array_sum($allSikapNilai) : '-' }}</td>
                            <td></td>
                        </tr>
                        <tr class="fw-semibold">
                            <td colspan="2">Rata-rata</td>
                            <td class="text-center">{{ count($allSikapNilai) > 0 ? number_format(array_sum($allSikapNilai) / count($allSikapNilai), 1) : '-' }}</td>
                            <td class="text-center">
                                @if(count($allSikapNilai) > 0)
                                    {{ \App\Models\TemplatePenilaian::nilaiToHuruf((int)(array_sum($allSikapNilai) / count($allSikapNilai))) }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Keterangan Nilai Angka dan Huruf</h6>
            <div class="table-responsive" style="max-width: 420px;">
                <table class="table table-sm table-bordered mb-0">
                    <tr><td>90 – 100</td><td class="fw-semibold text-center">A</td><td>( Sangat Kompeten )</td></tr>
                    <tr><td>80 – 89</td><td class="fw-semibold text-center">B</td><td>( Kompeten )</td></tr>
                    <tr><td>70 – 79</td><td class="fw-semibold text-center">C</td><td>( Cukup Kompeten )</td></tr>
                    <tr><td>&lt; 70</td><td class="fw-semibold text-center">D</td><td>( Kurang Kompeten )</td></tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
