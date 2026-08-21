<?php
namespace App\Services;
class MockPaymentGateway implements PaymentGateway
{
    public function createCheckout(array $data): array
    {
        return ['id'=>'prumo_'.uniqid(),'status'=>'pending','url'=>null,'sandbox_url'=>null];
    }
}
