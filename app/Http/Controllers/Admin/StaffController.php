<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private AlertService $alerts)
    {
    }

    public function index(): View
    {
        $staff = User::where('role', User::ROLE_STAFF)->orderBy('name')->get();

        return view('admin.staff.index', ['staff' => $staff]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9 +()-]{7,30}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $staff = User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => trim($data['phone']),
            'password' => $data['password'],
            'role' => User::ROLE_STAFF,
            'is_active' => true,
        ]);

        $this->alerts->ensurePreferences($staff);
        AuditLog::record('admin.staff_created', 'user', $staff->id, ['email' => $staff->email]);

        return back()->with('success', "Staff account for {$staff->name} created.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === User::ROLE_STAFF, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9 +()-]{7,30}$/'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $updates = [
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => trim($data['phone']),
            'is_active' => (bool) $data['is_active'],
        ];

        if (filled($data['password'] ?? null)) {
            $updates['password'] = $data['password'];
        }

        $user->update($updates);
        AuditLog::record('admin.staff_updated', 'user', $user->id, [
            'email' => $user->email,
            'is_active' => $user->is_active,
            'password_reset' => filled($data['password'] ?? null),
        ]);

        return back()->with('success', "Staff account for {$user->name} updated.");
    }
}
