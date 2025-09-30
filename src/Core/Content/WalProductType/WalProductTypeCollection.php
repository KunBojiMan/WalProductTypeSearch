<?php

declare(strict_types=1);

namespace Wal\ProductTypeSearch\Core\Content\WalProductType;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<WalProductTypeEntity>
 *
 * @method void add(WalProductTypeEntity $entity)
 * @method void set(string $key, WalProductTypeEntity $entity)
 * @method WalProductTypeEntity[] getIterator()
 * @method WalProductTypeEntity[] getElements()
 * @method WalProductTypeEntity|null get(string $key)
 * @method WalProductTypeEntity|null first()
 * @method WalProductTypeEntity|null last()
 */
class WalProductTypeCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return WalProductTypeEntity::class;
    }
}
