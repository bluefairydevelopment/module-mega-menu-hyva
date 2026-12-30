<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\ViewModel\CatalogPermissions;

use BlueFairy\MegaMenu\Model\CatalogPermissions\CustomerGroupHash;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Which version of the page this is, while Adobe Commerce hides categories from customer groups: two values that the
 * menu's script compares with what it kept and with what the store answers.
 *
 * Use this only while {@see \BlueFairy\MegaMenuHyva\ViewModel\MenuSettings::hasPanelsPerCustomerGroup()} says yes. It
 * has no cache tags, so asking adds none to the page.
 */
class PageVersion implements ArgumentInterface
{
    /**
     * @param HttpContext $httpContext
     * @param CustomerSession $customerSession
     * @param CustomerGroupHash $groupHash
     */
    public function __construct(
        private readonly HttpContext $httpContext,
        private readonly CustomerSession $customerSession,
        private readonly CustomerGroupHash $groupHash
    ) {
    }

    /**
     * The same for all pages that the page cache gives to the same shoppers, and another one after a login, a logout or
     * a change of the currency or the store view.
     *
     * It is a hash, because the vary string is the value of a cookie that scripts may not read. A guest has none; their
     * pages have a marker too.
     *
     * @param string $storeCode
     * @return string
     */
    public function marker(string $storeCode): string
    {
        return hash('sha256', $storeCode . '|' . $this->httpContext->getVaryString());
    }

    /**
     * The hash of the customer group whose categories are on the page. Adobe Commerce takes it from the session.
     *
     * @return string
     */
    public function customerGroup(): string
    {
        return $this->groupHash->of((int) $this->customerSession->getCustomerGroupId());
    }
}
