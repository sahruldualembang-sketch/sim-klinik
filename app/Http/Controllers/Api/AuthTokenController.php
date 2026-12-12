<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthTokenController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Kredensial tidak valid.']);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'Akun tidak aktif.']);
        }

        $abilities = [];
        if ($user->can('patients.view')) {
            $abilities[] = 'patients:read';
        }
        if ($user->can('queues.view') || $user->can('registrations.view') || $user->can('medical-records.view')) {
            $abilities[] = 'visits:read';
        }
        if ($user->hasRole('admin') || $user->can('integrations.manage')) {
            $abilities[] = 'integrations:write';
        }
        if ($user->hasRole('admin')) {
            $abilities[] = 'medical-records:read';
        }

        $token = $user->createToken($data['device_name'], $abilities);

        activity('api')
            ->causedBy($user)
            ->withProperties(['device' => $data['device_name'], 'abilities' => $abilities])
            ->log('Menerbitkan token API');

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => $abilities,
        ]);
    }
}