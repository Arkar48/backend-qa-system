<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\RegisterRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Mail\PasswordResetMail;

class AuthController extends Controller
{
    /**
     * User Registration
     */
    public function register(RegisterRequest $request)
    {
        Log::info('User registration request', ['request' => $request->all()]);
        $user = User::create([
            'name'          => $request->name,
            'email'         => $request->email,
            'phone'         => $request->phone ?? null,
            'password'      => Hash::make($request->password),
            'role_id'       => $request->role_id,
            'status'        => 'active',
            'department_id' => $request->department_id,
        ]);
        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'message' => 'Registration successful',
            'user'    => $user,
            'token'   => $token,
        ], 201);
    }


    /**
     * Login User
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required'
        ]);

        // Check credentials
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid email or password'
            ], 401);
        }

        $user = Auth::user()->load(['role', 'department']);

        $userData = [
            'id'              => $user->id,
            'name'            => $user->name,
            'email'           => $user->email,
            'phone'           => $user->phone,
            'status'          => $user->status,
            // 'agreed_terms'    => $user->agreed_terms,
            'role'       => optional($user->role)->name,
            'department' => optional($user->department)->name,
            'created_at'      => $user->created_at,
            'updated_at'      => $user->updated_at,
        ];

        // Create token
        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'status'  => true,
            'message' => 'Login successful',
            'user'    => $userData,
            'token'   => $token
        ]);
    }


    /**
     * Forgot Password
     */

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'email' => $request->email,
                'token' => Hash::make($token),
                'created_at' => now()
            ]
        );

        $resetLink = env('FRONTEND_URL') . 
        '/reset-password?token=' . $token . 
        '&email=' . $request->email;

        Mail::to($request->email)->send(new PasswordResetMail($resetLink));

        // Send password reset email
        try {
            $mailDriver = config('mail.default');
            Log::info('Attempting to send password reset email', [
                'email' => $request->email,
                'mail_driver' => $mailDriver,
                'token' => $token
            ]);

            // Mail::to($request->email)->send(new PasswordResetMail($token, $request->email));

            
            // If using log driver, inform user to check logs
            if ($mailDriver === 'log') {
                Log::info('Password reset email logged (not sent)', [
                    'email' => $request->email,
                    'note' => 'Check storage/logs/laravel.log for email content'
                ]);
                
                return response()->json([
                    'status' => true,
                    'message' => 'Password reset email has been generated. Since mail driver is set to "log", please check storage/logs/laravel.log for the email content. To receive actual emails, configure SMTP in .env file.',
                    'mail_driver' => $mailDriver,
                    'token' => $token, // Include token for testing when using log driver
                ]);
            }
            
            return response()->json([
                'status' => true,
                'message' => 'Password reset link has been sent to your email address.'
            ]);
        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();
            $userFriendlyMessage = 'Failed to send email. Please try again later.';
            
            // Check for Gmail App Password error
            if (str_contains($errorMessage, 'Application-specific password required') || 
                str_contains($errorMessage, '534-5.7.9')) {
                $userFriendlyMessage = 'Gmail authentication failed. Please use an App Password instead of your regular password. See FIX_GMAIL_APP_PASSWORD.md for instructions.';
            }
            
            Log::error('Failed to send password reset email', [
                'email' => $request->email,
                'error' => $errorMessage,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status' => false,
                'message' => $userFriendlyMessage,
                'error_details' => config('app.debug') ? $errorMessage : null,
                'help' => str_contains($errorMessage, 'Application-specific password') 
                    ? 'Generate App Password at: https://myaccount.google.com/apppasswords' 
                    : null
            ], 500);
        }
    }

    /**
     * Verify reset token
     */
    public function verifyResetToken(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
        ]);

        $reset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$reset) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid reset token'
            ], 400);
        }

        // Check if token is expired (60 minutes)
        $tokenAge = now()->diffInMinutes($reset->created_at);
        if ($tokenAge > 60) {
            DB::table('password_reset_tokens')
                ->where('email', $request->email)
                ->delete();
                
            return response()->json([
                'status' => false,
                'message' => 'Reset token has expired. Please request a new one.'
            ], 400);
        }

        if (!Hash::check($request->token, $reset->token)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid reset token'
            ], 400);
        }

        return response()->json([
            'status' => true,
            'message' => 'Token is valid'
        ]);
    }

    /**
     * Reset password
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $reset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$reset) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid or expired reset token'
            ], 400);
        }

        // Check if token is expired (60 minutes)
        $tokenAge = now()->diffInMinutes($reset->created_at);
        if ($tokenAge > 60) {
            DB::table('password_reset_tokens')
                ->where('email', $request->email)
                ->delete();
                
            return response()->json([
                'status' => false,
                'message' => 'Reset token has expired. Please request a new one.'
            ], 400);
        }

        if (!Hash::check($request->token, $reset->token)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid reset token'
            ], 400);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not found'
            ], 404);
        }

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        // Delete token after successful password reset
        DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->delete();

        return response()->json([
            'status' => true,
            'message' => 'Password reset successful. You can now login with your new password.'
        ]);
    }

    /**
     * Test email sending (for debugging)
     */
    public function testEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        try {
            $mailDriver = config('mail.default');
            $mailConfig = [
                'driver' => $mailDriver,
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'username' => config('mail.mailers.smtp.username'),
                'encryption' => config('mail.mailers.smtp.encryption'),
                'from_address' => config('mail.from.address'),
            ];

            // Test sending email
            $token = Str::random(64);
            // Mail::to($request->email)->send(new PasswordResetMail($token, $request->email));
            $resetLink = env('FRONTEND_URL') . 
                '/reset-password?token=' . $token . 
                '&email=' . $request->email;

            Mail::to($request->email)->send(new PasswordResetMail($resetLink));
            
            return response()->json([
                'status' => true,
                'message' => 'Test email sent successfully',
                'mail_config' => $mailConfig,
                'note' => $mailDriver === 'log' ? 'Email logged to storage/logs/laravel.log (not actually sent)' : 'Email should be in inbox'
            ]);
        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();
            $helpMessage = null;
            
            // Check for authentication errors
            if (str_contains($errorMessage, '535') || str_contains($errorMessage, 'Username and Password not accepted')) {
                $helpMessage = 'The password in your .env file is incorrect. You need a Gmail App Password (not your regular password). Get it from: https://myaccount.google.com/apppasswords';
            } elseif (str_contains($errorMessage, '534') || str_contains($errorMessage, 'Application-specific password required')) {
                $helpMessage = 'You need to use a Gmail App Password. Generate one at: https://myaccount.google.com/apppasswords';
            }
            
            return response()->json([
                'status' => false,
                'message' => 'Failed to send test email',
                'error' => $errorMessage,
                'help' => $helpMessage,
                'instructions' => $helpMessage ? [
                    '1. Go to: https://myaccount.google.com/apppasswords',
                    '2. Make sure 2-Step Verification is enabled first',
                    '3. Generate an App Password for "Mail"',
                    '4. Copy the 16-character password',
                    '5. Update MAIL_PASSWORD in .env file',
                    '6. Run: php artisan config:clear'
                ] : null,
                'trace' => config('app.debug') ? $e->getTraceAsString() : null
            ], 500);
        }
    }


    /**
     * Logout User
     */
    // public function logout(Request $request)
    // {
    //     // Revoke only current token
    //     $request->user()->currentAccessToken()->delete();

    //     return response()->json([
    //         'status'  => true,
    //         'message' => 'Logout successful'
    //     ]);
    // }
}
