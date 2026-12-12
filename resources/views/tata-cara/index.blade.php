@extends('layouts.app')

@section('title', 'Tata Cara Pengerjaan Laporan')
@section('page-title', 'Tata Cara Pengerjaan Laporan')
@section('page-subtitle', 'Panduan & file pendukung dari admin')

@section('content')
    <div class="container-fluid">

        {{-- ============ FORM TAMBAH — CUMA ADMIN ============ --}}
        @if (auth()->user()?->role === 'admin')
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Tambah File Tata Cara</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        1. Upload file di Google Drive Anda<br>
                        2. Klik kanan file → <b>Share</b> → <b>Anyone with the link</b> → <b>Copy link</b><br>
                        3. Paste link-nya di form bawah ini
                    </p>

                    <form action="{{ route('tata-cara.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Nama File</label>
                            <input type="text" name="nama_file" class="form-control @error('nama_file') is-invalid @enderror"
                                   placeholder="Contoh: Panduan Penulisan Laporan PKL" value="{{ old('nama_file') }}" required>
                            @error('nama_file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Link Google Drive</label>
                            <input type="url" name="link_drive" class="form-control @error('link_drive') is-invalid @enderror"
                                   placeholder="https://drive.google.com/..." value="{{ old('link_drive') }}" required>
                            @error('link_drive')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- ============ LIST — SEMUA BISA LIHAT ============ --}}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>Daftar File Tata Cara</h5>
            </div>
            <div class="card-body">
                @forelse ($tataCaras as $t)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-3">
                        <div>
                            <b>{{ $t->nama_file }}</b><br>
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                {{ $t->created_at->format('d M Y, H:i') }}
                            </small>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ $t->link_drive }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">
                                <i class="fas fa-download me-1"></i> Lihat
                            </a>

                            @if (auth()->user()?->role === 'admin')
                                <form action="{{ route('tata-cara.destroy', $t->id) }}" method="POST"
                                      onsubmit="return confirm('Yakin mau hapus file ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash me-1"></i> Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-inbox fa-3x mb-3"></i>
                        <p class="mb-0">Belum ada file tata cara. Admin belum upload.</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
@endsection