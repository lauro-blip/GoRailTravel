@extends('admin.layout')
@section('title', 'Enquiries')
@section('content')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-2xl font-bold text-navy">Enquiries</h1>
        <a class="adm-btn-light" href="{{ route('admin.enquiries.export', request()->query()) }}">Export CSV</a>
    </div>
    <form class="mb-4 flex flex-wrap items-end gap-3">
        <label class="adm-label">Search<input class="adm-input" name="q" value="{{ request()->query('q') }}" placeholder="Name, email or phone"></label>
        <label class="adm-label">Status<select class="adm-input" name="status"><option value="">All</option>@foreach (\App\Models\Enquiry::STATUSES as $s)<option value="{{ $s }}" @selected(request()->query('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></label>
        <label class="adm-label">Form<select class="adm-input" name="form"><option value="">All</option>@foreach (\App\Support\Enquiries::FORMS as $k => $v)<option value="{{ $k }}" @selected(request()->query('form') === $k)>{{ $v }}</option>@endforeach</select></label>
        <button class="adm-btn">Filter</button>
    </form>
    <div class="adm-card overflow-x-auto">@include('admin.enquiries.table')</div>
    <div class="mt-4">{{ $enquiries->links() }}</div>
@endsection
