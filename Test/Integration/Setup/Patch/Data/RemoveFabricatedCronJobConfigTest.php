<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Setup\Patch\Data;

use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ResourceConnection;
use Mollie\Payment\Test\Integration\IntegrationTestCase;
use Mollie\Subscriptions\Config;
use Mollie\Subscriptions\Setup\Patch\Data\RemoveFabricatedCronJobConfig;

class RemoveFabricatedCronJobConfigTest extends IntegrationTestCase
{
    protected function tearDown(): void
    {
        $writer = $this->objectManager->get(WriterInterface::class);
        $writer->delete(RemoveFabricatedCronJobConfig::OBSOLETE_CRON_SCHEDULE_PATH);
        $writer->delete(Config::XML_PATH_PREPAYMENT_REMINDER_CRON_EXPR);
        $this->reinitConfig();

        parent::tearDown();
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testRemovesTheObsoleteCronScheduleConfig(): void
    {
        $this->objectManager->get(WriterInterface::class)->save(
            RemoveFabricatedCronJobConfig::OBSOLETE_CRON_SCHEDULE_PATH,
            '0 1 * * *',
        );
        $this->reinitConfig();
        $this->assertSame('0 1 * * *', $this->getObsoleteConfigValue());

        $this->objectManager->create(RemoveFabricatedCronJobConfig::class)->apply();
        $this->reinitConfig();

        $this->assertNull($this->getObsoleteConfigValue());
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testCarriesTheObsoleteScheduleOverToTheAdminField(): void
    {
        $this->saveObsoleteSchedule('30 4 * * *');

        $this->applyPatch();

        $this->assertSame('30 4 * * *', $this->getAdminFieldValue());
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testTheObsoleteScheduleWinsFromTheAdminFieldBecauseTheCronRanOnIt(): void
    {
        $this->objectManager->get(WriterInterface::class)->save(
            Config::XML_PATH_PREPAYMENT_REMINDER_CRON_EXPR,
            '0 2 * * *',
        );
        $this->saveObsoleteSchedule('30 4 * * *');

        $this->applyPatch();

        $this->assertSame('30 4 * * *', $this->getAdminFieldValue());
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testDoesNotStoreTheAdminFieldWhenTheObsoleteScheduleEqualsItsCurrentValue(): void
    {
        $this->saveObsoleteSchedule('0 1 * * *');

        $this->applyPatch();

        $this->assertSame('0 1 * * *', $this->getAdminFieldValue());
        $this->assertSame(0, $this->countConfigRows(Config::XML_PATH_PREPAYMENT_REMINDER_CRON_EXPR));
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testLeavesTheAdminFieldAloneWhenThereIsNoObsoleteSchedule(): void
    {
        $this->applyPatch();

        $this->assertSame('0 1 * * *', $this->getAdminFieldValue());
        $this->assertSame(0, $this->countConfigRows(Config::XML_PATH_PREPAYMENT_REMINDER_CRON_EXPR));
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testRemovesTheSchedulesOfTheFabricatedCronJob(): void
    {
        $this->insertSchedule('mollie_subscriptions_cron', 'error');
        $this->insertSchedule('mollie_subscriptions_cron', 'pending');
        $this->insertSchedule('mollie_subscriptions_send_prepayment_reminders', 'pending');

        $this->applyPatch();

        $this->assertSame(0, $this->countSchedules('mollie_subscriptions_cron'));
        $this->assertSame(1, $this->countSchedules('mollie_subscriptions_send_prepayment_reminders'));
    }

    private function saveObsoleteSchedule(string $cronExpression): void
    {
        $this->objectManager->get(WriterInterface::class)->save(
            RemoveFabricatedCronJobConfig::OBSOLETE_CRON_SCHEDULE_PATH,
            $cronExpression,
        );
        $this->reinitConfig();
    }

    private function applyPatch(): void
    {
        $this->objectManager->create(RemoveFabricatedCronJobConfig::class)->apply();
        $this->reinitConfig();
    }

    private function getAdminFieldValue(): ?string
    {
        return $this->objectManager->get(ReinitableConfigInterface::class)
            ->getValue(Config::XML_PATH_PREPAYMENT_REMINDER_CRON_EXPR);
    }

    private function countConfigRows(string $path): int
    {
        $resource = $this->objectManager->get(ResourceConnection::class);

        return (int)$resource->getConnection()->fetchOne(
            $resource->getConnection()->select()
                ->from($resource->getTableName('core_config_data'), 'COUNT(*)')
                ->where('path = ?', $path),
        );
    }

    private function insertSchedule(string $jobCode, string $status): void
    {
        $resource = $this->objectManager->get(ResourceConnection::class);

        $resource->getConnection()->insert(
            $resource->getTableName('cron_schedule'),
            ['job_code' => $jobCode, 'status' => $status, 'scheduled_at' => '2026-01-01 01:00:00'],
        );
    }

    private function countSchedules(string $jobCode): int
    {
        $resource = $this->objectManager->get(ResourceConnection::class);

        return (int)$resource->getConnection()->fetchOne(
            $resource->getConnection()->select()
                ->from($resource->getTableName('cron_schedule'), 'COUNT(*)')
                ->where('job_code = ?', $jobCode),
        );
    }

    private function getObsoleteConfigValue(): ?string
    {
        return $this->objectManager->get(ReinitableConfigInterface::class)
            ->getValue(RemoveFabricatedCronJobConfig::OBSOLETE_CRON_SCHEDULE_PATH);
    }

    private function reinitConfig(): void
    {
        $this->objectManager->get(ReinitableConfigInterface::class)->reinit();
    }
}
