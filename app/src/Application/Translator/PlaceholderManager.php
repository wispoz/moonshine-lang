<?php

declare(strict_types=1);

namespace App\Application\Translator;

final class PlaceholderManager
{
    private array $placeholders = [];
    private int $counter = 0;
    private string $pattern = '/:(\w+)/';

    public function save(string $text): string
    {
        $this->placeholders = [];
        $this->counter = 0;

        return \preg_replace_callback($this->pattern, function ($matches) {
            $token = "_{$this->counter}_";
            $this->placeholders[$token] = $matches[0];
            $this->counter++;
            return $token;
        }, $text);
    }

    public function restore(string $text): string
    {

        foreach ($this->placeholders as $token => $placeholder) {
            $text = \str_replace(\strtoupper($token), $placeholder, $text);
        }
        return $text;
    }

    public function reset(): void
    {
        $this->placeholders = [];
        $this->counter = 0;
    }
}
