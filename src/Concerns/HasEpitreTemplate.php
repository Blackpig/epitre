<?php

namespace BlackpigCreatif\Epitre\Concerns;

use BlackpigCreatif\Epitre\Epitre;
use BlackpigCreatif\Epitre\Models\EmailTemplate;
use BlackpigCreatif\Epitre\Support\EpitreTemplate;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

trait HasEpitreTemplate
{
    public function envelope(): Envelope
    {
        $template = app(Epitre::class)->find($this->epitreKey);
        $record = EmailTemplate::where('key', $this->epitreKey)->first();
        $locale = app()->getLocale();

        $subject = $this->resolveSubject($template, $record, $locale);

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $template = app(Epitre::class)->find($this->epitreKey);
        $record = EmailTemplate::where('key', $this->epitreKey)->first();
        $locale = app()->getLocale();

        $storedBody = $record?->getTranslation('body', $locale, false);

        if ($record && ! empty($storedBody)) {
            // strtr() replaces in one pass, so a value containing a token isn't replaced again.
            $html = strtr($storedBody, array_map($this->tokenAsHtml(...), $template->resolve($this->epitreData())));

            if ($layout = $template->getLayout()) {
                return new Content(markdown: $layout, with: array_merge($this->epitreData(), ['body' => $html]));
            }

            return new Content(htmlString: $html);
        }

        if ($template->isMarkdown()) {
            return new Content(markdown: $template->getView(), with: $this->epitreData());
        }

        return new Content(view: $template->getView(), with: $this->epitreData());
    }

    private function resolveSubject(?EpitreTemplate $template, ?EmailTemplate $record, string $locale): string
    {
        $storedSubject = $record?->getTranslation('subject', $locale, false);

        if ($record && ! empty($storedSubject) && $template) {
            return strtr($storedSubject, array_map($this->tokenAsText(...), $template->resolve($this->epitreData())));
        }

        return $template?->defaultSubject() ?? $this->epitreKey;
    }

    private function tokenAsHtml(mixed $value): string
    {
        if ($value instanceof Htmlable) {
            return $value->toHtml();
        }

        // Layouts are parsed as Markdown, where a "[" can start a link and a blank line ends the HTML block.
        return (string) preg_replace('/\R/u', '<br>', str_replace('[', '&#91;', e($value)));
    }

    // Subjects are plain text.
    private function tokenAsText(mixed $value): string
    {
        $text = $value instanceof Htmlable
            ? html_entity_decode(strip_tags($value->toHtml()), ENT_QUOTES | ENT_HTML5)
            : (string) $value;

        return Str::squish($text);
    }
}
