<?php

declare(strict_types=1);

namespace Wal\ProductTypeSearch\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1758798606StorefrontSearch extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1758798606;
    }

    public function update(Connection $connection): void
    {
        $this->insertSearchField($connection, 'walProductType.productType');
        $this->insertSearchField($connection, 'walProductTypeFlat');
    }

    private function insertSearchField(Connection $connection, string $field): void
    {
        $connection->executeStatement(<<<SQL
INSERT INTO product_search_config_field (id, product_search_config_id, field, tokenize, ranking, searchable, created_at)
SELECT
    UNHEX(REPLACE(UUID(), '-', '')) AS id,
    psc.id AS product_search_config_id,
    :field AS field,
    1 AS tokenize,
    500 AS ranking,
    1 AS searchable,
    NOW(3) AS created_at
FROM product_search_config psc
LEFT JOIN product_search_config_field pscf
    ON pscf.product_search_config_id = psc.id
   AND pscf.field = :field
WHERE pscf.id IS NULL;
SQL, ['field' => $field]);
    }
}
