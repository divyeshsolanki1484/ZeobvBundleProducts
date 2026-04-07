<?php

declare(strict_types=1);

namespace Zeobv\BundleProducts\Subscriber;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Checkout\Order\Event\OrderStateMachineStateChangeEvent;
use Shopware\Core\Checkout\Cart\Event\CheckoutOrderPlacedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class CheckoutSalutationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityRepository $salutationRepository,
        private readonly EntityRepository $customerAddressRepository,
        private readonly EntityRepository $orderAddressRepository
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            CheckoutOrderPlacedEvent::class => 'onCheckoutOrderPlaced'
        ];
    }

    public function onCheckoutOrderPlaced(CheckoutOrderPlacedEvent $event): void
    {
        dd("call");
        $order = $event->getOrder();
        $context = $event->getContext();
        $salutationId = $this->getFallbackSalutationId($context);

        $addresses = $order->getAddresses();
        if (!$addresses) return;

        foreach ($addresses as $address) {
            if (!$address->getSalutationId()) {
                $this->orderAddressRepository->update([
                    ['id' => $address->getId(), 'salutationId' => $salutationId]
                ], $context);
            }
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