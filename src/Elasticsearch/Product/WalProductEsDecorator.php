<?php

declare(strict_types=1);

namespace Wal\ProductTypeSearch\Elasticsearch\Product;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use OpenSearchDSL\Query\Compound\BoolQuery;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Elasticsearch\Framework\AbstractElasticsearchDefinition;
use Shopware\Elasticsearch\Framework\ElasticsearchFieldBuilder;

class WalProductEsDecorator extends AbstractElasticsearchDefinition
{
    public function __construct(
        private readonly AbstractElasticsearchDefinition $productDefinition,
        private readonly Connection $connection
    ) {
    }

    public function getEntityDefinition(): EntityDefinition
    {
        return $this->productDefinition->getEntityDefinition();
    }

    public function buildTermQuery(Context $context, Criteria $criteria): BoolQuery
    {
        return $this->productDefinition->buildTermQuery($context, $criteria);
    }

    /**
     * @return array<string, mixed>
     */
    public function getMapping(Context $context): array
    {
        $mapping = $this->productDefinition->getMapping($context);

        $mapping['properties']['walProductType'] = ElasticsearchFieldBuilder::nested([
            'productType' => self::getTextFieldConfig(),
            'productIdFromApi' => self::KEYWORD_FIELD,
        ]);

        $mapping['properties']['walProductTypeFlat'] = self::KEYWORD_FIELD;

        return $mapping;
    }

    /**
     * @param list<string> $ids
     * @return array<string, mixed>
     */
    public function fetch(array $ids, Context $context): array
    {
        $documents = $this->productDefinition->fetch($ids, $context);

        if ($documents === []) {
            return [];
        }

        $productTypes = $this->fetchProductTypes($ids);

        foreach ($documents as $id => &$document) {
            $documentId = $this->normalizeIdToHex($id);

            if ($documentId === null || !isset($productTypes[$documentId])) {
                continue;
            }

            $productType = $productTypes[$documentId]['productType'];
            $productIdFromApi = $productTypes[$documentId]['productIdFromApi'];

            $document['walProductType'] = [
                'productType' => $productType,
                'productIdFromApi' => $productIdFromApi,
            ];

            if ($productType !== null && $productType !== '') {
                $document['walProductTypeFlat'] = $productType;
            }
        }
        unset($document);

        return $documents;
    }

    /**
     * @param list<string> $ids
     *
     * @return array<string, array{productType: ?string, productIdFromApi: ?string}>
     */
    private function fetchProductTypes(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        try {
            $this->connection->fetchOne("SELECT 1 FROM wal_product_type LIMIT 1");
        } catch (\Exception $e) {
            return [];
        }

        $binaryIds = $this->getBinaryIds($ids);

        if ($binaryIds === []) {
            return [];
        }

        $query = <<<'SQL'
SELECT
    LOWER(HEX(product_id)) AS productId,
    product_type,
    product_id_from_api
FROM wal_product_type
WHERE product_id IN (:ids)
  AND product_version_id = :versionId
SQL;

        $rows = $this->connection->fetchAllAssociative(
            $query,
            [
                'ids' => $binaryIds,
                'versionId' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION),
            ],
            [
                'ids' => ArrayParameterType::BINARY,
            ]
        );

        $result = [];

        foreach ($rows as $row) {
            $productId = is_string($row['productId']) ? strtolower($row['productId']) : null;

            if ($productId === null) {
                continue;
            }

            $productType = is_string($row['product_type']) ? trim($row['product_type']) : null;
            if ($productType === '') {
                $productType = null;
            }

            $productIdFromApi = is_string($row['product_id_from_api']) ? $row['product_id_from_api'] : null;

            $result[$productId] = [
                'productType' => $productType,
                'productIdFromApi' => $productIdFromApi,
            ];
        }

        return $result;
    }

    /**
     * @param list<string> $ids
     * @return list<string>
     */
    private function getBinaryIds(array $ids): array
    {
        return array_map(
            fn ($id) => strlen($id) === 32 ? Uuid::fromHexToBytes($id) : $id,
            array_filter($ids, 'is_string')
        );
    }

    private function normalizeIdToHex(mixed $id): ?string
    {
        if (!is_string($id)) {
            return null;
        }

        return match (strlen($id)) {
            16 => strtolower(Uuid::fromBytesToHex($id)),
            32 => strtolower($id),
            default => null,
        };
    }
}
