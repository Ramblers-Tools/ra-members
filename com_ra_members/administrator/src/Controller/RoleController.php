<?php

/**
 * 04/12/26 CB created for a single role type in #__ra_roles
 */

namespace Ramblers\Component\Ra_members\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

/**
 * Role controller class.
 */
class RoleController extends FormController {

    protected $view_item = 'role';
    protected $view_list = 'roles';

}
