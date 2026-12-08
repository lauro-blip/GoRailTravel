<table class="adm-table">
    <thead><tr><th>Received</th><th>Name</th><th>Email</th><th>Form</th><th>Package</th><th>Status</th><th>CRM</th></tr></thead>
    <tbody>
        @forelse ($enquiries as $enquiry)
            <tr>
                <td class="whitespace-nowrap">{{ $enquiry->created_at->format('j M Y H:i') }}</td>
                <td><a class="font-semibold text-blue underline" href="{{ route('admin.enquiries.show', $enquiry) }}">{{ $enquiry->first_name }} {{ $enquiry->last_name }}</a></td>
                <td>{{ $enquiry->email }}</td>
                <td>{{ \App\Support\Enquiries::FORMS[$enquiry->form] ?? $enquiry->form }}</td>
                <td>{{ $enquiry->package?->title }}</td>
                <td>{{ ucfirst($enquiry->status) }}</td>
                <td>{{ $enquiry->ghl_status }}</td>
            </tr>
        @empty
            <tr><td colspan="7">No enquiries.</td></tr>
        @endforelse
    </tbody>
</table>
