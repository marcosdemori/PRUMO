<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewContractsV108Test extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_finance_account_and_clients_without_blade_errors(): void
    {
        $this->seed(DemoSeeder::class);
        $owner = User::where('email', 'admin@prumo.local')->firstOrFail();

        $this->actingAs($owner)->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Financeiro');

        $this->actingAs($owner)->get(route('account.status'))
            ->assertOk()
            ->assertSee('Minha conta')
            ->assertSee('Configuração inicial');

        $this->actingAs($owner)->get(route('clients.index'))
            ->assertOk()
            ->assertSee('CRM e retornos')
            ->assertDontSee('@endsection');
    }

    public function test_account_view_uses_current_onboarding_contract(): void
    {
        $source = file_get_contents(resource_path('views/account/status.blade.php'));

        $this->assertStringContainsString("@foreach(\$onboarding['items'] as \$item)", $source);
        $this->assertStringNotContainsString("['appointment'=>'Primeiro agendamento']", $source);
    }

    public function test_clients_top_actions_do_not_concatenate_custom_and_section_directives(): void
    {
        $source = file_get_contents(resource_path('views/clients/index.blade.php'));

        $this->assertStringNotContainsString('@endprumoPermission@endsection', $source);
    }
}
