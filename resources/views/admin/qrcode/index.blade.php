@extends('layouts.admin')

@section('title', 'QR Code')
@section('heading', 'QR Code')

@section('content')
    <div class="row g-3">
        <div class="col-lg-6">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Buat QR Code</h2></div>
                <form data-qr-generator>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label required" for="qr-content">Isi kode</label>
                            <textarea class="form-control" id="qr-content" name="content" rows="5" maxlength="300" required></textarea>
                            <div class="form-hint">Isi maksimal 300 karakter. Data diproses di browser dan tidak dikirim ke server.</div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="qr-size">Ukuran gambar</label>
                                <select class="form-select" id="qr-size" name="size">
                                    <option value="150">150 × 150 px</option>
                                    <option value="200" selected>200 × 200 px</option>
                                    <option value="250">250 × 250 px</option>
                                    <option value="300">300 × 300 px</option>
                                    <option value="400">400 × 400 px</option>
                                </select>
                            </div>
                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="qr-color">Warna kode</label>
                                <input class="form-control form-control-color w-100" id="qr-color" name="color" type="color" value="#000000">
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary" type="submit">Buat QR Code</button>
                            <button class="btn btn-outline-secondary" type="reset">Kosongkan</button>
                        </div>
                        <p class="form-hint mt-3 mb-0">Pemindaian kamera dan sisipan logo belum tersedia. Gunakan warna gelap agar mudah dipindai.</p>
                    </div>
                </form>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-header"><h2 class="card-title">Hasil QR Code</h2></div>
                <div class="card-body d-flex flex-column align-items-center justify-content-center text-center">
                    <p class="text-secondary" data-qr-status role="status" aria-live="polite">Masukkan isi kode, lalu pilih Buat QR Code.</p>
                    <canvas class="img-fluid border rounded p-2" data-qr-canvas width="200" height="200" aria-label="Hasil QR Code" hidden></canvas>
                    <a class="btn btn-outline-primary mt-3" data-qr-download download="nextsid-qrcode.png" hidden>Unduh PNG</a>
                </div>
            </section>
        </div>
    </div>
@endsection
