# Changelog

All notable changes to `epitre` will be documented in this file.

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
