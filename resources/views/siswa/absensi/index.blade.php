@extends('layouts.app')

@section('title', 'Absensi Harian')
@section('page-title', 'Absensi PKL')
@section('page-subtitle', 'Riwayat sakit dan izin')

@section('content')
    <div class="animate-fadeIn">
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark">
                    <i class="fas fa-user-clock me-2 text-warning"></i> Absensi Harian PKL
                </h2>
                <p class="text-muted">Catat sakit atau izin selama PKL</p>
            </div>
            <a href="{{ route('siswa.absensi.create') }}" class="btn btn-warning">
                <i class="fas fa-plus me-2"></i> Buat Absensi
            </a>
        </div>

        @forelse($absens as $absen)
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-alt me-2 text-primary"></i>
                                {{ \Carbon\Carbon::parse($absen->tanggal)->format('d F Y') }}
                                @if ($absen->status == 'sakit')
                                    <span class="badge bg-danger ms-2">Sakit</span>
                                @else
                                    <span class="badge bg-info text-dark ms-2">Izin</span>
                                @endif
                            </h5>
                            <p class="text-muted mb-0 mt-1">{{ $absen->keterangan }}</p>
                        </div>
                        <div class="d-flex gap-2 mt-2 mt-sm-0">
                            <a href="{{ route('siswa.absensi.edit', $absen) }}" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('siswa.absensi.destroy', $absen) }}" method="POST"
                                class="d-inline" onsubmit="return confirm('Hapus absensi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-user-clock text-muted display-1 mb-3"></i>
                    <h5>Belum Ada Absensi</h5>
                    <p class="text-muted">Catat sakit atau izin Anda sekarang</p>
                    <a href="{{ route('siswa.absensi.create') }}" class="btn btn-warning">
                        <i class="fas fa-plus me-2"></i> Buat Absensi Pertama
                    </a>
                </div>
            </div>
        @endforelse

        <div class="mt-3">
            {{ $absens->links() }}
        </div>
    </div>
@endsection