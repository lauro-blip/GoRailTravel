{{-- The hero quiz: seven questions one at a time, then the visitor's details. --}}
@php
    use App\Support\Enquiries;

    $mine = old('form_id') === 'quiz';
    $icons = '/images/site/quiz/';
    // answer key => [question, [stored answer => [shown text, picture]]]; no pictures means a drop-down.
    $steps = [
        'season' => [$question ?? 'Which season would you like to book your Rail Travel?',
            ['Spring' => ['Spring', 'spring.webp'], 'Summer' => ['Summer', 'summer.webp'], 'Autumn' => ['Autumn', 'autumn.webp'], 'Winter' => ['Winter', 'winter.webp']]],
        'travellers' => ['How many people are in your group?', null],
        'nights' => ['How many nights do you want to stay for?', null],
        'flights_booked' => ['Are your flights all set?', ['Yes' => ['Yes', 'yes.png'], 'No' => ['No', 'no.png']]],
        'budget' => ['Do you have a budget in mind for your trip?',
            ['1k pp' => ['1k pp', 'budget-1.png'], '2k pp' => ['2k pp', 'budget-2.png'], '3k pp' => ['3k pp', 'budget-3.png']]],
        'booking_likelihood' => ['What are the chances of you booking a Rail Travel with us?',
            array_combine(Enquiries::FIELDS['booking_likelihood'][1], array_map(fn ($text, $file) => [$text, $file], Enquiries::FIELDS['booking_likelihood'][1], ['sure.png', 'maybe.png', 'unsure.png']))],
        'age_range' => ['To make sure we suggest the best experiences for your group, which age range applies to most of your travellers?',
            array_combine(Enquiries::FIELDS['age_range'][1], array_map(fn ($age) => ['Age: '.$age, null], Enquiries::FIELDS['age_range'][1]))],
    ];
    $answers = [];
    foreach (array_keys($steps) as $key) {
        $answers[$key] = $mine ? (string) old($key) : '';
    }
    $last = count($steps) + 1;
@endphp
<div class="{{ $class ?? '' }} rounded-[5px] border-y-[10px] border-orange bg-white px-4 pb-8 pt-6 text-center text-ink {{ ($wide ?? false) ? 'md:px-12 md:pb-10' : 'md:px-8' }}"
     x-data="{ step: {{ $mine ? $last : 1 }}, answers: @js($answers), pick(key, value) { this.answers[key] = value; this.step++ } }">
    <x-enquiry-form form="instant" id="quiz" :context="$context ?? []" submit="Submit" :only="['departure_date', 'message']" :needed="['departure_date', 'message']" step-show="step === {{ $last }}">
        @foreach ($steps as $key => [$text, $choices])
            <fieldset x-show="step === {{ $loop->iteration }}" @if (! $loop->first || $mine) x-cloak @endif class="text-center">
                <legend class="mx-auto text-lg">{{ $text }}</legend>
                <input type="hidden" name="{{ $key }}" :value="answers.{{ $key }}">
                @if ($choices === null)
                    <select class="mx-auto mt-4 block w-full max-w-xs rounded-md border border-black/20 bg-white px-3 py-2.5" aria-label="{{ $text }}" x-model="answers.{{ $key }}" @change="if (answers.{{ $key }}) step++">
                        <option value="">Please select...</option>
                        @foreach (Enquiries::FIELDS[$key][1] as $choice)<option>{{ $choice }}</option>@endforeach
                    </select>
                    <button type="button" class="btn-primary mt-4" @click="step++" x-show="answers.{{ $key }}" x-cloak>Next</button>
                @else
                    <div class="mt-4 grid gap-2.5 {{ ['2' => 'grid-cols-2', '3' => 'grid-cols-3', '4' => 'grid-cols-2 sm:grid-cols-4'][count($choices)] ?? 'grid-cols-2' }}">
                        @foreach ($choices as $value => [$shown, $picture])
                            <button type="button" @click="pick('{{ $key }}', @js((string) $value))" :aria-pressed="answers.{{ $key }} === @js((string) $value)"
                                    class="flex flex-col items-center justify-center gap-2 rounded border border-black/20 px-2 py-4 font-light hover:border-orange {{ $key === 'season' ? 'text-lg' : '' }}">
                                @if ($picture)<img src="{{ $icons.$picture }}" alt="" width="50" height="50" class="size-[50px] object-contain">@endif
                                <span>{{ $shown }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </fieldset>
        @endforeach
        <button type="button" class="mt-4 text-sm text-muted underline" x-show="step > 1" x-cloak @click="step--">&larr; Back</button>
    </x-enquiry-form>
</div>
