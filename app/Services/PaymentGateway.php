<?php
namespace App\Services;
interface PaymentGateway
{
    public function createCheckout(array $data): array;
}
