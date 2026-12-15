@extends('layouts.app')

@section('title', 'Detail Jurnal')
@section('page-title', 'Detail Jurnal')
@section('page-subtitle', 'Lihat detail aktivitas jurnal harian')

@section('content')
<div class="animate-fadeIn">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('siswa.jurnal.index') }}" class="btn btn-outline-secondary me-3">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0"><i class="fas fa-book text-primary me-2"></i>Detail Jurnal</h4>
            <p class="text-muted mb-0">Informasi jurnal harian PKL</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <small class="text-muted d-block">Tanggal</small>
                    <h5 class="fw-semibold mb-0">{{ \Carbon\Carbon::parse($jurnal->tanggal)->format('d F Y') }}</h5>
                </div>
                <div>
                    @if ($jurnal->status == 'submitted')
                        <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Submitted</span>
                    @else
                        <span class="badge bg-warning text-dark"><i class="fas fa-pencil-alt me-1"></i> Draft</span>
                    @endif
                </div>
            </div>

            <div class="border-top pt-3 mb-3">
                <small class="text-muted d-block mb-2">Aktivitas</small>
                <p class="mb-0" style="white-space: pre-line;">{{ $jurnal->aktivitas }}</p>
            </div>

            @if ($jurnal->dokumentasi)
                @php
                    $isUrl = \Illuminate\Support\Str::startsWith($jurnal->dokumentasi, ['http://', 'https://']);
                @endphp
                <div class="border-top pt-3 mb-3">
                    <small class="text-muted d-block mb-2">Dokumentasi</small>
                    @if ($isUrl)
                        <a href="{{ $jurnal->dokumentasi }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                            <i class="fab fa-google-drive me-1"></i> Buka Dokumentasi Google Drive
                        </a>
                        <div class="mt-2 small text-muted text-break">
                            <a href="{{ $jurnal->dokumentasi }}" target="_blank" rel="noopener">{{ $jurnal->dokumentasi }}</a>
                        </div>
                    @else
                        <img src="{{ route('jurnal.dokumentasi', $jurnal) }}" alt="Dokumentasi" class="img-fluid rounded" style="max-height: 380px;">
                    @endif
                </div>
            @endif

            @if ($jurnal->komentarJurnal->count() > 0)
                <div class="border-top pt-3 mb-3">
                    <small class="text-muted d-block mb-3">
                        <i class="fas fa-comments me-1"></i> Komentar Guru ({{ $jurnal->komentarJurnal->count() }})
                    </small>
                    @foreach ($jurnal->komentarJurnal as $komentar)
                        <div class="bg-light rounded p-3 mb-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <p class="fw-semibold mb-1">{{ $komentar->guru->nama_guru ?? 'Guru' }}</p>
                                <small class="text-muted">{{ $komentar->created_at->format('d/m/Y H:i') }}</small>
                            </div>
                            <p class="mb-0 text-muted">{{ $komentar->komentar }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                <a href="{{ route('siswa.jurnal.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i> Kembali
                </a>
                @if ($jurnal->status == 'draft')
                    <a href="{{ route('siswa.jurnal.edit', $jurnal) }}" class="btn btn-warning">
                        <i class="fas fa-edit me-2"></i> Edit
                    </a>
                    <form action="{{ route('siswa.jurnal.submit', $jurnal) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-success" onclick="return confirm('Submit jurnal ini?')">
                            <i class="fas fa-check me-2"></i> Submit
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
