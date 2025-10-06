<?php

declare(strict_types=1);

namespace App\Application\Translator;

use Stichoza\GoogleTranslate\Exceptions\LargeTextException;
use Stichoza\GoogleTranslate\Exceptions\RateLimitException;
use Stichoza\GoogleTranslate\Exceptions\TranslationRequestException;
use Stichoza\GoogleTranslate\GoogleTranslate;

final readonly class GoogleTranslator implements Translator
{
    public function __construct(
        private GoogleTranslate $googleTranslate,
    ) {}

    public function sourceLocale(string $locale): void
    {
        $this->googleTranslate->setSource($locale);
    }

    public function targetLocale(string $locale): void
    {
        $this->googleTranslate->setTarget($locale);
    }

    /**
     * @throws LargeTextException
     * @throws RateLimitException
     * @throws TranslationRequestException
     */
    public function translate(string $message): string
    {
        return $this->googleTranslate->translate($message);
    }
}
