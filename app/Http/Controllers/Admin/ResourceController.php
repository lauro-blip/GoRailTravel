<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Redirect;
use App\Models\UrlPath;
use App\Services\ImageStore;
use App\Support\Activity;
use App\Support\AdminResources;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

/** Create, edit and delete for every kind of content listed in AdminResources. */
class ResourceController extends Controller
{
    private function query(array $config)
    {
        return $config['model']::query();
    }

    public function index(Request $request, string $resource): View
    {
        $config = AdminResources::get($resource);
        $model = new $config['model'];
        $search = (string) $request->query('q');
        $sortable = Schema::hasColumn($model->getTable(), 'sort_order');

        $records = $this->query($config)
            ->when($search !== '', fn ($q) => $q->where($config['title'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when(method_exists($model, 'urlPaths'), fn ($q) => $q->with('urlPaths'))
            ->when($sortable, fn ($q) => $q->orderBy('sort_order'))
            ->orderBy($config['title'])
            ->paginate(40)->withQueryString();

        return view('admin.resource.index', compact('resource', 'config', 'records', 'sortable'));
    }

    public function create(string $resource): View
    {
        $config = AdminResources::get($resource);
        $record = new $config['model'];

        return view('admin.resource.form', compact('resource', 'config', 'record'));
    }

    public function edit(string $resource, int $id): View
    {
        $config = AdminResources::get($resource);
        $record = $this->query($config)->findOrFail($id);

        return view('admin.resource.form', compact('resource', 'config', 'record'));
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $config = AdminResources::get($resource);
        $record = $this->save($request, $config, new $config['model']);

        return redirect()->route('admin.resource.edit', [$resource, $record->getKey()])->with('status', $this->saidWhat($request, $config, 'Created.'));
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $config = AdminResources::get($resource);
        $this->save($request, $config, $this->query($config)->findOrFail($id));

        return redirect()->route('admin.resource.edit', [$resource, $id])->with('status', $this->saidWhat($request, $config, 'Saved.'));
    }

    /** The field that makes a record public, if it has one. */
    private function publishField(array $config): ?string
    {
        return collect(['is_published', 'is_active'])->first(fn ($key) => isset($config['fields'][$key]));
    }

    private function saidWhat(Request $request, array $config, string $default): string
    {
        if (! $this->publishField($config)) {
            return $default;
        }

        return match ($request->input('intent')) {
            'draft' => 'Saved as a draft. It is not visible on the website.',
            'publish' => 'Saved and published.',
            default => $default,
        };
    }

    /**
     * Shows the public page as it would look with the form's current, unsaved values.
     * The change is made inside a transaction that is always rolled back, so nothing is kept.
     */
    public function preview(Request $request, string $resource, ?int $id = null)
    {
        $config = AdminResources::get($resource);
        abort_unless(isset($config['url']), 404);

        $original = app('request');
        DB::beginTransaction();
        try {
            $record = $id ? $this->query($config)->findOrFail($id) : new $config['model'];
            $record = $this->save($request, $config, $record);
            if ($field = $this->publishField($config)) {
                $record->forceFill([$field => true])->save();
            }
            $path = $record->fresh()->load('urlPaths')->path();
            abort_unless($path, 404);

            $sub = Request::create($path, 'GET');
            $sub->setLaravelSession($original->session());
            app()->instance('request', $sub);
            $page = app(\App\Http\Controllers\ContentController::class)($sub);
            $html = $page instanceof \Symfony\Component\HttpFoundation\Response ? (string) $page->getContent() : (string) $page;
        } catch (ValidationException $e) {
            DB::rollBack();
            app()->instance('request', $original);

            return response()->view('admin.preview-error', ['errors' => collect($e->errors())->flatten()], 422);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            app()->instance('request', $original);
        }

        $banner = '<div style="position:fixed;z-index:99999;left:0;right:0;bottom:0;background:#051e34;color:#fff;font:600 14px/1.3 system-ui,sans-serif;padding:10px 16px;text-align:center;border-top:3px solid #ff8921">Preview of your unsaved changes. Nothing has been saved or published. Close this tab to go back to editing.</div>';
        $html = preg_replace('#</body>#i', $banner.'</body>', $html, 1) ?: $html.$banner;

        return response($html)->withHeaders(['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'no-store, private']);
    }

    private function save(Request $request, array $config, Model $record): Model
    {
        $table = $record->getTable();
        if (isset($config['fields']['slug'])) {
            $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title', $request->input('name')))]);
        }

        $rules = ['url_path' => ['nullable', 'string', 'max:190', 'regex:#^/([a-z0-9\-]+/)*$#']];
        foreach ($config['fields'] as $name => $field) {
            [$type] = $field;
            $required = ($field[2] ?? null) === 'required' ? 'required' : 'nullable';
            $rules[$name] = match ($type) {
                'number' => [$required, 'integer', 'min:0', 'max:1000000'],
                'money' => [$required, 'numeric', 'min:0', 'max:99999999'],
                'datetime' => [$required, 'date'],
                'checkbox', 'verified' => ['nullable', 'boolean'],
                'select' => [$required, Rule::in(array_keys($field[2]()))],
                'relation' => ['nullable', 'array'],
                'json' => [$required, 'json'],
                'html', 'lines' => [$required, 'string', 'max:200000'],
                'image' => ['nullable', 'string', 'max:500', 'regex:#^(/|https://)#'],
                default => [$required, 'string', 'max:5000'],
            };
            if ($type === 'image') {
                $rules[$name.'_file'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'];
            }
        }
        if (isset($rules['slug']) && $table !== 'pages') {
            $rules['slug'][] = Rule::unique($table, 'slug')->ignore($record->getKey())
                ->where(fn ($q) => $table === 'terms' ? $q->where('type', $request->input('type')) : $q);
        }

        $data = $request->validate($rules);
        $relations = [];
        $values = [];

        foreach ($config['fields'] as $name => $field) {
            $value = $data[$name] ?? null;
            switch ($field[0]) {
                case 'relation':
                    $relations[$name] = array_map('intval', $value ?? []);
                    continue 2;
                case 'checkbox':
                    $value = $request->boolean($name);
                    break;
                case 'verified':
                    $value = $request->boolean($name) ? ($record->{$name} ?? now()) : null;
                    break;
                case 'lines':
                    $value = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $value))));
                    break;
                case 'json':
                    $value = filled($value) ? json_decode($value, true) : null;
                    break;
                case 'image':
                    $value = $this->upload($request, $name) ?? $value;
                    break;
                case 'number':
                    $value ??= $name === 'sort_order' ? 0 : null;
                    break;
            }
            $values[$name] = $value;
        }
        if (($field = $this->publishField($config)) && in_array($request->input('intent'), ['draft', 'publish'], true)) {
            $values[$field] = $request->input('intent') === 'publish';
        } elseif ($field && ! $request->has($field)) {
            // Pressing Enter in a field must not publish or hide anything.
            $values[$field] = $record->exists ? (bool) $record->{$field} : false;
        }

        return DB::transaction(function () use ($record, $values, $relations, $config, $request) {
            $isNew = ! $record->exists;
            $record->forceFill($values);
            $changes = $isNew ? [] : Activity::diff($record);
            $record->save();

            foreach ($relations as $name => $ids) {
                $record->{$name}()->sync($ids);
            }
            if (isset($config['url'])) {
                $this->saveUrl($record, $request->input('url_path'), $config['url'], $isNew);
            }
            if ($record instanceof Package && $request->has('days')) {
                $this->saveItinerary($request, $record);
            }
            $this->record($request->route('resource'), $config, $record, $isNew ? 'created' : 'updated', $changes);

            return $record;
        });
    }

    private function record(string $resource, array $config, Model $record, string $action, array $changes = []): void
    {
        $title = (string) ($record->{$config['title']} ?? '#'.$record->getKey());
        $what = Str::singular($config['label']);
        Activity::log('content', $action, ($action === 'created' ? 'Added ' : ($action === 'deleted' ? 'Deleted ' : 'Edited ')).Str::lower($what).' "'.Str::limit($title, 80).'"'
            .($changes ? ' ('.implode(', ', array_slice(array_keys($changes), 0, 6)).')' : ''), $title,
            $action === 'deleted' ? null : route('admin.resource.edit', [$resource, $record->getKey()]), $changes);
    }

    private function upload(Request $request, string $name): ?string
    {
        $file = $request->file($name.'_file');
        if (! $file) {
            return null;
        }
        try {
            $media = app(ImageStore::class)->store($file->getContent(), $file->getClientOriginalName());
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([$name.'_file' => $e->getMessage()]);
        }

        return '/storage/'.$media->path;
    }

    /** Every page needs an address; changing it leaves a redirect from the old one. */
    private function saveUrl(Model $record, ?string $path, string $prefix, bool $isNew): void
    {
        $current = $record->urlPaths()->orderByDesc('is_canonical')->first();
        $path = $path ?: ($isNew ? $prefix.$record->slug.'/' : null);
        if (! $path || $path === $current?->path) {
            return;
        }
        if (UrlPath::where('path', $path)->exists() || preg_match('#^/(admin|storage|build|enquiry)/#', $path)) {
            throw ValidationException::withMessages(['url_path' => "The address {$path} is already in use."]);
        }

        Redirect::where('from_path', $path)->delete();
        if ($current) {
            Redirect::updateOrCreate(['from_path' => $current->path], ['to_path' => $path]);
            Redirect::where('to_path', $current->path)->update(['to_path' => $path]);
            $current->update(['path' => $path, 'is_canonical' => true]);
        } else {
            $record->urlPaths()->create(['path' => $path, 'is_canonical' => true]);
        }
    }

    private function saveItinerary(Request $request, Package $package): void
    {
        $days = $request->validate([
            'days' => ['array', 'max:80'],
            'days.*.id' => ['nullable', 'integer'],
            'days.*.day_number' => ['nullable', 'integer', 'min:1', 'max:200'],
            'days.*.title' => ['nullable', 'string', 'max:250'],
            'days.*.body' => ['nullable', 'string', 'max:50000'],
            'days.*.image' => ['nullable', 'string', 'max:500'],
            'days.*.start_location' => ['nullable', 'string', 'max:200'],
            'days.*.end_location' => ['nullable', 'string', 'max:200'],
            'days.*.train_route' => ['nullable', 'string', 'max:200'],
            'days.*.travel_duration' => ['nullable', 'string', 'max:100'],
            'days.*.accommodation' => ['nullable', 'string', 'max:200'],
            'days.*.meals' => ['nullable', 'string', 'max:200'],
        ])['days'] ?? [];

        $keep = [];
        foreach (array_values($days) as $order => $day) {
            if (blank($day['title'] ?? null)) {
                continue;
            }
            $row = $package->itineraryDays()->findOrNew($day['id'] ?? 0);
            $images = $row->images ?? [];
            $image = $day['image'] ?? null;
            if ($image !== ($images[0] ?? null)) {
                $images = array_values(array_filter([$image]));
            }
            $row->forceFill(collect($day)->except('id', 'image')->all() + ['images' => $images]);
            $row->day_number = $day['day_number'] ?? $order + 1;
            $row->sort_order = $order;
            $package->itineraryDays()->save($row);
            $keep[] = $row->id;
        }
        $package->itineraryDays()->whereKeyNot($keep)->delete();
    }

    public function toggle(string $resource, int $id, string $field): RedirectResponse
    {
        $config = AdminResources::get($resource);
        abort_unless(isset($config['toggles'][$field]), 404);
        $record = $this->query($config)->findOrFail($id);
        $record->forceFill([$field => ! $record->{$field}])->save();
        $title = (string) ($record->{$config['title']} ?? '#'.$id);
        Activity::log('content', 'updated', 'Switched '.$config['toggles'][$field].' '.($record->{$field} ? 'on' : 'off').' for "'.Str::limit($title, 80).'"', $title,
            route('admin.resource.edit', [$resource, $id]), [$field => ['from' => $record->{$field} ? 'No' : 'Yes', 'to' => $record->{$field} ? 'Yes' : 'No']]);

        return back();
    }

    public function order(Request $request, string $resource): RedirectResponse
    {
        $config = AdminResources::get($resource);
        foreach ($request->validate(['order' => ['required', 'array'], 'order.*' => ['nullable', 'integer', 'min:0']])['order'] as $id => $order) {
            $this->query($config)->whereKey($id)->update(['sort_order' => $order ?? 0]);
        }

        Activity::log('content', 'updated', 'Saved the order of '.Str::lower($config['label']));

        return back()->with('status', 'Order saved.');
    }

    /** Copies a package, unpublished, with its itinerary and groupings. */
    public function duplicate(string $resource, int $id): RedirectResponse
    {
        abort_unless($resource === 'packages', 404);
        $original = Package::with('itineraryDays', 'countries', 'cities', 'regions', 'terms')->findOrFail($id);

        $copy = DB::transaction(function () use ($original) {
            $copy = $original->replicate(['wp_id', 'discount_verified_at', 'counts_verified_at', 'review_count', 'booked_count']);
            $copy->title = $original->title.' (copy)';
            $copy->slug = Str::limit($original->slug, 200, '').'-copy-'.Str::lower(Str::random(4));
            $copy->is_published = false;
            $copy->save();

            foreach ($original->itineraryDays as $day) {
                $copy->itineraryDays()->save($day->replicate(['package_id']));
            }
            foreach (['countries', 'cities', 'regions', 'terms'] as $relation) {
                $copy->{$relation}()->sync($original->{$relation}->modelKeys());
            }
            $copy->urlPaths()->create(['path' => '/package/'.$copy->slug.'/', 'is_canonical' => true]);

            return $copy;
        });

        Activity::log('content', 'created', 'Copied package "'.Str::limit($original->title, 80).'" (unpublished)', $copy->title, route('admin.resource.edit', ['packages', $copy->id]));

        return redirect()->route('admin.resource.edit', ['packages', $copy->id])->with('status', 'Copied. It is unpublished.');
    }

    /** Delete, or switch a Yes/No field, for every ticked row at once. */
    public function bulk(Request $request, string $resource): RedirectResponse
    {
        $config = AdminResources::get($resource);
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer'], 'action' => ['required', 'string', 'max:60']]);
        $records = $this->query($config)->whereKey($data['ids'])->get();

        if ($data['action'] === 'delete') {
            DB::transaction(fn () => $records->each(function ($record) {
                if (method_exists($record, 'urlPaths')) {
                    $record->urlPaths()->delete();
                }
                $record->delete();
            }));
            $message = $records->count().' deleted.';
        } elseif (preg_match('/^set:([a-z_]+):([01])$/', $data['action'], $m) && isset($config['toggles'][$m[1]])) {
            $records->each(fn ($record) => $record->forceFill([$m[1] => (bool) $m[2]])->save());
            $message = $records->count().' updated: '.$config['toggles'][$m[1]].' '.($m[2] ? 'on' : 'off').'.';
        } else {
            abort(422, 'Unknown action.');
        }

        $titles = $records->map(fn ($r) => (string) ($r->{$config['title']} ?? '#'.$r->getKey()))->take(8)->implode('; ');
        Activity::log('content', $data['action'] === 'delete' ? 'deleted' : 'updated', 'Bulk: '.Str::lower($message).' ('.$config['label'].')', Str::limit($titles, 240, '…'));

        return back()->with('status', $message);
    }

    public function destroy(string $resource, int $id): RedirectResponse
    {
        $config = AdminResources::get($resource);
        $record = $this->query($config)->findOrFail($id);

        DB::transaction(function () use ($record) {
            if (method_exists($record, 'urlPaths')) {
                $record->urlPaths()->delete();
            }
            $record->delete();
        });
        $this->record($resource, $config, $record, 'deleted');

        return redirect()->route('admin.resource.index', $resource)->with('status', 'Deleted.');
    }
}
