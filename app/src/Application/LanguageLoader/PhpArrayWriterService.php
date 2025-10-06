<?php

declare(strict_types=1);

namespace App\Application\LanguageLoader;

final readonly class PhpArrayWriterService
{
    /**
     * Write translation node structure to a PHP file
     *
     * @throws PhpArrayParserException
     */
    public function writeToFile(TranslationNode $root, string $filePath): void
    {
        $phpCode = $this->generateCode($root);

        $directory = \dirname($filePath);
        if (!\is_dir($directory) && !\mkdir($directory, 0755, true) && !\is_dir($directory)) {
            throw new PhpArrayParserException("Failed to create directory: {$directory}");
        }

        if (\file_put_contents($filePath, $phpCode) === false) {
            throw new PhpArrayParserException("Failed to write to file: {$filePath}");
        }
    }

    /**
     * Generate PHP code from translation node structure
     */
    public function generateCode(TranslationNode $root): string
    {
        $arrayContent = $this->buildArrayString($root, 1);

        return "<?php\n\nreturn [\n{$arrayContent}];\n";
    }

    /**
     * Generate code with custom formatting options
     */
    public function generateCodeWithOptions(
        TranslationNode $root,
        int $indentSpaces = 4,
        bool $sortKeys = false,
    ): string {
        if ($sortKeys) {
            $root = $this->sortNodeChildren($root);
        }

        $arrayContent = $this->buildArrayStringCustom($root, 1, $indentSpaces);

        return "<?php\n\nreturn [\n{$arrayContent}];\n";
    }

    /**
     * Build array string recursively
     */
    private function buildArrayString(TranslationNode $node, int $level): string
    {
        $indent = \str_repeat('    ', $level);
        $lines = [];

        // Start from children if this is the root node
        $children = $node->getKey() === '__root__' ? $node->children : [$node];

        if ($node->getKey() !== '__root__') {
            $children = $node->children;
        }

        foreach ($children as $child) {
            $key = $this->escapeKey($child->getKey());

            if ($child->hasChildren()) {
                // Node with children - nested array
                $nestedContent = $this->buildArrayString($child, $level + 1);
                $lines[] = "{$indent}'{$key}' => [\n{$nestedContent}{$indent}],";
            } else {
                // Leaf node - direct value
                $value = $this->formatValue($child->getValue());
                $lines[] = "{$indent}'{$key}' => {$value},";
            }
        }

        return \implode("\n", $lines) . "\n";
    }

    /**
     * Format a value for PHP output
     */
    private function formatValue(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (\is_array($value)) {
            return $this->formatArray($value);
        }

        if (\is_string($value)) {
            // Check for boolean string representations
            if ($value === 'true' || $value === 'false') {
                return $value;
            }
            return "'" . $this->escapeString($value) . "'";
        }

        if (\is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (\is_numeric($value)) {
            return (string) $value;
        }

        return "'" . $this->escapeString((string) $value) . "'";
    }

    /**
     * Format an array value
     */
    private function formatArray(array $array): string
    {
        if (empty($array)) {
            return '[]';
        }

        $items = [];
        $isAssoc = \array_keys($array) !== \range(0, \count($array) - 1);

        foreach ($array as $key => $value) {
            $formattedValue = $this->formatValue($value);

            if ($isAssoc) {
                $escapedKey = $this->escapeKey((string) $key);
                $items[] = "'{$escapedKey}' => {$formattedValue}";
            } else {
                $items[] = $formattedValue;
            }
        }

        return '[' . \implode(', ', $items) . ']';
    }

    /**
     * Escape a string value for PHP
     */
    private function escapeString(string $value): string
    {
        return \addcslashes($value, "'\\");
    }

    /**
     * Escape a key for PHP
     */
    private function escapeKey(string $key): string
    {
        return \addcslashes($key, "'\\");
    }

    /**
     * Sort node children alphabetically (creates new nodes)
     */
    private function sortNodeChildren(TranslationNode $node): TranslationNode
    {
        $children = $node->children;
        \ksort($children);

        $sortedChildren = [];
        foreach ($children as $key => $child) {
            if ($child->hasChildren()) {
                $sortedChildren[$key] = $this->sortNodeChildren($child);
            } else {
                $sortedChildren[$key] = $child;
            }
        }

        return new TranslationNode(
            key: $node->getKey(),
            value: $node->getValue(),
            children: $sortedChildren,
            parent: null,
        );
    }

    /**
     * Build array string with custom indentation
     */
    private function buildArrayStringCustom(
        TranslationNode $node,
        int $level,
        int $indentSpaces,
    ): string {
        $indent = \str_repeat(' ', $indentSpaces * $level);
        $lines = [];

        $children = $node->getKey() === '__root__' ? $node->children : [$node];

        if ($node->getKey() !== '__root__') {
            $children = $node->children;
        }

        foreach ($children as $child) {
            $key = $this->escapeKey($child->getKey());

            if ($child->hasChildren()) {
                $nestedContent = $this->buildArrayStringCustom($child, $level + 1, $indentSpaces);
                $lines[] = "{$indent}'{$key}' => [\n{$nestedContent}{$indent}],";
            } else {
                $value = $this->formatValue($child->getValue());
                $lines[] = "{$indent}'{$key}' => {$value},";
            }
        }

        return \implode("\n", $lines) . "\n";
    }
}
