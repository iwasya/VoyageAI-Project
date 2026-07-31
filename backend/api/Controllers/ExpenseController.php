<?php

namespace App\Api\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\Expense;
use App\Models\Trip;
use Illuminate\Support\Facades\Validator;

class ExpenseController {
    public function store(Request $request) {
        $validator = Validator::make($request->all(), [
            'trip_id' => 'required|exists:trips,id',
            'category' => 'required|string|max:50',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'description' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return new Response(['errors' => $validator->errors()], 422);
        }

        $trip = Trip::find($request->trip_id);
        if (!$trip || $trip->user_id !== $request->user()->id) {
            return new Response(['error' => 'Unauthorized'], 403);
        }

        $expense = $trip->expenses()->create([
            'category' => $request->category,
            'amount' => $request->amount,
            'date' => $request->date,
            'description' => $request->description,
        ]);

        return new Response($expense, 201);
    }

    public function index(Request $request, $tripId) {
        $trip = $request->user()->trips()->find($tripId);
        if (!$trip) {
            return new Response(['error' => 'Trip not found'], 404);
        }

        $expenses = $trip->expenses()->get();
        $total = $expenses->sum('amount');

        return new Response([
            'expenses' => $expenses,
            'total_spent' => $total,
            'budget_remaining' => $trip->budget - $total,
        ], 200);
    }

    public function destroy(Request $request, $id) {
        $expense = Expense::findOrFail($id);
        if ($expense->trip->user_id !== $request->user()->id) {
            return new Response(['error' => 'Unauthorized'], 403);
        }

        $expense->delete();
        return new Response(['message' => 'Expense deleted'], 200);
    }

    public function getSummary(Request $request, $tripId) {
        // Get spending breakdown by category
        $expenses = Expense::where('trip_id', $tripId)->groupBy('category')->sum('amount');
        return new Response($expenses, 200);
    }
}