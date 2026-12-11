<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Controller\Adminhtml\Subscriptions;

use Magento\Framework\Acl\Builder;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Mollie\Api\Fake\MockMollieClient;
use Mollie\Api\Fake\MockResponse;
use Mollie\Api\Http\Requests\CancelSubscriptionRequest;
use Mollie\Api\MollieApiClient;
use Mollie\Subscriptions\Service\Mollie\MollieSubscriptionApi;
use Mollie\Subscriptions\Test\Fakes\Service\Mollie\MollieSubscriptionApiFake;

class CancelTest extends AbstractBackendController
{
    private const URI = 'backend/mollie-subscriptions/subscriptions/cancel';
    private const CANCEL_RESOURCE = 'Mollie_Subscriptions::cancel_subscription';
    private const FORBIDDEN = 403;

    public function testDoesNotCancelTheSubscriptionWhenTheAdminLacksTheCancelResource(): void
    {
        $mollieClient = $this->fakeMollieClient();
        $this->_objectManager->get(Builder::class)->getAcl()->deny(
            $this->_auth->getUser()->getRoles(),
            self::CANCEL_RESOURCE
        );

        $this->dispatchCancel();

        $mollieClient->assertSentCount(0);
        $this->assertSame(self::FORBIDDEN, $this->getResponse()->getHttpResponseCode());
    }

    public function testCancelsTheSubscriptionWhenTheAdminIsAllowed(): void
    {
        $mollieClient = $this->fakeMollieClient();

        $this->dispatchCancel();

        $mollieClient->assertSent(CancelSubscriptionRequest::class);
    }

    private function dispatchCancel(): void
    {
        $this->getRequest()->setParams([
            'customer_id' => 'cst_testcustomer',
            'subscription_id' => 'sub_testsubscription',
        ]);

        $this->dispatch(self::URI);
    }

    private function fakeMollieClient(): MockMollieClient
    {
        $mollieClient = MollieApiClient::fake([
            CancelSubscriptionRequest::class => MockResponse::ok(json_encode([
                'id' => 'sub_testsubscription',
                'status' => 'canceled',
            ])),
        ]);

        $mollieSubscriptionApi = $this->_objectManager->get(MollieSubscriptionApiFake::class);
        $mollieSubscriptionApi->setInstance($mollieClient);
        $this->_objectManager->addSharedInstance($mollieSubscriptionApi, MollieSubscriptionApi::class);

        return $mollieClient;
    }
}
