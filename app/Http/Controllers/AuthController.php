<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Memproses autentikasi pengguna dan membuat token Sanctum.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Email atau password salah.'], 401);
            }

            return back()
                ->withErrors(['email' => 'Email atau password yang dimasukkan salah.'])
                ->onlyInput('email');
        }

        $user = $request->user();
        $token = $user->createToken('sanctum-token')->plainTextToken;

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Login berhasil.',
                'token' => $token,
                'user' => $user,
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('sanctum_token', $token);

        return redirect()->intended('/');
    }

    /**
     * Menampilkan halaman registrasi akun baru.
     */
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Menyimpan akun pengguna baru dan langsung login dengan token Sanctum.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $token = $user->createToken('sanctum-token')->plainTextToken;

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Registrasi berhasil.',
                'token' => $token,
                'user' => $user,
            ], 201);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('sanctum_token', $token);

        return redirect('/');
    }

    /**
     * Logout pengguna dan mencabut token Sanctum.
     */
    public function logout(Request $request)
    {
        if ($request->user()) {
            $request->user()->tokens()->delete();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Logout berhasil.']);
        }

        Auth::guard('web')->logout();
        Auth::forgetGuards();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah berhasil logout.');
    }
}
