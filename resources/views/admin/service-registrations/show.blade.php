@extends('layouts.admin')

@section('title', 'Periksa pendaftaran Layanan Mandiri')
@section('heading', 'Periksa pendaftaran')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <p><a href="{{ $adminPath }}/pendaftar-layanan-mandiri">← Kembali ke antrian</a></p>
    <div class="row row-cards">
        <div class="col-lg-5">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Identitas penduduk</h2></div>
                <dl class="card-body mb-0">
                    <dt class="text-secondary">Nama</dt><dd>{{ $account->resident->name }}</dd>
                    <dt class="text-secondary">NIK</dt><dd>{{ $account->resident->nik }}</dd>
                    <dt class="text-secondary">Tanggal lahir</dt><dd>{{ $account->resident->birth_date?->format('d-m-Y') ?? '—' }}</dd>
                    <dt class="text-secondary">Nomor KK</dt><dd>{{ $account->resident->family?->kk_number ?? '—' }}</dd>
                    <dt class="text-secondary">Email</dt><dd>{{ $account->email }}</dd>
                    <dt class="text-secondary">ID Telegram</dt><dd>{{ $account->telegram_id }}</dd>
                    <dt class="text-secondary">Status</dt><dd>{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$account->status] }}</dd>
                    <dt class="text-secondary">Didaftarkan</dt><dd>{{ $account->created_at->format('d-m-Y H:i') }}</dd>
                </dl>
            </section>
        </div>
        <div class="col-lg-7">
            <section class="card mb-3">
                <div class="card-header"><h2 class="card-title">Bukti pendaftaran</h2></div>
                <div class="card-body row g-3">
                    @foreach (['ktp' => 'KTP', 'kk' => 'Kartu keluarga', 'selfie' => 'Foto diri'] as $document => $label)
                        <div class="col-md-4">
                            <a href="{{ $adminPath }}/pendaftar-layanan-mandiri/{{ $account->id }}/dokumen/{{ $document }}" target="_blank" rel="noopener">
                                <img class="img-fluid rounded border mb-2" src="{{ $adminPath }}/pendaftar-layanan-mandiri/{{ $account->id }}/dokumen/{{ $document }}" alt="Bukti {{ $label }}" loading="lazy">
                            </a>
                            <div class="small text-secondary">{{ $label }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
            <section class="card">
                <div class="card-header"><h2 class="card-title">Keputusan pemeriksaan</h2></div>
                <form method="POST" action="{{ $adminPath }}/pendaftar-layanan-mandiri/{{ $account->id }}">
                    @csrf
                    @method('PATCH')
                    <div class="card-body">
                        <label class="form-label" for="review-note">Catatan pemeriksaan (opsional)</label>
                        <textarea class="form-control" id="review-note" name="review_note" rows="3" maxlength="2000">{{ old('review_note', $account->review_note) }}</textarea>
                        <div class="form-hint">Status akun tidak mengirim pemberitahuan otomatis. Hubungi warga melalui kontak yang dicantumkan.</div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <button class="btn btn-outline-danger" type="submit" name="status" value="rejected">Tolak pendaftaran</button>
                        <button class="btn btn-primary" type="submit" name="status" value="approved">Setujui akun</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
