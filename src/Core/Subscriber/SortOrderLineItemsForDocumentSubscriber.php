<?php

declare(strict_types=1);

namespace Zeobv\BundleProducts\Core\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Checkout\Order\OrderEvents;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityLoadedEvent;

class SortOrderLineItemsForDocumentSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            OrderEvents::ORDER_LOADED_EVENT => 'onOrderLoaded',
        ];
    }

    public function onOrderLoaded(EntityLoadedEvent $event): void
    {
        if (count($event->getIds()) > 1) {
            return;
        }

        /** @var OrderEntity $order */
        foreach ($event->getEntities() as $order) {
            if (!$order->getLineItems() instanceof OrderLineItemCollection) {
                continue;
            }

            # Sort: bundle parents first by position, then their children directly after
            $lineItems = $order->getLineItems()->getElements();
            usort($lineItems, static function (OrderLineItemEntity $a, OrderLineItemEntity $b) {
                // Get parent position for children, own position for parents
                $posA = $a->getPosition() ?? 0;
                $posB = $b->getPosition() ?? 0;

                // If same position, parents come before children
                if ($posA === $posB) {
                    if ($a->getParentId() === null && $b->getParentId() !== null) {
                        return -1;
                    }
                    if ($a->getParentId() !== null && $b->getParentId() === null) {
                        return 1;
                    }
                    return 0;
                }

                return $posA <=> $posB;
            });

            // Rebuild collection preserving sort
            $sorted = new OrderLineItemCollection();
            foreach ($lineItems as $item) {
                $sorted->add($item);
            }

            # Place promotions and credit lines at the bottom
            $sorted->sort(static function (OrderLineItemEntity $a, OrderLineItemEntity $b) {
                $aIsPromo = $a->getType() === LineItem::PROMOTION_LINE_ITEM_TYPE || $a->getType() === LineItem::CREDIT_LINE_ITEM_TYPE;
                $bIsPromo = $b->getType() === LineItem::PROMOTION_LINE_ITEM_TYPE || $b->getType() === LineItem::CREDIT_LINE_ITEM_TYPE;

                if ($aIsPromo === $bIsPromo) {
                    return 0;
                }
                return $aIsPromo ? 1 : -1;
            });

            $order->setLineItems($sorted);
        }
    }
}
