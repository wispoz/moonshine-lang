<?php

namespace App\Application\LanguageLoader;

class TranslationNodeTransformer
{
    public function __construct(
        private TranslationNodeTraverser $traverser = new TranslationNodeTraverser(),
    ) {}
    public function apply(TranslationNode $root, callable $callback): void
    {
        foreach ($this->traverser->traverse($root) as $node) {
            $callback($node);
        }
    }
}
