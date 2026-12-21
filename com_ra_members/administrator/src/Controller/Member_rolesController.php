<?php

/**
 * 04/12/26 CB renamed from RolesController
 * 07/12/26 CB no change of status if the JSON feed is enabled
 */

namespace Ramblers\Component\Ra_members\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;

/**
 * Member roles list controller class.
 *
 * @since  1.0.3
 */
class Member_rolesController extends AdminController {

    /**
     * Publish / unpublish, unless roles are maintained from the JSON feed
     */
    public function publish() {
        if (Member_roleController::feedEnabled()) {
            $this->checkToken();
            $this->setRedirect('index.php?option=com_ra_members&view=member_roles',
                    'Roles are maintained from the JSON feed, so their status cannot be changed', 'warning');
            return;
        }

        parent::publish();
    }

    public function cancel($key = null, $urlVar = null) {
        $this->setRedirect('index.php?option=com_ra_tools&view=dashboard');
    }

    /**
     * Proxy for getModel.
     *
     * @param   string  $name    Optional. Model name
     * @param   string  $prefix  Optional. Class prefix
     * @param   array   $config  Optional. Configuration array for model
     *
     * @return  object	The Model
     *
     * @since   1.0.3
     */
    public function getModel($name = 'Member_role', $prefix = 'Administrator', $config = array()) {
        return parent::getModel($name, $prefix, array('ignore_request' => true));
    }

}
