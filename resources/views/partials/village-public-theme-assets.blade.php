@vite(['resources/css/public.css', 'resources/js/app.js'])
@php
    $villageSlug = (string) data_get(request()->attributes->get('village'), 'slug');
    $activeVillageTheme = \Illuminate\Support\Facades\Schema::hasTable('village_themes')
        ? \App\Models\VillageTheme::query()->where('is_active', true)->first()
        : null;
    $activeThemeCss = (string) data_get($activeVillageTheme?->manifest, 'assets.css', '');
    $themePath = (string) ($activeVillageTheme?->path ?? '');
    $safeThemeCss = preg_match('/\A[a-zA-Z0-9_-]+(?:\/[a-zA-Z0-9_-]+)*\.css\z/', $activeThemeCss) === 1;
    $themePathPattern = '#\Avillages/'.preg_quote($villageSlug, '#').'/themes/[a-z0-9]+(?:-[a-z0-9]+)*\z#';
    $safeThemePath = preg_match($themePathPattern, $themePath) === 1;
    $themeCssExists = $safeThemePath && $safeThemeCss
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($themePath.'/'.$activeThemeCss);
    $usesCoreTheme = ! $activeVillageTheme
        || $activeVillageTheme->is_system
        || ! $themeCssExists;
@endphp
@if ($usesCoreTheme)
    @vite('themes/nextsid-ui/theme.css')
@else
    <link rel="stylesheet" href="{{ asset('storage/'.$themePath.'/'.ltrim($activeThemeCss, '/')) }}">
@endif
