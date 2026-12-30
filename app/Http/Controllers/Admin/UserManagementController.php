<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:buyer,seller,admin'],
        ]);
        $users = User::query()
            ->when($validated['q'] ?? null, fn ($query, $q) => $query
                ->where(fn ($query) => $query->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($validated['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $validated,
        ]);
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        if ($user->role === 'admin') {
            throw ValidationException::withMessages([
                'user' => __('Akun admin tidak dapat disuspend.'),
            ]);
        }
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $user->forceFill([
            'is_suspended' => true,
            'suspended_at' => now(),
            'suspension_reason' => $validated['reason'],
        ])->save();
        $this->audit($request, 'user.suspend', $user, ['reason' => $validated['reason']]);

        return back()->with('status', __('Akun disuspend.'));
    }

    public function unsuspend(Request $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'is_suspended' => false,
            'suspended_at' => null,
            'suspension_reason' => null,
        ])->save();
        $this->audit($request, 'user.unsuspend', $user);

        return back()->with('status', __('Akun diaktifkan kembali.'));
    }

    private function audit(Request $request, string $action, User $user, array $metadata = []): void
    {
        AdminAuditLog::query()->create([
            'admin_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => $metadata,
        ]);
    }
}
