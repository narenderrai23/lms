{{--
    One sidebar entry, rendered to whatever depth the menu tree goes.

    SmartHR styles each level differently — only the top level carries an icon
    and a <span> label, a nested parent needs submenu-two / submenu-three plus
    an "inside-submenu" arrow, and every nested link is bare text so the theme's
    own left rail and active marker line up. The level therefore travels down as
    $depth rather than being guessed from the markup.

    @var array $item   A node from App\Support\SidebarMenu, already filtered.
    @var int   $depth  0 for a top-level entry, +1 for each nesting level.
--}}
@php
    use App\Support\SidebarMenu;

    $children = $item['submenu'] ?? [];

    // Active for a parent means "the current page lives somewhere under me",
    // which is also what decides whether it starts open.
    $active = SidebarMenu::isActive(...SidebarMenu::activeTree($item));

    $label = __($item['title']);
@endphp

@if ($children)
    <li class="submenu{{ $depth >= 1 ? ' submenu-two' : '' }}{{ $depth >= 2 ? ' submenu-three' : '' }}">
        <a href="javascript:void(0);"@if ($active) class="subdrop active"@endif>
            @if ($depth === 0)
                <i class="{{ SidebarMenu::icon($item['icon'] ?? null) }}"></i>
                <span>{{ $label }}</span>
            @else
                {{ $label }}
            @endif
            <span class="menu-arrow{{ $depth >= 1 ? ' inside-submenu' : '' }}{{ $depth >= 2 ? ' inside-submenu-two' : '' }}"></span>
        </a>
        {{-- Blade only sees a directive when it does not follow a word character, hence the space. --}}
        <ul @if ($active)style="display: block;"@endif>
            @foreach ($children as $child)
                @include('backend.includes.sidebar_menu_item', ['item' => $child, 'depth' => $depth + 1])
            @endforeach
        </ul>
    </li>
@else
    @php
        $href = route($item['route']);

        if (! empty($item['fragment'])) {
            $href .= '#' . $item['fragment'];
        }
    @endphp
    <li>
        <a href="{{ $href }}"@if ($active) class="active"@endif>
            @if ($depth === 0)
                <i class="{{ SidebarMenu::icon($item['icon'] ?? null) }}"></i>
                <span>{{ $label }}</span>
            @else
                {{ $label }}
            @endif
        </a>
    </li>
@endif
