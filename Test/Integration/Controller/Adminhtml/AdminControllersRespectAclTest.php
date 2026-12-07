<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Controller\Adminhtml;

use Magento\Framework\Acl\Builder;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

class AdminControllersRespectAclTest extends AbstractBackendController
{
    private const FORBIDDEN = 403;
    private const VIEW_SUBSCRIPTIONS = 'Mollie_Subscriptions::view_subscriptions';
    private const SENT_EMAIL_OVERVIEW = 'Mollie_Subscriptions::sent_email_overview';
    private const SENT_EMAIL_DELETE = 'Mollie_Subscriptions::sent_email_delete';
    private const CONFIG = 'Mollie_Subscriptions::config';

    /**
     * @dataProvider protectedActionsProvider
     */
    #[DataProvider('protectedActionsProvider')]
    public function testIsForbiddenWhenTheAdminLacksTheResource(string $uri, string $method, string $resource): void
    {
        $this->_objectManager->get(Builder::class)->getAcl()->deny(
            $this->_auth->getUser()->getRoles(),
            $resource
        );
        $this->getRequest()->setMethod($method);

        $this->dispatch('backend/mollie-subscriptions/' . $uri);

        $this->assertSame(self::FORBIDDEN, $this->getResponse()->getHttpResponseCode());
    }

    public static function protectedActionsProvider(): array
    {
        return [
            'subscriptions grid' => ['subscriptions/index', HttpRequest::METHOD_GET, self::VIEW_SUBSCRIPTIONS],
            'sent emails grid' => ['sentemail/overview', HttpRequest::METHOD_GET, self::SENT_EMAIL_OVERVIEW],
            'sent emails mass delete' => ['sentemail/massDelete', HttpRequest::METHOD_POST, self::SENT_EMAIL_DELETE],
            'version check' => ['versioncheck/index', HttpRequest::METHOD_GET, self::CONFIG],
            'changelog' => ['versioncheck/changelog', HttpRequest::METHOD_GET, self::CONFIG],
            'selftest' => ['selftest/index', HttpRequest::METHOD_GET, self::CONFIG],
            'debug log' => ['log/debug', HttpRequest::METHOD_GET, self::CONFIG],
            'error log' => ['log/error', HttpRequest::METHOD_GET, self::CONFIG],
        ];
    }
}
