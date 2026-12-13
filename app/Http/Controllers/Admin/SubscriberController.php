<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    public function index(): View
    {
        return view('admin.subscribers', ['subscribers' => Subscriber::latest()->latest('id')->paginate(50)]);
    }

    public function destroy(Subscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();
        Activity::log('website', 'deleted', 'Removed newsletter address '.$subscriber->email, $subscriber->email);

        return back()->with('status', 'Removed.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer'], 'action' => ['required', 'in:delete']]);
        $count = Subscriber::whereKey($data['ids'])->delete();
        Activity::log('website', 'deleted', 'Bulk: removed '.$count.' newsletter addresses');

        return back()->with('status', $count.' removed.');
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Email', 'Signed up', 'Page'], ',', '"', '');
            foreach (Subscriber::latest()->latest('id')->lazy(200) as $s) {
                // Stop spreadsheet programs treating visitor input as a formula.
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v,
                    [$s->email, $s->created_at, $s->page_url]), ',', '"', '');
            }
            fclose($out);
        }, 'subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
