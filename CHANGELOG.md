# Changelog

All notable changes to `epitre` will be documented in this file.

## v4.0.0 - 2026-12-30

Translations now use `blackpig-creatif/truchement`. Epitre no longer needs lara-zeus/spatie-translatable or spatie/laravel-translatable. Stored templates keep their format, so there is no migration.

### Changed

- **Breaking:** PHP 8.4 and Laravel 12 or 13 are required.
- **Breaking:** `EpitrePlugin` no longer registers the lara-zeus plugin.
- **Breaking:** `EmailTemplate` no longer uses spatie's `HasTranslations`. `subject` and `body` are `Localised` objects.
- The editor holds every language at once. Each field has its own language button, and the "Editing language" menu switches the whole page.
- A template counts as customised only when a subject or body is stored in at least one language. Before, saving an empty form was enough.

### Fixed

- A body that an editor emptied (stored as `<p></p>`) sent a blank email. It now uses the Blade default.

### Upgrading from v3

1. Require `blackpig-creatif/epitre:^4.0`.
2. Set your languages in `config/truchement.php`: `php artisan vendor:publish --tag="truchement-config"`, then `'locales' => ['en' => 'English', 'fr' => 'Français']`. If you leave it null, `app.locales` still works but logs a warning.
3. **If another package or resource in the panel uses lara-zeus** (Sceau does), register `SpatieTranslatablePlugin` in the panel yourself, with its locales, and require `lara-zeus/spatie-translatable` in your own `composer.json`. Epitre 3 did both for you.
4. Replace calls on `EmailTemplate`:
   - `getTranslation('subject', 'fr', false)` becomes `subject->in('fr', fallback: false)`
   - `getTranslations('subject')` becomes `subject->all()`
   - `setTranslation('subject', 'fr', $text)` becomes `subject = ['fr' => $text]`
5. Check any code that reads `subject` or `body` from an `EmailTemplate`:
   - `if ($template->subject)` is always true, even with nothing stored. Use `filled($template->subject)`, or `$template->isCustomised()` for the whole template.
   - `$template->subject ?? 'Default'` never uses the default. Use `$template->subject->in(fallback: false) ?? 'Default'`.
   - `toArray()` and `toJson()` return `{"_t": {"en": "..."}}` for these attributes instead of `{"en": "..."}`.
6. If you extended the resource or its pages, remove the lara-zeus `Translatable` traits and `LocaleSwitcher`, and call `->localised()` on any translated field you added. Truchement's `PageLocaleSwitcher` replaces `LocaleSwitcher`.
7. In tests, fill `data.subject._t.fr` rather than setting `activeLocale`.

To move the rest of an app off lara-zeus and spatie/laravel-translatable, follow [Truchement's upgrade guide](https://github.com/Blackpig/truchement/blob/main/UPGRADING.md).

## v3.0.1 - 2026-12-30

### Fixed

- A template that had never been customised, or had been reset to its default, couldn't be saved with recent Filament versions. The page returned a 404 and the edit was lost.
- Edits were lost when the first language had no subject but another language did. The form showed one language under the other's name.

## v3.0.0 - 2026-12-30

### Security

- Token values are now escaped in a stored body. Previously they were inserted as raw HTML, so a value from a public form (a name, for example) could add links or markup to an email sent from your domain.

### Changed

- **Breaking:** a template whose `resolve()` returns HTML must wrap it in `Illuminate\Support\HtmlString`, or the tags show as text. `nl2br(e($value))` can become `$value`: line breaks are converted for you.
- Tokens are replaced in a single pass, so a value that contains another token is left as it is.
- `HtmlString` values lose their tags in a subject, and line breaks become spaces.

## v2.2.0 - 2026-11-05

### Added

- `EpitreTemplate::defaultSubject()`, used when no stored subject exists for the current locale. Defaults to the label as before; override it to return a translated subject. Previously a mailable migrated to Epitre lost its translated subject in every locale without a stored one.

## v2.1.0 - 2026-11-05

### Added

- `protected bool $markdown` on `EpitreTemplate`. When true, the default view is rendered with `Content(markdown: ...)` when no stored body exists for the current locale. Mailables migrated from `make:mail --markdown` (views built on `<x-mail::message>`) previously failed to render their default view with "No hint path defined for [mail]".

## 1.0.1 - 2026-03-17

### Added
- `navigationGroup()` method on `EpitrePlugin` to place the Email Templates resource inside a named navigation group (e.g. Settings)

## 1.0.0 - 2026-03-17

### Added
- Register email templates via `Epitre::register()` and manage subject/body through a Filament resource
- Optional `$layout` property on `EpitreTemplate` to wrap stored content in a Blade mail layout
- Token system with `$tokens` array and `resolve()` method for dynamic content substitution
- `epitre:make-template` Artisan command to scaffold template class, Blade view, and shared layout stub
- Filament v5 resource with edit form, status badges, and reset-to-default action
