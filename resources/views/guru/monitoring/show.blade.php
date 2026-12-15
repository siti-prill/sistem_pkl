@extends('layouts.app')

@section('title', 'Detail Monitoring')
@section('page-title', 'Detail Monitoring')
@section('page-subtitle', 'Monitoring jurnal dan absensi siswa')

@section('content')
<div class="animate-fadeIn">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('guru.monitoring.index') }}" class="btn btn-outline-secondary me-3">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0"><i class="fas fa-user-graduate text-primary me-2"></i>Monitoring: {{ $penempatan->siswa->nama_siswa ?? '-' }}</h4>
            <p class="text-muted mb-0">Detail aktivitas PKL siswa bimbingan</p>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <small class="text-muted d-block">NIS</small>
                    <div class="fw-semibold">{{ $penempatan->siswa->nis ?? '-' }}</div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block">Nama</small>
                    <div class="fw-semibold">{{ $penempatan->siswa->nama_siswa ?? '-' }}</div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block">Industri</small>
                    <div class="fw-semibold">{{ $penempatan->industri->nama_perusahaan ?? '-' }}</div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block">Status</small>
                    <span class="badge bg-success">{{ ucfirst($penempatan->status) }}</span>
                </div>
            </div>
        </div>
    </div>

    @php
        $nilaiIndustri = \App\Models\MonitoringNilai::where('penempatan_id', $penempatan->id)
            ->where('role_penilai', 'industri')
            ->get();
    @endphp

    @if ($nilaiIndustri->count() > 0)
        @php
            $rataIndustri = $nilaiIndustri->avg('nilai');
            $gradeIndustri = $rataIndustri >= 85 ? 'A' : ($rataIndustri >= 70 ? 'B' : ($rataIndustri >= 60 ? 'C' : 'D'));
        @endphp
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 fw-bold"><i class="fas fa-clipboard-check text-success me-2"></i>Nilai dari Industri</h5>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center">
                            <div class="text-muted small">Jumlah Aspek</div>
                            <div class="fs-4 fw-bold text-success">{{ $nilaiIndustri->count() }}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center">
                            <div class="text-muted small">Rata-rata</div>
                            <div class="fs-4 fw-bold text-success">{{ number_format($rataIndustri, 1) }}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center">
                            <div class="text-muted small">Grade</div>
                            <div class="fs-4 fw-bold text-success">{{ $gradeIndustri }}</div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Aspek Penilaian</th>
                                <th class="text-center" style="width: 100px;">Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($nilaiIndustri as $nilai)
                                <tr>
                                    <td>{{ $nilai->aspek_penilaian }}</td>
                                    <td class="text-center fw-semibold">{{ $nilai->nilai }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold"><i class="fas fa-book text-primary me-2"></i>Jurnal Harian</h5>
        </div>
        <div class="card-body">
            @php $jurnalsSubmitted = $jurnals->filter(fn($j) => $j->status === 'submitted'); @endphp
            @forelse($jurnalsSubmitted as $jurnal)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold">{{ \Carbon\Carbon::parse($jurnal->tanggal)->format('d F Y') }}</div>
                            <div class="small text-muted">
                                Hari ke-{{ \Carbon\Carbon::parse($penempatan->tanggal_mulai)->diffInDays(\Carbon\Carbon::parse($jurnal->tanggal)) + 1 }}
                                <span class="badge bg-success ms-2"><i class="fas fa-check-circle me-1"></i>Submitted</span>
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-jurnal-{{ $jurnal->id }}">
                            <i class="fas fa-eye me-1"></i> Lihat Detail
                        </button>
                    </div>
                </div>

                <div class="modal fade" id="modal-jurnal-{{ $jurnal->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title">Detail Jurnal</h5>
                                    <div class="small text-muted">{{ $penempatan->siswa->nama_siswa ?? '-' }} &middot; {{ \Carbon\Carbon::parse($jurnal->tanggal)->format('d F Y') }}</div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <h6 class="fw-bold"><i class="fas fa-tasks text-primary me-2"></i>Aktivitas</h6>
                                    <div class="bg-light rounded p-3" style="white-space: pre-wrap;">{{ $jurnal->aktivitas }}</div>
                                </div>

                                @if ($jurnal->dokumentasi)
                                    @php $isUrl = \Illuminate\Support\Str::startsWith($jurnal->dokumentasi, ['http://', 'https://']); @endphp
                                    <div class="mb-3">
                                        <h6 class="fw-bold"><i class="fas fa-images text-primary me-2"></i>Dokumentasi</h6>
                                        <a href="{{ $isUrl ? $jurnal->dokumentasi : route('jurnal.dokumentasi', $jurnal) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                            <i class="fas {{ $isUrl ? 'fa-link' : 'fa-image' }} me-1"></i> Buka Dokumentasi
                                        </a>
                                    </div>
                                @endif

                                <div class="mb-3">
                                    <h6 class="fw-bold"><i class="fas fa-comments text-primary me-2"></i>Komentar ({{ $jurnal->komentarJurnal->count() }})</h6>
                                    @forelse ($jurnal->komentarJurnal as $komentar)
                                        <div class="border rounded p-3 mb-2">
                                            <div class="d-flex justify-content-between gap-2">
                                                <span class="fw-semibold">{{ $komentar->guru->nama_guru ?? 'Guru' }}</span>
                                                <small class="text-muted">{{ \Carbon\Carbon::parse($komentar->created_at)->format('d/m/Y H:i') }}</small>
                                            </div>
                                            <div class="text-muted mt-1">{{ $komentar->komentar }}</div>
                                        </div>
                                    @empty
                                        <p class="text-muted">Belum ada komentar.</p>
                                    @endforelse
                                </div>

                                <div class="border-top pt-3">
                                    <h6 class="fw-bold mb-2">Tambah Komentar</h6>
                                    <form action="{{ route('guru.komentar.store', $jurnal->id) }}" method="POST">
                                        @csrf
                                        <div class="mb-2">
                                            <textarea name="komentar" rows="3" class="form-control" placeholder="Tulis komentar untuk siswa..." required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fas fa-paper-plane me-1"></i> Kirim Komentar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-book-open fa-2x mb-2 d-block"></i>
                    Belum ada jurnal yang disubmit.
                </div>
            @endforelse

            @if($jurnals->hasPages())
                <div class="mt-3">{{ $jurnals->withQueryString()->links() }}</div>
            @endif
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold"><i class="fas fa-user-clock text-warning me-2"></i>Absensi Siswa</h5>
        </div>
        <div class="card-body">
            @forelse($absens as $absen)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold">{{ \Carbon\Carbon::parse($absen->tanggal)->format('d F Y') }}</div>
                            <div class="mt-1">
                                @if ($absen->status == 'sakit')
                                    <span class="badge bg-danger"><i class="fas fa-procedures me-1"></i>Sakit</span>
                                @else
                                    <span class="badge bg-info text-dark"><i class="fas fa-clock me-1"></i>Izin</span>
                                @endif
                            </div>
                        </div>
                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modal-absen-{{ $absen->id }}">
                            <i class="fas fa-eye me-1"></i> Lihat Detail
                        </button>
                    </div>
                </div>

                <div class="modal fade" id="modal-absen-{{ $absen->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title">Detail Absensi</h5>
                                    <div class="small text-muted">{{ \Carbon\Carbon::parse($absen->tanggal)->format('d F Y') }}</div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <small class="text-muted d-block">Status</small>
                                    @if ($absen->status == 'sakit')
                                        <span class="badge bg-danger">Sakit</span>
                                    @else
                                        <span class="badge bg-info text-dark">Izin</span>
                                    @endif
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">Keterangan</small>
                                    <div class="bg-light rounded p-3">{{ $absen->keterangan }}</div>
                                </div>
                                @if ($absen->dokumentasi)
                                    <div>
                                        <small class="text-muted d-block mb-1">Dokumentasi</small>
                                        <a href="{{ $absen->dokumentasi }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-link me-1"></i> Buka Dokumentasi
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-user-clock fa-2x mb-2 d-block"></i>
                    Belum ada absensi.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
