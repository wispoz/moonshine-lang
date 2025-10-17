<?php

declare(strict_types=1);

namespace App\Application\Translator;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Spiral\Tokenizer\ClassesInterface;

final readonly class TranslatorManager
{
    public function __construct(
        private readonly ClassesInterface $classes,
        private ContainerInterface $container,
    ) {}

    /**
     */
    public function getTranslators(): array
    {
        $instances = [];

        foreach ($this->classes->getClasses(Translator::class) as $class) {
            if (!$class->isAbstract() && !$class->isInterface()) {
                $instances[] = $class->getName();
            }
        }

        return $instances;
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getTranslator(string $translatorClass): Translator
    {
        return $this->container->get($translatorClass);
    }
}
