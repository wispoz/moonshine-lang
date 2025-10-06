<?php

declare(strict_types=1);

namespace App\Application\Translator;

use App\Application\LanguageLoader\TranslationNode;

final readonly class TranslationService
{
    public function __construct() {}

    public function translate(TranslationNode $node, Translator $translator): TranslationNode
    {
        $translator->sourceLocale('en');
        $translator->targetLocale('ru');
        foreach ($node->children as &$translationNode) {
            $value = $translationNode->getValue();
            $translatedValue = $translator->translate($value);
            $translationNode->setValue($translatedValue);
        }
        return  $node;
    }
}
