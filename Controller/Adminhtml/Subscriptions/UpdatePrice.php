<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Mollie\Subscriptions\Controller\Adminhtml\Subscriptions;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Result\PageFactory;

class UpdatePrice extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Mollie_Subscriptions::update_subscription_price';

    public function __construct(
        Action\Context $context,
        private readonly PageFactory $pageFactory
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $customerId = $this->getRequest()->getParam('customer_id');
        $subscriptionId = $this->getRequest()->getParam('subscription_id');

        if (!$customerId || !$subscriptionId) {
            throw new LocalizedException(__('Customer ID and subscription ID are required.'));
        }

        $page = $this->pageFactory->create();
        $page->setActiveMenu('Mollie_Subscriptions::view_subscriptions');
        $page->getConfig()->getTitle()->prepend(__('Update Subscription Price'));

        return $page;
    }
}
