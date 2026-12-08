@extends('admin.layout')
@section('title', 'Page content')
@section('content')
    <h1 class="mb-1 text-2xl font-bold text-navy">Page content</h1>
    <p class="mb-4 text-sm"><a class="text-blue underline" href="{{ $row->path }}" target="_blank">{{ $row->path }}</a> · The first block is the picture banner at the top.</p>
    <form method="post" action="{{ route('admin.blocks.update', $row) }}" class="space-y-4">
        @csrf @method('put')
        @foreach ([...$blocks, []] as $i => $block)
            <fieldset class="adm-card space-y-2">
                <legend class="font-bold text-navy">{{ $block ? 'Block '.($i + 1) : 'New block' }}</legend>
                <div class="grid gap-2 md:grid-cols-2">
                    @foreach (['eyebrow' => 'Small heading', 'title' => 'Heading', 'subtitle' => 'Subheading', 'bg' => 'Picture path'] as $key => $label)
                        <label class="adm-label">{{ $label }}<input class="adm-input" name="blocks[{{ $i }}][{{ $key }}]" value="{{ $block[$key] ?? '' }}"></label>
                    @endforeach
                </div>
                <label class="adm-label">Text (HTML)<textarea class="adm-input font-mono !text-xs" rows="4" name="blocks[{{ $i }}][html]">{{ $block['html'] ?? '' }}</textarea></label>
                <label class="adm-label">Bullet points (one per line)<textarea class="adm-input" rows="2" name="blocks[{{ $i }}][bullets]">{{ implode("\n", $block['bullets'] ?? []) }}</textarea></label>
                @if ($block['cards'] ?? [])
                    <p class="adm-label">Cards (clear a title to remove one)</p>
                    @foreach ($block['cards'] as $j => $card)
                        <div class="grid gap-2 md:grid-cols-4">
                            @foreach (['title', 'text', 'image', 'url'] as $key)<input class="adm-input" name="blocks[{{ $i }}][cards][{{ $j }}][{{ $key }}]" value="{{ $card[$key] ?? '' }}" aria-label="Card {{ $key }}" placeholder="{{ $key }}">@endforeach
                        </div>
                    @endforeach
                @endif
                @foreach ([...($block['faqs'] ?? []), []] as $j => $faq)
                    <div class="grid gap-2 md:grid-cols-[1fr_2fr]">
                        <input class="adm-input" name="blocks[{{ $i }}][faqs][{{ $j }}][q]" value="{{ $faq['q'] ?? '' }}" placeholder="Question" aria-label="Question">
                        <textarea class="adm-input" rows="2" name="blocks[{{ $i }}][faqs][{{ $j }}][a]" placeholder="Answer (HTML)" aria-label="Answer">{{ $faq['a'] ?? '' }}</textarea>
                    </div>
                @endforeach
                @if ($block)<label class="flex items-center gap-2 text-sm text-red-700"><input type="checkbox" name="blocks[{{ $i }}][remove]" value="1"> Remove this block</label>@endif
            </fieldset>
        @endforeach
        <button class="adm-btn">Save page content</button>
    </form>
@endsection
