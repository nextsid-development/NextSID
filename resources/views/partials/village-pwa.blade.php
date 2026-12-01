@php
    $villageHomePath = request()->attributes->get('village_home_path') ?: '/';
    $villageIcon = ! empty($village['logo_path'])
        ? app(\App\Services\PublicWebpImages::class)->url($village['logo_path'])
        : asset('branding/nextsid-badge.webp');
    $villageAppIcon = route('village.icon', ['village' => $village['slug'], 'size' => 192], false);
@endphp
<meta name="theme-color" content="#206bc4">
<meta name="nextsid-app-path" content="{{ $villageHomePath }}">
<link rel="manifest" href="{{ route('village.manifest', ['village' => $village['slug']], false) }}">
<link rel="icon" href="{{ $villageIcon }}">
<link rel="apple-touch-icon" href="{{ $villageAppIcon }}">
