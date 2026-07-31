<?php

namespace App\Controllers;

use App\Models\Expense;
use App\Models\Trip;
use Illuminate\Http\Response;

class ExpenseController {
    public function store($request) {
        $validated = $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'category' => 'required|string',
            'amount' => 'required|numeric',
        ]);

        $trip = Trip::findOrFail($validated['trip_id']);
        if ($trip->user_id !== auth()->user()->id) {
            return new Response(['error' => 'Unauthorized'], 403);
        }

        $expense = Expense::create([
            ...$validated,
        ]);

        return new Response($expense, 201);
    }

    public function index($request) {
        $expenses = Expense::where('trip_id', $request->input('trip_id'))->get();
        return new Response($expenses, 200);
    }
}