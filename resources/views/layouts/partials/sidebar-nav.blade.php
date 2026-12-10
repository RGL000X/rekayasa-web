@foreach ($navGroups as $group)
    <section class="kost-nav-group" aria-labelledby="{{ $navId }}-{{ $loop->index }}">
        <h2 class="kost-nav-section" id="{{ $navId }}-{{ $loop->index }}">{{ $group['label'] }}</h2>
        <ul class="list-unstyled mb-0">
            @foreach ($group['items'] as $item)
                @php
                    $active = isset($item['active']) && request()->routeIs($item['active']);
                    $href = isset($item['route']) ? route($item['route']) : ($item['href'] ?? '#');
                @endphp
                <li>
                    <a href="{{ $href }}" class="kost-nav-link {{ $active ? 'active' : '' }}"
                        @if (! empty($item['modal']))
                            data-bs-toggle="modal" data-bs-target="#{{ $item['modal'] }}" aria-haspopup="dialog"
                        @endif
                        @if ($active) aria-current="page" @endif>
                        <i class="bi bi-{{ $item['icon'] }} kost-icon" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endforeach
