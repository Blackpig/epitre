<?php

namespace BlackpigCreatif\Epitre\Models;

use BlackpigCreatif\Epitre\Database\Factories\EmailTemplateFactory;
use BlackpigCreatif\Truchement\Casts\AsLocalised;
use BlackpigCreatif\Truchement\Localised;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $key
 * @property Localised $subject
 * @property Localised $body
 */
class EmailTemplate extends Model
{
    use HasFactory;

    protected $table = 'epitre_email_templates';

    protected $fillable = [
        'key',
        'subject',
        'body',
    ];

    protected function casts(): array
    {
        return [
            'subject' => AsLocalised::class,
            'body' => AsLocalised::class,
        ];
    }

    public function isCustomised(): bool
    {
        return ! $this->subject->isEmpty() || ! $this->body->isEmpty();
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    protected static function newFactory(): EmailTemplateFactory
    {
        return EmailTemplateFactory::new();
    }
}
