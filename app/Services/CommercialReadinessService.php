<?php

namespace App\Services;

use App\Models\Company;
use App\Models\SaasPlan;
use Illuminate\Support\Facades\Route;

class CommercialReadinessService
{
    public function __construct(private readonly ProductionReadinessService $production, private readonly OnboardingService $onboarding) {}

    public function summary(): array
    {
        $checks = $this->production->checks();
        $add = function (string $key, bool $ok, string $message, bool $critical = true) use (&$checks): void {
            $checks[] = compact('key','ok','message','critical');
        };
        $add('landing', Route::has('landing'), 'Página comercial publicada na rota principal.');
        $add('login', Route::has('login'), 'Acesso do cliente separado da página inicial.');
        $add('public_plans', SaasPlan::where('active',true)->where('slug','!=','legacy')->exists(), 'Existe ao menos um plano comercial ativo.');
        $add('mobile_version', config('prumo.version') === trim((string) file_get_contents(base_path('VERSION'))), 'Versão comercial Web/aplicativo sincronizada em '.config('prumo.version').'.');
        $add('production_url', str_starts_with((string)config('prumo.production_url'),'https://'), 'URL oficial do PRUMO usa HTTPS.');

        $incomplete = 0;
        try {
            foreach (Company::where('active',true)->pluck('id') as $companyId) {
                if (! $this->onboarding->status((int)$companyId)['completed']) $incomplete++;
            }
        } catch (\Throwable) { $incomplete = -1; }
        $add('onboarding', $incomplete === 0, $incomplete < 0 ? 'Não foi possível conferir a implantação das empresas.' : ($incomplete ? "{$incomplete} empresa(s) ainda não finalizaram a implantação." : 'Empresas ativas com implantação concluída.'), false);

        return [
            'checks'=>$checks,
            'passed'=>collect($checks)->where('ok',true)->count(),
            'failed'=>collect($checks)->where('ok',false)->count(),
            'critical_failed'=>collect($checks)->where('ok',false)->where('critical',true)->count(),
        ];
    }
}
