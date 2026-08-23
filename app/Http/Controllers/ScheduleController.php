<?php

namespace App\Http\Controllers;

use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\ScheduleBlock;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function updateHours(Request $request, Professional $professional): RedirectResponse|JsonResponse
    {
        abort_unless($professional->company_id === Auth::user()->company_id, 404);
        $data = $request->validate([
            'weekday' => ['required', 'integer', 'between:0,6'],
            'is_working' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
        ]);

        $isWorking = $request->boolean('is_working');
        if ($isWorking && (! ($data['start_time'] ?? null) || ! ($data['end_time'] ?? null))) {
            throw ValidationException::withMessages(['start_time' => 'Informe início e fim do expediente.']);
        }
        if ($isWorking && $data['start_time'] >= $data['end_time']) {
            throw ValidationException::withMessages(['end_time' => 'O fim do expediente deve ser posterior ao início.']);
        }

        ProfessionalSchedule::updateOrCreate(
            ['professional_id' => $professional->id, 'weekday' => $data['weekday']],
            [
                'company_id' => $professional->company_id,
                'start_time' => $isWorking ? $data['start_time'] : null,
                'end_time' => $isWorking ? $data['end_time'] : null,
                'is_working' => $isWorking,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Horário salvo.']);
        }

        return back()->with('success', 'Horário de trabalho atualizado.');
    }

    public function storeBlock(Request $request): RedirectResponse
    {
        $companyId = Auth::user()->company_id;
        $data = $request->validate([
            'professional_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:150'],
        ]);

        $professional = Professional::where('company_id', $companyId)->whereKey($data['professional_id'])->firstOrFail();
        $start = Carbon::parse($data['starts_at']);
        $end = Carbon::parse($data['ends_at']);
        if ($end->lte($start)) {
            throw ValidationException::withMessages(['ends_at' => 'O fim do bloqueio deve ser posterior ao início.']);
        }

        ScheduleBlock::create([
            'company_id' => $companyId,
            'professional_id' => $professional->id,
            'starts_at' => $start,
            'ends_at' => $end,
            'reason' => $data['reason'] ?? 'Bloqueado',
        ]);

        return back()->with('success', 'Bloqueio adicionado à agenda.');
    }

    public function destroyBlock(ScheduleBlock $block): RedirectResponse
    {
        abort_unless($block->company_id === Auth::user()->company_id, 404);
        $block->delete();
        return back()->with('success', 'Bloqueio removido.');
    }
}
