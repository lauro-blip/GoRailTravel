<div class="flex items-center gap-4">
    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-orange/25 text-orange"><x-icon :name="$group->icon ?? 'compass'" class="size-6" /></span>
    <div>
        <p class="font-mono text-xl font-bold">{{ $group->label }}</p>
        <p class="text-sm">{{ $group->description }}</p>
    </div>
</div>
