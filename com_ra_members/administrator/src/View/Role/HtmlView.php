<?php

/**
 * 04/12/26 CB created for a single role type in #__ra_roles
 */

namespace Ramblers\Component\Ra_members\Administrator\View\Role;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use \Joomla\CMS\Toolbar\ToolbarHelper;
use \Joomla\CMS\Factory;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;

/**
 * View class for a single role type.
 */
class HtmlView extends BaseHtmlView {

    protected $state;
    protected $item;
    protected $form;

    /**
     * Display the view
     *
     * @param   string  $tpl  Template name
     *
     * @return void
     *
     * @throws Exception
     */
    public function display($tpl = null) {
        $this->state = $this->get('State');
        $this->item = $this->get('Item');
        $this->form = $this->get('Form');

        // Check for errors.
        if (count($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors));
        }
        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * Add the page title and toolbar.
     *
     * @return void
     */
    protected function addToolbar() {
        Factory::getApplication()->input->set('hidemainmenu', true);

        $canDo = ToolsHelper::getActions('com_ra_members');
        $isNew = empty($this->item->id);

        if ($canDo->get('core.edit') || ($isNew && $canDo->get('core.create'))) {
            ToolbarHelper::apply('role.apply', 'Save');
            ToolbarHelper::save('role.save', 'Save & Close');
        }

        if ($isNew) {
            ToolbarHelper::title('Add Role', "generic");
            ToolbarHelper::cancel('role.cancel', 'Cancel');
        } else {
            ToolbarHelper::title('Update Role', "generic");
            ToolbarHelper::cancel('role.cancel', 'Close');
        }
    }

}
