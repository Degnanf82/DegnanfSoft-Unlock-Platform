<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', 'min:12'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $customer = Role::query()->firstOrCreate(
                ['slug' => 'customer'],
                ['name' => 'Customer', 'description' => 'Customer account'],
            );

            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'session_version' => 1,
            ]);

            $user->roles()->attach($customer->id);

            AuditEvent::query()->create([
                'event_key' => 'auth.customer.registered',
                'actor_type' => User::class,
                'actor_id' => $user->getKey(),
                'subject_type' => User::class,
                'subject_id' => $user->getKey(),
                'metadata' => ['role' => 'customer'],
                'occurred_at' => now(),
            ]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth.session_version', $user->session_version);

        return redirect()->route('dashboard');
    }
}
