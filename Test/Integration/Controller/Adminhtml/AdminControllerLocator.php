<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Controller\Adminhtml;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;

class AdminControllerLocator
{
    private const MODULE_NAME = 'Mollie_Subscriptions';
    private const MODULE_NAMESPACE = 'Mollie\\Subscriptions';
    private const ADMIN_CONTROLLER_DIRECTORY = '/Controller/Adminhtml';

    public function __construct(
        private readonly ComponentRegistrarInterface $componentRegistrar
    ) {
    }

    public function getModulePath(): string
    {
        return $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, self::MODULE_NAME);
    }

    /**
     * @return \SplFileInfo[]
     */
    public function getFiles(): array
    {
        $files = new \RegexIterator(
            new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->getModulePath() . self::ADMIN_CONTROLLER_DIRECTORY)
            ),
            '/\.php$/'
        );

        return array_values(iterator_to_array($files, false));
    }

    /**
     * @return string[]
     */
    public function getClasses(): array
    {
        return array_map(
            fn (\SplFileInfo $file): string => self::MODULE_NAMESPACE . str_replace(
                ['.php', '/'],
                ['', '\\'],
                substr($file->getPathname(), strlen($this->getModulePath()))
            ),
            $this->getFiles()
        );
    }
}
