<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Service\Mollie;

use Magento\Framework\DB\Adapter\ConnectionException;
use Magento\Framework\Exception\NoSuchEntityException;
use Mollie\Api\Fake\MockResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Mollie\Api\Http\Requests\GetSubscriptionRequest;
use Mollie\Payment\Test\Fakes\Service\Mollie\FakeMollieApiClient;
use Mollie\Payment\Test\Integration\IntegrationTestCase;
use Mollie\Subscriptions\Api\Data\SubscriptionToProductInterface;
use Mollie\Subscriptions\Api\SubscriptionToProductRepositoryInterface;
use Mollie\Subscriptions\Model\SubscriptionToProduct;
use Mollie\Subscriptions\Service\Mollie\CheckIfSubscriptionIsActive;

class CheckIfSubscriptionIsActiveTest extends IntegrationTestCase
{
    /**
     * @var SubscriptionToProductRepositoryInterface
     */
    private $repository;

    public function setUp(): void
    {
        parent::setUp();

        $this->repository = $this->objectManager->create(SubscriptionToProductRepositoryInterface::class);
    }

    public function tearDown(): void
    {
        try {
            /** @var SubscriptionToProduct $model */
            $model = $this->objectManager->create(SubscriptionToProduct::class);
            $model->getCollection()->getConnection()->truncateTable($model->getResource()->getMainTable());
        } catch (ConnectionException $exception) {
            // ...
        }
    }

    public static function returnValueByStatusProvider(): array
    {
        return [
            'active' => ['active', true],
            'pending' => ['pending', false],
            'suspended' => ['suspended', false],
            'canceled' => ['canceled', false],
            'completed' => ['completed', false],
        ];
    }

    /**
     * @dataProvider returnValueByStatusProvider
     */
    #[DataProvider('returnValueByStatusProvider')]
    public function testReturnsWhetherTheSubscriptionIsActive(string $status, bool $expected): void
    {
        $subscriptionModel = $this->createSubscriptionRecord();

        $instance = $this->createInstanceWithStatus($status);

        $this->assertSame($expected, $instance->execute($subscriptionModel));
    }

    public static function keptStatusesProvider(): array
    {
        return [
            'active' => ['active'],
            'pending' => ['pending'],
            'suspended' => ['suspended'],
        ];
    }

    /**
     * @dataProvider keptStatusesProvider
     */
    #[DataProvider('keptStatusesProvider')]
    public function testKeepsTheRecordWhenTheSubscriptionCanStillCollectPayments(string $status): void
    {
        $subscriptionModel = $this->createSubscriptionRecord();

        $this->createInstanceWithStatus($status)->execute($subscriptionModel);

        $reloaded = $this->repository->getBySubscriptionId('sub_testsubscription');
        $this->assertNotNull($reloaded->getEntityId());
    }

    public static function deletedStatusesProvider(): array
    {
        return [
            'canceled' => ['canceled'],
            'completed' => ['completed'],
        ];
    }

    /**
     * @dataProvider deletedStatusesProvider
     */
    #[DataProvider('deletedStatusesProvider')]
    public function testDeletesTheRecordWhenTheSubscriptionIsOver(string $status): void
    {
        $subscriptionModel = $this->createSubscriptionRecord();

        $this->createInstanceWithStatus($status)->execute($subscriptionModel);

        $this->expectException(NoSuchEntityException::class);
        $this->repository->getBySubscriptionId('sub_testsubscription');
    }

    public function testDeletesTheRecordWhenTheSubscriptionDoesNotExistInMollie(): void
    {
        $subscriptionModel = $this->createSubscriptionRecord();

        $instance = $this->createInstance(MockResponse::notFound());

        $this->assertFalse($instance->execute($subscriptionModel));

        $this->expectException(NoSuchEntityException::class);
        $this->repository->getBySubscriptionId('sub_testsubscription');
    }

    private function createInstanceWithStatus(string $status): CheckIfSubscriptionIsActive
    {
        return $this->createInstance(MockResponse::ok(json_encode([
            'resource' => 'subscription',
            'id' => 'sub_testsubscription',
            'status' => $status,
        ])));
    }

    private function createInstance(MockResponse $response): CheckIfSubscriptionIsActive
    {
        /** @var FakeMollieApiClient $fakeMollieApiClient */
        $fakeMollieApiClient = $this->objectManager->get(FakeMollieApiClient::class);
        $fakeMollieApiClient->fake([
            GetSubscriptionRequest::class => $response,
        ]);

        return $this->objectManager->create(CheckIfSubscriptionIsActive::class, [
            'mollieApiClient' => $fakeMollieApiClient,
        ]);
    }

    private function createSubscriptionRecord(): SubscriptionToProductInterface
    {
        /** @var SubscriptionToProductInterface $model */
        $model = $this->objectManager->create(SubscriptionToProductInterface::class);
        $model->setSubscriptionId('sub_testsubscription');
        $model->setCustomerId('cst_testcustomer');
        $model->setProductId(1);
        $model->setNextPaymentDate('2026-01-01');

        return $this->repository->save($model);
    }
}
