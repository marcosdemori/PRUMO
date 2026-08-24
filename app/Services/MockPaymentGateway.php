<?php

namespace App\Services;

class MockPaymentGateway implements PaymentGateway
{
    public function createCheckout(array $data): array
    {
        return ['id'=>'prumo_'.uniqid(),'status'=>'pending','url'=>null,'sandbox_url'=>null];
    }

    public function createSubscription(array $data): array
    {
        $id='sub_'.uniqid();
        return [
            'id'=>$id,
            'status'=>'pending',
            'url'=>null,
            'next_payment_date'=>now()->addMonth()->toIso8601String(),
            'raw'=>['id'=>$id,'status'=>'pending'],
        ];
    }

    public function getSubscription(string $subscriptionId): array
    {
        return ['id'=>$subscriptionId,'status'=>'authorized','next_payment_date'=>now()->addMonth()->toIso8601String()];
    }

    public function updateSubscription(string $subscriptionId, array $data): array
    {
        return ['id'=>$subscriptionId,'status'=>$data['status'] ?? 'authorized'] + $data;
    }

    public function getAuthorizedPayment(string $authorizedPaymentId): array
    {
        return [
            'id'=>$authorizedPaymentId,
            'preapproval_id'=>'mock-subscription',
            'currency_id'=>'BRL',
            'transaction_amount'=>0,
            'debit_date'=>now()->toIso8601String(),
            'payment'=>['status'=>'approved'],
        ];
    }
}
