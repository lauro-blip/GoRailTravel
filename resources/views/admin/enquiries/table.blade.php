<table class="adm-table">
    <thead><tr>@if ($selectable ?? false)<th class="w-8"><input type="checkbox" data-select-all @change="toggleAll($event)" aria-label="Select all on this page" class="size-4 accent-blue"></th>@endif<th>Received</th><th>Name</th><th>Email</th><th>Form</th><th>Package</th><th>Status</th><th>CRM</th></tr></thead>
    <tbody>
        @forelse ($enquiries as $enquiry)
            <tr>
                @if ($selectable ?? false)<td><input type="checkbox" name="ids[]" value="{{ $enquiry->id }}" form="bulk-form" aria-label="Select {{ $enquiry->first_name }} {{ $enquiry->last_name }}" class="size-4 accent-blue"></td>@endif
                <td class="whitespace-nowrap">{{ $enquiry->created_at->format('j M Y H:i') }}</td>
                <td><a class="font-semibold text-blue underline" href="{{ route('admin.enquiries.show', $enquiry) }}">{{ $enquiry->first_name }} {{ $enquiry->last_name }}</a></td>
                <td>{{ $enquiry->email }}</td>
                <td>{{ \App\Support\Enquiries::FORMS[$enquiry->form] ?? $enquiry->form }}</td>
                <td>{{ $enquiry->package?->title }}</td>
                <td><span class="adm-pill {{ ['new' => 'bg-amber-100 text-amber-900', 'contacted' => 'bg-blue-100 text-blue-900', 'quoted' => 'bg-indigo-100 text-indigo-900', 'won' => 'bg-green-100 text-green-900', 'lost' => 'bg-red-100 text-red-900'][$enquiry->status] ?? 'bg-gray-100' }}">{{ $enquiry->status }}</span></td>
                <td>{{ $enquiry->ghl_status }}</td>
            </tr>
        @empty
            <tr><td colspan="8">No enquiries.</td></tr>
        @endforelse
    </tbody>
</table>
