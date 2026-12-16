<?php

namespace App\Filament\Resources\KasusDisiplins\Pages;

use App\Filament\Resources\KasusDisiplins\KasusDisiplinResource;
use App\Models\User;
use App\Services\DisiplinWorkflowService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateKasusDisiplin extends CreateRecord
{
    protected static string $resource = KasusDisiplinResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $aktor */
        $aktor = Auth::user();
        $pegawai = User::findOrFail($data['user_id']);

        return app(DisiplinWorkflowService::class)->buatKasus($pegawai, $aktor, $data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
