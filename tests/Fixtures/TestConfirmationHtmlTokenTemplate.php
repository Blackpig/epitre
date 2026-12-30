<?php

namespace BlackpigCreatif\Epitre\Tests\Fixtures;

use Illuminate\Support\HtmlString;

class TestConfirmationHtmlTokenTemplate extends TestConfirmationTemplate
{
    public function resolve(array $data): array
    {
        return [
            '{msg}' => new HtmlString($data['msg']),
        ];
    }
}
