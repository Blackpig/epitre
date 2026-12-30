<?php

namespace BlackpigCreatif\Epitre\Filament\Resources\EmailTemplateResource\Pages;

use BlackpigCreatif\Epitre\Filament\Resources\EmailTemplateResource;
use BlackpigCreatif\Epitre\Models\EmailTemplate;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;
use Livewire\Attributes\Locked;

class EditEmailTemplate extends EditRecord
{
    use Translatable;

    protected static string $resource = EmailTemplateResource::class;

    #[Locked]
    public string $templateKey = '';

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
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

    // The plugin's version fills the form from the first locale that has a subject, but the
    // switcher starts on the default one, so the edit is saved to the wrong locale and lost.
    protected function getDefaultTranslatableLocale(): string
    {
        return static::getResource()::getDefaultTranslatableLocale();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! $this->getRecord()->key) {
            $data['key'] = $this->templateKey;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
