<?php

declare(strict_types=1);

namespace Wal\ProductTypeSearch\Core\Content\Product\SalesChannel\Listing\Filter;

use Shopware\Core\Content\Product\SalesChannel\Listing\Filter;
use Shopware\Core\Content\Product\SalesChannel\Listing\Filter\AbstractListingFilterHandler;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Bucket\TermsAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\Plugin\Exception\DecorationPatternException;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;

class WalProductTypeListingFilterHandler extends AbstractListingFilterHandler
{
    final public const FILTER_ENABLED_REQUEST_PARAM = 'wal-product-type-filter';

    public function getDecorated(): AbstractListingFilterHandler
    {
        throw new DecorationPatternException(self::class);
    }

    public function create(Request $request, SalesChannelContext $context): ?Filter
    {
        $types = $this->getProductTypes($request);

        return new Filter(
            'wal_product_type',
            !empty($types),
            [new TermsAggregation('wal_product_type', 'walProductTypeFlat')],
            new EqualsAnyFilter('walProductTypeFlat', $types),
            $types
        );
    }

    /**
     * @return list<string>
     */
    private function getProductTypes(Request $request): array
    {
        $types = $request->query->get('wal_product_type', '');
        if ($request->isMethod(Request::METHOD_POST)) {
            $types = $request->request->get('wal_product_type', '');
        }

        if (\is_string($types)) {
            $types = explode('|', $types);
        }

        /** @var list<string> $types */
        return array_filter((array) $types);
    }
}
