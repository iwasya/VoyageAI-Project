<?php

namespace App\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController {
    public function register($request) {
        // Validate input
        // Create user with password hashing
        return response(['message' => 'User registered successfully'], 201);
    }

    public function login($request) {
        // Validate credentials
        // Authenticate user and generate JWT token
        return response(['token' => 'jwt-token', 'user' => $user], 200);
    }

    public function logout($request) {
        // Invalidate token
        return response(['message' => 'Logged out'], 200);
    }
}