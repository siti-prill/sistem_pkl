@extends('layouts.app')

@section('title', 'Monitoring PKL')
@section('page-title', 'Monitoring PKL')
@section('page-subtitle', 'Pantau aktivitas siswa bimbingan')

@section('content')
<div class="animate-fadeIn">
    <div class="mb-4">
        <h4 class="fw-bold mb-1"><i class="fas fa-eye text-primary me-2"></i>Monitoring PKL</h4>
        <p class="text-muted mb-0">Pantau aktivitas siswa bimbingan</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Total Siswa Bimbingan</div>
                        <div class="fs-3 fw-bold">{{ $totalSiswa }}</div>
                    </div>
                    <div class="text-primary fs-4"><i class="fas fa-users"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Jurnal Hari Ini</div>
                        <div class="fs-3 fw-bold">{{ $totalJurnalHariIni }}</div>
                    </div>
                    <div class="text-success fs-4"><i class="fas fa-book"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Belum Jurnal Hari Ini</div>
                        <div class="fs-3 fw-bold text-danger">{{ $siswaBelumJurnal->count() }}</div>
                    </div>
                    <div class="text-danger fs-4"><i class="fas fa-exclamation-triangle"></i></div>
                </div>
            </div>
        </div>
    </div>

    @if ($siswaBelumJurnal->count() > 0)
        <div class="alert alert-danger">
            <h6 class="fw-semibold mb-2"><i class="fas fa-bell me-2"></i>Siswa Belum Mengisi Jurnal Hari Ini</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($siswaBelumJurnal as $item)
                    <span class="badge bg-light text-danger border border-danger-subtle">{{ $item->siswa->nama_siswa ?? '-' }}</span>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('guru.monitoring.index') }}" class="row g-2 align-items-end">
                <div class="col-md-8">
                    <label class="form-label">Cari Siswa</label>
                    <input type="text" name="search" value="{{ is_array(request('search')) ? '' : request('search') }}"
                        placeholder="Cari nama siswa..." class="form-control">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="fas fa-search me-2"></i>Cari</button>
                    @if (request('search'))
                        <a href="{{ route('guru.monitoring.index') }}" class="btn btn-outline-secondary"><i class="fas fa-times"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold"><i class="fas fa-users me-2 text-primary"></i>Siswa Bimbingan</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Industri</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($penempatans as $index => $penempatan)
                            <tr>
                                <td>{{ $penempatans->firstItem() + $index }}</td>
                                <td>{{ $penempatan->siswa->nis ?? '-' }}</td>
                                <td class="fw-semibold">{{ $penempatan->siswa->nama_siswa ?? '-' }}</td>
                                <td>{{ $penempatan->industri->nama_perusahaan ?? '-' }}</td>
                                <td>
                                    @if ($penempatan->status == 'aktif')
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">{{ ucfirst($penempatan->status) }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('guru.monitoring.show', $penempatan->id) }}" class="btn btn-info btn-sm">
                                        <i class="fas fa-eye me-1"></i> Lihat
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                    Tidak ada siswa bimbingan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($penempatans->hasPages())
            <div class="card-footer">{{ $penempatans->withQueryString()->links() }}</div>
        @endif
    </div>

    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold"><i class="fas fa-book-open me-2 text-primary"></i>Jurnal Harian Terbaru (Submitted)</h5>
        </div>
        <div class="card-body">
            @php $hasJurnal = false; @endphp
            <div class="row g-3">
                @foreach ($penempatans as $penempatan)
                    @forelse($penempatan->jurnalHarian?->where('status', 'submitted')->take(5) ?? [] as $jurnal)
                        @php $hasJurnal = true; @endphp
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-semibold">{{ \Carbon\Carbon::parse($jurnal->tanggal)->format('d F Y') }}</div>
                                        <div class="small text-muted">
                                            Hari ke-{{ \Carbon\Carbon::parse($penempatan->tanggal_mulai)->diffInDays(\Carbon\Carbon::parse($jurnal->tanggal)) + 1 }}
                                            &middot; {{ $penempatan->siswa->nama_siswa ?? '-' }}
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-jurnal-{{ $jurnal->id }}">
                                        <i class="fas fa-eye me-1"></i> Detail
                                    </button>
                                </div>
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

                                        <div>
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
                                                <p class="text-muted mb-0">Belum ada komentar.</p>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                    @endforelse
                @endforeach
            </div>
            @if (!$hasJurnal)
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-book-open fa-2x mb-2 d-block"></i>
                    Belum ada jurnal submitted.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
