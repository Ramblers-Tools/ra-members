<?php

/**
 * 29/11/26 CB prepare for Joomla 6 by removing references to SidebarHelper
 * 04/12/26 CB renamed from Roles, Add button removed
 * 05/12/26 CB Publish and Unpublish buttons
 */

namespace Ramblers\Component\Ra_members\Administrator\View\Member_roles;

// No direct access
defined('_JEXEC') or die;

use \Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use \Joomla\CMS\Toolbar\Toolbar;
use \Joomla\CMS\Toolbar\ToolbarHelper;
use \Joomla\CMS\Language\Text;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;

/**
 * View class for a list of Member roles.
 *
 * @since  1.0.3
 */
class HtmlView extends BaseHtmlView {

    protected $items;
    protected $pagination;
    protected $state;
    protected $toolsHelper;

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
        $this->toolsHelper = new ToolsHelper();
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
     *
     * @since   1.0.3
     */
    protected function addToolbar() {
        $state = $this->get('State');
        ToolbarHelper::title('Member Roles', "generic");

        $canDo = ToolsHelper::getActions('com_ra_members');
        // If the JSON feed is the primary source of data, status cannot be changed manually
        $feedEnabled = (int) \Joomla\CMS\Component\ComponentHelper::getParams('com_ra_members')->get('enable_json_feed', 1) === 1;
        if ($canDo->get('core.edit.state') && !$feedEnabled) {
            ToolbarHelper::publish('member_roles.publish', 'Publish', true);
            ToolbarHelper::unpublish('member_roles.unpublish', 'Unpublish', true);
        }

        $toolbar = Toolbar::getInstance('toolbar');

        $toolbar->standardButton('nrecords')
                ->icon('fa fa-info-circle')
                ->text(number_format($this->pagination->total) . ' Records')
                ->task('')
                ->onclick('return false')
                ->listCheck(false);

        ToolbarHelper::cancel('member_roles.cancel', 'Return to Dashboard');
//        $help_url = 'https://docs.stokeandnewcastleramblers.org.uk/mail-manager.html?view=article&id=420:mm-02-2-mailing-lists&catid=34';
//        ToolbarHelper::help('', false, $help_url);
    }

    /**
     * Method to order fields
     *
     * @return void
     */
    protected function getSortFields() {
        return array(
            'a.`id`' => 'ID',
            'a.`state`' => 'Status',
            'p.`preferred_name`' => 'Preferred name',
            'r.`role`' => 'Role',
            'p.`membershipNo`' => 'Membership No',
            'p.`home_group`' => 'Home group',
        );
    }

    /**
     * Check if state is set
     *
     * @param   mixed  $state  State
     *
     * @return bool
     */
    public function getState($state) {
        return isset($this->state->{$state}) ? $this->state->{$state} : false;
    }

}
