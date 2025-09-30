<?php

declare(strict_types=1);

namespace Wal\ProductTypeSearch\Subscriber;

use Shopware\Core\Content\Product\Events\ProductListingCriteriaEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Bucket\TermsAggregation;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Wal\ProductTypeSearch\Core\Content\Product\SalesChannel\Listing\Filter\WalProductTypeListingFilterHandler;

class ProductListingSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            ProductListingCriteriaEvent::class => 'enableProductTypeFilter',
        ];
    }

    public function enableProductTypeFilter(ProductListingCriteriaEvent $event): void
    {
        $criteria = $event->getCriteria();
        $request = $event->getRequest();

        $request->request->set(
            WalProductTypeListingFilterHandler::FILTER_ENABLED_REQUEST_PARAM,
            true
        );

        $criteria->addAssociation('walProductType');

        if (!$criteria->getAggregation('wal_product_type')) {
            $criteria->addAggregation(
                new TermsAggregation('wal_product_type', 'walProductTypeFlat')
            );
        }
    }
}
