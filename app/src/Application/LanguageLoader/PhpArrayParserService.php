<?php

declare(strict_types=1);

namespace App\Application\LanguageLoader;

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

final readonly class PhpArrayParserService
{
    private readonly \PhpParser\Parser $parser;

    public function __construct()
    {
        $this->parser = (new ParserFactory())->createForNewestSupportedVersion();
    }

    /**
     * Parse a PHP file containing an array return statement
     *
     * @throws PhpArrayParserException
     */
    public function parseFile(string $filePath): TranslationNode
    {
        if (!\file_exists($filePath)) {
            throw new PhpArrayParserException("File not found: {$filePath}");
        }

        if (!\is_readable($filePath)) {
            throw new PhpArrayParserException("File is not readable: {$filePath}");
        }

        $code = \file_get_contents($filePath);

        if ($code === false) {
            throw new PhpArrayParserException("Failed to read file: {$filePath}");
        }

        return $this->parseCode($code);
    }

    /**
     * Parse PHP code containing an array return statement
     *
     * @throws PhpArrayParserException
     */
    public function parseCode(string $code): TranslationNode
    {
        try {
            $ast = $this->parser->parse($code);

            if ($ast === null) {
                throw new PhpArrayParserException('Failed to parse PHP code');
            }

            $arrayNode = $this->extractReturnedArray($ast);

            if ($arrayNode === null) {
                throw new PhpArrayParserException('No return array found in the code');
            }

            return $this->buildHierarchy($arrayNode);
        } catch (Error $error) {
            throw new PhpArrayParserException(
                "Parse error: {$error->getMessage()}",
                previous: $error,
            );
        }
    }

    /**
     * Flatten hierarchy to dot-notation array
     */
    public function flatten(TranslationNode $root): array
    {
        $result = [];
        $this->flattenRecursive($root, '', $result);
        return $result;
    }

    /**
     * Find a node by path (e.g., "notifications.title")
     */
    public function findByPath(TranslationNode $root, string $path): ?TranslationNode
    {
        $parts = \explode('.', $path);
        $current = $root;

        foreach ($parts as $part) {
            if (!isset($current->children[$part])) {
                return null;
            }
            $current = $current->children[$part];
        }

        return $current;
    }

    /**
     * Get all leaf nodes (nodes with values)
     */
    public function getLeafNodes(TranslationNode $root): array
    {
        $leaves = [];
        $this->collectLeaves($root, $leaves);
        return $leaves;
    }

    /**
     * Extract the returned array from the AST
     */
    private function extractReturnedArray(array $ast): ?Expr\Array_
    {
        $visitor = new class extends NodeVisitorAbstract {
            public ?Expr\Array_ $arrayNode = null;

            public function enterNode(Node $node): void
            {
                if ($node instanceof Node\Stmt\Return_ &&
                    $node->expr instanceof Expr\Array_) {
                    $this->arrayNode = $node->expr;
                }
            }
        };

        $traverser = new NodeTraverser();
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        return $visitor->arrayNode;
    }

    /**
     * Build hierarchical structure from array AST node
     */
    private function buildHierarchy(
        Expr\Array_ $arrayNode,
        ?TranslationNode $parent = null,
        string $key = '__root__',
    ): TranslationNode {
        $children = [];

        foreach ($arrayNode->items as $item) {
            if ($item === null || $item->key === null) {
                continue;
            }

            $itemKey = $this->extractKey($item->key);

            if ($itemKey === null) {
                continue;
            }

            $childNode = $this->processArrayItem($item, $parent, $itemKey);

            if ($childNode !== null) {
                $children[$itemKey] = $childNode;
            }
        }

        return new TranslationNode(
            key: $key,
            value: null,
            children: $children,
            parent: $parent,
        );
    }

    /**
     * Process a single array item
     */
    private function processArrayItem(
        Expr\ArrayItem $item,
        ?TranslationNode $parent,
        string $key,
    ): ?TranslationNode {
        $value = $item->value;

        // Handle nested arrays
        if ($value instanceof Expr\Array_) {
            $node = new TranslationNode(
                key: $key,
                value: null,
                children: [],
                parent: $parent,
            );

            return $this->buildHierarchy($value, $node, $key);
        }

        // Handle scalar values
        $scalarValue = $this->extractValue($value);

        if ($scalarValue !== null) {
            return new TranslationNode(
                key: $key,
                value: $scalarValue,
                children: [],
                parent: $parent,
            );
        }

        return null;
    }

    /**
     * Extract key from AST node
     */
    private function extractKey(Expr $keyNode): ?string
    {
        return match (true) {
            $keyNode instanceof Node\Scalar\String_ => $keyNode->value,
            $keyNode instanceof Node\Scalar\Int_ => (string) $keyNode->value,
            default => null,
        };
    }

    /**
     * Extract value from AST node
     */
    private function extractValue(Expr $valueNode): string|array|null
    {
        return match (true) {
            $valueNode instanceof Node\Scalar\String_ => $valueNode->value,
            $valueNode instanceof Node\Scalar\Int_ => (string) $valueNode->value,
            $valueNode instanceof Node\Scalar\Float_ => (string) $valueNode->value,
            $valueNode instanceof Expr\ConstFetch => $this->extractConstValue($valueNode),
            $valueNode instanceof Expr\Array_ => $this->extractArrayValue($valueNode),
            default => null,
        };
    }

    /**
     * Extract constant value (true, false, null)
     */
    private function extractConstValue(Expr\ConstFetch $node): ?string
    {
        $name = \strtolower($node->name->toString());

        return match ($name) {
            'true' => 'true',
            'false' => 'false',
            'null' => null,
            default => null,
        };
    }

    /**
     * Extract array as simple array of values
     */
    private function extractArrayValue(Expr\Array_ $arrayNode): array
    {
        $result = [];

        foreach ($arrayNode->items as $item) {
            if ($item === null) {
                continue;
            }

            $value = $this->extractValue($item->value);

            if ($value !== null) {
                if ($item->key !== null) {
                    $key = $this->extractKey($item->key);
                    if ($key !== null) {
                        $result[$key] = $value;
                    }
                } else {
                    $result[] = $value;
                }
            }
        }

        return $result;
    }

    /**
     * Recursive helper for flattening
     */
    private function flattenRecursive(
        TranslationNode $node,
        string $prefix,
        array &$result,
    ): void {
        if ($node->key === '__root__') {
            foreach ($node->children as $child) {
                $this->flattenRecursive($child, '', $result);
            }
            return;
        }

        $currentKey = $prefix === ''
            ? $node->key
            : "{$prefix}.{$node->key}";

        if ($node->isLeaf()) {
            $result[$currentKey] = $node->value;
        }

        foreach ($node->children as $child) {
            $this->flattenRecursive($child, $currentKey, $result);
        }
    }

    /**
     * Recursive helper for collecting leaf nodes
     */
    private function collectLeaves(TranslationNode $node, array &$leaves): void
    {
        if ($node->isLeaf()) {
            $leaves[] = $node;
            return;
        }

        foreach ($node->children as $child) {
            $this->collectLeaves($child, $leaves);
        }
    }
}
