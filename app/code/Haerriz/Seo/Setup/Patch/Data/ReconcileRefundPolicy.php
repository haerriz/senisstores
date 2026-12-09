<?php
declare(strict_types=1);

namespace Haerriz\Seo\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Model\UrlPersistInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use Magento\UrlRewrite\Service\V1\Data\UrlRewriteFactory;

class ReconcileRefundPolicy implements DataPatchInterface
{
    private const POLICY_PATH = 'refund-policy';
    private const LEGACY_PATH = 'cancellation-and-refund';
    private const REDIRECT_ENTITY = 'haerriz-refund-policy';
    private const TITLE = 'Returns, Refunds and Cancellations';
    private const CONTENT = <<<'HTML'
<h2>Change-of-mind purchases</h2>
<p>We do not offer voluntary returns, refunds or exchanges simply because you changed your mind.</p>

<h2>Damaged, defective or incorrect orders</h2>
<p>Contact us promptly if an item arrives damaged, is defective or counterfeit, or differs from what was ordered or advertised. Please also contact us if delivery is later than the stated schedule. We will review the issue and provide the return, refund or other remedy available under applicable consumer law. If you prefer a replacement for an item we verify was damaged, we can arrange one where available. Your right to a refund where required by law remains available.</p>
<p>Share your order number and describe the issue. Photos of the item and packaging can help if available. Please keep the packaging if you can and wait for return instructions. These requests do not limit your statutory rights.</p>

<h2>Return shipping and fees</h2>
<p>For a verified damaged, defective or incorrect item, or another return covered by consumer law, we will arrange and pay for any required return by courier. There is no return shipping or handling fee for these returns.</p>
<p>If we separately agree to a discretionary return outside your statutory rights and a fee is permitted, the charge is the original delivery cost shown at checkout plus ₹100. The original delivery cost uses the packed parcel dimensions and weight and your delivery PIN code. We will confirm the amount and return instructions before you agree to send anything back.</p>

<h2>Cancellations</h2>
<p>Orders are not normally cancellable after they are placed. Contact us promptly if you need help with an order. This does not affect any cancellation, refund or other remedy available to you under consumer law.</p>

<p>Call <a href="tel:+919443050753">+91 94430 50753</a> or use our <a href="{{store url='contact'}}">contact form</a> for help.</p>
HTML;

    public function __construct(
        private readonly ModuleDataSetupInterface $dataSetup,
        private readonly UrlFinderInterface $urlFinder,
        private readonly UrlPersistInterface $urlPersist,
        private readonly UrlRewriteFactory $urlRewriteFactory
    ) {
    }

    public function apply(): self
    {
        $connection = $this->dataSetup->getConnection();
        $table = $this->dataSetup->getTable('cms_page');
        $pages = $connection->fetchAll(
            $connection->select()->from($table, ['page_id', 'identifier', 'is_active'])
                ->where('identifier IN (?)', [self::POLICY_PATH, self::LEGACY_PATH])
        );
        if ($pages === []) {
            return $this;
        }

        $pagesByPath = array_column($pages, null, 'identifier');
        if (count($pages) !== 2 || !isset($pagesByPath[self::POLICY_PATH], $pagesByPath[self::LEGACY_PATH])) {
            throw new \RuntimeException('Expected one CMS refund policy and one legacy cancellation policy.');
        }

        $canonicalPage = $pagesByPath[self::POLICY_PATH];
        if (!(int) $canonicalPage['is_active']) {
            throw new \RuntimeException('The canonical refund policy must be active.');
        }
        $canonicalId = (int) $canonicalPage['page_id'];
        $legacyId = (int) $pagesByPath[self::LEGACY_PATH]['page_id'];
        $canonicalRoutes = $this->urlFinder->findAllByData([
            UrlRewrite::REQUEST_PATH => self::POLICY_PATH,
            UrlRewrite::ENTITY_TYPE => 'cms-page',
            UrlRewrite::ENTITY_ID => $canonicalId,
            UrlRewrite::REDIRECT_TYPE => 0,
        ]);
        if ($canonicalRoutes === []) {
            throw new \RuntimeException('The canonical refund policy has no CMS storefront rewrite.');
        }

        $routesToReplace = [];
        $legacyRewrites = [];
        foreach ($canonicalRoutes as $canonicalRoute) {
            $storeId = (int) $canonicalRoute->getStoreId();
            $existing = $this->urlFinder->findOneByData([
                UrlRewrite::REQUEST_PATH => self::LEGACY_PATH,
                UrlRewrite::STORE_ID => $storeId,
            ]);
            if ($existing !== null && $this->isExpectedRedirect($existing, $canonicalId)) {
                continue;
            }
            if ($existing !== null) {
                if ($existing->getEntityType() !== 'cms-page'
                    || (int) $existing->getEntityId() !== $legacyId
                    || (int) $existing->getRedirectType() !== 0
                ) {
                    throw new \RuntimeException('The legacy cancellation URL has an unrelated rewrite.');
                }
                $legacyRewrites[] = (int) $existing->getUrlRewriteId();
            }
            $routesToReplace[] = $this->urlRewriteFactory->create()
                ->setEntityType(self::REDIRECT_ENTITY)
                ->setEntityId($canonicalId)
                ->setStoreId($storeId)
                ->setRequestPath(self::LEGACY_PATH)
                ->setTargetPath(self::POLICY_PATH)
                ->setRedirectType(301)
                ->setIsAutogenerated(0);
        }

        $connection->update($table, [
            'title' => self::TITLE,
            'content_heading' => self::TITLE,
            'content' => self::CONTENT,
            'meta_title' => self::TITLE . " | Seni's Stores",
            'meta_description' => 'How Seni’s Stores handles order cancellations, damaged or incorrect items, refunds, replacements and return shipping in India.',
        ], ['page_id = ?' => $canonicalId]);
        $connection->update($table, ['is_active' => 0], ['page_id = ?' => $legacyId]);

        if ($legacyRewrites !== []) {
            $this->urlPersist->deleteByData([UrlRewrite::URL_REWRITE_ID => $legacyRewrites]);
        }
        if ($routesToReplace !== []) {
            $this->urlPersist->replace($routesToReplace);
        }

        return $this;
    }

    private function isExpectedRedirect(UrlRewrite $rewrite, int $canonicalId): bool
    {
        return $rewrite->getEntityType() === self::REDIRECT_ENTITY
            && (int) $rewrite->getEntityId() === $canonicalId
            && (int) $rewrite->getRedirectType() === 301
            && $rewrite->getTargetPath() === self::POLICY_PATH;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
