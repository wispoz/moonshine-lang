<?php

namespace App\Application\LanguageLoader;

final readonly class TranslationNodeTraverser
{
    public function traverse(TranslationNode $node): \Traversable
    {
        yield $node;

        foreach ($node->children as $child) {
            if ($child instanceof TranslationNode) {
                yield from $this->traverse($child);
            }
        }
    }
}
