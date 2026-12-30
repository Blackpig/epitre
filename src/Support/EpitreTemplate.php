<?php

namespace BlackpigCreatif\Epitre\Support;

use Illuminate\Contracts\Support\Htmlable;

abstract class EpitreTemplate
{
    protected string $key;

    protected string $label;

    protected string $view;

    protected ?string $layout = null;

    /** Render $view through Laravel's mail Markdown pipeline (needed for <x-mail::message> views). */
    protected bool $markdown = false;

    /** @var array<string, string> Maps '{token}' => 'Human-readable description' */
    protected array $tokens = [];

    /**
     * Values are escaped in the body. Return an HtmlString for a value that is already safe HTML.
     *
     * @return array<string, string|Htmlable> Maps '{token}' => resolved value
     */
    abstract public function resolve(array $data): array;

    public function getKey(): string
    {
        return $this->key;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * Subject used when no stored subject exists for the current locale. Defaults to the
     * label; override to return a translated string (the mailable's locale is active).
     */
    public function defaultSubject(): string
    {
        return $this->getLabel();
    }

    public function getView(): string
    {
        return $this->view;
    }

    public function getLayout(): ?string
    {
        return $this->layout;
    }

    public function isMarkdown(): bool
    {
        return $this->markdown;
    }

    /** @return array<string, string> */
    public function getTokens(): array
    {
        return $this->tokens;
    }
}
