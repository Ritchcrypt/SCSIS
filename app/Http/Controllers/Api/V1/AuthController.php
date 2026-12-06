<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminTotpService;
use App\Models\UserNotification;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{    public function barangays(): JsonResponse
    {
        if (! Schema::hasTable('barangays')) {
            return response()->json([
                'data' => [],
            ]);
        }

        $barangays = DB::table('barangays')
            ->select([
                'id',
                'barangay_name',
            ])
            ->orderBy('barangay_name')
            ->get()
            ->map(
                fn ($barangay): array => [
                    'id' => (int) $barangay->id,
                    'name' => (string) $barangay->barangay_name,
                ]
            )
            ->values()
            ->all();

        return response()
            ->json([
                'data' => $barangays,
            ])
            ->header(
                'Cache-Control',
                'public, max-age=300'
            );
    }


    public function register(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name'));
        $email = Str::lower(trim((string) $request->input('email')));
        $contactNumber = (string) preg_replace(
            '/[\s\-\(\)]+/',
            '',
            trim((string) $request->input('contact_number'))
        );

        if (Str::startsWith($contactNumber, '+63')) {
            $contactNumber = '0'.substr($contactNumber, 3);
        }

        $address = (string) preg_replace(
            '/\s+/',
            ' ',
            trim((string) $request->input('address'))
        );

        $request->merge([
            'name' => $name,
            'email' => $email,
            'contact_number' => $contactNumber,
            'address' => $address,
        ]);

        $throttleKey = 'registration|'.($request->ip() ?? 'unknown');

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => 'Too many registration attempts. Try again later.',
                'retry_after' => $seconds,
            ], 429, [
                'Retry-After' => (string) $seconds,
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'contact_number' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
            ],
            'address' => ['required', 'string', 'max:500'],
            'barangay_id' => [
                'required',
                'integer',
                'exists:barangays,id',
            ],
            'date_of_birth' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.now()->subYears(18)->toDateString(),
                'after_or_equal:'.now()->subYears(120)->toDateString(),
            ],
            'age_confirmation' => ['sometimes', 'accepted'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ], [
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Enter a valid Philippine mobile number, such as 09123456789.',
            'address.required' => 'Complete address is required.',
            'address.max' => 'Address must not exceed 500 characters.',
            'barangay_id.required' => 'Select your barangay of residence.',
            'barangay_id.exists' => 'Choose a valid barangay from the list.',
            'date_of_birth.required' => 'Date of birth is required.',
            'date_of_birth.date_format' => 'Enter a valid date of birth.',
            'date_of_birth.before_or_equal' => 'Resident registration is limited to persons 18 years old or older.',
            'date_of_birth.after_or_equal' => 'Enter a plausible date of birth.',
            'age_confirmation.accepted' => 'You must confirm that your date of birth is accurate and that you are at least 18 years old.',
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'contact_number' => $validated['contact_number'],
            'address' => $validated['address'],
            'barangay_id' => (int) $validated['barangay_id'],
            'date_of_birth' => $validated['date_of_birth'],
            'age_attested_at' => now(),
            'password' => Hash::make($validated['password']),
            'role' => 'resident',
            'is_active' => false,
            'registration_review_status' => 'pending',
            'status' => false,
        ]);

        if (
            Schema::hasTable('notifications')
            && Schema::hasColumn('notifications', 'user_id')
        ) {
            $adminIds = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->pluck('id');

            foreach ($adminIds as $adminId) {
                UserNotification::query()->create([
                    'user_id' => $adminId,
                    'type' => 'user_registration',
                    'source_id' => $user->id,
                    'title' => 'New resident registration',
                    'message' => "{$user->name} registered a resident account and is awaiting administrator approval.",
                    'is_read' => false,
                ]);
            }
        }

        event(new Registered($user));

        RateLimiter::hit($throttleKey, 600);

        return response()->json([
            'message' => 'Your resident account was created successfully and is awaiting administrator approval.',
            'approval_required' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            'theme_mode' => Schema::hasColumn('users', 'theme_mode')
                ? strtolower(
                    trim(
                        (string) ($user->theme_mode ?: 'system')
                    )
                )
                : 'system',
            'theme_custom_color' => Schema::hasColumn(
                'users',
                'theme_custom_color'
            )
                ? $user->theme_custom_color
                : null,
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'device_name' => trim((string) $request->input('device_name')),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
            'mfa_code' => ['nullable', 'string', 'max:32'],
        ]);

        $throttleKey = $this->throttleKey(
            $validated['email'],
            $request->ip()
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            event(new Lockout($request));

            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => __('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ]),
                'retry_after' => $seconds,
            ], 429, [
                'Retry-After' => (string) $seconds,
            ]);
        }

        $credentials = [
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => true,
        ];

        if (! Auth::guard('web')->once($credentials)) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json([
                'message' => __('auth.failed'),
                'errors' => [
                    'email' => [__('auth.failed')],
                ],
            ], 422);
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json([
                'message' => __('auth.failed'),
                'errors' => [
                    'email' => [__('auth.failed')],
                ],
            ], 422);
        }

        // Password verification must not issue a token for any enrolled account
        // until its second factor has been verified.
        if (! empty($user->mfa_secret)) {
            $code = trim((string) ($validated['mfa_code'] ?? ''));
            if ($code === '') {
                return response()->json([
                    'mfa_required' => true,
                    'message' => 'Enter your account authenticator code.',
                ], 202);
            }

            if (! app(AdminTotpService::class)->verifyAndConsume($user, $code)) {
                RateLimiter::hit($throttleKey, 60);
                return response()->json([
                    'mfa_required' => true,
                    'message' => 'Invalid or previously used authenticator code.',
                ], 422);
            }
        }

        RateLimiter::clear($throttleKey);

        // Independent of Sanctum's null global expiration setting.
        $token = $user->createToken(
            $validated['device_name'],
            ['mobile'],
            now()->addDays(30)
        );

        event(new Login('sanctum', $user, false));

        if (Schema::hasColumn('users', 'last_seen_at')) {
            $seenAt = now();

            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'last_seen_at' => $seenAt,
                ]);

            $user->last_seen_at = $seenAt;
        }

        return response()->json([
            'message' => 'Login successful.',
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'user' => $this->userPayload($user),
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->merge([
            'email' => Str::lower(
                trim((string) $request->input('email'))
            ),
        ]);

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Existing TabangNow password-reset broker
        |--------------------------------------------------------------------------
        |
        | This is the same broker used by the website. The response remains
        | neutral so the API does not disclose whether an account exists.
        |
        */
        // The same Laravel broker and Brevo notification are used by web,
        // mobile, and administrator-initiated password resets. Never disclose
        // whether an account exists or expose provider response bodies.
        try {
            $status = Password::sendResetLink([
                'email' => $validated['email'],
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Mobile password reset delivery failed.', [
                'exception_type' => get_class($exception),
                'exception_code' => (string) $exception->getCode(),
                'reason' => \App\Support\PasswordResetFailure::classify($exception),
                'transport' => 'brevo_api',
            ]);

            return response()->json([
                'message' => 'Password reset email is temporarily unavailable. Please try again later.',
            ], 503)->header('Cache-Control', 'no-store, private');
        }

        // Both unknown-account and throttled responses must remain neutral.
        if ($status === Password::RESET_LINK_SENT
            || $status === Password::INVALID_USER
            || $status === Password::RESET_THROTTLED) {
            return response()->json([
                'message' => 'A reset link will be sent if the account exists.',
            ])->header('Cache-Control', 'no-store, private');
        }

        Log::warning('Mobile password reset broker returned an unexpected status.', [
            'status' => (string) $status,
        ]);

        return response()->json([
            'message' => 'Password reset email is temporarily unavailable. Please try again later.',
        ], 503)->header('Cache-Control', 'no-store, private');
    }
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return response()->json([
            'user' => $this->userPayload($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $accessToken = $user->currentAccessToken();

        if ($accessToken instanceof PersonalAccessToken) {
            $accessToken->delete();
        }

        if (Schema::hasColumn('users', 'last_seen_at')) {
            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'last_seen_at' => null,
                ]);

            $user->last_seen_at = null;
        }

        event(new Logout('sanctum', $user));

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }

    private function throttleKey(
        string $email,
        ?string $ipAddress
    ): string {
        return Str::transliterate(
            Str::lower(trim($email))
            .'|'
            .($ipAddress ?? 'unknown')
        );
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'contact_number' => Schema::hasColumn('users', 'contact_number')
                ? $user->contact_number
                : null,
            'address' => Schema::hasColumn('users', 'address')
                ? $user->address
                : null,
            'role' => $user->role,
            'theme_mode' => Schema::hasColumn('users', 'theme_mode')
                ? strtolower(
                    trim(
                        (string) ($user->theme_mode ?: 'system')
                    )
                )
                : 'system',
            'theme_custom_color' => Schema::hasColumn(
                'users',
                'theme_custom_color'
            )
                ? $user->theme_custom_color
                : null,
            'barangay_id' => $user->barangay_id,
            'has_profile_photo' => Schema::hasColumn('users', 'profile_photo_path')
                && ! empty($user->profile_photo_path),
            'profile_photo_version' => optional($user->updated_at)
                ->toIso8601String(),
        ];
    }
}
