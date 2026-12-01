@foreach ($items as $entry)
    @php
        $menuItem = $entry['item'];
        $menuHref = $menuItem->link_type === 'external'
            ? $menuItem->url
            : ($menuItem->url ? $publicPath.'/'.ltrim($menuItem->url, '/') : ($publicPath ?: '/'));
    @endphp
    <li class="public-menu-item">
        @if ($entry['children'] === [])
            @if ($menuItem->link_type === 'none')
                <span class="dropdown-item">{{ $menuItem->title }}</span>
            @else
                <a class="dropdown-item" href="{{ $menuHref }}" @if ($menuItem->open_new_tab) target="_blank" rel="noopener noreferrer" @endif>{{ $menuItem->title }}</a>
            @endif
        @else
            <details class="public-menu-subgroup">
                <summary class="dropdown-item">{{ $menuItem->title }}</summary>
                <ul class="public-menu-subitems">
                    @if ($menuItem->link_type !== 'none')
                        <li><a class="dropdown-item" href="{{ $menuHref }}" @if ($menuItem->open_new_tab) target="_blank" rel="noopener noreferrer" @endif>Buka {{ $menuItem->title }}</a></li>
                    @endif
                    @include('partials.public-menu-items', ['items' => $entry['children'], 'publicPath' => $publicPath])
                </ul>
            </details>
        @endif
    </li>
@endforeach
