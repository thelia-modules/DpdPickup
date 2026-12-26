<?php

declare(strict_types=1);

namespace DpdPickup\Hook;

use DpdPickup\DpdPickup;
use DpdPickup\Loop\DpdPickupUrlTracking;
use DpdPickup\Model\DpdpickupPriceQuery;
use DpdPickup\Model\IcirelaisFreeshippingQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Thelia\Core\Event\Hook\HookRenderEvent;
use Thelia\Core\Hook\BaseHook;
use Thelia\Core\Template\Parser\ParserResolver;
use Thelia\Model\AreaQuery;
use Thelia\Model\Currency;
use Thelia\Model\OrderQuery;
use Thelia\Tools\TokenProvider;

class BackHook extends BaseHook
{
    private const TABS = [
        'export_exaprint',
        'import_exaprint',
        'configure_export_exaprint',
        'prices_slices_tab',
        'configuration_tab',
        'tax_rule',
    ];

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly TokenProvider $tokenProvider,
        ?EventDispatcherInterface $dispatcher = null,
        ?ParserResolver $parserResolver = null,
    ) {
        parent::__construct($dispatcher, $parserResolver);
    }

    public static function getSubscribedHooks(): array
    {
        return [
            'module.configuration' => [['type' => 'back', 'method' => 'onModuleConfiguration']],
            'module.config-js' => [['type' => 'back', 'method' => 'onModuleConfigJs']],
            'order-edit.delivery-module-bottom' => [['type' => 'back', 'method' => 'onOrderEditDeliveryModule']],
        ];
    }

    public function onModuleConfiguration(HookRenderEvent $event): void
    {
        if ($this->isSmartyBackOffice()) {
            return;
        }

        $currentTab = (string) $this->requestStack->getCurrentRequest()?->query->get('current_tab');

        $event->add($this->render('DpdPickup/module-configuration.html.twig', [
            'current_tab' => \in_array($currentTab, self::TABS, true) ? $currentTab : self::TABS[0],
            'orders' => $this->getPendingOrders(),
            'areas' => $this->getAreas(),
            'free_shipping' => (bool) IcirelaisFreeshippingQuery::create()->getLast(),
            'free_shipping_amount' => DpdPickup::getConfigValue('free_shipping_amount'),
            'currency_symbol' => Currency::getDefaultCurrency()->getSymbol(),
            'token' => $this->tokenProvider->assignToken(),
        ]));
    }

    public function onModuleConfigJs(HookRenderEvent $event): void
    {
        if ($this->isSmartyBackOffice()) {
            return;
        }

        $event->add($this->render('DpdPickup/module-config-js.html.twig'));
    }

    public function onOrderEditDeliveryModule(HookRenderEvent $event): void
    {
        if ($this->isSmartyBackOffice()) {
            return;
        }

        if ((int) $event->getArgument('module_id') !== DpdPickup::getModuleId()) {
            return;
        }

        if (null === $order = OrderQuery::create()->findPk((int) $event->getArgument('order_id'))) {
            return;
        }

        $deliveryRef = (string) $order->getDeliveryRef();

        $event->add($this->render('DpdPickup/order-edit.html.twig', [
            'order_ref' => $order->getRef(),
            'tracking_url' => '' === $deliveryRef ? null : \sprintf(DpdPickupUrlTracking::BASE_URL, rawurlencode($deliveryRef)),
        ]));
    }

    private function isSmartyBackOffice(): bool
    {
        return 'html' === ParserResolver::getCurrentParser()?->getFileExtension();
    }

    private function getPendingOrders(): array
    {
        $orders = OrderQuery::create()
            ->filterByDeliveryModuleId(DpdPickup::getModuleId())
            ->filterByStatusId([DpdPickup::STATUS_PAID, DpdPickup::STATUS_PROCESSING], Criteria::IN)
            ->orderByCreatedAt(Criteria::DESC)
            ->find();

        $rows = [];

        foreach ($orders as $order) {
            $customer = $order->getCustomer();
            $tax = 0;

            $rows[] = [
                'id' => $order->getId(),
                'ref' => $order->getRef(),
                'customer_id' => $customer?->getId(),
                'customer_name' => trim($customer?->getLastname().' '.$customer?->getFirstname()),
                'created_at' => $order->getCreatedAt(),
                'total' => $order->getTotalAmount($tax),
                'currency_symbol' => $order->getCurrency()?->getSymbol(),
            ];
        }

        return $rows;
    }

    private function getAreas(): array
    {
        $areas = AreaQuery::create()
            ->useAreaDeliveryModuleQuery()
                ->filterByDeliveryModuleId(DpdPickup::getModuleId())
            ->endUse()
            ->orderById()
            ->find();

        $rows = [];

        foreach ($areas as $area) {
            $slices = [];

            foreach (DpdpickupPriceQuery::create()->filterByAreaId($area->getId())->orderByWeightMax()->find() as $slice) {
                $slices[] = [
                    'weight' => (string) $slice->getWeightMax(),
                    'price' => (float) $slice->getPrice(),
                ];
            }

            $rows[] = ['id' => $area->getId(), 'name' => $area->getName(), 'slices' => $slices];
        }

        return $rows;
    }
}
