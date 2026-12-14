<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/* UC5 Admin Login and UC12 Admin Logout (FR9 to FR12). */
class AuthController extends Controller
{
    /* Not behind the admin middleware, so the first visit still receives the CSRF cookie. */
    public function me(): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['message' => 'Please log in.'], 401);
        }

        return response()->json(['username' => Auth::user()->username]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        /* One general message for both a wrong username and a wrong password (FR10). */
        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password']])) {
            return response()->json(['message' => 'Invalid username or password.'], 401);
        }

        $request->session()->regenerate();

        return response()->json(['username' => Auth::user()->username]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
