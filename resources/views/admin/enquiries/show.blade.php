@extends('admin.layout')
@section('title', 'Enquiry #'.$enquiry->id)
@section('content')
    <h1 class="mb-4 text-2xl font-bold text-navy">{{ $enquiry->first_name }} {{ $enquiry->last_name }} <span class="text-base font-normal text-muted">#{{ $enquiry->id }}</span></h1>
    <div class="grid gap-4 lg:grid-cols-[2fr_1fr]">
        <div class="space-y-4">
            @php
                $answers = [];
                foreach ($enquiry->answers ?? [] as $key => $v) {
                    $answers[\App\Support\Enquiries::FIELDS[$key][0] ?? $key] = $key === 'flexible_dates' ? ($v ? 'Yes' : 'No') : $v;
                }
                $groups = [
                    'Enquiry' => ['Form' => \App\Support\Enquiries::FORMS[$enquiry->form] ?? $enquiry->form, 'Received' => $enquiry->created_at, 'Email' => $enquiry->email, 'Phone' => $enquiry->phone,
                        'Package' => $enquiry->package?->title, 'Country' => $enquiry->country?->name, 'City' => $enquiry->city?->name, 'Region' => $enquiry->region?->name] + $answers,
                    'Consent' => ['Given' => $enquiry->consent ? 'Yes' : 'No', 'When' => $enquiry->consented_at, 'Version' => $enquiry->consent_version, 'Wording' => $enquiry->consent_text,
                        'IP address' => $enquiry->ip_address, 'Browser' => $enquiry->user_agent, 'Page' => $enquiry->page_url],
                    'First visit' => $enquiry->first_touch ?? [],
                    'Latest visit' => $enquiry->latest_touch ?? [],
                ];
            @endphp
            @foreach ($groups as $title => $rows)
                <section class="adm-card">
                    <h2 class="mb-2 font-bold text-navy">{{ $title }}</h2>
                    <dl class="grid gap-x-4 gap-y-1 text-sm sm:grid-cols-[180px_1fr]">
                        @forelse (array_filter($rows, fn ($v) => filled($v)) as $label => $value)
                            <dt class="font-semibold">{{ $label }}</dt><dd class="break-words">{{ $value }}</dd>
                        @empty
                            <dd>Not recorded.</dd>
                        @endforelse
                    </dl>
                </section>
            @endforeach
        </div>
        <div class="space-y-4">
            <form method="post" action="{{ route('admin.enquiries.update', $enquiry) }}" class="adm-card space-y-3">
                @csrf @method('put')
                <label class="adm-label">Status<select class="adm-input" name="status">@foreach (\App\Models\Enquiry::STATUSES as $s)<option value="{{ $s }}" @selected($enquiry->status === $s)>{{ ucfirst($s) }}</option>@endforeach</select></label>
                <label class="adm-label">Internal notes<textarea class="adm-input" name="internal_notes" rows="6">{{ $enquiry->internal_notes }}</textarea></label>
                <button class="adm-btn">Save</button>
            </form>
            <section class="adm-card text-sm">
                <h2 class="mb-2 font-bold text-navy">GoHighLevel</h2>
                <p>Status: <strong>{{ $enquiry->ghl_status }}</strong></p>
                @if ($enquiry->ghl_contact_id)<p>Contact ID: {{ $enquiry->ghl_contact_id }}</p>@endif
                @if ($enquiry->ghl_error)<p class="break-words text-red-700">{{ $enquiry->ghl_error }}</p>@endif
                <form method="post" action="{{ route('admin.enquiries.sync', $enquiry) }}" class="mt-2">@csrf<button class="adm-btn-light">Send to CRM again</button></form>
            </section>
            <form method="post" action="{{ route('admin.enquiries.destroy', $enquiry) }}" onsubmit="return confirm('Delete this enquiry and its consent record permanently?')">
                @csrf @method('delete')<button class="adm-btn-light text-red-700">Delete enquiry</button>
            </form>
        </div>
    </div>
@endsection
