<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Controller\Adminhtml;

use Magento\Backend\App\AbstractAction;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

class AdminControllersRequireLoginTest extends TestCase
{
    public function testEveryAdminControllerExtendsTheBackendAction(): void
    {
        $controllers = ObjectManager::getInstance()->get(AdminControllerLocator::class)->getClasses();

        $unprotectedControllers = array_filter(
            $controllers,
            static fn (string $controller): bool => !is_subclass_of($controller, AbstractAction::class)
        );

        $this->assertNotSame([], $controllers);
        $this->assertSame([], array_values($unprotectedControllers));
    }
}
