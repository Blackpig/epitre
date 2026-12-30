# Epitre

[![Latest Version on Packagist](https://img.shields.io/packagist/v/blackpig-creatif/epitre.svg?style=flat-square)](https://packagist.org/packages/blackpig-creatif/epitre)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/blackpig/epitre/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/blackpig/epitre/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/blackpig/epitre/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/blackpig/epitre/actions?query=workflow%3A"Fix+PHP+code+styling"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/blackpig-creatif/epitre.svg?style=flat-square)](https://packagist.org/packages/blackpig-creatif/epitre)

An editable email copy layer for Laravel Mailables, managed through a Filament v5 panel.

Epitre sits between your Mailable classes and their output. Each template has a Blade view as its default. Editors can override the subject and body per locale through the Filament panel without touching code. If no DB record exists, the Blade view is used as-is.

## Requirements

- PHP 8.4
- Laravel 12 or 13
- Filament 5

Translations are handled by [`blackpig-creatif/truchement`](https://github.com/Blackpig/truchement), which is installed with Epitre. Upgrading from v3? See the upgrade notes in the [CHANGELOG](CHANGELOG.md).

---

## Installation

```bash
composer require blackpig-creatif/epitre
```

Publish the migration, then run it:

```bash
php artisan vendor:publish --tag="epitre-migrations"
php artisan migrate
```

Register the plugin in your `PanelProvider`:

```php
use BlackpigCreatif\Epitre\EpitrePlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugins([
            EpitrePlugin::make(),
        ]);
}
```

List the languages editors can write in. Publish Truchement's config and set `locales`:

```bash
php artisan vendor:publish --tag="truchement-config"
```

```php
// config/truchement.php
'locales' => ['en' => 'English', 'fr' => 'Français'],
```

Without it, Epitre offers the languages in `config('app.locales')` if that exists, otherwise only the app's own locale. See [Translation](#translation).

---

## Quick Start

### 1. Generate a template class

```bash
php artisan epitre:make-template ContactConfirmation
```

This creates:

- `app/BlackpigCreatif/Epitre/Templates/ContactConfirmationTemplate.php`
- `resources/views/mail/epitre/contact-confirmation.blade.php`

### 2. Define tokens and resolution logic

Open the generated class and fill in the tokens your template uses:

```php
namespace App\BlackpigCreatif\Epitre\Templates;

use BlackpigCreatif\Epitre\Support\EpitreTemplate;

class ContactConfirmationTemplate extends EpitreTemplate
{
    protected string $key = 'contact-confirmation';

    protected string $label = 'Contact Confirmation';

    protected string $view = 'mail.epitre.contact-confirmation';

    /** @var array<string, string> */
    protected array $tokens = [
        '{name}'    => 'The recipient\'s name',
        '{message}' => 'The message they submitted',
    ];

    /** @return array<string, string> */
    public function resolve(array $data): array
    {
        return [
            '{name}'    => $data['name'],
            '{message}' => $data['message'],
        ];
    }
}
```

### 3. Register the template in your service provider

```php
use BlackpigCreatif\Epitre\Facades\Epitre;
use App\BlackpigCreatif\Epitre\Templates\ContactConfirmationTemplate;

public function boot(): void
{
    Epitre::register(ContactConfirmationTemplate::class);
}
```

### 4. Wire up your Mailable

Add the `HasEpitreTemplate` trait and implement the two required members:

```php
use BlackpigCreatif\Epitre\Concerns\HasEpitreTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;

class ContactConfirmation extends Mailable
{
    use HasEpitreTemplate;

    protected string $epitreKey = 'contact-confirmation';

    public function __construct(
        public string $name,
        public string $message,
    ) {}

    public function epitreData(): array
    {
        return [
            'name'    => $this->name,
            'message' => $this->message,
        ];
    }

    public function attachments(): array
    {
        return [];
    }
}
```

The trait provides `envelope()` and `content()`.

To set a reply-to address, tags or anything else on the envelope, alias the trait's method and add to what it returns:

```php
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;

class ContactConfirmation extends Mailable
{
    use HasEpitreTemplate {
        envelope as epitreEnvelope;
    }

    public function envelope(): Envelope
    {
        return $this->epitreEnvelope()->replyTo([
            new Address('jane@example.com', 'Jane Doe'),
        ]);
    }
}
```

---

## Converting an Existing Mailable

If you have a Mailable already in production, the migration is straightforward.

**Before:**

```php
class OrderShipped extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your order has shipped');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order-shipped');
    }

    public function attachments(): array
    {
        return [];
    }
}
```

**Steps:**

**1.** Generate the template class, pointing at your existing Blade view:

```bash
php artisan epitre:make-template OrderShipped
```

Open the generated class and set `$view` to your existing view, define any tokens, and implement `resolve()`:

```php
class OrderShippedTemplate extends EpitreTemplate
{
    protected string $key = 'order-shipped';
    protected string $label = 'Order Shipped';
    protected string $view = 'mail.order-shipped'; // your existing view, unchanged

    protected array $tokens = [
        '{order_number}' => 'The order reference number',
        '{customer_name}' => 'The recipient\'s name',
    ];

    public function resolve(array $data): array
    {
        return [
            '{order_number}'  => $data['order_number'],
            '{customer_name}' => $data['customer_name'],
        ];
    }
}
```

If your existing mailable used `Content(markdown: ...)` (a view built on `<x-mail::message>`, as generated by `make:mail --markdown`), also set `protected bool $markdown = true;` on the template. Without it the default view is rendered as plain Blade and fails with "No hint path defined for [mail]".

**2.** Register the template in your service provider:

```php
Epitre::register(OrderShippedTemplate::class);
```

**3.** Update the Mailable. Remove `envelope()` and `content()`, add the trait and the two required members:

```php
use BlackpigCreatif\Epitre\Concerns\HasEpitreTemplate;

class OrderShipped extends Mailable
{
    use HasEpitreTemplate;

    protected string $epitreKey = 'order-shipped';

    public function __construct(public Order $order) {}

    public function epitreData(): array
    {
        return [
            'order'          => $this->order, // still available in the Blade view
            'order_number'   => $this->order->reference,
            'customer_name'  => $this->order->customer->name,
        ];
    }

    public function attachments(): array
    {
        return [];
    }
}
```

Your existing Blade view continues to work unchanged since no DB record exists yet. Editors can customise the copy through the panel at any point, and the Blade view remains the fallback if they haven't.

---

## How Resolution Works

When a Mailable using `HasEpitreTemplate` is sent, Epitre resolves the content in this order:

**Subject:** If a DB record exists with a subject for the current locale, it is used with tokens replaced. Otherwise the template's `defaultSubject()` is used, which returns the `$label` unless you override it. Override it to keep a translated subject for locales editors haven't filled in (the mailable's locale is active when it runs):

```php
public function defaultSubject(): string
{
    return __('mail.order_shipped.subject');
}
```

**Body:** If a DB record exists with a body for the current locale, it is rendered as an HTML string with tokens replaced by their escaped values. If a `$layout` is set on the template, the resolved HTML is passed to the layout view as `$body` instead. Otherwise the body is returned as a raw `htmlString` with no wrapping. If there is no stored body for that locale, the Blade view is rendered via `Content(view: ...)` (or `Content(markdown: ...)` when the template sets `$markdown = true`) with `epitreData()` passed as view data.

Text stored in one language is never used for another. An empty editor counts as no stored body, even though it saves `<p></p>`.

This means your Blade view is always the working default. Editors only override when they want to.

### Token values are escaped

Values returned by `resolve()` are treated as plain text. In the body they are HTML-escaped and line breaks become `<br>`, so a name typed into a public form can't add links or markup to your email. In the subject they are used as plain text on one line.

If a value is HTML you built yourself and it is already safe, return an `HtmlString`:

```php
use Illuminate\Support\HtmlString;

public function resolve(array $data): array
{
    return [
        '{name}'  => $data['name'],                                  // escaped
        '{items}' => new HtmlString($this->itemsTable($data['order'])), // used as it is
    ];
}
```

Escape any user input inside that HTML yourself, with `e()`. The Blade view used by default is not affected: `{{ }}` escapes there as usual.

---

## Template Classes

All template classes extend `EpitreTemplate`:

```php
abstract class EpitreTemplate
{
    protected string  $key;     // unique dot-notation or kebab identifier
    protected string  $label;   // displayed in the Filament panel
    protected string  $view;    // Blade view path for the default content
    protected ?string $layout;  // optional layout view for DB-stored content
    protected bool    $markdown; // render $view as a mail Markdown view (default false)
    protected array   $tokens;  // '{token}' => 'Description for editors'

    abstract public function resolve(array $data): array;
}
```

The `$tokens` array is informational only. It is displayed in the Filament editor sidebar so editors know what substitutions are available. The `resolve()` method maps token strings to their runtime values given the data array from `epitreData()`.

### Layouts

When editors save content through the Filament panel, Epitre renders it as HTML with tokens replaced. Without a layout, this is returned as a raw `htmlString`, with no wrapping, no styling.

If your emails use a mail layout (Laravel's `<x-mail::message>`, a custom component, or any Blade view), set `$layout` on the template to a Blade view path. Epitre will render that view with two variables available: `$body` (the resolved HTML) and everything from `epitreData()`.

```php
class OrderShippedTemplate extends EpitreTemplate
{
    protected string  $view   = 'mail.order-shipped';
    protected ?string $layout = 'mail.layouts.epitre';
    // ...
}
```

Create the layout view:

```blade
{{-- resources/views/mail/layouts/epitre.blade.php --}}
<x-mail::message>
{!! $body !!}
</x-mail::message>
```

Epitre renders layout views through Laravel's mail rendering pipeline, which is the only way `<x-mail::message>` and related components are available. This pipeline also inlines CSS from your mail theme into the output, which is necessary for email client compatibility. Your stored HTML body is output raw via `{!! $body !!}`. Nothing is converted to or processed as Markdown. The pipeline name is a Laravel implementation detail you do not need to think about.

The `$layout` only applies when a DB record exists. The `$view` default continues to use its own layout as normal.

---

## Filament Resource

Registering `EpitrePlugin` adds an **Email Templates** resource to your panel.

**List view** shows all registered templates with their current status:

| Status | Meaning |
|--------|---------|
| Using default | Nothing is stored in any language, Blade view is active |
| Customised | A subject or body is stored in at least one language |

**Edit view** lets editors set the subject and body per locale. The sidebar shows the available tokens for that template. Saving creates or updates the DB record. Leaving a field empty in a language uses the default for that language.

**Reset to default** (visible only when a template is customised) deletes the record and restores the Blade view default. Requires confirmation.

---

## Translation

Subject and body are stored as JSON, one value per language: `{"en": "...", "fr": "..."}`. Every language is in the form at once. Editors switch one field with the button on it, or the whole page with the "Editing language" menu.

The list comes from `truchement.locales`, as `code => label`. If your app already has a list of its languages, use it there:

```php
// config/truchement.php
'locales' => App\Enums\Language::options(),
```

The form opens in Truchement's default language (`truchement.default`, or `app.fallback_locale` when that is null). Text stored in a language you later remove from the list is kept.

In code, `subject` and `body` are Truchement `Localised` objects:

```php
$template->subject->in('fr', fallback: false); // null when nothing is stored in French
$template->subject->all();                     // ['en' => '...', 'fr' => '...']
$template->subject = ['fr' => 'Merci'];        // keeps the other languages
```

Pass `fallback: false` when reading: without it Truchement returns another language's text.

---

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for recent changes.

## Credits

- [Blackpig Creatif](https://github.com/blackpig)
- [All Contributors](../../contributors)

## License

MIT. See [LICENSE](LICENSE.md) for details.
