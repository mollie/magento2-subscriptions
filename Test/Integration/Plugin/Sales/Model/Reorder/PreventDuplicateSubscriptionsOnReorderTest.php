<?php

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Plugin\Sales\Model\Reorder;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Sales\Model\Reorder\Data\ReorderOutput;
use Magento\Sales\Model\Reorder\Reorder;
use Mollie\Payment\Test\Integration\IntegrationTestCase;
use Mollie\Subscriptions\Plugin\Sales\Model\Reorder\PreventDuplicateSubscriptionsOnReorder;
use Mollie\Subscriptions\Service\Cart\CartContainsSubscriptionProduct;
use Mollie\Subscriptions\Test\Fakes\Service\Cart\CustomerAlreadyHasSubscriptionToProductFake;

class PreventDuplicateSubscriptionsOnReorderTest extends IntegrationTestCase
{
    public function testDoesNothingForGuests(): void
    {
        $fake = $this->objectManager->create(CustomerAlreadyHasSubscriptionToProductFake::class);
        $fake->shouldNotBeCalled();

        $cart = $this->createMock(Quote::class);
        $cart->method('getCustomer')->willReturn($this->objectManager->create(CustomerInterface::class));

        $output = new ReorderOutput($cart, []);

        $result = $this->createInstance($fake, true)->afterExecute($this->createMock(Reorder::class), $output);

        $this->assertSame($output, $result);
    }

    public function testKeepsTheCartWhenTheCustomerHasNoSubscriptionToTheProduct(): void
    {
        $fake = $this->objectManager->create(CustomerAlreadyHasSubscriptionToProductFake::class);
        $fake->shouldNotBeCalled();

        $cart = $this->createCart();
        $cart->expects($this->never())->method('removeItem');

        $output = new ReorderOutput($cart, []);

        $result = $this->createInstance($fake, false)->afterExecute($this->createMock(Reorder::class), $output);

        $this->assertSame($output, $result);
    }

    public function testRemovesASubscriptionProductTheCustomerAlreadyHas(): void
    {
        $fake = $this->objectManager->create(CustomerAlreadyHasSubscriptionToProductFake::class);
        $fake->alwaysReturnsTrue();

        $cart = $this->createCart();
        $cart->expects($this->once())->method('removeItem')->with(123);

        $cartRepository = $this->createMock(CartRepositoryInterface::class);
        $cartRepository->expects($this->once())->method('save')->with($cart);

        $output = new ReorderOutput($cart, []);

        $result = $this->createInstance($fake, true, $cartRepository)
            ->afterExecute($this->createMock(Reorder::class), $output);

        $this->assertCount(1, $result->getErrors());
        $this->assertStringContainsString(
            'You already have a subscription to "Subscription product"',
            $result->getErrors()[0]->getMessage()
        );
    }

    private function createCart(): Quote
    {
        $customer = $this->objectManager->create(CustomerInterface::class);
        $customer->setId(1);

        $product = $this->objectManager->create(ProductInterface::class);
        $product->setName('Subscription product');

        $item = $this->createMock(Item::class);
        $item->method('getItemId')->willReturn(123);
        $item->method('getProduct')->willReturn($product);

        $cart = $this->createMock(Quote::class);
        $cart->method('getCustomer')->willReturn($customer);
        $cart->method('getItems')->willReturn([$item]);

        return $cart;
    }

    private function createInstance(
        CustomerAlreadyHasSubscriptionToProductFake $fake,
        bool $itemIsSubscription,
        ?CartRepositoryInterface $cartRepository = null
    ): PreventDuplicateSubscriptionsOnReorder {
        $cartContainsSubscriptionProduct = $this->createMock(CartContainsSubscriptionProduct::class);
        $cartContainsSubscriptionProduct->method('itemIsSubscription')->willReturn($itemIsSubscription);

        return $this->objectManager->create(PreventDuplicateSubscriptionsOnReorder::class, [
            'cartRepository' => $cartRepository ?? $this->createMock(CartRepositoryInterface::class),
            'cartContainsSubscriptionProduct' => $cartContainsSubscriptionProduct,
            'customerAlreadyHasSubscriptionToProduct' => $fake,
        ]);
    }
}
