<?php

namespace App\Services;

use Stripe\Stripe;
use Stripe\Customer;
use Stripe\Charge;
use Stripe\Refund;
use Stripe\ApiResource;

class PaymentService {
    protected $stripe;

    public function __construct(string $secretKey) {
        Stripe::setApiKey($secretKey);
        $this->stripe = new Stripe();
    }

    public function createCustomer(array $customerData) {
        return Customer::create([
            'email' => $customerData['email'],
            'name' => $customerData['name'],
            'description' => 'VoyageAI User',
        ]);
    }

    public function chargePayment(string $paymentMethodId, int $amount, string $currency = 'usd') {
        return Charge::create([
            'amount' => $amount,
            'currency' => $currency,
            'payment_method' => $paymentMethodId,
            'confirmation_method' => 'manual',
            'confirm' => true,
            'description' => 'Trip Booking Payment',
        ]);
    }

    public function refundPayment(string $chargeId) {
        return Refund::create(['charge' => $chargeId]);
    }

    public function createPricingPlan(array $planData) {
        // Create subscription pricing plan for premium features
        return \Stripe\PricingPlan::create([
            'amount' => $planData['amount'],
            'currency' => $planData['currency'] ?? 'usd',
            'interval' => $planData['interval'] ?? 'month',
            'nickname' => $planData['name'],
        ]);
    }

    public function getTransactionHistory(string $userId, array $filters = []) {
        // Retrieve all charges for a user
        return Charge::all([
            'customer' => $userId,
            'created' => ['gte' => $filters['start_date'] ?? null],
        ]);
    }
}