<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Controller\Adminhtml\Subscriptions;

use Magento\Framework\Acl\Builder;
use Magento\TestFramework\TestCase\AbstractBackendController;

class UpdatePriceTest extends AbstractBackendController
{
    private const URI = 'backend/mollie-subscriptions/subscriptions/updatePrice';
    private const UPDATE_PRICE_RESOURCE = 'Mollie_Subscriptions::update_subscription_price';
    private const LOGIN_ACTION = 'adminhtml_auth_login';
    private const FORBIDDEN = 403;

    public function testShowsTheLoginPageWhenNotLoggedIn(): void
    {
        $this->_auth->logout();

        $this->dispatchUpdatePrice();

        $this->assertSame(self::LOGIN_ACTION, $this->getRequest()->getFullActionName());
    }

    public function testIsForbiddenWhenTheAdminLacksTheUpdatePriceResource(): void
    {
        $this->_objectManager->get(Builder::class)->getAcl()->deny(
            $this->_auth->getUser()->getRoles(),
            self::UPDATE_PRICE_RESOURCE
        );

        $this->dispatchUpdatePrice();

        $this->assertSame(self::FORBIDDEN, $this->getResponse()->getHttpResponseCode());
    }

    private function dispatchUpdatePrice(): void
    {
        $this->getRequest()->setParams([
            'customer_id' => 'cst_testcustomer',
            'subscription_id' => 'sub_testsubscription',
        ]);

        $this->dispatch(self::URI);
    }
}
