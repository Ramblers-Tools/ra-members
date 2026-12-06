<?php

/**
 * 04/12/26 CB created for the list of role types in #__ra_roles
 */

namespace Ramblers\Component\Ra_members\Administrator\View\Roles;

// No direct access
defined('_JEXEC') or die;

use \Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use \Joomla\CMS\Toolbar\Toolbar;
use \Joomla\CMS\Toolbar\ToolbarHelper;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;

/**
 * View class for the list of role types.
 */
class HtmlView extends BaseHtmlView {

    protected $items;
    protected $pagination;
    protected $state;
    public $filterForm;
    public $activeFilters;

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
        $this->items = $this->get('Items');
        $this->pagination = $this->get('Pagination');
        $this->filterForm = $this->get('FilterForm');
        $this->activeFilters = $this->get('ActiveFilters');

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
     * @return  void
     */
    protected function addToolbar() {
        $canDo = ToolsHelper::getActions('com_ra_members');

        ToolbarHelper::title('Roles', "generic");

        if ($canDo->get('core.create')) {
            ToolbarHelper::addNew('role.add', 'New');
        }
        if ($canDo->get('core.edit.state')) {
            ToolbarHelper::publish('roles.publish', 'Publish', true);
            ToolbarHelper::unpublish('roles.unpublish', 'Unpublish', true);
        }
        if ($canDo->get('core.delete')) {
            ToolbarHelper::deleteList('Delete the selected roles?', 'roles.delete', 'Delete');
        }

        $toolbar = Toolbar::getInstance('toolbar');
        $toolbar->standardButton('nrecords')
                ->icon('fa fa-info-circle')
                ->text(number_format($this->pagination->total) . ' Records')
                ->task('')
                ->onclick('return false')
                ->listCheck(false);

        ToolbarHelper::cancel('roles.cancel', 'Return to Dashboard');
    }

}
