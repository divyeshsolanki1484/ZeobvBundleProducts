<?php

declare(strict_types=1);

namespace Zeobv\BundleProducts\Subscriber;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Checkout\Order\Event\OrderStateMachineStateChangeEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderAddressSalutationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityRepository $orderAddressRepository,
        private readonly EntityRepository $salutationRepository
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            'order_address.written' => 'onOrderAddressWritten',
            'order.placed' => 'onOrderPlaced'
        ];
    }

    public function onOrderAddressWritten(EntityWrittenEvent $event): void
    {
        $this->assignFallbackSalutation($event);
    }

    public function onOrderPlaced(OrderStateMachineStateChangeEvent $event): void
    {
        $orderId = $event->getOrder()->getId();
        $context = $event->getContext();
        
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('orderId', $orderId));
        $criteria->addFilter(new EqualsFilter('salutationId', null));
        
        $addressesWithoutSalutation = $this->orderAddressRepository->search($criteria, $context);
        
        if ($addressesWithoutSalutation->count() > 0) {
            $salutationId = $this->getFallbackSalutationId($context);
            
            foreach ($addressesWithoutSalutation as $address) {
                $this->orderAddressRepository->update([
                    [
                        'id' => $address->getId(),
                        'salutationId' => $salutationId
                    ]
                ], $context);
            }
        }
    }

    private function assignFallbackSalutation(EntityWrittenEvent $event): void
    {
        $context = $event->getContext();
        $salutationId = $this->getFallbackSalutationId($context);

        foreach ($event->getWriteResults() as $result) {
            $payload = $result->getPayload();

            if (!$payload || isset($payload['salutationId'])) {
                continue;
            }

            $this->orderAddressRepository->update([
                [
                    'id' => $result->getPrimaryKey(),
                    'salutationId' => $salutationId
                ]
            ], $context);
        }
    }

    private function getFallbackSalutationId(Context $context): string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('salutationKey', 'not_specified'));

        return $this->salutationRepository
            ->searchIds($criteria, $context)
            ->firstId();
    }
}