<?php

declare(strict_types=1);

namespace Wal\ProductTypeSearch\Core\Content\WalProductType;

use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class WalProductTypeEntity extends Entity
{
    use EntityIdTrait;

    /**
     * @var string
     */
    protected string $productId;

    /**
     * @var string
     */
    protected string $productVersionId;

    /**
     * @var int|null
     */
    protected ?int $productIdFromApi = null;

    /**
     * @var string|null
     */
    protected ?string $productType = null;

    /**
     * @var ProductEntity|null
     */
    protected ?ProductEntity $product = null;

    /**
     * @return string
     */
    public function getProductId(): string
    {
        return $this->productId;
    }

    /**
     * @param string $productId
     * @return self
     */
    public function setProductId(string $productId): self
    {
        $this->productId = $productId;
        return $this;
    }

    /**
     * @return string
     */
    public function getProductVersionId(): string
    {
        return $this->productVersionId;
    }

    /**
     * @param string $productVersionId
     * @return self
     */
    public function setProductVersionId(string $productVersionId): self
    {
        $this->productVersionId = $productVersionId;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getProductIdFromApi(): ?int
    {
        return $this->productIdFromApi;
    }

    /**
     * @deprecated Use setExternalApiProductId() instead
     * @param int|null $productIdFromApi
     * @return self
     */
    public function setProductIdFromApi(?int $productIdFromApi): self
    {
        $this->productIdFromApi = $productIdFromApi;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getProductType(): ?string
    {
        return $this->productType;
    }

    /**
     * @param string|null $productType
     * @return self
     */
    public function setProductType(?string $productType): self
    {
        $this->productType = $productType;
        return $this;
    }

    /**
     * @return ProductEntity|null
     */
    public function getProduct(): ?ProductEntity
    {
        return $this->product;
    }

    /**
     * @param ProductEntity|null $product
     * @return self
     */
    public function setProduct(?ProductEntity $product): self
    {
        $this->product = $product;
        return $this;
    }
}
