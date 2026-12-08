<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    /**
     * ONE form saves everything:
     *  - name, email, phone
     *  - the photo (new photo, or removed with the X button)
     *  - the password, but only when a new password was typed
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'             => 'required|string|max:100',
            'email'            => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'            => 'nullable|string|max:30',
            'avatar'           => 'nullable|image|mimes:png,jpg,jpeg,webp,gif|max:2048',
            'remove_avatar'    => 'nullable|boolean',

            // the password boxes may stay empty
            'current_password' => 'nullable|required_with:password|current_password',
            'password'         => 'nullable|string|min:8|confirmed',
        ]);

        $newPassword  = $data['password'] ?? null;
        $removeAvatar = $request->boolean('remove_avatar');

        unset($data['password'], $data['current_password'], $data['remove_avatar']);

        // ---- photo ----
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $name = 'u' . $user->id . '_' . time() . '.' . $file->extension();   // read the extension BEFORE move()

            $file->move(public_path('uploads/avatars'), $name);

            if ($user->avatar) {
                File::delete(public_path('uploads/avatars/' . $user->avatar));
            }

            $data['avatar'] = $name;
        } elseif ($removeAvatar && $user->avatar) {
            File::delete(public_path('uploads/avatars/' . $user->avatar));

            $data['avatar'] = null;
        } else {
            unset($data['avatar']);   // nothing changed
        }

        // ---- password ----
        if ($newPassword) {
            $data['password'] = $newPassword;   // hashed by the model
        }

        $user->update($data);

        return back()->with('success', $newPassword ? 'Profile saved and password changed.' : 'Profile saved.');
    }

    /**
     * Not used any more: the password is changed inside update().
     * You can delete this method and the "profile.password" route.
     */
    public function password(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $request->user()->update(['password' => $request->password]);

        return back()->with('success', 'Password changed.');
    }
}