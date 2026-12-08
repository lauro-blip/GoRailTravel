<?php

namespace App\Http\Controllers;

use App\Models\Redirect;
use App\Models\UrlPath;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContentController extends Controller
{
    /** Resolves any public URL to its record. */
    public function __invoke(Request $request): Response
    {
        $path = '/'.trim($request->getPathInfo(), '/');
        $path = $path === '/' ? '/' : $path.'/';

        if ($redirect = Redirect::firstWhere('from_path', $path)) {
            return redirect($redirect->to_path, $redirect->status);
        }

        if ($path === '/') {
            return response()->view('placeholder', ['title' => 'Go Rail Travel']);
        }

        $record = UrlPath::with('routable')->firstWhere('path', $path)?->routable;

        abort_if(! $record || ! $record->is_published, 404);

        return response()->view('placeholder', ['title' => $record->title ?? $record->name]);
    }
}
