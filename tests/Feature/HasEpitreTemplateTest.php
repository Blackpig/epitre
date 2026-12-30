<?php

use BlackpigCreatif\Epitre\Epitre;
use BlackpigCreatif\Epitre\Models\EmailTemplate;
use BlackpigCreatif\Epitre\Tests\Fixtures\TestConfirmationHtmlTokenTemplate;
use BlackpigCreatif\Epitre\Tests\Fixtures\TestConfirmationMailable;
use BlackpigCreatif\Epitre\Tests\Fixtures\TestConfirmationMarkdownTemplate;
use BlackpigCreatif\Epitre\Tests\Fixtures\TestConfirmationTemplate;
use BlackpigCreatif\Epitre\Tests\Fixtures\TestConfirmationTranslatedSubjectTemplate;
use BlackpigCreatif\Epitre\Tests\Fixtures\TestConfirmationWithLayoutTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

beforeEach(function () {
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationTemplate::class);
});

it('falls back to the Blade view when no DB record exists', function () {
    $mailable = new TestConfirmationMailable('Alice', 'Hello');
    $content = $mailable->content();

    expect($content->view)->toBe('mail.epitre.test-confirmation')
        ->and($content->htmlString)->toBeNull();
});

it('passes epitreData as view data when falling back', function () {
    $mailable = new TestConfirmationMailable('Alice', 'Hello');
    $content = $mailable->content();

    expect($content->with)->toBe(['name' => 'Alice', 'msg' => 'Hello']);
});

it('returns an htmlString when a DB record exists with body content', function () {
    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'body' => ['en' => '<p>Hello {name}</p>'],
        'subject' => ['en' => 'Hi {name}'],
    ]);

    $mailable = new TestConfirmationMailable('Alice', 'Hello');
    $content = $mailable->content();

    expect($content->htmlString)->not->toBeNull()
        ->and($content->view)->toBeNull();
});

it('replaces body tokens with resolved values', function () {
    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'body' => ['en' => '<p>Hello {name}, your message: {msg}</p>'],
        'subject' => ['en' => 'Hi'],
    ]);

    $mailable = new TestConfirmationMailable('Alice', 'Hello there');
    $content = $mailable->content();

    expect($content->htmlString)->toBe('<p>Hello Alice, your message: Hello there</p>');
});

it('replaces subject tokens with resolved values', function () {
    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'subject' => ['en' => 'Hello {name}'],
        'body' => ['en' => '<p>Body</p>'],
    ]);

    $mailable = new TestConfirmationMailable('Alice', 'Hello');
    $envelope = $mailable->envelope();

    expect($envelope->subject)->toBe('Hello Alice');
});

it('falls back to the template label when no DB record exists', function () {
    $mailable = new TestConfirmationMailable('Alice', 'Hello');
    $envelope = $mailable->envelope();

    expect($envelope->subject)->toBe('Test Confirmation');
});

it('does not replace partial token matches', function () {
    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'body' => ['en' => '<p>{name} and {named}</p>'],
        'subject' => ['en' => 'Hi'],
    ]);

    $mailable = new TestConfirmationMailable('Alice', 'Hello');
    $content = $mailable->content();

    expect($content->htmlString)->toBe('<p>Alice and {named}</p>');
});

// Layout

it('uses the layout as a markdown view when a layout is set', function () {
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationWithLayoutTemplate::class);

    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'body' => ['en' => '<p>Hello {name}</p>'],
        'subject' => ['en' => 'Hi'],
    ]);

    $mailable = new TestConfirmationMailable('Alice', 'Hello');
    $content = $mailable->content();

    expect($content->markdown)->toBe('mail.layouts.test-layout')
        ->and($content->htmlString)->toBeNull()
        ->and($content->view)->toBeNull();
});

it('passes the resolved body and epitreData to the layout', function () {
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationWithLayoutTemplate::class);

    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'body' => ['en' => '<p>Hello {name}</p>'],
        'subject' => ['en' => 'Hi'],
    ]);

    $mailable = new TestConfirmationMailable('Alice', 'Hello');
    $content = $mailable->content();

    expect($content->with['body'])->toBe('<p>Hello Alice</p>')
        ->and($content->with['name'])->toBe('Alice');
});

it('falls back to htmlString when no layout is set even if a record exists', function () {
    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'body' => ['en' => '<p>Hello</p>'],
        'subject' => ['en' => 'Hi'],
    ]);

    $mailable = new TestConfirmationMailable('Alice', 'Hello');
    $content = $mailable->content();

    expect($content->htmlString)->not->toBeNull()
        ->and($content->view)->toBeNull();
});

it('falls back to the view as Markdown when the template is marked markdown', function () {
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationMarkdownTemplate::class);

    $content = (new TestConfirmationMailable('Alice', 'Hello'))->content();

    expect($content->markdown)->toBe('mail.epitre.test-confirmation-markdown')
        ->and($content->view)->toBeNull()
        ->and($content->with)->toBe(['name' => 'Alice', 'msg' => 'Hello']);
});

it('renders a mail Markdown view when no DB record exists', function () {
    View::addLocation(dirname(__DIR__) . '/views');

    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationMarkdownTemplate::class);

    $html = (new TestConfirmationMailable('Alice', 'Thanks for writing'))->render();

    expect($html)->toContain('Hello Alice')
        ->toContain('Thanks for writing');
});

it('uses the template default subject when no stored subject exists for the locale', function () {
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationTranslatedSubjectTemplate::class);

    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'subject' => ['en' => 'Stored English subject'],
    ]);

    app()->setLocale('fr');

    expect((new TestConfirmationMailable('Alice', 'Hello'))->envelope()->subject)->toBe('Merci');
});

it('prefers a stored subject over the template default subject', function () {
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationTranslatedSubjectTemplate::class);

    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'subject' => ['en' => 'Stored English subject'],
    ]);

    expect((new TestConfirmationMailable('Alice', 'Hello'))->envelope()->subject)->toBe('Stored English subject');
});

it('never uses text stored in another language', function (array $subject, array $body) {
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationTranslatedSubjectTemplate::class);

    DB::table('epitre_email_templates')->insert([
        'key' => 'test.confirmation',
        'subject' => json_encode($subject),
        'body' => json_encode($body),
    ]);

    app()->setLocale('fr');
    $mailable = new TestConfirmationMailable('Alice', 'Hello');

    expect($mailable->envelope()->subject)->toBe('Merci')
        ->and($mailable->content()->view)->toBe('mail.epitre.test-confirmation')
        ->and($mailable->content()->htmlString)->toBeNull();
})->with([
    'missing' => [['en' => 'Stored'], ['en' => '<p>Stored</p>']],
    'null' => [['en' => 'Stored', 'fr' => null], ['en' => '<p>Stored</p>', 'fr' => null]],
    'empty' => [['en' => 'Stored', 'fr' => ''], ['en' => '<p>Stored</p>', 'fr' => '<p></p>']],
]);

it('reads text stored by Epitre 3', function () {
    DB::table('epitre_email_templates')->insert([
        'key' => 'test.confirmation',
        'subject' => '{"en":"Thanks {name}","fr":"\\u00c0 bient\\u00f4t {name}"}',
        'body' => '{"en":"<p>Hello<\\/p>","fr":"<p>Bonjour {name}<\\/p>"}',
    ]);

    app()->setLocale('fr');
    $mailable = new TestConfirmationMailable('Alice', 'Hello');

    expect($mailable->envelope()->subject)->toBe('À bientôt Alice')
        ->and($mailable->content()->htmlString)->toBe('<p>Bonjour Alice</p>');
});

it('uses the language set on the mailable', function () {
    View::addLocation(dirname(__DIR__) . '/views');
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationWithLayoutTemplate::class);

    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'subject' => ['en' => 'Hello', 'fr' => 'Bonjour'],
        'body' => ['en' => '<p>Hello {name}</p>', 'fr' => '<p>Bonjour {name}</p>'],
    ]);

    expect((new TestConfirmationMailable('Alice', 'Hello'))->locale('fr')->render())
        ->toContain('Bonjour Alice')
        ->not->toContain('Hello Alice');
});

// Escaping

function storeEpitreBody(string $body, string $subject = 'Hi'): void
{
    EmailTemplate::factory()->create([
        'key' => 'test.confirmation',
        'body' => ['en' => $body],
        'subject' => ['en' => $subject],
    ]);
}

it('escapes token values in the body but not the stored HTML', function () {
    storeEpitreBody('<p>Hello <strong>{name}</strong></p>');

    $content = (new TestConfirmationMailable('<a href="https://evil.test">Alice</a>', 'Hello'))->content();

    expect($content->htmlString)->toBe('<p>Hello <strong>&lt;a href=&quot;https://evil.test&quot;&gt;Alice&lt;/a&gt;</strong></p>');
});

it('inserts an HtmlString as it is', function () {
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationHtmlTokenTemplate::class);
    storeEpitreBody('<p>{msg}</p>', 'Re: {msg}');

    $mailable = new TestConfirmationMailable('Alice', '<em>Fish &amp; chips</em>');

    expect($mailable->content()->htmlString)->toBe('<p><em>Fish &amp; chips</em></p>')
        ->and($mailable->envelope()->subject)->toBe('Re: Fish & chips');
});

it('keeps line breaks in a plain value', function () {
    storeEpitreBody('<p>{msg}</p>');

    expect((new TestConfirmationMailable('Alice', "One\r\nTwo\nThree"))->content()->htmlString)
        ->toBe('<p>One<br>Two<br>Three</p>');
});

it('does not let a value be read as Markdown in a layout', function (string $body, string $name) {
    View::addLocation(dirname(__DIR__) . '/views');
    app()->forgetInstance(Epitre::class);
    app()->singleton(Epitre::class);
    app(Epitre::class)->register(TestConfirmationWithLayoutTemplate::class);
    storeEpitreBody($body);

    $html = (new TestConfirmationMailable($name, 'Hello'))->render();

    expect($html)->toContain('Claim your prize')->not->toContain('href="https://evil.test"');
})->with([
    'after a blank line' => ['<p>Hello {name}</p>', "Alice\n\n[Claim your prize](https://evil.test)"],
    'in a body without a block tag' => ['Hello {name}', '[Claim your prize](https://evil.test)'],
]);

it('does not replace a token inside a value', function () {
    storeEpitreBody('<p>{name}: {msg}</p>', '{name}');

    $mailable = new TestConfirmationMailable('{msg}', 'Secret');

    expect($mailable->content()->htmlString)->toBe('<p>{msg}: Secret</p>')
        ->and($mailable->envelope()->subject)->toBe('{msg}');
});

it('leaves plain text alone in the subject, on one line', function () {
    storeEpitreBody('<p>Body</p>', 'Hello {name}');

    expect((new TestConfirmationMailable("O'Brien &\r\nSons", 'Hello'))->envelope()->subject)->toBe("Hello O'Brien & Sons");
});
