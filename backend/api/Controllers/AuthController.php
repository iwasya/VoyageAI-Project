<?php

namespace App\Api\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController {
    public function store(Request $request) {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return new Response(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->createToken('auth')->plainTextToken;

        return new Response([
            'token' => $token,
            'type' => 'Bearer',
            'user' => $user->only('id', 'name', 'email'),
        ], 201);
    }

    public function login(Request $request) {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return new Response(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!Hash::check($request->password, $user->password)) {
            return new Response(['errors' => ['invalid_credentials']], 401);
        }

        $token = $user->createToken('auth')->plainTextToken;

        return new Response([
            'token' => $token,
            'type' => 'Bearer',
            'user' => $user->only('id', 'name', 'email'),
        ], 200);
    }

    public function logout(Request $request) {
        $request->user()->tokens()->save()->revoke();
        return new Response(['message' => 'Logged out'], 200);
    }
}