{{-- Mega menu made in the page builder: rows of columns holding widgets. Stacks on phones. --}}
@php
    $mobile = $mobile ?? false;
    $spans = [1 => 'xl:col-span-1', 2 => 'xl:col-span-2', 3 => 'xl:col-span-3', 4 => 'xl:col-span-4', 5 => 'xl:col-span-5', 6 => 'xl:col-span-6', 7 => 'xl:col-span-7', 8 => 'xl:col-span-8', 9 => 'xl:col-span-9', 10 => 'xl:col-span-10', 11 => 'xl:col-span-11', 12 => 'xl:col-span-12'];
@endphp
<div @class(['mx-auto max-w-[1320px] space-y-6', 'px-4 py-6 xl:py-8' => ! $mobile])>
    @foreach ($item->builder['rows'] ?? [] as $row)
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 xl:gap-10">
            @foreach ($row['cols'] as $col)
                <div class="min-w-0 space-y-4 {{ $spans[$col['span']] ?? 'xl:col-span-12' }}">
                    @foreach ($col['widgets'] as $widget)
                        @include('partials.menu.widget', ['w' => $widget, 'menuItem' => $item])
                    @endforeach
                </div>
            @endforeach
        </div>
    @endforeach
</div>
