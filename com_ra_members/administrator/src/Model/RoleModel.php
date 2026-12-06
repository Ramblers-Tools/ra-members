<?php

/**
 * 04/12/26 CB created for a single role type in #__ra_roles
 */

namespace Ramblers\Component\Ra_members\Administrator\Model;

// No direct access.
defined('_JEXEC') or die;

use \Joomla\CMS\Table\Table;
use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Model\AdminModel;

/**
 * Role model.
 */
class RoleModel extends AdminModel {

    /**
     * @var    string  The prefix to use with controller messages.
     */
    protected $text_prefix = 'COM_RA_MEMBERS';

    /**
     * @var    string  Alias to manage history control
     */
    public $typeAlias = 'com_ra_members.role';

    /**
     * Returns a reference to the a Table object, always creating it.
     *
     * @param   string  $type    The table type to instantiate
     * @param   string  $prefix  A prefix for the table class name. Optional.
     * @param   array   $config  Configuration array for model. Optional.
     *
     * @return  Table    A database object
     */
    public function getTable($type = 'Role', $prefix = 'Administrator', $config = array()) {
        return parent::getTable($type, $prefix, $config);
    }

    /**
     * Method to get the record form.
     *
     * @param   array    $data      An optional array of data for the form to interogate.
     * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
     *
     * @return  \Joomla\CMS\Form\Form|boolean  A Form object on success, false on failure
     */
    public function getForm($data = array(), $loadData = true) {
        $form = $this->loadForm(
                'com_ra_members.role',
                'role',
                array(
                    'control' => 'jform',
                    'load_data' => $loadData
                )
        );

        return empty($form) ? false : $form;
    }

    /**
     * Method to get the data that should be injected in the form.
     *
     * @return  mixed  The data for the form.
     */
    protected function loadFormData() {
        $data = Factory::getApplication()->getUserState('com_ra_members.edit.role.data', array());

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }

}
