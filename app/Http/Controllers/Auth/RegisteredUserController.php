<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['nullable', 'in:buyer,seller'],
            'restaurant_name' => ['required_if:role,seller', 'nullable', 'string', 'max:255'],
            'restaurant_address' => ['required_if:role,seller', 'nullable', 'string', 'max:255'],
            'restaurant_description' => ['nullable', 'string', 'max:1000'],
            'pickup_instructions' => ['nullable', 'string', 'max:1000'],
        ]);

        $role = $validated['role'] ?? 'buyer';

        $user = DB::transaction(function () use ($validated, $role): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $role,
            ]);

            if ($role === 'seller') {
                $restaurantName = $validated['restaurant_name'];
                $baseSlug = Str::slug($restaurantName);
                $slug = $baseSlug.'-'.Str::lower(Str::random(6));

                Restaurant::create([
                    'owner_id' => $user->id,
                    'name' => $restaurantName,
                    'slug' => $slug,
                    'description' => $validated['restaurant_description'] ?? null,
                    'address' => $validated['restaurant_address'],
                    'pickup_instructions' => $validated['pickup_instructions'] ?? null,
                    'is_active' => false,
                    'is_open' => false,
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        if ($role === 'seller') {
            return redirect()->route('seller.dashboard')
                ->with('status', 'Pendaftaran restoran berhasil. Menunggu aktivasi admin.');
        }

        return redirect()->route('restaurants.index');
    }
}
