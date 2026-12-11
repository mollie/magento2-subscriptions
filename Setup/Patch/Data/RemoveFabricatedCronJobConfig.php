<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Setup\Patch\Data;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Mollie\Subscriptions\Config;

/**
 * The prepayment reminder schedule used to be stored under crontab/default/jobs/mollie_subscriptions_cron. Magento
 * treats every crontab/default/jobs/<name> config entry as a cron job, so this created a job without a callback
 * that failed every night with "No callbacks found for cron job mollie_subscriptions_cron".
 *
 * The cron ran on the schedule stored under that path, so it is carried over to the admin field before it is removed.
 * Magento only cleans up the cron_schedule rows of jobs that still exist, so the rows of this job are removed too.
 */
class RemoveFabricatedCronJobConfig implements DataPatchInterface
{
    public const OBSOLETE_CRON_SCHEDULE_PATH = 'crontab/default/jobs/mollie_subscriptions_cron/schedule/cron_expr';
    public const FABRICATED_JOB_CODE = 'mollie_subscriptions_cron';
    private const CRON_SCHEDULE_TABLE = 'cron_schedule';

    public function __construct(
        private readonly WriterInterface $configWriter,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    public function apply(): self
    {
        $this->carryObsoleteScheduleOverToAdminField();
        $this->configWriter->delete(self::OBSOLETE_CRON_SCHEDULE_PATH);
        $this->deleteSchedulesOfFabricatedJob();

        return $this;
    }

    private function carryObsoleteScheduleOverToAdminField(): void
    {
        $obsoleteSchedule = $this->scopeConfig->getValue(self::OBSOLETE_CRON_SCHEDULE_PATH);
        if (!is_string($obsoleteSchedule) || $this->isCurrentAdminFieldValue($obsoleteSchedule)) {
            return;
        }

        $this->configWriter->save(Config::XML_PATH_PREPAYMENT_REMINDER_CRON_EXPR, $obsoleteSchedule);
    }

    private function isCurrentAdminFieldValue(string $schedule): bool
    {
        return $schedule === $this->scopeConfig->getValue(Config::XML_PATH_PREPAYMENT_REMINDER_CRON_EXPR);
    }

    private function deleteSchedulesOfFabricatedJob(): void
    {
        $this->resourceConnection->getConnection()->delete(
            $this->resourceConnection->getTableName(self::CRON_SCHEDULE_TABLE),
            ['job_code = ?' => self::FABRICATED_JOB_CODE]
        );
    }

    public function getAliases(): array
    {
        return [];
    }

    public static function getDependencies(): array
    {
        return [];
    }
}
