<?php

namespace App\Http\Controllers\Spa;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;


class SpaAuthController extends Controller
{
    /**
     * Register a new user and log them in via the session.
     *
     * Unlike the API-token flow, this does NOT return a token.
     * Authentication is carried by the session cookie that Laravel
     * issues on this response.
     */

    public function register(Request $request)
    {
        $data= $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' =>['required', 'confirmed', 'min:8'],

        ]);
        $user= User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        // Log the new user into the session (web guard).
        Auth::login($user);

        // Protect against session fixation by issuing a fresh session ID.
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Registered and logged in successfully',
            'user' => $user,
        ], 201);
    }

    /**
     * Log a user in using session-based authentication.
     *
     * Uses Auth::attempt (the web guard) instead of issuing a token.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Auth::attempt checks the credentials AND starts the session on success.
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Prevent session fixation: give the authenticated session a new ID.
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Logged in successfully',
            'user' => Auth::user(),
        ]);
    }

     /**
     * Log the user out and fully invalidate the session.
     */
    public function logout(Request $request)
    {
        // Log out of the web guard.
        Auth::guard('web')->logout();

        // Invalidate the session data.
        $request->session()->invalidate();

        // Regenerate the CSRF token so the old one can't be reused.
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }


}
