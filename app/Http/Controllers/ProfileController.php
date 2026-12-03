<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'current_password' => filled($user->password) ? ['nullable', 'required_with:password', 'current_password'] : ['nullable'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user->fill(collect($data)->only(['name', 'email', 'phone'])->all());
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        if ($user->wasChanged('email')) {
            $user->forceFill(['email_verified_at' => null])->save();
            try {
                $user->sendEmailVerificationNotification();
            } catch (\App\Exceptions\OtpException) {
                // dapat meminta kode lagi di halaman verifikasi
            }

            return redirect()->route('verification.notice')->with('success', 'Email diubah. Verifikasi email baru dengan kode OTP.');
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
