<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /** Role yang boleh dikelola pemilik lewat panel; mencegah eskalasi ke role tak dikenal. */
    public const MANAGED_ROLES = ['cashier', 'customer'];

    public function index(Request $request): View
    {
        $role = $request->string('role')->toString();
        $search = $request->string('q')->toString();

        return view('admin.users', [
            'users' => User::query()
                ->when(in_array($role, self::MANAGED_ROLES, true), fn ($query) => $query->where('role', $role))
                ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                ))
                ->orderBy('role')
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'filters' => ['role' => $role, 'q' => $search],
            'counts' => [
                'cashier' => User::query()->where('role', 'cashier')->count(),
                'customer' => User::query()->where('role', 'customer')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(self::MANAGED_ROLES)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('status', 'Akun '.$data['email'].' ('.$data['role'].') berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(self::MANAGED_ROLES)],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return back()->with('status', 'Akun '.$user->email.' berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Kamu tidak bisa menghapus akunmu sendiri.');
        }

        $email = $user->email;
        $user->delete();

        return back()->with('status', 'Akun '.$email.' dihapus.');
    }

    private function ensureManageable(User $user): void
    {
        abort_unless(in_array($user->role, self::MANAGED_ROLES, true), 403, 'Akun pemilik tidak dapat diubah dari halaman ini.');
    }
}
