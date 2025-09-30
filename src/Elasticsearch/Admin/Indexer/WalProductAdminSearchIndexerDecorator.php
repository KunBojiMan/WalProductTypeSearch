<?php

declare(strict_types=1);

namespace Wal\ProductTypeSearch\Elasticsearch\Admin\Indexer;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use OpenSearchDSL\Search;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\Common\IterableQuery;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Elasticsearch\Admin\Indexer\AbstractAdminIndexer;
use Shopware\Elasticsearch\Admin\Indexer\ProductAdminSearchIndexer;

#[Package('services-settings')]
class WalProductAdminSearchIndexerDecorator extends AbstractAdminIndexer
{
    public function __construct(
        private readonly ProductAdminSearchIndexer $decorated,
        private readonly Connection $connection
    ) {
    }

    public function getDecorated(): AbstractAdminIndexer
    {
        return $this->decorated;
    }

    public function getName(): string
    {
        return $this->decorated->getName();
    }

    public function getEntity(): string
    {
        return $this->decorated->getEntity();
    }

    /**
     * @param array<string, array<string, array<string, string>>> $mapping
     * @return array<string, array<string, array<string, string>>>
     */
    public function mapping(array $mapping): array
    {
        return $this->decorated->mapping($mapping);
    }

    public function getIterator(): IterableQuery
    {
        return $this->decorated->getIterator();
    }

    /**
     * @param list<string> $ids
     * @return array<string, array{id:string, textBoosted:string, text:string}>
     */
    public function fetch(array $ids): array
    {
        $documents = $this->decorated->fetch($ids);

        if (empty($documents)) {
            return [];
        }

        $productTypeData = $this->fetchProductTypeData(array_filter(array_keys($documents), 'is_string'));

        if (empty($productTypeData)) {
            return $documents;
        }

        foreach ($documents as $id => &$document) {
            $additional = $productTypeData[$id] ?? null;

            if ($additional === null) {
                continue;
            }

            $fragments = array_filter([
                $additional['productType'] ?? null,
                $additional['productName'] ?? null,
                $additional['productNumber'] ?? null,
                $additional['productIdFromApi'] ?? null,
            ], static fn ($value) => \is_string($value) && $value !== '');

            if ($fragments === []) {
                continue;
            }

            $appendix = strtolower(implode(' ', array_unique($fragments)));

            $textBoosted = $document['textBoosted'];
            $text = $document['text'];

            $document['textBoosted'] = $this->appendValue($textBoosted, $appendix);
            $document['text'] = $this->appendValue($text, $appendix);
        }
        unset($document);

        return $documents;
    }

    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    public function globalData(array $result, Context $context): array
    {
        return $this->decorated->globalData($result, $context);
    }

    public function globalCriteria(string $term, Search $criteria): Search
    {
        return $this->decorated->globalCriteria($term, $criteria);
    }

    /**
     * @param list<string> $ids
     *
     * @return array<string, array{productType?: string, productName?: string, productNumber?: string, productIdFromApi?: string}>
     */
    private function fetchProductTypeData(array $ids): array
    {
        try {
            $this->connection->fetchOne("SELECT 1 FROM wal_product_type LIMIT 1");
        } catch (\Exception $e) {
            return [];
        }

        $hexIds = array_values(array_unique(array_map('strtolower', $ids)));

        $hexIds = array_filter($hexIds, static fn ($id) => \is_string($id) && Uuid::isValid($id));

        if ($hexIds === []) {
            return [];
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(wpt.product_id)) AS productId,
                    wpt.product_type,
                    wpt.product_id_from_api,
                    p.product_number,
                    GROUP_CONCAT(DISTINCT pt.name SEPARATOR " ") AS productName
             FROM wal_product_type wpt
             LEFT JOIN product p
                ON p.id = wpt.product_id AND p.version_id = wpt.product_version_id
             LEFT JOIN product_translation pt
                ON pt.product_id = wpt.product_id
                AND pt.product_version_id = wpt.product_version_id
             WHERE wpt.product_id IN (:ids)
             GROUP BY wpt.product_id, wpt.product_type, wpt.product_id_from_api, p.product_number',
            ['ids' => Uuid::fromHexToBytesList($hexIds)],
            ['ids' => ArrayParameterType::BINARY]
        );

        $dataById = [];

        foreach ($rows as $row) {
            $productId = \is_string($row['productId']) ? strtolower($row['productId']) : null;

            if ($productId === null) {
                continue;
            }

            $dataById[$productId] = array_filter([
                'productType' => is_string($row['product_type']) ? $row['product_type'] : null,
                'productName' => is_string($row['productName']) ? $row['productName'] : null,
                'productNumber' => is_string($row['product_number']) ? $row['product_number'] : null,
                'productIdFromApi' => is_string($row['product_id_from_api']) ? $row['product_id_from_api'] : null,
            ], static fn ($value) => \is_string($value) && $value !== '');
        }

        return $dataById;
    }

    private function appendValue(string $origin, string $value): string
    {
        $origin = trim($origin);
        $value = trim($value);

        if ($value === '') {
            return $origin;
        }

        if ($origin === '') {
            return $value;
        }

        return trim($origin . ' ' . $value);
    }
}
