<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->session()->forget('owner.mfa.pending');
        $request->merge(['login' => $request->input('login', $request->input('email', $request->input('username')))]);
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:180'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($credentials['login']);
        $field = str_contains($identifier, '@') ? 'email' : 'username';
        if ($field === 'username') {
            $identifier = strtolower($identifier);
        }

        if (! Auth::attempt([$field => $identifier, 'password' => $credentials['password'], 'active' => true, 'archived_at' => null])) {
            throw ValidationException::withMessages([
                'login' => 'Username, email, atau kata sandi tidak sesuai.',
            ]);
        }

        if ($request->user()->role === 'owner' && app(\App\Services\OwnerMfa::class)->enabled($request->user()->id)) {
            $user = $request->user();
            Auth::guard()->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('owner.mfa.pending', [
                'id'=>$user->id,'password_version'=>hash('sha256',$user->password),
                'until'=>now()->timestamp+300,'attempts'=>0,
            ]);
            return to_route('mfa.challenge');
        }

        $request->session()->regenerate();

        if ($request->user()->role === 'dosen') {
            $request->session()->forget('url.intended');
            return to_route('academic.index');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
