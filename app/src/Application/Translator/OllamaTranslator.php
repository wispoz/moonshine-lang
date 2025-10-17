<?php

declare(strict_types=1);

namespace App\Application\Translator;

use ArdaGnsrn\Ollama\Ollama;

final class OllamaTranslator implements Translator
{
    private string $sourceLocale;
    private string $targetLocale;

    public function __construct(private readonly Ollama $ollama) {}

    public function sourceLocale(string $locale): void
    {
        $this->sourceLocale = $locale;
    }

    public function targetLocale(string $locale): void
    {
        $this->targetLocale = $locale;
    }

    public function translate(string $message): string
    {
        $source =$this->sourceLocale;
        $target =$this->targetLocale;
        $completions = $this->ollama->completions()->create([
            'model' => 'qwen3:8b',
            'prompt' => "translate text in '' from {$source} to {$target} save placeholders (words with start :),return only result string without other string thinking and other '{$message}'",
        ]);
        return \trim($this->removeThinkTags($completions->response));
    }

    private function removeThinkTags(string $string): string
    {
        return \preg_replace('/<think>.*?<\/think>/s', '', $string);
    }
}
