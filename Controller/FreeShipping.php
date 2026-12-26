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
use DpdPickup\Model\IcirelaisFreeshipping;
use Thelia\Controller\Admin\BaseAdminController;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Translation\Translator;
use Thelia\Tools\URL;
use Symfony\Component\Routing\Attribute\Route;

/**
 */
class FreeShipping extends BaseAdminController
{
    #[Route('/admin/module/dpdpickup/freeshipping', name: 'dpdpickup_freeshipping', methods: ['POST'])]
    public function set()
    {
        if (null !== $response = $this->checkAuth(array(AdminResources::MODULE), array('DpdPickup'), AccessManager::UPDATE)) {
            return $response;
        }

        $form = $this->createForm(\DpdPickup\Form\FreeShipping::getName());

        try {
            $vform = $this->validateForm($form);
            $data = $vform->get('freeshipping')->getData();

            $save = new IcirelaisFreeshipping();
            $save->setActive(!empty($data))->save();
            $this->addFlash('success', Translator::getInstance()->trans('The settings have been saved.', [], DpdPickup::DOMAIN));
        } catch (\Exception $e) {
            $this->setupFormErrorContext('free shipping', $e->getMessage(), $form);
        }

        return $this->generateRedirect(URL::getInstance()->absoluteUrl('/admin/module/DpdPickup', ['current_tab' => 'prices_slices_tab']));
    }

    #[Route('/admin/module/dpdpickup/freeshipping_amount', name: 'dpdpickup_freeshipping_amount', methods: ['POST'])]
    public function amountAction()
    {
        if (null !== $response = $this->checkAuth(array(AdminResources::MODULE), array('DpdPickup'), AccessManager::UPDATE)) {
            return $response;
        }

        $form = $this->createForm(\DpdPickup\Form\FreeShippingAmount::getName());

        try {
            $vform = $this->validateForm($form);
            $data = $vform->get('amount')->getData();

            DpdPickup::setFreeShippingAmount($data);
            $this->addFlash('success', Translator::getInstance()->trans('The settings have been saved.', [], DpdPickup::DOMAIN));
        } catch (\Exception $e) {
            $this->setupFormErrorContext('free shipping amount', $e->getMessage(), $form);
        }

        return $this->generateRedirect(URL::getInstance()->absoluteUrl('/admin/module/DpdPickup', ['current_tab' => 'prices_slices_tab']));
    }
}
