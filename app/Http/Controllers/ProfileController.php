<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class ProfileController extends Controller
{
    public function editPassword()
    {
        return view('profile.change-password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = $request->user();

        if (! Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini yang kamu masukkan salah.']);
        }

        $wasTemporary = (bool) $user->must_change_password;

        $user->password = Hash::make($request->input('password'));
        $user->must_change_password = false;
        $user->save();

        if ($wasTemporary) {
            // First login with a temporary password: continue to the home page
            return redirect($user->isSupplier() ? route('portal.home') : route('dashboard'))
                ->with('status', 'Password berhasil diganti.');
        }

        return back()->with('status', 'Password berhasil diganti.');
    }
}
