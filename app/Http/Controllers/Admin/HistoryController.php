<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The site's history: who changed what, and what visitors did. */
class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $category = array_key_exists((string) $request->query('category'), ActivityLog::CATEGORIES) ? $request->query('category') : null;
        $who = (string) $request->query('who');
        $search = trim((string) $request->query('q'));

        $logs = ActivityLog::query()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($who === 'website', fn ($q) => $q->whereNull('admin_user_id'))
            ->when(ctype_digit($who), fn ($q) => $q->where('admin_user_id', (int) $who))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('description', 'like', $like)->orWhere('subject_label', 'like', $like)->orWhere('actor_name', 'like', $like));
            })
            ->when($request->date('from'), fn ($q, $d) => $q->where('created_at', '>=', $d->startOfDay()))
            ->when($request->date('to'), fn ($q, $d) => $q->where('created_at', '<=', $d->endOfDay()))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.history', [
            'logs' => $logs,
            'admins' => AdminUser::orderBy('name')->pluck('name', 'id'),
            'counts' => ActivityLog::where('created_at', '>=', now()->subDay())->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category'),
        ]);
    }
}
