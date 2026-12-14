<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Admin > Admin users: everyone who can sign in to this area. There is always at least one, and nobody can delete themselves. */
class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => AdminUser::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new AdminUser]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(null));
        $user = AdminUser::create($data);
        Activity::log('security', 'created', 'Added admin user '.$user->name.' ('.$user->email.')', $user->name, route('admin.users.edit', $user));

        return redirect()->route('admin.users.index')->with('status', 'Added. Ask them to turn on two-factor sign-in under Settings.');
    }

    public function edit(AdminUser $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, AdminUser $user): RedirectResponse
    {
        $data = $request->validate($this->rules($user));
        if ($user->isAdmin() && $data['role'] !== 'admin' && AdminUser::where('role', 'admin')->count() <= 1) {
            return back()->withInput()->withErrors(['role' => 'There must always be at least one admin.']);
        }
        $passwordChanged = filled($data['password'] ?? null);
        if (! $passwordChanged) {
            unset($data['password']);
        }
        $user->fill($data);
        $changes = Activity::diff($user);
        $user->save();
        Activity::log('security', 'updated', 'Edited admin user '.$user->name.($passwordChanged ? ' (password changed)' : ''), $user->name, route('admin.users.edit', $user), $changes);

        return redirect()->route('admin.users.index')->with('status', 'Saved.');
    }

    public function destroy(Request $request, AdminUser $user): RedirectResponse
    {
        if ($user->is($request->user('admin'))) {
            return back()->withErrors(['delete' => 'You cannot delete your own account.']);
        }
        if ($user->isAdmin() && AdminUser::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['delete' => 'You cannot delete the last admin.']);
        }
        $user->delete();
        Activity::log('security', 'deleted', 'Deleted admin user '.$user->name.' ('.$user->email.')', $user->name);

        return redirect()->route('admin.users.index')->with('status', 'Deleted.');
    }

    private function rules(?AdminUser $user): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('admin_users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(AdminUser::ROLES))],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(12)],
        ];
    }
}
