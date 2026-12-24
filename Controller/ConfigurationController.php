<?php

namespace DpdPickup\Controller;

use DpdPickup\DpdPickup;
use DpdPickup\Form\ConfigurationForm;
use Thelia\Controller\Admin\BaseAdminController;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Core\Translation\Translator;
use Thelia\Form\Exception\FormValidationException;
use Thelia\Tools\URL;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Class ConfigurationController
 * @package DpdPickup\Controller
 * @author Etienne Perriere <eperriere@openstudio.fr>
 */


/**
 */
class ConfigurationController extends BaseAdminController
{

    #[Route('/admin/module/dpdpickup/config', name: 'dpdpickup_config', methods: ['POST'])]
    public function configureAction()
    {
        if (null !== $response = $this->checkAuth([AdminResources::MODULE], ['DpdPickup'], [AccessManager::CREATE, AccessManager::UPDATE])) {
            return $response;
        }

        $baseForm = $this->createForm(ConfigurationForm::getName());

        $errorMessage = null;

        try {
            $form = $this->validateForm($baseForm);
            $data = $form->getData();

            // Save data
            DpdPickup::setConfigValue('default_status', $data["default_status"]);
            DpdPickup::setConfigGoogleMapKey($data["google_map_key"]);
            DpdPickup::setConfigExcludeZipCode($data["exclude_zip_code"]);

        } catch (FormValidationException $ex) {
            $errorMessage = $this->createStandardFormValidationErrorMessage($ex);
        } catch (\Exception $ex) {
            $errorMessage = $this->getTranslator()->trans('Sorry, an error occurred: %err', ['%err' => $ex->getMessage()], DpdPickup::DOMAIN);
        }

        if ($errorMessage !== null) {
            $this->setupFormErrorContext(
                Translator::getInstance()->trans(
                    "Error while updating status",
                    [],
                    DpdPickup::DOMAIN
                ),
                $errorMessage,
                $baseForm
            );
        } else {
            $this->addFlash('success', Translator::getInstance()->trans('The settings have been saved.', [], DpdPickup::DOMAIN));
        }

        return $this->generateRedirect(URL::getInstance()->absoluteUrl('/admin/module/DpdPickup', ['current_tab' => 'configuration_tab']));
    }
}
