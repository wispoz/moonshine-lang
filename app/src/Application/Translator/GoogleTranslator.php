<?php

declare(strict_types=1);

namespace App\Application\Translator;

use Stichoza\GoogleTranslate\Exceptions\LargeTextException;
use Stichoza\GoogleTranslate\Exceptions\RateLimitException;
use Stichoza\GoogleTranslate\Exceptions\TranslationRequestException;
use Stichoza\GoogleTranslate\GoogleTranslate;

final class GoogleTranslator implements Translator
{
    private string $source = '';
    private string $target = '';

    public function __construct(
        private GoogleTranslate $googleTranslate,
        private PlaceholderManager $placeholderManager,
    ) {}

    public function sourceLocale(string $locale): void
    {
        $this->source = $locale;
    }

    public function targetLocale(string $locale): void
    {
        $this->target = $locale;
    }

    /**
     * @throws LargeTextException
     * @throws RateLimitException
     * @throws TranslationRequestException
     */
    public function translate(string $message): string
    {
        $this->googleTranslate->setSource($this->source);
        $this->googleTranslate->setTarget($this->target);
        $modifiedText = $this->placeholderManager->save($message);
        $translatedText = (new GoogleTranslate($this->source, $this->target))->setSource($this->source)->setTarget($this->target)->translate($modifiedText);
        return $this->placeholderManager->restore($translatedText);
    }
}
