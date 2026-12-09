<?php
declare(strict_types=1);

namespace Haerriz\Seo\Setup\Patch\Data;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Eav\Api\AttributeManagementInterface;
use Magento\Eav\Model\Entity\Attribute\SetFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\Store;

class AssignBirlaManufacturerAttribute implements DataPatchInterface
{
    private const SKU = 'Birla White Portland cement 1kg';
    private const URL_KEY = 'birla-white-portland-cement-1kg';
    private const ATTRIBUTE_CODE = 'manufacturer';

    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly AttributeManagementInterface $attributeManagement,
        private readonly SetFactory $attributeSetFactory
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

        // An EAV value is only loaded on the product page if its attribute belongs to the product set.
        $attributeSetId = (int)$product->getAttributeSetId();
        foreach ($this->attributeManagement->getAttributes(Product::ENTITY, $attributeSetId) as $attribute) {
            if ($attribute->getAttributeCode() === self::ATTRIBUTE_CODE) {
                return $this;
            }
        }

        $groupId = (int)$this->attributeSetFactory->create()->getDefaultGroupId($attributeSetId);
        if ($groupId <= 0) {
            throw new \UnexpectedValueException('The Birla product attribute set has no default group.');
        }

        $this->attributeManagement->assign(Product::ENTITY, $attributeSetId, $groupId, self::ATTRIBUTE_CODE, 200);
        return $this;
    }

    public static function getDependencies(): array
    {
        return [ImproveBirlaWhiteCementOneKg::class];
    }

    public function getAliases(): array
    {
        return [];
    }
}
