<?php

declare(strict_types=1);

namespace App\Application\Translator;

use App\Application\LanguageLoader\TranslationNode;
use App\Application\LanguageLoader\TranslationNodeTransformer;


final readonly class TranslationService
{
    public function __construct(private TranslationNodeTransformer $nodeTransformer) {}

    public function translate(TranslationNode $node, Translator $translator): TranslationNode
    {
        $this->nodeTransformer->apply($node, function (TranslationNode $translationNode) use ($translator) {
            $value = $translationNode->getValue();

            if($value === null) {
                return;
            }

            $translatedValue = $translator->translate($value);
            $translationNode->setValue($translatedValue);
        });
        return  $node;
    }
}
