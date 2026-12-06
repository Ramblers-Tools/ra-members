<?php

/**
 * 03/12/26 CB take parameters from input to Role button
 * 04/12/26 CB renamed from RoleModel; role is chosen from #__ra_roles
 * 05/12/26 CB organisation_code read-only only when passed in the URL
 */

namespace Ramblers\Component\Ra_members\Administrator\Model;

// No direct access.
defined('_JEXEC') or die;

use \Joomla\CMS\Table\Table;
use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Versioning\VersionableModelTrait;
use \Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;

/**
 * Member role model.
 *
 * @since  1.0.0
 */
class Member_roleModel extends AdminModel {

    use VersionableModelTrait;

    /**
     * @var    string  The prefix to use with controller messages.
     *
     * @since  1.0.0
     */
    protected $text_prefix = 'COM_RA_MEMBERS';

    /**
     * @var    string  Alias to manage history control
     *
     * @since  1.0.0
     */
    public $typeAlias = 'com_ra_members.member_role';

    /**
     * @var    null  Item data
     *
     * @since  1.0.0
     */
    protected $item = null;

    /**
     * Returns a reference to the a Table object, always creating it.
     *
     * @param   string  $type    The table type to instantiate
     * @param   string  $prefix  A prefix for the table class name. Optional.
     * @param   array   $config  Configuration array for model. Optional.
     *
     * @return  Table    A database object
     *
     * @since   1.0.0
     */
    public function getTable($type = 'Member_role', $prefix = 'Administrator', $config = array()) {
        return parent::getTable($type, $prefix, $config);
    }

    /**
     * Method to get the record form.
     *
     * @param   array    $data      An optional array of data for the form to interogate.
     * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
     *
     * @return  \JForm|boolean  A \JForm object on success, false on failure
     *
     * @since   1.0.0
     */
    public function getForm($data = array(), $loadData = true) {
        $app = Factory::getApplication();
        $toolsHelper = new ToolsHelper;

        $form = $this->loadForm(
                'com_ra_members.member_role',
                'member_role',
                array(
                    'control' => 'jform',
                    'load_data' => $loadData
                )
        );

        if (!$form) {
            return false;
        }

        // In Add mode the member and organisation are passed by the New Role button;
        // when editing, they come from the record itself
        $member_id = $app->input->getInt('member_id', 0);
        if ($member_id === 0) {
            $member_id = (int) $form->getValue('member_id');
        }
        // The organisation is locked only when passed by the New Role button;
        // when editing an existing record it can be changed
        $organisation_code = $app->input->getAlnum('organisation_code', '');

        if ($member_id === 0) {
            $form->setFieldAttribute('member_name', 'type', 'hidden');
        } else {
            $sql = 'SELECT preferred_name FROM #__ra_profiles WHERE member_id=' . (int) $member_id;
            $form->setValue('member_name', null, $toolsHelper->getValue($sql));
            $form->setValue('member_id', null, $member_id);
            $form->setFieldAttribute('member_id', 'type', 'hidden');
        }

        if ($organisation_code !== '') {
            $form->setValue('organisation_code', null, $organisation_code);
            $form->setFieldAttribute('organisation_code', 'readonly', 'true');
        }

        return $form;
    }

    /**
     * Method to get the data that should be injected in the form.
     *
     * @return  mixed  The data for the form.
     *
     * @since   1.0.0
     */
    protected function loadFormData() {
        // Check the session for previously entered form data.
        $data = Factory::getApplication()->getUserState('com_ra_members.edit.member_role.data', array());

        if (empty($data)) {
            if ($this->item === null) {
                $this->item = $this->getItem();
            }

            $data = $this->item;
        }

        return $data;
    }

}
