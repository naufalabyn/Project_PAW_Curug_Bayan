<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:254', 'password' => 'required|string|max:72']);
        if (! Auth::attempt(['email' => strtolower($data['email']), 'password' => $data['password']])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $request->session()->regenerate();
        $intended = $request->session()->pull('url.intended');
        if ($request->user()->role === 'loket' && is_string($intended) && str_starts_with($intended, url('/loket/scan').'/')) {
            return redirect()->to($intended);
        }

        return redirect()->route('dashboard');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => strtolower($request->string('email')->trim()->value())]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:254|unique:users',
            'password' => ['required', 'confirmed', 'max:72', Password::min(10)->letters()->numbers()],
        ]);
        Auth::login(User::create($data));
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function dashboard(Request $request)
    {
        return redirect()->route($request->user()->role.'.home');
    }

    public function profile()
    {
        return view('auth.profile');
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['email' => strtolower($request->string('email')->trim()->value())]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($user->id)],
            'current_password' => 'required|current_password',
            'password' => ['nullable', 'confirmed', 'max:72', Password::min(10)->letters()->numbers()],
        ]);

        if ($data['email'] !== $user->email) {
            $user->email_verified_at = null;
        }
        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();
        $request->session()->regenerate();

        return back()->with('success', 'Profil telah diperbarui.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
