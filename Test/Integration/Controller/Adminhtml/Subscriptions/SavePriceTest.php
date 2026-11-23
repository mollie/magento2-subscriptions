<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Controller\Adminhtml\Subscriptions;

use Magento\Framework\Acl\Builder;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Mollie\Api\Fake\MockMollieClient;
use Mollie\Api\Fake\MockResponse;
use Mollie\Api\Http\Requests\GetSubscriptionRequest;
use Mollie\Api\Http\Requests\UpdateSubscriptionRequest;
use Mollie\Api\MollieApiClient;
use Mollie\Subscriptions\Service\Mollie\MollieSubscriptionApi;
use Mollie\Subscriptions\Test\Fakes\Service\Mollie\MollieSubscriptionApiFake;

class SavePriceTest extends AbstractBackendController
{
    private const URI = 'backend/mollie-subscriptions/subscriptions/savePrice';
    private const UPDATE_PRICE_RESOURCE = 'Mollie_Subscriptions::update_subscription_price';
    private const LOGIN_ACTION = 'adminhtml_auth_login';
    private const FORBIDDEN = 403;

    public function testDoesNotUpdateThePriceWhenNotLoggedIn(): void
    {
        $mollieClient = $this->fakeMollieClient();
        $this->_auth->logout();

        $this->dispatchSavePrice();

        $mollieClient->assertSentCount(0);
        $this->assertSame(self::LOGIN_ACTION, $this->getRequest()->getFullActionName());
    }

    public function testDoesNotUpdateThePriceWhenTheAdminLacksTheUpdatePriceResource(): void
    {
        $mollieClient = $this->fakeMollieClient();
        $this->_objectManager->get(Builder::class)->getAcl()->deny(
            $this->_auth->getUser()->getRoles(),
            self::UPDATE_PRICE_RESOURCE
        );

        $this->dispatchSavePrice();

        $mollieClient->assertSentCount(0);
        $this->assertSame(self::FORBIDDEN, $this->getResponse()->getHttpResponseCode());
    }

    public function testUpdatesThePriceWhenTheAdminIsAllowed(): void
    {
        $mollieClient = $this->fakeMollieClient();

        $this->dispatchSavePrice();

        $mollieClient->assertSent(UpdateSubscriptionRequest::class);
        $this->assertRedirect($this->stringContains('mollie-subscriptions/subscriptions/index'));
    }

    /**
     * @magentoConfigFixture default_store mollie_subscriptions/general/debug 1
     */
    public function testReportsTheErrorWhenTheUpdateFailsWithDebugLoggingEnabled(): void
    {
        $this->fakeMollieClientThatRejectsEveryRequest();

        $this->dispatchSavePrice();

        $this->assertSessionMessages(
            $this->containsEqual(
                'Error updating subscription price: The request class ' . GetSubscriptionRequest::class
                . ' is not expected.'
            ),
            MessageInterface::TYPE_ERROR
        );
    }

    /**
     * @magentoConfigFixture default_store mollie_subscriptions/general/debug 0
     */
    public function testRedirectsBackToTheUpdatePriceFormWhenTheUpdateFails(): void
    {
        $this->fakeMollieClientThatRejectsEveryRequest();

        $this->dispatchSavePrice();

        $this->assertRedirect($this->stringContains(
            'mollie-subscriptions/subscriptions/updatePrice/customer_id/cst_testcustomer'
            . '/subscription_id/sub_testsubscription'
        ));
    }

    private function dispatchSavePrice(): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue([
            'customer_id' => 'cst_testcustomer',
            'subscription_id' => 'sub_testsubscription',
            'new_price' => '1.00',
        ]);

        $this->dispatch(self::URI);
    }

    private function fakeMollieClientThatRejectsEveryRequest(): void
    {
        $this->useMollieClient(MollieApiClient::fake());
    }

    private function fakeMollieClient(): MockMollieClient
    {
        $subscription = json_encode([
            'id' => 'sub_testsubscription',
            'amount' => ['value' => '100.00', 'currency' => 'EUR'],
        ]);

        $mollieClient = MollieApiClient::fake([
            GetSubscriptionRequest::class => MockResponse::ok($subscription),
            UpdateSubscriptionRequest::class => MockResponse::ok($subscription),
        ]);

        $this->useMollieClient($mollieClient);

        return $mollieClient;
    }

    private function useMollieClient(MockMollieClient $mollieClient): void
    {
        $mollieSubscriptionApi = $this->_objectManager->get(MollieSubscriptionApiFake::class);
        $mollieSubscriptionApi->setInstance($mollieClient);
        $this->_objectManager->addSharedInstance($mollieSubscriptionApi, MollieSubscriptionApi::class);
    }
}
