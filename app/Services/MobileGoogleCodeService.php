<?php

namespace App\Services;

use App\Models\MobileAccessCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MobileGoogleCodeService
{
    public function issue(string $subjectType, int $subjectId): string
    {
        $plain = Str::random(96);

        MobileAccessCode::updateOrCreate(
            ['subject_type' => $subjectType, 'subject_id' => $subjectId, 'purpose' => 'google_login'],
            ['code_hash' => hash('sha256', $plain), 'attempts' => 0, 'expires_at' => now()->addMinutes(5)]
        );

        return $plain;
    }

    public function consume(string $subjectType, string $plain): int
    {
        $hash = hash('sha256', trim($plain));

        return DB::transaction(function () use ($subjectType, $hash): int {
            $record = MobileAccessCode::where('subject_type', $subjectType)
                ->where('purpose', 'google_login')
                ->where('code_hash', $hash)
                ->lockForUpdate()
                ->first();

            if (! $record || $record->expires_at->isPast()) {
                $record?->delete();
                throw ValidationException::withMessages(['code' => 'O acesso com Google expirou. Tente novamente.']);
            }

            $subjectId = (int) $record->subject_id;
            $record->delete();

            return $subjectId;
        });
    }
}
