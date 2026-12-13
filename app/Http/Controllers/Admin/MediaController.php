<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\ImageStore;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class MediaController extends Controller
{
    public function index(Request $request): View
    {
        $search = '%'.addcslashes((string) $request->query('q'), '%_\\').'%';

        return view('admin.media', ['media' => Media::where(fn ($q) => $q->where('path', 'like', $search)->orWhere('alt', 'like', $search))
            ->latest('id')->paginate(40)->withQueryString()]);
    }

    public function store(Request $request, ImageStore $store): RedirectResponse
    {
        $request->validate(['files' => ['required', 'array', 'max:10'], 'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192']]);

        foreach ($request->file('files') as $file) {
            try {
                $store->store($file->getContent(), $file->getClientOriginalName());
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['files' => $file->getClientOriginalName().': '.$e->getMessage()]);
            }
        }

        Activity::log('media', 'created', 'Uploaded '.count($request->file('files')).' '.(count($request->file('files')) === 1 ? 'image' : 'images'), collect($request->file('files'))->map->getClientOriginalName()->implode(', '));

        return back()->with('status', 'Uploaded.');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $media->fill($request->validate([
            'alt' => ['nullable', 'string', 'max:250'],
            'credit' => ['nullable', 'string', 'max:250'],
            'licence' => ['nullable', 'string', 'max:250'],
        ]));
        $changes = Activity::diff($media);
        $media->save();
        if ($changes) {
            Activity::log('media', 'updated', 'Edited details of image '.basename($media->path), $media->path, null, $changes);
        }

        return back()->with('status', 'Saved.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer'], 'action' => ['required', 'in:delete']]);
        $items = Media::whereKey($data['ids'])->get();
        foreach ($items as $media) {
            Storage::disk('public')->delete(array_merge([$media->path], array_values($media->variants ?? [])));
            $media->delete();
        }

        Activity::log('media', 'deleted', 'Bulk: deleted '.$items->count().' images', $items->take(8)->map(fn ($m) => basename($m->path))->implode(', '));

        return back()->with('status', $items->count().' deleted. Pages that used them now show no picture there.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        Storage::disk('public')->delete(array_merge([$media->path], array_values($media->variants ?? [])));
        $media->delete();
        Activity::log('media', 'deleted', 'Deleted image '.basename($media->path), $media->path);

        return back()->with('status', 'Deleted. Pages that used it now show no picture there.');
    }
}
