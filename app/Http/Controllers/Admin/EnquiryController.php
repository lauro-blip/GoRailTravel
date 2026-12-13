<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncEnquiryToGhl;
use App\Jobs\SyncEnquiryToSheet;
use App\Models\Enquiry;
use App\Support\Activity;
use App\Support\Enquiries;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnquiryController extends Controller
{
    private function filtered(Request $request): Builder
    {
        $search = (string) $request->query('q');

        return Enquiry::query()->with('package')
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                foreach (['first_name', 'last_name', 'email', 'phone'] as $column) {
                    $w->orWhere($column, 'like', $like);
                }
            }))
            ->when(in_array($request->query('status'), Enquiry::STATUSES, true), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->boolean('stale'), fn ($q) => $q->where('status', 'new')->where('created_at', '<', now()->subDay()))
            ->when($request->query('sync') === 'failed', fn ($q) => $q->where(fn ($w) => $w->where('ghl_status', 'failed')->orWhere('sheet_status', 'failed')))
            ->when(array_key_exists((string) $request->query('form'), Enquiries::FORMS), fn ($q) => $q->where('form', $request->query('form')))
            ->latest()->latest('id');
    }

    public function index(Request $request): View
    {
        return view('admin.enquiries.index', ['enquiries' => $this->filtered($request)->paginate(25)->withQueryString()]);
    }

    public function show(Enquiry $enquiry): View
    {
        return view('admin.enquiries.show', ['enquiry' => $enquiry->load('package', 'country', 'city', 'region')]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $enquiry->fill($request->validate([
            'status' => ['required', Rule::in(Enquiry::STATUSES)],
            'internal_notes' => ['nullable', 'string', 'max:10000'],
        ]));
        $changes = Activity::diff($enquiry);
        $enquiry->save();
        if ($changes) {
            Activity::log('enquiry', 'updated', 'Updated enquiry #'.$enquiry->id.' from '.$enquiry->first_name.' '.$enquiry->last_name.(isset($changes['status']) ? ': now '.$enquiry->status : ''),
                '#'.$enquiry->id.' '.$enquiry->first_name.' '.$enquiry->last_name, route('admin.enquiries.show', $enquiry), $changes);
        }

        return back()->with('status', 'Saved.');
    }

    public function sync(Enquiry $enquiry): RedirectResponse
    {
        SyncEnquiryToGhl::queueFor($enquiry);
        SyncEnquiryToSheet::queueFor($enquiry);
        Activity::log('enquiry', 'synced', 'Sent enquiry #'.$enquiry->id.' to the CRM and sheet again: CRM '.$enquiry->fresh()->ghl_status.', sheet '.$enquiry->fresh()->sheet_status, '#'.$enquiry->id, route('admin.enquiries.show', $enquiry));

        return back()->with('status', 'CRM sync: '.$enquiry->fresh()->ghl_status.'. Google Sheet: '.$enquiry->fresh()->sheet_status.'.');
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();
        Activity::log('enquiry', 'deleted', 'Deleted enquiry #'.$enquiry->id.' from '.$enquiry->first_name.' '.$enquiry->last_name, '#'.$enquiry->id);

        return redirect()->route('admin.enquiries.index')->with('status', 'Enquiry deleted.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer'], 'action' => ['required', 'string', 'max:40']]);
        $enquiries = Enquiry::whereKey($data['ids'])->get();

        if ($data['action'] === 'delete') {
            $enquiries->each->delete();
            $message = $enquiries->count().' deleted.';
        } elseif ($data['action'] === 'sync') {
            $enquiries->each(function ($e) {
                SyncEnquiryToGhl::queueFor($e);
                SyncEnquiryToSheet::queueFor($e);
            });
            $message = $enquiries->count().' sent to the CRM and sheet again.';
        } elseif (preg_match('/^status:([a-z]+)$/', $data['action'], $m) && in_array($m[1], Enquiry::STATUSES, true)) {
            Enquiry::whereKey($enquiries->modelKeys())->update(['status' => $m[1]]);
            $message = $enquiries->count().' marked '.$m[1].'.';
        } else {
            abort(422, 'Unknown action.');
        }

        Activity::log('enquiry', $data['action'] === 'delete' ? 'deleted' : 'updated', 'Bulk: '.$message, implode(', ', $enquiries->take(10)->map(fn ($e) => '#'.$e->id)->all()));

        return back()->with('status', $message);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            $answers = array_keys(Enquiries::FIELDS);
            fputcsv($out, ['ID', 'Received', 'Form', 'Status', 'First name', 'Last name', 'Email', 'Phone', 'Package', ...$answers,
                'Consent', 'Consent version', 'Consent time', 'IP', 'Page', 'First touch', 'Latest touch', 'CRM status', 'Notes'], ',', '"', '');

            foreach ($query->lazy(200) as $e) {
                $row = [$e->id, $e->created_at, $e->form, $e->status, $e->first_name, $e->last_name, $e->email, $e->phone, $e->package?->title,
                    ...array_map(fn ($key) => $e->answers[$key] ?? '', $answers),
                    $e->consent ? 'yes' : 'no', $e->consent_version, $e->consented_at, $e->ip_address, $e->page_url,
                    json_encode($e->first_touch), json_encode($e->latest_touch), $e->ghl_status, $e->internal_notes];
                // Stop spreadsheet programs treating visitor input as a formula.
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $row), ',', '"', '');
            }
            fclose($out);
        }, 'enquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
