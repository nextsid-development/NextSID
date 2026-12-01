<div class="captcha-challenge mb-3">
    <label class="form-label" for="captcha_answer">Verifikasi keamanan</label>
    <p class="captcha-question" id="captcha-question" data-captcha-question>{{ $captcha['question'] }}</p>
    <input type="hidden" name="captcha_token" value="{{ $captcha['token'] }}">
    <input
        class="form-control @error('captcha_answer') is-invalid @enderror"
        id="captcha_answer"
        name="captcha_answer"
        type="text"
        inputmode="numeric"
        autocomplete="off"
        aria-describedby="captcha-help"
        required
    >
    <small class="form-hint" id="captcha-help">Jawab soal penjumlahan sederhana untuk memastikan formulir tidak dikirim otomatis.</small>
    @error('captcha_answer')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
