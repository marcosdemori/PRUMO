<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\CompanyProfile;
use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class SaasService
{
    public function subscription(Company|int $company): ?CompanySubscription
    {
        if ($company instanceof Company && $company->relationLoaded('subscription')) {
            return $company->subscription;
        }

        $companyId = $company instanceof Company ? $company->id : $company;
        return CompanySubscription::with('plan')->where('company_id', $companyId)->first();
    }

    public function accessState(Company|int $company): array
    {
        $companyModel = $company instanceof Company ? $company : Company::find($company);
        if (! $companyModel || ! $companyModel->active) return ['allowed'=>false, 'reason'=>'company_inactive', 'message'=>'A conta desta barbearia está desativada.'];
        $subscription = $this->subscription($companyModel);
        if (! $subscription) return ['allowed'=>false, 'reason'=>'subscription_missing', 'message'=>'A assinatura do PRUMO precisa ser configurada.'];

        $now = now();
        if ($subscription->status === 'trial') {
            $allowed = ! $subscription->trial_ends_at || $subscription->trial_ends_at->gte($now);
            return ['allowed'=>$allowed, 'reason'=>$allowed ? 'trial' : 'trial_expired', 'message'=>$allowed ? 'Período de avaliação ativo.' : 'O período de avaliação terminou.', 'subscription'=>$subscription];
        }
        if ($subscription->status === 'active') {
            if (! $subscription->current_period_end || $subscription->current_period_end->gte($now)) return ['allowed'=>true, 'reason'=>'active', 'message'=>'Assinatura ativa.', 'subscription'=>$subscription];
            if ($subscription->grace_until && $subscription->grace_until->gte($now)) return ['allowed'=>true, 'reason'=>'grace', 'message'=>'Assinatura em período de tolerância.', 'subscription'=>$subscription];
            return ['allowed'=>false, 'reason'=>'expired', 'message'=>'O período da assinatura terminou.', 'subscription'=>$subscription];
        }
        if ($subscription->status === 'past_due') {
            $allowed = $subscription->grace_until && $subscription->grace_until->gte($now);
            return ['allowed'=>$allowed, 'reason'=>$allowed ? 'past_due_grace' : 'past_due', 'message'=>$allowed ? 'Pagamento pendente dentro do período de tolerância.' : 'A assinatura possui pagamento pendente.', 'subscription'=>$subscription];
        }
        return ['allowed'=>false, 'reason'=>$subscription->status, 'message'=>$subscription->status === 'suspended' ? 'A conta está suspensa pela administração do PRUMO.' : 'A assinatura está cancelada.', 'subscription'=>$subscription];
    }

    public function canAccess(Company|int $company): bool { return (bool) ($this->accessState($company)['allowed'] ?? false); }

    public function usage(int $companyId): array
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        return [
            'branches' => Branch::where('company_id',$companyId)->where('active',true)->count(),
            'users' => User::where('company_id',$companyId)->where('active',true)->count(),
            'professionals' => Professional::where('company_id',$companyId)->where('active',true)->count(),
            'monthly_appointments' => Appointment::where('company_id',$companyId)->whereBetween('scheduled_at',[$monthStart,$monthEnd])->whereNotIn('status',['cancelled','no_show'])->count(),
        ];
    }

    public function onboarding(int $companyId): array
    {
        $profile = CompanyProfile::where('company_id',$companyId)->first();
        $items = [
            'profile' => (bool) ($profile && $profile->public_phone && $profile->city && $profile->state),
            'branch' => Branch::where('company_id',$companyId)->where('active',true)->exists(),
            'owner' => User::where('company_id',$companyId)->whereIn('role',['owner','admin'])->where('active',true)->exists(),
            'professional' => Professional::where('company_id',$companyId)->where('active',true)->exists(),
            'service' => Service::where('company_id',$companyId)->where('active',true)->exists(),
            'schedule' => ProfessionalSchedule::whereHas('professional',fn($q)=>$q->where('company_id',$companyId)->where('active',true))->where('is_working',true)->exists(),
        ];
        $done = collect($items)->filter()->count();
        return ['items'=>$items, 'done'=>$done, 'total'=>count($items), 'percent'=>(int) round(($done / max(count($items),1))*100)];
    }

    public function assertCanCreateBranch(int $companyId): void
    {
        $plan = CompanySubscription::with('plan')->where('company_id',$companyId)->lockForUpdate()->first()?->plan;
        if (! $plan || $plan->max_branches === null) return;
        $current = Branch::where('company_id',$companyId)->where('active',true)->count();
        if ($current >= $plan->max_branches) throw ValidationException::withMessages(['plan' => "Seu plano permite até {$plan->max_branches} unidades ativas."]);
    }

    public function assertCanCreateUser(int $companyId): void
    {
        $plan = CompanySubscription::with('plan')->where('company_id',$companyId)->lockForUpdate()->first()?->plan;
        if (! $plan || $plan->max_users === null) return;
        $current = User::where('company_id',$companyId)->where('active',true)->count();
        if ($current >= $plan->max_users) throw ValidationException::withMessages(['plan' => "Seu plano permite até {$plan->max_users} usuários ativos."]);
    }

    public function assertCanCreateProfessional(int $companyId): void
    {
        $plan = CompanySubscription::with('plan')->where('company_id',$companyId)->lockForUpdate()->first()?->plan;
        if (! $plan || $plan->max_professionals === null) return;
        $current = Professional::where('company_id',$companyId)->where('active',true)->count();
        if ($current >= $plan->max_professionals) throw ValidationException::withMessages(['plan' => "Seu plano permite até {$plan->max_professionals} profissionais ativos."]);
    }

    public function assertCanCreateAppointment(int $companyId, CarbonInterface $scheduledAt): void
    {
        $plan = CompanySubscription::with('plan')->where('company_id',$companyId)->lockForUpdate()->first()?->plan;
        if (! $plan || $plan->max_monthly_appointments === null) return;
        $start = $scheduledAt->copy()->startOfMonth(); $end = $scheduledAt->copy()->endOfMonth();
        $current = Appointment::where('company_id',$companyId)->whereBetween('scheduled_at',[$start,$end])->whereNotIn('status',['cancelled','no_show'])->count();
        if ($current >= $plan->max_monthly_appointments) throw ValidationException::withMessages(['plan' => "O limite de {$plan->max_monthly_appointments} agendamentos do plano para este mês foi atingido."]);
    }
}
