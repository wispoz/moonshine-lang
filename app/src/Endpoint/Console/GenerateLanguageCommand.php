<?php

declare(strict_types=1);

namespace App\Endpoint\Console;

use App\Application\LanguageLoader\PhpArrayParserService;
use App\Application\LanguageLoader\PhpArrayWriterService;
use App\Application\Translator\TranslationService;
use App\Application\Translator\TranslatorManager;
use Spiral\Console\Attribute\AsCommand;
use Spiral\Console\Command;
use Symfony\Component\Finder\Finder;

#[AsCommand(name: 'generate:language')]
final class GenerateLanguageCommand extends Command
{
    protected function perform(Finder $files, TranslatorManager $translatorManager, TranslationService $translationService): int
    {
        $parser = new PhpArrayParserService();
        $writer = new PhpArrayWriterService();
        $name = $this->choiceQuestion(
            'Which of the following use as translator?',
            $translatorManager->getTranslators(),
            default: 0,
        );
        $translator = $translatorManager->getTranslator($name);

        $langFiles = $files->files()->in(__DIR__ . '/../../../../packages/laravel/lang');
        foreach ($langFiles as $file) {
            $root = $parser->parseFile($file->getRealPath());
            $translatedNode = $translationService->translate($root, $translator);
            $writer->writeToFile($translatedNode, __DIR__ . '/../../../../packages/laravel/lang/tr_' . $file->getFilename());


        }
        return self::SUCCESS;
    }
}
