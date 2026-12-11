<?php

declare(strict_types=1);

namespace Mollie\Subscriptions\Plugin\Sales\Model\Reorder;

use Magento\Framework\Message\ManagerInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Sales\Model\Reorder\Data\Error;
use Magento\Sales\Model\Reorder\Data\ReorderOutput;
use Magento\Sales\Model\Reorder\Reorder;
use Mollie\Subscriptions\Service\Cart\CartContainsSubscriptionProduct;
use Mollie\Subscriptions\Service\Cart\CustomerAlreadyHasSubscriptionToProduct;

class PreventDuplicateSubscriptionsOnReorder
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly ManagerInterface $messageManager,
        private readonly CartContainsSubscriptionProduct $cartContainsSubscriptionProduct,
        private readonly CustomerAlreadyHasSubscriptionToProduct $customerAlreadyHasSubscriptionToProduct
    ) {
    }

    public function afterExecute(Reorder $subject, ReorderOutput $result): ReorderOutput
    {
        $cart = $result->getCart();
        $customer = $cart->getCustomer();
        if (!$customer || !$customer->getId()) {
            return $result;
        }

        $errors = $result->getErrors();
        $itemRemoved = false;
        foreach ($cart->getItems() ?? [] as $item) {
            if (!$this->cartContainsSubscriptionProduct->itemIsSubscription($item) ||
                !$this->customerAlreadyHasSubscriptionToProduct->execute($customer, $item->getProduct())
            ) {
                continue;
            }

            $message = __(
                'You already have a subscription to "%1". This product has been removed from your cart.',
                $item->getProduct()->getName()
            );

            $cart->removeItem($item->getItemId());
            $this->messageManager->addWarningMessage($message);
            $errors[] = new Error((string)$message, 'UNDEFINED');
            $itemRemoved = true;
        }

        if (!$itemRemoved) {
            return $result;
        }

        $this->cartRepository->save($cart);

        return new ReorderOutput($cart, $errors);
    }
}
