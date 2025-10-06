<?php

declare(strict_types=1);

namespace App\Application\LanguageLoader;

final class TranslationNode
{
    /**
     * @param array<string, TranslationNode|string> $children
     */
    public function __construct(
        public readonly string           $key,
        public string|array|null         $value = null,
        public array            $children = [],
        private readonly ?TranslationNode $parent = null,
    ) {}

    public function getKey(): string
    {
        return $this->key;
    }

    public function getValue(): array|string|null
    {
        return $this->value;
    }

    public function hasChildren(): bool
    {
        return !empty($this->children);
    }

    public function isLeaf(): bool
    {
        return !$this->hasChildren() && $this->value !== null;
    }

    public function setValue(string $value): void
    {
        $this->value = $value;
    }

    /**
     * Get the full path of the node (e.g., "notifications.title")
     */
    public function getPath(): string
    {
        $path = [$this->key];
        $current = $this->parent;

        while ($current !== null && $current->key !== '__root__') {
            \array_unshift($path, $current->key);
            $current = $current->parent;
        }

        return \implode('.', $path);
    }

    /**
     * Convert to array representation
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'value' => $this->value,
            'path' => $this->getPath(),
            'has_children' => $this->hasChildren(),
            'children' => \array_map(
                static fn(TranslationNode $child) => $child->toArray(),
                \array_values($this->children),
            ),
        ];
    }
}
