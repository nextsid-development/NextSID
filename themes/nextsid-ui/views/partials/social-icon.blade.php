@php
    $socialPlatform = \Illuminate\Support\Str::lower((string) ($socialLink->platform ?: $socialLink->name));
@endphp
@if (str_contains($socialPlatform, 'facebook'))
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 8h3V4h-3a5 5 0 0 0-5 5v2H6v4h3v5h4v-5h3l1-4h-4V9a1 1 0 0 1 1-1z"/></svg>
@elseif (str_contains($socialPlatform, 'instagram'))
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/></svg>
@elseif (str_contains($socialPlatform, 'youtube'))
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="4"/><path d="m10 9 5 3-5 3z"/></svg>
@elseif (str_contains($socialPlatform, 'whatsapp'))
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11.5a8 8 0 0 1-11.8 7L4 20l1.5-4A8 8 0 1 1 20 11.5z"/><path d="M9 9c.4 2 2 3.6 4 4l1-1 2 1c-.2 1.5-1.5 2-3 1.5-2.5-.8-4.7-3-5.5-5.5C7 7.5 7.5 6.2 9 6l1 2z"/></svg>
@elseif (str_contains($socialPlatform, 'telegram'))
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 3-7.5 18-3.5-7-7-3.5z"/><path d="M10 14 21 3"/></svg>
@elseif (str_contains($socialPlatform, 'twitter') || $socialPlatform === 'x')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 4 16 16M20 4 4 20"/><path d="M4 4h5l11 16h-5z"/></svg>
@elseif (str_contains($socialPlatform, 'tiktok'))
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4v11.5a4.5 4.5 0 1 1-4-4.47"/><path d="M14 4c.5 3 2.5 5 5 5"/></svg>
@elseif (str_contains($socialPlatform, 'threads'))
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 10.5c-.5-4.1-2.7-6.5-6.3-6.5-4.3 0-6.8 3.1-6.8 8s2.5 8 6.8 8c3.1 0 5.2-1.8 5.2-4.4 0-2.3-1.7-3.6-4.4-3.6-2.2 0-3.7.9-3.7 2.5 0 1.1.8 1.9 2.1 1.9 1.6 0 2.7-1.1 2.7-2.8 0-2.7-1.6-4.8-4.5-4.8"/></svg>
@elseif (str_contains($socialPlatform, 'linkedin'))
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 10v7M8 7h.01M12 17v-4a3 3 0 0 1 6 0v4M12 10v7"/></svg>
@else
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a15 15 0 0 1 0 18"/><path d="M12 3a15 15 0 0 0 0 18"/></svg>
@endif
