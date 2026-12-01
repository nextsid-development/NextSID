<a class="nextsid-auth-brand" href="{{ $homePath }}" aria-label="Kembali ke {{ $village['name'] }}">
    @if (! empty($village['logo_path']))
        <img class="nextsid-auth-logo" src="{{ app(\App\Services\PublicWebpImages::class)->url($village['logo_path']) }}" alt="Lambang {{ $village['name'] }}">
    @else
        <img class="nextsid-auth-logo" src="{{ asset('branding/nextsid-badge.webp') }}" alt="Logo NextSID">
    @endif
    <span class="nextsid-auth-brand-copy">
        <strong>{{ $village['name'] }}</strong>
        <small>NextSID · Sistem Informasi Desa</small>
    </span>
</a>
