<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\CompanyProfile;
use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\Service;

class OnboardingService
{
    public function profile(int $companyId): CompanyProfile
    {
        return CompanyProfile::firstOrCreate(['company_id' => $companyId], ['booking_enabled' => true]);
    }

    public function status(int $companyId): array
    {
        $profile = CompanyProfile::firstOrNew(['company_id' => $companyId], ['booking_enabled' => true]);
        $profileReady = filled($profile->public_phone) && filled($profile->city) && filled($profile->state);
        $items = [
            'profile' => ['done'=>$profileReady, 'label'=>'Perfil público', 'description'=>'Telefone, cidade e estado da barbearia.'],
            'branch' => ['done'=>Branch::where('company_id',$companyId)->where('active',true)->exists(), 'label'=>'Unidade', 'description'=>'Ao menos uma unidade ativa.'],
            'professional' => ['done'=>Professional::where('company_id',$companyId)->where('active',true)->exists(), 'label'=>'Profissional', 'description'=>'Ao menos um profissional ativo.'],
            'service' => ['done'=>Service::where('company_id',$companyId)->where('active',true)->exists(), 'label'=>'Serviço', 'description'=>'Ao menos um serviço disponível.'],
            'schedule' => ['done'=>ProfessionalSchedule::whereHas('professional', fn($q)=>$q->where('company_id',$companyId)->where('active',true))->where('is_working',true)->exists(), 'label'=>'Horários', 'description'=>'Expediente configurado para um profissional.'],
            'booking' => ['done'=>(bool)$profile->booking_enabled, 'label'=>'Agendamento online', 'description'=>'Canal público liberado para receber horários.'],
        ];
        $done = collect($items)->where('done',true)->count();
        return [
            'profile'=>$profile,
            'items'=>$items,
            'done'=>$done,
            'total'=>count($items),
            'percent'=>(int)round(($done/max(count($items),1))*100),
            'ready'=>collect($items)->every(fn($item)=>(bool)$item['done']),
            'completed'=>(bool)$profile->onboarding_completed_at,
        ];
    }
}
