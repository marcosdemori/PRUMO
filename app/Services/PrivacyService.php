<?php

namespace App\Services;

use App\Models\Client;
use App\Models\DataPrivacyRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PrivacyService
{
    public function export(Client $client, User $user): array
    {
        $this->assertSameCompany($client,$user);
        $client->load(['preference','photos','crmNotes','contactLogs','appointments','orders.items','orders.payments','packages','memberships','loyaltyAccount','waitlistEntries']);
        $request = DataPrivacyRequest::create([
            'company_id'=>$client->company_id,'client_id'=>$client->id,'requested_by_user_id'=>$user->id,
            'type'=>'export','status'=>'completed','notes'=>'Exportação de dados do titular em JSON.','completed_at'=>now(),
        ]);
        return [
            'generated_at'=>now()->toIso8601String(),'request_id'=>$request->id,'client'=>$client->only(['id','name','phone','email','birth_date','notes','marketing_opt_in','marketing_opt_in_at','marketing_opt_out_at','created_at','updated_at']),
            'preference'=>$client->preference,'notes_history'=>$client->crmNotes,'contact_history'=>$client->contactLogs,
            'appointments'=>$client->appointments,'orders'=>$client->orders,'packages'=>$client->packages,'memberships'=>$client->memberships,
            'loyalty_account'=>$client->loyaltyAccount,'waitlist'=>$client->waitlistEntries,
            'photos'=>$client->photos->map(fn($photo)=>$photo->only(['id','caption','taken_at','created_at'])),
        ];
    }

    public function anonymize(Client $client, User $user, string $reason): DataPrivacyRequest
    {
        $this->assertSameCompany($client,$user);
        $hasFuture = $client->appointments()->whereIn('status',['scheduled','confirmed','in_service'])->where('scheduled_at','>=',now())->exists();
        $hasOpenOrder = $client->orders()->where('status','open')->exists();
        if ($hasFuture || $hasOpenOrder) {
            $request = DataPrivacyRequest::create([
                'company_id'=>$client->company_id,'client_id'=>$client->id,'requested_by_user_id'=>$user->id,'type'=>'anonymize','status'=>'blocked',
                'notes'=>'Bloqueada por agendamento futuro ou comanda aberta. Motivo: '.$reason,
            ]);
            throw ValidationException::withMessages(['privacy'=>'Finalize/cancele agendamentos futuros e comandas abertas antes de anonimizar. Solicitação #'.$request->id.' registrada.']);
        }
        $photos = $client->photos()->get(['disk','path']);
        $request = DB::transaction(function () use ($client,$user,$reason) {
            // Remove também a identidade Mobile/Google e seus tokens/dispositivos.
            // Manter essa conta após anonimizar o cliente preservaria PII e acesso ativo.
            $client->appAccount?->delete();
            $client->photos()->delete();
            $client->crmNotes()->delete();
            $client->contactLogs()->delete();
            $client->preference()->delete();
            $client->messages()->whereIn('status',['pending','sending','failed'])->update(['status'=>'cancelled','error_message'=>'Cliente anonimizado.']);
            $client->waitlistEntries()->whereIn('status',['waiting','contacted'])->update(['status'=>'cancelled']);
            $client->update([
                'name'=>'Cliente anonimizado #'.$client->id,
                'phone'=>'anon-'.$client->company_id.'-'.$client->id,
                'email'=>null,'birth_date'=>null,'notes'=>null,'marketing_opt_in'=>false,
                'marketing_opt_in_at'=>null,'marketing_opt_out_at'=>now(),'active'=>false,
            ]);
            return DataPrivacyRequest::create([
                'company_id'=>$client->company_id,'client_id'=>$client->id,'requested_by_user_id'=>$user->id,
                'type'=>'anonymize','status'=>'completed','notes'=>$reason,'completed_at'=>now(),
            ]);
        });
        foreach ($photos as $photo) {
            try { Storage::disk($photo->disk)->delete($photo->path); } catch (\Throwable $e) { report($e); }
        }
        return $request;
    }

    private function assertSameCompany(Client $client, User $user): void
    {
        abort_unless($user->company_id && $client->company_id === $user->company_id, 404);
    }
}
