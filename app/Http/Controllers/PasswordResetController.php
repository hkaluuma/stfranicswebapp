<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

class PasswordResetController extends Controller
{
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'recovery_email' => 'required|email',
        ]);

        $user = User::where('recovery_email', $request->recovery_email)->first();

        if (!$user) {
            return response()->json(['message' => 'If a user with that recovery email exists, a reset link has been sent.'], 200);
        }

        $status = Password::sendResetLink(
            ['email' => $user->recovery_email]
        );

        return response()->json(['message' => 'If a user with that recovery email exists, a reset link has been sent.'], 200);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'recovery_email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = User::where('recovery_email', $request->recovery_email)->first();

        if (!$user) {
            return response()->json(['message' => 'Invalid recovery email.'], 400);
        }

        $status = Password::reset(
            [
                'email' => $user->recovery_email,
                'password' => $request->password,
                'password_confirmation' => $request->password_confirmation,
                'token' => $request->token,
            ],
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Password has been reset successfully.'], 200);
        }

        return response()->json(['message' => 'Invalid token or recovery email.'], 400);
    }
}
