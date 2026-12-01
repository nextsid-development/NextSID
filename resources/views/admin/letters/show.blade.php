@extends('layouts.admin')

@section('title', 'Surat '.$letter->letter_number)
@section('heading', 'Detail surat')

@section('content')
    <style>
        .letter-print { background: #fff; color: #111; }
        .letter-content { white-space: pre-line; }
        @media print {
            body * { visibility: hidden !important; }
            .letter-print, .letter-print * { visibility: visible !important; }
            .letter-print { position: absolute; inset: 0; width: 100%; margin: 0 !important; border: 0 !important; box-shadow: none !important; }
        }
    </style>

    @if (session('status'))
        <div class="alert alert-success d-print-none" role="status">{{ session('status') }}</div>
    @endif
    @error('status')
        <div class="alert alert-danger d-print-none" role="alert">{{ $message }}</div>
    @enderror
    @error('letter')
        <div class="alert alert-danger d-print-none" role="alert">{{ $message }}</div>
    @enderror

    <div class="row row-cards">
        <div class="col-lg-4 d-print-none">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Status surat</h2>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>Nomor:</strong> {{ $letter->letter_number }}</p>
                    <p class="mb-1"><strong>Status:</strong>
                        @switch($letter->status)
                            @case('draft') Draf @break
                            @case('issued') Terbit @break
                            @case('cancelled') Dibatalkan @break
                        @endswitch
                    </p>
                    <p class="mb-0"><strong>Dibuat oleh:</strong> {{ $letter->creator?->name ?? 'Tidak tersedia' }}</p>
                    @if ($letter->issued_at)
                        <p class="mt-2 mb-0"><strong>Diterbitkan:</strong> {{ $letter->issued_at->format('d-m-Y H:i') }} oleh {{ $letter->issuer?->name ?? 'Tidak tersedia' }}</p>
                    @endif
                    @if ($letter->status === 'cancelled')
                        <div class="alert alert-danger mt-3 mb-0">
                            <strong>Alasan pembatalan</strong>
                            <p class="mb-1">{{ $letter->cancellation_reason }}</p>
                            <small>{{ $letter->cancelled_at?->format('d-m-Y H:i') }} · {{ $letter->canceller?->name ?? 'Tidak tersedia' }}</small>
                        </div>
                    @endif
                </div>
                <div class="card-footer d-grid gap-2">
                    @if ($letter->status === 'draft')
                        <a class="btn btn-outline-secondary" href="{{ $adminPath }}/surat/{{ $letter->id }}/edit">Ubah draf</a>
                        <form method="POST" action="{{ $adminPath }}/surat/{{ $letter->id }}/status">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="issued">
                            <button class="btn btn-primary w-100" type="submit">Terbitkan surat</button>
                        </form>
                    @endif
                    @if ($letter->status !== 'cancelled')
                        <form method="POST" action="{{ $adminPath }}/surat/{{ $letter->id }}/status">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="cancelled">
                            <label class="form-label" for="cancellation_reason">Alasan pembatalan</label>
                            <textarea class="form-control mb-2 @error('cancellation_reason') is-invalid @enderror" id="cancellation_reason" name="cancellation_reason" rows="2" maxlength="2000" required>{{ old('cancellation_reason') }}</textarea>
                            @error('cancellation_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <button class="btn btn-outline-danger w-100" type="submit">Batalkan surat</button>
                        </form>
                    @endif
                    @if ($letter->status === 'issued')
                        <button class="btn btn-outline-primary" type="button" onclick="window.print()">Cetak surat</button>
                    @endif
                    <a class="btn btn-link" href="{{ $adminPath }}/surat">Kembali ke arsip</a>
                </div>
            </section>
        </div>

        <div class="col-lg-8">
            <article class="card letter-print">
                <div class="card-body p-4 p-md-5">
                    <header class="text-center border-bottom border-dark pb-3 mb-4">
                        @if ($letter->format?->logo_source === 'garuda' && $letter->format->garuda_logo_path)
                            <img src="{{ asset('storage/'.$letter->format->garuda_logo_path) }}" alt="Lambang Garuda" style="max-width:90px;max-height:90px;object-fit:contain">
                        @elseif ($letter->format?->logo_source === 'village' && ! empty($village['logo_path']))
                            <img src="{{ asset('storage/'.$village['logo_path']) }}" alt="Logo desa" style="max-width:90px;max-height:90px;object-fit:contain">
                        @endif
                        <h2 class="mb-1">{{ strtoupper($village['name']) }}</h2>
                        @if (! empty($village['district']) || ! empty($village['regency']))
                            <div>{{ collect([$village['district'] ?? null, $village['regency'] ?? null])->filter()->join(' · ') }}</div>
                        @endif
                    </header>

                    <div class="text-center mb-4">
                        <h3 class="text-decoration-underline mb-1">{{ strtoupper($letter->letter_type) }}</h3>
                        <div>Nomor: {{ $letter->letter_number }}</div>
                    </div>

                    @if ($letter->format)
                        <div class="letter-content mb-5">{!! $letter->body !!}</div>
                    @else
                        <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
                        <table class="table table-borderless w-auto mb-4">
                            <tbody>
                                <tr><th class="ps-0">Nama</th><td>{{ $letter->resident?->name ?? $letter->recipient_name }}</td></tr>
                                <tr><th class="ps-0">NIK</th><td>{{ $letter->resident?->nik ?? '—' }}</td></tr>
                                <tr><th class="ps-0">Alamat</th><td>{{ $letter->resident?->address ?: ($letter->recipient_address ?: '—') }}</td></tr>
                            </tbody>
                        </table>

                        <p>Surat ini dibuat untuk keperluan: <strong>{{ $letter->subject }}</strong>.</p>
                        <div class="letter-content mb-5">{{ $letter->body }}</div>
                        <p>Demikian surat ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>
                    @endif

                    <div class="row justify-content-end mt-5">
                        <div class="col-7 col-md-5 text-center">
                            <p>{{ $village['name'] }}, {{ $letter->letter_date->format('d-m-Y') }}</p>
                            <p class="mb-5">{{ $letter->template_values['jabatan_penandatangan'] ?? 'Kepala Desa' }}</p>
                            <p class="mb-0"><strong>{{ $village['head_name'] ?? '' }}</strong></p>
                            <p class="mb-0"><strong>____________________________</strong></p>
                        </div>
                    </div>
                    @if ($letter->status !== 'issued')
                        <div class="alert alert-warning mt-4 mb-0 d-print-none">
                            Pratinjau ini belum berstatus terbit dan tidak dapat dicetak sebagai surat resmi.
                        </div>
                    @endif
                </div>
            </article>
        </div>
    </div>
@endsection
