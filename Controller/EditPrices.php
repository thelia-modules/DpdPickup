<?php
/*************************************************************************************/
/*                                                                                   */
/*      Thelia	                                                                     */
/*                                                                                   */
/*      Copyright (c) OpenStudio                                                     */
/*      email : info@thelia.net                                                      */
/*      web : http://www.thelia.net                                                  */
/*                                                                                   */
/*      This program is free software; you can redistribute it and/or modify         */
/*      it under the terms of the GNU General Public License as published by         */
/*      the Free Software Foundation; either version 3 of the License                */
/*                                                                                   */
/*      This program is distributed in the hope that it will be useful,              */
/*      but WITHOUT ANY WARRANTY; without even the implied warranty of               */
/*      MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the                */
/*      GNU General Public License for more details.                                 */
/*                                                                                   */
/*      You should have received a copy of the GNU General Public License            */
/*	    along with this program. If not, see <http://www.gnu.org/licenses/>.         */
/*                                                                                   */
/*************************************************************************************/

namespace DpdPickup\Controller;

use DpdPickup\DpdPickup;
use DpdPickup\Event\DpdPickupEvents;
use DpdPickup\Event\DpdPickupPriceEvent;
use DpdPickup\Model\DpdpickupPrice;
use DpdPickup\Model\DpdpickupPriceQuery;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Thelia\Model\AreaQuery;
use Thelia\Controller\Admin\BaseAdminController;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Translation\Translator;
use Thelia\Tools\TokenProvider;
use Thelia\Tools\URL;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Class EditPrices
 * @package DpdPickup\Controller
 * @author Thelia <info@thelia.net>
 */
class EditPrices extends BaseAdminController
{
    #[Route('/admin/module/dpdpickup/prices', name: 'dpdpickup_prices', methods: ['POST'])]
    public function editprices(RequestStack $requestStack, EventDispatcherInterface $eventDispatcher, TokenProvider $tokenProvider)
    {
        if (null !== $response = $this->checkAuth(array(AdminResources::MODULE), array('DpdPickup'), AccessManager::UPDATE)) {
            return $response;
        }

        $request = $requestStack->getCurrentRequest();
        $post = $request->request;
        $tokenProvider->checkToken((string) $post->get('_token', $request->query->get('_token')));

        $operation = (string) $post->get('operation');
        $area = (string) $post->get('area');
        $weight = str_replace(',', '.', (string) $post->get('weight'));
        $price = str_replace(',', '.', (string) $post->get('price'));

        $isDeletion = 'delete' === $operation;

        if (!\in_array($operation, ['add', 'delete'], true)
            || !preg_match('#^\d+$#', $area)
            || !is_numeric($weight) || (float) $weight <= 0
            || (!$isDeletion && (!is_numeric($price) || (float) $price < 0))
            || null === AreaQuery::create()->findPk((int) $area)
        ) {
            $this->addFlash('error', Translator::getInstance()->trans('Invalid price slice: the weight must be greater than 0 and the price must be a positive number.', [], DpdPickup::DOMAIN));

            return $this->generateRedirect(URL::getInstance()->absoluteUrl('/admin/module/DpdPickup', ['current_tab' => 'prices_slices_tab']));
        }

        $dpdPickupPrice = null;

        foreach (DpdpickupPriceQuery::create()->filterByAreaId((int) $area)->find() as $slice) {
            if ((string) $slice->getWeightMax() === (string) (float) $weight) {
                $dpdPickupPrice = $slice;
                break;
            }
        }

        if ($isDeletion) {
            if (null !== $dpdPickupPrice) {
                $eventDispatcher->dispatch(new DpdPickupPriceEvent($dpdPickupPrice), DpdPickupEvents::DPDPICKUP_PRICE_DELETE);
                $this->addFlash('success', Translator::getInstance()->trans('The price slice has been deleted.', [], DpdPickup::DOMAIN));
            }
        } else {
            $dpdPickupPrice ??= (new DpdpickupPrice())->setAreaId((int) $area)->setWeightMax((float) $weight);
            $dpdPickupPrice->setPrice($price);
            $eventDispatcher->dispatch(new DpdPickupPriceEvent($dpdPickupPrice), DpdPickupEvents::DPDPICKUP_PRICE_UPDATE);
            $this->addFlash('success', Translator::getInstance()->trans('The price slice has been saved.', [], DpdPickup::DOMAIN));
        }

        return $this->generateRedirect(URL::getInstance()->absoluteUrl('/admin/module/DpdPickup', ['current_tab' => 'prices_slices_tab']));
    }
}
