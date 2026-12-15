@extends('layouts.app')

@section('title', 'Edit Jurnal')
@section('page-title', 'Edit Jurnal')
@section('page-subtitle', 'Perbarui jurnal harian PKL')

@section('content')
<div class="animate-fadeIn">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('siswa.jurnal.index') }}" class="btn btn-outline-secondary me-3">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0"><i class="fas fa-edit text-warning me-2"></i>Edit Jurnal</h4>
            <p class="text-muted mb-0">Perbarui aktivitas jurnal harian Anda</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('siswa.jurnal.update', $jurnal) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" value="{{ old('tanggal', $jurnal->tanggal) }}"
                            class="form-control @error('tanggal') is-invalid @enderror" required>
                        @error('tanggal')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <input type="text" class="form-control" value="{{ $jurnal->status === 'submitted' ? 'Submitted' : 'Draft' }}" disabled>
                        <small class="text-muted">Status tidak dapat diubah dari halaman edit.</small>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label">Aktivitas Hari Ini <span class="text-danger">*</span></label>
                        <textarea name="aktivitas" rows="6" class="form-control @error('aktivitas') is-invalid @enderror"
                            placeholder="Deskripsikan aktivitas yang dikerjakan hari ini..." required>{{ old('aktivitas', $jurnal->aktivitas) }}</textarea>
                        @error('aktivitas')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label">Dokumentasi (Foto)</label>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <a href="https://drive.google.com/drive/folders/1NNcfDI_HAIdtC5u6ygsvdjpO1U1_GTLA"
                                target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-cloud-upload-alt me-2"></i> Upload Foto ke Google Drive
                            </a>
                            <small class="text-muted">Upload foto, lalu tempel link berbagi di bawah.</small>
                        </div>

                        @if ($jurnal->dokumentasi)
                            @php $isUrl = \Illuminate\Support\Str::startsWith($jurnal->dokumentasi, ['http://', 'https://']); @endphp
                            <div class="mb-2">
                                @if ($isUrl)
                                    <a href="{{ $jurnal->dokumentasi }}" target="_blank" rel="noopener" class="small">
                                        <i class="fas fa-external-link-alt me-1"></i> Lihat dokumentasi saat ini
                                    </a>
                                @else
                                    <img src="{{ route('jurnal.dokumentasi', $jurnal) }}" alt="Dokumentasi" class="img-fluid rounded mb-2" style="max-height: 280px;">
                                @endif
                            </div>
                        @endif

                        <input type="url" name="dokumentasi" value="{{ old('dokumentasi', $jurnal->dokumentasi) }}"
                            placeholder="Tempel link berbagi foto Google Drive di sini (https://...)"
                            class="form-control @error('dokumentasi') is-invalid @enderror">
                        <small class="text-muted">Kosongkan untuk menghapus dokumentasi.</small>
                        @error('dokumentasi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i> Update
                            </button>
                            <a href="{{ route('siswa.jurnal.index') }}" class="btn btn-danger">
                                <i class="fas fa-times me-2"></i> Batal
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
