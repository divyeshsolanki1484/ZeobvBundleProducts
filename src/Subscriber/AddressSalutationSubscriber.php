<?php

declare(strict_types=1);

namespace Zeobv\BundleProducts\Subscriber;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Checkout\Customer\Event\CustomerRegisterEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class AddressSalutationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityRepository $salutationRepository,
        private readonly EntityRepository $customerAddressRepository
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            'customer_address.written' => 'onAddressWritten',
            'customer.register' => 'onCustomerRegister'
        ];
    }

    public function onAddressWritten(EntityWrittenEvent $event): void
    {
        $context = $event->getContext();
        $salutationId = $this->getFallbackSalutationId($context);

        foreach ($event->getWriteResults() as $result) {
            if (!$result->getPayload() || isset($result->getPayload()['salutationId'])) {
                continue;
            }

            $this->customerAddressRepository->update([
                [
                    'id' => $result->getPrimaryKey(),
                    'salutationId' => $salutationId
                ]
            ], $context);
        }
    }

    public function onCustomerRegister(CustomerRegisterEvent $event): void
    {
        $customer = $event->getCustomer();
        $context = $event->getContext();
        
        if ($customer->getDefaultBillingAddress() && !$customer->getDefaultBillingAddress()->getSalutationId()) {
            $salutationId = $this->getFallbackSalutationId($context);
            
            $this->customerAddressRepository->update([
                [
                    'id' => $customer->getDefaultBillingAddress()->getId(),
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