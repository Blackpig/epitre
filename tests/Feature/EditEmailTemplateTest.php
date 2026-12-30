<?php

use BlackpigCreatif\Epitre\Epitre;
use BlackpigCreatif\Epitre\Filament\Resources\EmailTemplateResource\Pages\EditEmailTemplate;
use BlackpigCreatif\Epitre\Filament\Resources\EmailTemplateResource\Pages\ListEmailTemplates;
use BlackpigCreatif\Epitre\Models\EmailTemplate;
use BlackpigCreatif\Epitre\Tests\Fixtures\TestConfirmationTemplate;
use Filament\Actions\Testing\TestAction;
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

function storeTemplateRow(array $subject, array $body): void
{
    DB::table('epitre_email_templates')->insert([
        'key' => 'test.confirmation',
        'subject' => json_encode($subject),
        'body' => json_encode($body),
    ]);
}

function storedColumn(string $column): array
{
    return json_decode(DB::table('epitre_email_templates')->where('key', 'test.confirmation')->value($column), true);
}

function savedTemplate(): ?EmailTemplate
{
    return EmailTemplate::where('key', 'test.confirmation')->first();
}

it('saves a template that has never been customised', function () {
    editTemplate()
        ->set('data.subject._t.en', 'Thanks')
        ->set('data.body._t.en', '<p>Hello</p>')
        ->call('save')
        ->assertOk()
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(savedTemplate()?->subject->all())->toBe(['en' => 'Thanks'])
        ->and(savedTemplate()->body->all())->toBe(['en' => '<p>Hello</p>']);
});

it('saves a template again after it was reset to its default', function () {
    storeTemplateRow(['en' => 'Old'], ['en' => '<p>Old</p>']);
    savedTemplate()->delete();

    editTemplate()
        ->set('data.subject._t.en', 'New')
        ->call('save')
        ->assertOk()
        ->assertHasNoErrors();

    expect(savedTemplate()?->subject->all())->toBe(['en' => 'New']);
});

it('saves both languages of a template that has never been customised', function () {
    editTemplate()
        ->set('data.subject._t.en', 'Thanks')
        ->set('data.body._t.en', '<p>Hello</p>')
        ->set('data.subject._t.fr', 'Merci')
        ->set('data.body._t.fr', '<p>Bonjour à tous</p>')
        ->call('save')
        ->assertOk()
        ->assertHasNoErrors();

    expect(storedColumn('subject'))->toEqual(['en' => 'Thanks', 'fr' => 'Merci'])
        ->and(storedColumn('body'))->toEqual(['en' => '<p>Hello</p>', 'fr' => '<p>Bonjour à tous</p>']);
});

it('keeps an edit when the first language has no subject', function (?string $englishSubject) {
    storeTemplateRow(['en' => $englishSubject, 'fr' => 'Ancien'], ['en' => '<p>Old</p>', 'fr' => '<p>Ancien</p>']);

    editTemplate()
        ->assertSet('data.subject._t.en', fn (?string $subject): bool => blank($subject))
        ->assertSet('data.subject._t.fr', 'Ancien')
        ->set('data.body._t.en', '<p>New</p>')
        ->call('save')
        ->assertOk();

    expect(storedColumn('subject'))->toEqual(['fr' => 'Ancien'])
        ->and(storedColumn('body'))->toEqual(['en' => '<p>New</p>', 'fr' => '<p>Ancien</p>']);
})->with(['null' => null, 'empty' => '']);

it('removes a language when its text is cleared', function () {
    storeTemplateRow(['en' => 'Thanks', 'fr' => 'Merci'], ['en' => '<p>Hello</p>', 'fr' => '<p>Bonjour</p>']);

    editTemplate()
        ->set('data.subject._t.fr', '')
        ->set('data.body._t.fr', '<p></p>')
        ->call('save')
        ->assertOk();

    expect(storedColumn('subject'))->toEqual(['en' => 'Thanks'])
        ->and(storedColumn('body'))->toEqual(['en' => '<p>Hello</p>']);
});

it('keeps text in a language that is no longer configured', function () {
    storeTemplateRow(['en' => 'Thanks', 'nl' => 'Bedankt'], ['en' => '<p>Hello</p>', 'nl' => '<p>Hallo</p>']);

    editTemplate()
        ->set('data.subject._t.en', 'Thank you')
        ->call('save')
        ->assertOk();

    expect(storedColumn('subject'))->toEqual(['en' => 'Thank you', 'nl' => 'Bedankt'])
        ->and(storedColumn('body'))->toEqual(['en' => '<p>Hello</p>', 'nl' => '<p>Hallo</p>']);
});

it('offers a language switcher and lists the tokens', function () {
    editTemplate()
        ->assertSee('Editing language')
        ->assertSee('Français')
        ->assertSee('{name}');
});

it('shows a template as customised only when it has stored text', function (?array $subject, string $status) {
    if ($subject !== null) {
        storeTemplateRow($subject, ['en' => '<p></p>']);
    }

    Livewire::test(ListEmailTemplates::class)->assertSee($status);
})->with([
    'no row' => [null, 'Using default'],
    'an empty row' => [['en' => ''], 'Using default'],
    'one language' => [['fr' => 'Merci'], 'Customised'],
]);

it('resets a customised template to its default', function () {
    storeTemplateRow(['en' => 'Thanks'], ['en' => '<p>Hello</p>']);

    Livewire::test(ListEmailTemplates::class)
        ->callAction(TestAction::make('resetToDefault')->table('test.confirmation'))
        ->assertNotified('Template reset to default')
        ->assertSee('Using default');

    expect(savedTemplate())->toBeNull();
});
