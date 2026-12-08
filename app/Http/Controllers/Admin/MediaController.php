<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\ImageStore;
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

        return back()->with('status', 'Uploaded.');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $media->update($request->validate([
            'alt' => ['nullable', 'string', 'max:250'],
            'credit' => ['nullable', 'string', 'max:250'],
            'licence' => ['nullable', 'string', 'max:250'],
        ]));

        return back()->with('status', 'Saved.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        Storage::disk('public')->delete(array_merge([$media->path], array_values($media->variants ?? [])));
        $media->delete();

        return back()->with('status', 'Deleted. Pages that used it now show no picture there.');
    }
}
