<div class="mx-auto grid max-w-[1320px] grid-cols-3 gap-10 px-4 py-6">
    @foreach ($item->kids as $group)
        <div>
            @include('partials.menu.head', ['group' => $group])
            <ul class="mt-6">
                @foreach ($group->kids as $link)
                    <li class="border-b border-white/30 last:border-0">
                        <a href="{{ $link->url }}"{!! $link->targetAttrs() !!} class="group flex items-center gap-7 py-3">
                            @if ($link->image)
                                <x-img :src="$link->image" class="h-[50px] w-[88px] rounded-md object-cover" />
                            @else
                                <span class="grid h-[50px] w-7 shrink-0 place-items-center text-orange"><x-icon :name="$link->icon ?? 'user'" class="size-8" /></span>
                            @endif
                            <span class="min-w-0">
                                <span class="block font-display font-semibold group-hover:text-orange">{{ $link->label }}</span>
                                <span class="block text-xs">{{ $link->description }}</span>
                            </span>
                            <x-icon name="chevron-right" class="ml-auto size-4 text-orange" />
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($group->url)
                <a href="{{ $group->url }}" class="mt-2 inline-block font-mono text-sm font-bold uppercase text-orange">View all {{ ['Signature Collections' => 'collections', 'By Traveler' => 'traveler types', 'Popular Trains' => 'trains'][$group->label] ?? '' }} &rarr;</a>
            @endif
        </div>
    @endforeach
</div>
