<?php

declare(strict_types=1);

namespace App\Application\Translator;

interface Translator
{
    public function sourceLocale(string $locale): void;

    public function targetLocale(string $locale): void;

    public function translate(string $message): string;
}
