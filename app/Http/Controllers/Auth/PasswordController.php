<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PasswordController extends Controller
{
    use ApiResponseTrait;

    // POST /api/password/change-password  (JWT protected via middleware)
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'old_password'     => 'required|string',
            'new_password'     => 'required|string|min:6',
            'confirm_password' => 'required|string|same:new_password',
        ]);

        if ($validator->fails()) {
            return $this->failedResponse($validator->errors()->first());
        }

        /** @var User $user */
        $user = $request->auth_user;

        if (!Hash::check($request->old_password, $user->password)) {
            return $this->failedResponse('Invalid credentials.');
        }

        if (Hash::check($request->new_password, $user->password)) {
            return $this->failedResponse('Old password not allowed.');
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return $this->successResponse('Password changed successfully.');
    }

    // POST /api/password/verify-password  (no auth)
    public function verifyPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->failedResponse($validator->errors()->first());
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return $this->failedResponse('User not found.');
        }

        $matches = Hash::check($request->password, $user->password);

        return $this->successResponse('Password verification complete.', ['match' => $matches]);
    }
}
