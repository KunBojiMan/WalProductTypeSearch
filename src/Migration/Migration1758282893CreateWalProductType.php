<?php

declare(strict_types=1);

namespace Wal\ProductTypeSearch\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1758282893CreateWalProductType extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1758282893;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(<<<SQL
CREATE TABLE IF NOT EXISTS `wal_product_type` (
    `id` BINARY(16) NOT NULL,
    `product_id` BINARY(16) NOT NULL,
    `product_version_id` BINARY(16) NOT NULL,
    `product_id_from_api` INT NULL,
    `product_type` VARCHAR(255) NULL,
    `created_at` DATETIME(3) NOT NULL,
    `updated_at` DATETIME(3) NULL,
    PRIMARY KEY (`id`),
    KEY `idx.wal_product_type.product_id` (`product_id`, `product_version_id`),
    KEY `idx.wal_product_type.type` (`product_type`),
    KEY `idx.wal_product_type.api` (`product_id_from_api`),
    CONSTRAINT `fk.wal_product_type.product`
      FOREIGN KEY (`product_id`,`product_version_id`)
      REFERENCES `product` (`id`,`version_id`)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);
    }
    public function updateDestructive(Connection $connection): void
    {
    }
}
