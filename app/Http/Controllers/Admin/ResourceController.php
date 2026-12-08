<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Redirect;
use App\Models\UrlPath;
use App\Services\ImageStore;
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

        return redirect()->route('admin.resource.edit', [$resource, $record->getKey()])->with('status', 'Created.');
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $config = AdminResources::get($resource);
        $this->save($request, $config, $this->query($config)->findOrFail($id));

        return redirect()->route('admin.resource.edit', [$resource, $id])->with('status', 'Saved.');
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

        return DB::transaction(function () use ($record, $values, $relations, $config, $request) {
            $isNew = ! $record->exists;
            $record->forceFill($values)->save();

            foreach ($relations as $name => $ids) {
                $record->{$name}()->sync($ids);
            }
            if (isset($config['url'])) {
                $this->saveUrl($record, $request->input('url_path'), $config['url'], $isNew);
            }
            if ($record instanceof Package && $request->has('days')) {
                $this->saveItinerary($request, $record);
            }

            return $record;
        });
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

        return back();
    }

    public function order(Request $request, string $resource): RedirectResponse
    {
        $config = AdminResources::get($resource);
        foreach ($request->validate(['order' => ['required', 'array'], 'order.*' => ['nullable', 'integer', 'min:0']])['order'] as $id => $order) {
            $this->query($config)->whereKey($id)->update(['sort_order' => $order ?? 0]);
        }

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

        return redirect()->route('admin.resource.edit', ['packages', $copy->id])->with('status', 'Copied. It is unpublished.');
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

        return redirect()->route('admin.resource.index', $resource)->with('status', 'Deleted.');
    }
}
