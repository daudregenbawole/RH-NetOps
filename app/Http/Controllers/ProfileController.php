<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Silakan login terlebih dahulu.']);
        }

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'zone_area'     => ['nullable', 'string', 'max:100'],
            'avatar'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'preset_avatar' => ['nullable', 'string', 'max:255'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('remove_avatar')) {
            if ($user->avatar && ! str_starts_with($user->avatar, 'http')) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar && ! str_starts_with($user->avatar, 'http')) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        } elseif (! empty($validated['preset_avatar'])) {
            if ($user->avatar && ! str_starts_with($user->avatar, 'http')) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $validated['preset_avatar'];
        }

        $lockedRole = $user->role ?? 'technician';

        $user->name = $validated['name'];
        $user->role = $lockedRole;
        $user->zone_area = $validated['zone_area'] ?? $user->zone_area;
        $user->save();

        if (class_exists(Role::class)) {
            Role::firstOrCreate(['name' => $lockedRole]);
            $user->syncRoles([$lockedRole]);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}