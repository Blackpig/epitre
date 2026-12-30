<?php

use BlackpigCreatif\Epitre\Epitre;
use BlackpigCreatif\Epitre\Filament\Resources\EmailTemplateResource\Pages\EditEmailTemplate;
use BlackpigCreatif\Epitre\Models\EmailTemplate;
use BlackpigCreatif\Epitre\Tests\Fixtures\TestConfirmationTemplate;
use Filament\Facades\Filament;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('test');
    app(Epitre::class)->register(TestConfirmationTemplate::class);

    $this->actingAs((new User)->forceFill(['id' => 1, 'name' => 'Test']));
});

function editTemplate(): Testable
{
    return Livewire::test(EditEmailTemplate::class, ['record' => 'test.confirmation']);
}

function savedTemplate(): ?EmailTemplate
{
    return EmailTemplate::where('key', 'test.confirmation')->first();
}

it('saves a template that has never been customised', function () {
    editTemplate()
        ->set('data.subject', 'Thanks')
        ->set('data.body', '<p>Hello</p>')
        ->call('save')
        ->assertOk()
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(savedTemplate()?->getTranslation('subject', 'en'))->toBe('Thanks')
        ->and(savedTemplate()->getTranslation('body', 'en'))->toBe('<p>Hello</p>');
});

it('saves both languages of a template that has never been customised', function () {
    editTemplate()
        ->set('data.subject', 'Thanks')
        ->set('data.body', '<p>Hello</p>')
        ->set('activeLocale', 'fr')
        ->set('data.subject', 'Merci')
        ->set('data.body', '<p>Bonjour</p>')
        ->call('save')
        ->assertOk();

    expect(savedTemplate()?->getTranslations('subject'))->toEqual(['en' => 'Thanks', 'fr' => 'Merci'])
        ->and(savedTemplate()->getTranslations('body'))->toEqual(['en' => '<p>Hello</p>', 'fr' => '<p>Bonjour</p>']);
});

it('keeps an edit when the first language has no subject', function (?string $englishSubject) {
    DB::table('epitre_email_templates')->insert([
        'key' => 'test.confirmation',
        'subject' => json_encode(['en' => $englishSubject, 'fr' => 'Ancien']),
        'body' => json_encode(['en' => '<p>Old</p>', 'fr' => '<p>Ancien</p>']),
    ]);

    editTemplate()
        ->assertSet('activeLocale', 'en')
        ->assertSet('data.subject', fn (?string $subject): bool => blank($subject))
        ->set('data.body', '<p>New</p>')
        ->call('save')
        ->assertOk();

    expect(savedTemplate()->getTranslation('body', 'en'))->toBe('<p>New</p>')
        ->and(savedTemplate()->getTranslation('body', 'fr'))->toBe('<p>Ancien</p>')
        ->and(savedTemplate()->getTranslation('subject', 'fr'))->toBe('Ancien');
})->with(['null' => null, 'empty' => '']);
