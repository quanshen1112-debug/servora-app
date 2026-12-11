<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->latest();

        if (in_array($request->input('role'), ['customer', 'provider', 'admin'], true)) {
            $query->where('role', $request->input('role'));
        }

        if ($term = trim((string) $request->input('q'))) {
            $like = '%' . $term . '%';
            $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
        }

        return view('admin.users', [
            'users' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function toggle(Request $request, User $user)
    {
        abort_if($user->isAdmin() || $user->id === $request->user()->id, 403, 'Admin accounts cannot be suspended here.');

        $reason = trim((string) $request->input('reason'));

        $user->update($user->is_active
            ? ['is_active' => false, 'suspension_reason' => mb_substr($reason !== '' ? $reason : 'Suspended by an admin.', 0, 255)]
            : ['is_active' => true, 'suspension_reason' => null]);

        return back()->with('status', $user->is_active ? "{$user->name} is active again." : "{$user->name} has been suspended.");
    }

    /**
     * Admin role is never available on the sign-up page. An existing admin can promote an active customer
     * here, and must type their own password to confirm.
     */
    public function makeAdmin(Request $request, User $user)
    {
        $this->confirmPassword($request);

        abort_unless($user->role === 'customer' && $user->is_active, 422, 'Only active customer accounts can be made admin. Service providers need a separate email for an admin account.');

        $user->update(['role' => 'admin']);
        Log::info('Admin role granted.', ['by' => $request->user()->id, 'user_id' => $user->id]);

        return back()->with('status', "{$user->name} is now an admin.");
    }

    /** Takes the admin role away (back to customer). You cannot remove your own role. */
    public function removeAdmin(Request $request, User $user)
    {
        $this->confirmPassword($request);

        abort_unless($user->role === 'admin', 422, 'This account is not an admin.');
        abort_if($user->id === $request->user()->id, 403, 'You cannot remove your own admin role.');

        $user->update(['role' => 'customer']);
        Log::info('Admin role removed.', ['by' => $request->user()->id, 'user_id' => $user->id]);

        return back()->with('status', "{$user->name} is no longer an admin.");
    }

    private function confirmPassword(Request $request): void
    {
        $request->validate(['admin_password' => ['required', 'string']], ['admin_password.required' => 'Type your own password to confirm this change.']);

        abort_unless(
            Hash::check($request->input('admin_password'), $request->user()->password),
            403,
            'Your password was not correct, so nothing was changed.'
        );
    }
}
