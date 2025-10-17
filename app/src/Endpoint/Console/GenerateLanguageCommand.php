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
use Amp\Future;

use function Amp\async;

#[AsCommand(name: 'generate:language')]
final class GenerateLanguageCommand extends Command
{
    protected function perform(Finder $finder, TranslatorManager $translatorManager, TranslationService $translationService): int
    {
        $parser = new PhpArrayParserService();
        $writer = new PhpArrayWriterService();
        $languages = [];
        $finder
            ->directories()
            ->in(__DIR__ . '/../../../../packages/')
            ->name('/^moonshine\-.*/');

        foreach ($finder as $dir) {
            $dirname = $dir->getFilename();
            if (\preg_match('/^moonshine-(.+)$/', $dirname, $matches)) {
                $suffix = $matches[1];
                $languages[] = $suffix;
            }
        }

        $name = $this->choiceQuestion(
            'Which of the following use as translator?',
            $translatorManager->getTranslators(),
            default: 0,
        );
        $translator = $translatorManager->getTranslator($name);

        $langFiles = (new Finder())->files()->in(__DIR__ . '/../../../../packages/laravel/lang');

        foreach ($langFiles as $file) {

            Future\await(\array_map(static function ($language) use ($parser, $file, $translator, $translationService, $writer) {
                return async(static function () use ($parser, $file, $translator, $translationService, $language, $writer): void {
                    echo $language.PHP_EOL;
                    $root = $parser->parseFile($file->getRealPath());
                    $translator->sourceLocale('en');
                    $translator->targetLocale($language);
                    $translatedNode = $translationService->translate($root, $translator);
                    $writer->writeToFile($translatedNode, __DIR__ . '/../../../../packages/moonshine-' . $language . '/lang/' . $language . '/' . $file->getFilename());

                });
            }, $languages));


        }

        return self::SUCCESS;
    }
}
