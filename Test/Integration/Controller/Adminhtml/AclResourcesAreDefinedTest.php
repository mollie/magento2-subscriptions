<?php
/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mollie\Subscriptions\Test\Integration\Controller\Adminhtml;

use Magento\Backend\App\AbstractAction;
use Magento\Framework\Acl\Builder;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

class AclResourcesAreDefinedTest extends TestCase
{
    private const MENU_FILE = '/etc/adminhtml/menu.xml';
    private const SYSTEM_FILE = '/etc/adminhtml/system.xml';
    private const UI_COMPONENT_FILES = '/view/adminhtml/ui_component/*.xml';
    private const ACTIVE_MENU_PATTERN = '/setActiveMenu\(\'([^\']+)\'\)/';

    public function testEveryAdminControllerDeclaresItsOwnAclResource(): void
    {
        $controllers = $this->getLocator()->getClasses();

        $controllersWithoutResource = array_filter(
            $controllers,
            static fn (string $controller): bool => $controller::ADMIN_RESOURCE === AbstractAction::ADMIN_RESOURCE
        );

        $this->assertSame([], array_values($controllersWithoutResource));
    }

    public function testEveryAdminControllerUsesAnAclResourceThatExists(): void
    {
        $resources = array_map(
            static fn (string $controller): string => $controller::ADMIN_RESOURCE,
            $this->getLocator()->getClasses()
        );

        $this->assertSame([], $this->getUndefinedResources($resources));
    }

    public function testEveryMenuItemUsesAnAclResourceThatExists(): void
    {
        $resources = $this->getValues(self::MENU_FILE, '//add/@resource');

        $this->assertNotSame([], $resources);
        $this->assertSame([], $this->getUndefinedResources($resources));
    }

    public function testTheConfigurationSectionUsesAnAclResourceThatExists(): void
    {
        $resources = $this->getValues(self::SYSTEM_FILE, '//section/resource');

        $this->assertNotSame([], $resources);
        $this->assertSame([], $this->getUndefinedResources($resources));
    }

    public function testEveryUiComponentUsesAnAclResourceThatExists(): void
    {
        $resources = array_merge(...array_map(
            static fn (string $file): array => array_map('strval', simplexml_load_file($file)->xpath('//aclResource')),
            glob($this->getLocator()->getModulePath() . self::UI_COMPONENT_FILES)
        ));

        $this->assertNotSame([], $resources);
        $this->assertSame([], $this->getUndefinedResources($resources));
    }

    public function testEveryActiveMenuIdExistsInTheMenu(): void
    {
        $menuIds = $this->getValues(self::MENU_FILE, '//add/@id');

        $activeMenuIds = array_merge(...array_map(
            static function (\SplFileInfo $file): array {
                preg_match_all(self::ACTIVE_MENU_PATTERN, file_get_contents($file->getPathname()), $matches);

                return $matches[1];
            },
            $this->getLocator()->getFiles()
        ));

        $this->assertNotSame([], $activeMenuIds);
        $this->assertSame([], array_values(array_diff($activeMenuIds, $menuIds)));
    }

    /**
     * @param string[] $resources
     * @return string[]
     */
    private function getUndefinedResources(array $resources): array
    {
        $acl = ObjectManager::getInstance()->get(Builder::class)->getAcl();

        return array_values(array_unique(array_filter(
            $resources,
            static fn (string $resource): bool => !$acl->hasResource($resource)
        )));
    }

    /**
     * @return string[]
     */
    private function getValues(string $file, string $xpath): array
    {
        return array_map(
            'strval',
            simplexml_load_file($this->getLocator()->getModulePath() . $file)->xpath($xpath)
        );
    }

    private function getLocator(): AdminControllerLocator
    {
        return ObjectManager::getInstance()->get(AdminControllerLocator::class);
    }
}
