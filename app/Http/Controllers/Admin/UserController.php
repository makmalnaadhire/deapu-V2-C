<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->orderBy('role')->orderBy('name');

        if ($request->filled('peran') && in_array($request->string('peran')->toString(), [User::ROLE_PENELITI, User::ROLE_PENGELOLA], true)) {
            $query->where('role', $request->string('peran')->toString());
        }

        if ($request->filled('status') && in_array($request->string('status')->toString(), ['aktif', 'nonaktif'], true)) {
            $query->where('is_active', $request->string('status')->toString() === 'aktif');
        }

        if ($request->filled('cari')) {
            $keyword = $request->string('cari')->trim()->toString();
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('pengguna.index', [
            'users' => $users,
        ]);
    }

    public function create(): View
    {
        return view('pengguna.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('pengguna.index')
            ->with('status', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('pengguna.edit', [
            'user' => $user,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $isActive = $request->boolean('is_active');

        if ($user->id === $request->user()->id && (! $isActive || $data['role'] !== User::ROLE_PENELITI)) {
            return back()
                ->withInput()
                ->withErrors([
                    'is_active' => 'Anda tidak dapat menonaktifkan akun sendiri atau menurunkan peran peneliti Anda sendiri.',
                ]);
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => $isActive,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);

        return redirect()
            ->route('pengguna.index')
            ->with('status', 'Data akun pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()
                ->route('pengguna.index')
                ->withErrors(['pengguna' => 'Anda tidak dapat mengubah status aktif akun Anda sendiri.']);
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $labelStatus = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('pengguna.index')
            ->with('status', "Akun {$user->name} berhasil {$labelStatus}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()
                ->route('pengguna.index')
                ->withErrors(['pengguna' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $nama = $user->name;
        $user->delete();

        return redirect()
            ->route('pengguna.index')
            ->with('status', "Akun {$nama} berhasil dihapus.");
    }
}
