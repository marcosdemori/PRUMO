<?php

namespace App\Support;

final class SaasPlanCatalog
{
    public static function plans(): array
    {
        return [
            'starter' => [
                'name' => 'Starter',
                'description' => 'Para profissionais e operações compactas.',
                'monthly_price' => 49,
                'trial_days' => 7,
                'max_branches' => 1,
                'max_users' => 3,
                'max_professionals' => 2,
                'max_monthly_appointments' => 300,
                'features' => ['commercial' => true],
                'active' => true,
                'sort_order' => 10,
            ],
            'profissional' => [
                'name' => 'Profissional',
                'description' => 'Para barbearias com equipe e rotina de gestão completa.',
                'monthly_price' => 89,
                'trial_days' => 7,
                'max_branches' => 2,
                'max_users' => 10,
                'max_professionals' => 8,
                'max_monthly_appointments' => 1500,
                'features' => ['commercial' => true],
                'active' => true,
                'sort_order' => 20,
            ],
            'rede' => [
                'name' => 'Rede',
                'description' => 'Para operações com mais unidades e equipes maiores.',
                'monthly_price' => 149,
                'trial_days' => 7,
                'max_branches' => 10,
                'max_users' => 50,
                'max_professionals' => 40,
                'max_monthly_appointments' => 10000,
                'features' => ['commercial' => true],
                'active' => true,
                'sort_order' => 30,
            ],
        ];
    }
}
