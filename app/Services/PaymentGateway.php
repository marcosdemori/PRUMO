<?php

namespace App\Services;

interface PaymentGateway
{
    public function createCheckout(array $data): array;
    public function createSubscription(array $data): array;
    public function getSubscription(string $subscriptionId): array;
    public function updateSubscription(string $subscriptionId, array $data): array;
    public function getAuthorizedPayment(string $authorizedPaymentId): array;
}
