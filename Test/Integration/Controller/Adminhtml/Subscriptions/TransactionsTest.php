<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Controller\Adminhtml\Subscriptions;

use Magento\Framework\Acl\Builder;
use Magento\TestFramework\TestCase\AbstractBackendController;

class TransactionsTest extends AbstractBackendController
{
    private const URI = 'backend/mollie-subscriptions/subscriptions/transactions';
    private const VIEW_SUBSCRIPTIONS_RESOURCE = 'Mollie_Subscriptions::view_subscriptions';
    private const LOGIN_ACTION = 'adminhtml_auth_login';
    private const FORBIDDEN = 403;

    public function testShowsTheLoginPageWhenNotLoggedIn(): void
    {
        $this->_auth->logout();

        $this->dispatch(self::URI);

        $this->assertSame(self::LOGIN_ACTION, $this->getRequest()->getFullActionName());
    }

    public function testIsForbiddenWhenTheAdminLacksTheViewSubscriptionsResource(): void
    {
        $this->_objectManager->get(Builder::class)->getAcl()->deny(
            $this->_auth->getUser()->getRoles(),
            self::VIEW_SUBSCRIPTIONS_RESOURCE
        );

        $this->dispatch(self::URI);

        $this->assertSame(self::FORBIDDEN, $this->getResponse()->getHttpResponseCode());
    }
}
