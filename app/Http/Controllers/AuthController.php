<?php 

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
<<<<<<< HEAD
use Illuminate\Validation\ValidationException;
=======
>>>>>>> f468b954d896bd517fe78baf48ac61ff2c0bd357

class AuthController extends Controller
{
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
<<<<<<< HEAD
     public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:254', 'password' => 'required|string|max:72']);
        if (! Auth::attempt(['email' => strtolower($data['email']), 'password' => $data['password']])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
=======

>>>>>>> f468b954d896bd517fe78baf48ac61ff2c0bd357
}