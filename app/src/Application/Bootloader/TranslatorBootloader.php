<?php

declare(strict_types=1);

namespace App\Application\Bootloader;

use ArdaGnsrn\Ollama\Ollama;
use Spiral\Core\Config\DeferredFactory;
use Spiral\Core\Container;
use Spiral\Boot\Bootloader\Bootloader;
use Spiral\Core\BinderInterface;

final class TranslatorBootloader extends Bootloader
{
    #[\Override]
    public function defineSingletons(): array
    {
        return [
        ];
    }

    public function init(): void {}

    public function boot(BinderInterface $binder, Container $container): void
    {
        $container->bind(Ollama::class, new DeferredFactory(
            factory: [Ollama::class, 'client'],
        ));
    }
}
