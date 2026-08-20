<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\DataPrivacyRequest;
use App\Services\PrivacyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PrivacyController extends Controller
{
    public function index(): View
    {
        $requests=DataPrivacyRequest::with(['client','requestedBy'])->where('company_id',Auth::user()->company_id)->latest()->limit(50)->get();
        return view('privacy.index',compact('requests'));
    }

    public function export(Client $client, PrivacyService $privacy): JsonResponse
    {
        $data=$privacy->export($client,Auth::user());
        $filename='prumo_cliente_'.$client->id.'_'.now()->format('Ymd_His').'.json';
        return response()->json($data,200,['Content-Disposition'=>'attachment; filename="'.$filename.'"','Cache-Control'=>'private, no-store']);
    }

    public function anonymize(Request $request, Client $client, PrivacyService $privacy): RedirectResponse
    {
        $data=$request->validate(['confirmation'=>['required','in:ANONIMIZAR'],'reason'=>['required','string','min:5','max:500']]);
        $privacy->anonymize($client,Auth::user(),$data['reason']);
        return redirect()->route('clients.index',['filter'=>'inactive'])->with('success','Dados pessoais anonimizados. Histórico financeiro/operacional foi preservado sem PII direta.');
    }
}
