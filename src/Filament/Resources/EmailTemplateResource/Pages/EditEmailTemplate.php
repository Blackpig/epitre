<?php

namespace BlackpigCreatif\Epitre\Filament\Resources\EmailTemplateResource\Pages;

use BlackpigCreatif\Epitre\Filament\Resources\EmailTemplateResource;
use BlackpigCreatif\Epitre\Models\EmailTemplate;
use BlackpigCreatif\Truchement\Filament\PageLocaleSwitcher;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

class EditEmailTemplate extends EditRecord
{
    protected static string $resource = EmailTemplateResource::class;

    #[Locked]
    public string $templateKey = '';

    protected function getHeaderActions(): array
    {
        return [
            PageLocaleSwitcher::make(),
        ];
    }

    protected function resolveRecord(int | string $key): EmailTemplate
    {
        $this->templateKey = (string) $key;

        return EmailTemplate::firstOrNew(['key' => $key]);
    }

    // Filament looks the record up again on every request, which is a 404 until the template has been saved once.
    protected function resolveRecordFromLivewire(Model $model): Model
    {
        return $model->exists
            ? parent::resolveRecordFromLivewire($model)
            : $this->resolveRecord($this->templateKey);
    }

    // Filament calls update(), which does nothing on a template that has no saved row yet.
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill($data)->save();

        return $record;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! $this->getRecord()->getAttribute('key')) {
            $data['key'] = $this->templateKey;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
