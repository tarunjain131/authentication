<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\JwtHelper;
use App\Http\Controllers\Controller;
use App\Models\Otp;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use DateTime;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class LoginController extends Controller
{
    use ApiResponseTrait;

    private function istNow(): DateTime
    {
        return new DateTime('now', new DateTimeZone('Asia/Kolkata'));
    }

    private function generateOtpCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function saveOtp(int $userId, string $type, string $identifier): string
    {
        $now = $this->istNow();
        $expires = clone $now;
        $expires->modify('+5 minutes');

        Otp::updateOrCreate(
            ['user_id' => $userId, 'type' => $type, 'used' => false],
            [
                'identifier'   => $identifier,
                'otp'          => $code = $this->generateOtpCode(),
                'generated_at' => $now->format('Y-m-d H:i:s'),
                'expires_at'   => $expires->format('Y-m-d H:i:s'),
                'used'         => false,
            ]
        );

        return $code;
    }

    // POST /api/login/register
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|unique:users,email',
            'phone'        => 'required|digits:10|unique:users,phone',
            'profile_image' => 'nullable|image|max:5120',
            'password'      => 'required|string|min:6',
        ], [
            'email.unique'  => 'Email already registered.',
            'phone.unique' => 'Phone number already registered.',
        ]);

        if ($validator->fails()) {
            return $this->failedResponse($validator->errors()->first());
        }
        if ($request->hasFile('profile_image')) {
            $base64Image = base64_encode(file_get_contents($request->file('profile_image')->getRealPath()));
        } else {
            $base64Image = null;
        }

        $user = User::create([
            'name'          => $request->name,
            'email'         => $request->email,
            'phone'         => $request->phone,
            'profile_image' => $base64Image,
            'password'      => Hash::make($request->password),
            'login_count'   => 0,
        ]);

        $emailOtp  = $this->saveOtp($user->id, 'email', $user->email);
        $phoneOtp = $this->saveOtp($user->id, 'phone', $user->phone);

        return $this->successResponse('Registration successful.', [
            'email_otp'  => $emailOtp,
            'phone_otp' => $phoneOtp,
        ]);
    }

    // POST /api/login/generateOTP
    public function generateOTP(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'  => 'required_without:phone|email|nullable',
            'phone' => 'required_without:email|digits:10|nullable',
        ]);

        if ($validator->fails()) {
            return $this->failedResponse($validator->errors()->first());
        }

        if ($request->filled('email')) {
            $user = User::where('email', $request->email)->first();
            if (!$user) {
                return $this->failedResponse('Email not registered.');
            }
            $otp = $this->saveOtp($user->id, 'email', $user->email);
            return $this->successResponse('OTP generated successfully.', ['otp' => $otp]);
        }

        $user = User::where('phone', $request->phone)->first();
        if (!$user) {
            return $this->failedResponse('Phone number not registered.');
        }
        $otp = $this->saveOtp($user->id, 'phone', $user->phone);
        return $this->successResponse('OTP generated successfully.', ['otp' => $otp]);
    }

    // POST /api/login/verifyOTP
    public function verifyOTP(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'  => 'required_without:phone|email|nullable',
            'phone' => 'required_without:email|digits:10|nullable',
            'otp'    => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            return $this->failedResponse($validator->errors()->first());
        }

        $otpType    = $request->filled('email') ? 'email' : 'phone';
        $identifier = $otpType === 'email' ? $request->email : $request->phone;
        $dbField    = $otpType === 'email' ? 'email' : 'phone';

        $user = User::where($dbField, $identifier)->first();
        if (!$user) {
            return $this->failedResponse('User not found.');
        }

        $otpRecord = Otp::where('user_id', $user->id)
            ->where('type', $otpType)
            ->where('used', false)
            ->orderByDesc('id')
            ->first();

        if (!$otpRecord) {
            return $this->failedResponse('No active OTP found. Please request a new one.');
        }

        if ($otpRecord->otp != $request->otp) {
            return $this->failedResponse('Invalid OTP.');
        }

        $now     = $this->istNow();
        $expires = new DateTime($otpRecord->expires_at, new DateTimeZone('Asia/Kolkata'));

        if ($now > $expires) {
            return $this->failedResponse('OTP has expired. Please request a new one.');
        }

        $otpRecord->update(['used' => true]);

        $user->increment('login_count');

        $token = JwtHelper::encode([
            'sub'    => $user->id,
            'email'  => $user->email,
            'mobile' => $user->phone,
        ]);

        return $this->successResponse('Login successful.', [
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'login_count'  => $user->login_count,
        ]);
    }

    // POST /api/logout (JWT protected via middleware)
    public function logout(Request $request)
    {
        $user = $request->auth_user;
        $user->tokens()->delete();
        return $this->successResponse('Logout successful.');
    }
}
