<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Controller;

use BlueFairy\MegaMenu\Test\Integration\Helper\StorefrontMenu;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\ThemeOfTheStore;
use Magento\Framework\View\DesignInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory as ThemeCollectionFactory;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * M2MAP-1349: what a page has to say for the players of YouTube and Vimeo that the menu puts into a panel.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
#[CoversNothing]
class ThePageIsReadyForPlayersOfVideosTest extends AbstractController
{
    /** A page of a store with the mega menu in Hyvä's theme. */
    private function openPage(): string
    {
        ThemeOfTheStore::set(ThemeOfTheStore::HYVA);
        $theme = $this->_objectManager->get(ThemeCollectionFactory::class)->create()
            ->getThemeByFullPath(ThemeOfTheStore::HYVA);
        $this->_objectManager->get(DesignInterface::class)->setDesignTheme($theme, 'frontend');
        StorefrontMenu::create();
        $this->dispatch('/');
        $body = (string) $this->getResponse()->getBody();
        self::assertStringContainsString('x-data="megaMenuDesktop"', $body, 'control: the mega menu is not there');

        return $body;
    }

    public function testThePageHasANameForAPlayerAndNoPlayer(): void
    {
        $body = $this->openPage();

        self::assertSame(
            1,
            substr_count(html_entity_decode($body), 'data-player-label="Video player of %1"'),
            'the name is not there'
        );
        self::assertSame(0, preg_match('/<iframe\b/i', $body), 'a page has a frame before a panel is open');
    }

    /**
     * Magento_ProductVideo and Magento_PageBuilder name these hosts. The menu adds none.
     *
     * Another module can let every site through, as Magento's own for Braintree does. So the three are looked for by
     * name, and the control is a host that nobody names.
     */
    public function testThePolicyOfThePageLetsThePlayersThrough(): void
    {
        $this->openPage();

        $policies = '';
        foreach ($this->getResponse()->getHeaders() as $header) {
            if (str_starts_with(strtolower($header->getFieldName()), 'content-security-policy')) {
                $policies .= $header->getFieldValue() . ';';
            }
        }
        $isFound = preg_match('/(?:^|;)\s*frame-src ([^;]*)/', $policies, $found);
        self::assertSame(1, $isFound, 'control: no rule for frames');
        $hosts = preg_split('/\s+/', trim($found[1]));
        foreach (['*.youtube.com', '*.youtube-nocookie.com', 'player.vimeo.com'] as $host) {
            self::assertContains($host, $hosts);
        }
        self::assertNotContains('player.example.org', $hosts, 'control: every host is found');
    }
}
