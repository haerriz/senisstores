<?php
declare(strict_types=1);

namespace Haerriz\Seo\Setup\Patch\Data;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\Action;
use Magento\Eav\Api\AttributeOptionManagementInterface;
use Magento\Eav\Api\Data\AttributeOptionInterfaceFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\Store;

class ImproveBirlaWhiteCementOneKg implements DataPatchInterface
{
    private const SKU = 'Birla White Portland cement 1kg';
    private const URL_KEY = 'birla-white-portland-cement-1kg';
    private const MANUFACTURER_ATTRIBUTE = 'manufacturer';
    private const BRAND = 'Birla White';

    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly Action $productAction,
        private readonly AttributeOptionManagementInterface $optionManagement,
        private readonly AttributeOptionInterfaceFactory $optionFactory
    ) {
    }

    public function apply(): self
    {
        try {
            $product = $this->productRepository->get(self::SKU, false, Store::DEFAULT_STORE_ID);
        } catch (NoSuchEntityException) {
            return $this;
        }

        if ($product->getCustomAttribute('url_key')?->getValue() !== self::URL_KEY) {
            return $this;
        }

        $attributes = [
            'meta_title' => 'Birla White Portland Cement 1 kg Price | Seni\'s Stores',
            'meta_description' => 'Buy Birla White Portland Cement in a 1 kg pack for wall finishing and decorative work. See the current price and check delivery by PIN code from our Theni shop.',
            'short_description' => 'Birla White Portland Cement in a 1 kg pack for small wall finishing and decorative jobs. Check the current price and estimate delivery in your cart.',
            'description' => <<<'HTML'
<p>This 1 kg pack is Birla White Portland Cement for wall finishing and decorative applications. It is sold as cement powder. Choose a ready-mixed wall putty if that is what your project specifies.</p>
<h2>Plan your project</h2>
<p>Check the instructions on the pack for preparation, mixing and application. Coverage varies with the surface and thickness. Keep the pack dry until use. For larger jobs, compare the 5 kg pack.</p>
<h2>Check delivery and pickup</h2>
<p>The current item price and availability are shown above. Add the pack to your cart and use Estimate Shipping and Tax to check delivery for your PIN code. For pickup or larger quantities, contact our Theni store.</p>
HTML,
        ];

        if (empty($product->getCustomAttribute(self::MANUFACTURER_ATTRIBUTE)?->getValue())) {
            // The brand comes from the manufacturer packaging and matches the existing Merchant feed.
            $attributes[self::MANUFACTURER_ATTRIBUTE] = $this->getBirlaWhiteOptionId();
        }

        $this->productAction->updateAttributes([(int)$product->getId()], $attributes, Store::DEFAULT_STORE_ID);
        return $this;
    }

    private function getBirlaWhiteOptionId(): int
    {
        foreach ($this->optionManagement->getItems(Product::ENTITY, self::MANUFACTURER_ATTRIBUTE) as $option) {
            if (strcasecmp(trim((string)$option->getLabel()), self::BRAND) === 0 && (int)$option->getValue() > 0) {
                return (int)$option->getValue();
            }
        }

        $option = $this->optionFactory->create();
        $option->setLabel(self::BRAND);
        $optionId = (int)$this->optionManagement->add(Product::ENTITY, self::MANUFACTURER_ATTRIBUTE, $option);
        if ($optionId <= 0) {
            throw new \UnexpectedValueException('Could not create the Birla White manufacturer option.');
        }
        return $optionId;
    }

    public static function getDependencies(): array
    {
        return [ApplySearchConsoleInsights::class];
    }

    public function getAliases(): array
    {
        return [];
    }
}
