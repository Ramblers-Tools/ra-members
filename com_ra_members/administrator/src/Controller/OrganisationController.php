<?php

/**
 * @version     1.0.1
 * @package     com_ra_members
 * @copyright   Copyright (C) 2020. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Charlie <webmaster@bigley.me.uk> - https://www.stokeandnewcastleramblers.org.uk
 */

namespace Ramblers\Component\Ra_members\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Input\Input;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsTable;

/**
 * Organisation controller class.
 */
class OrganisationController extends FormController {

    protected $app;
    protected $back;
    protected $callback;
    protected $toolsHelper;
    protected $view_item = 'organisation';
    protected $view_list = 'organisations';

    public function __construct(
            $config = [],
            MVCFactoryInterface $factory = null,
            CMSApplication $app = null,
            Input $input = null
    ) {
        parent::__construct($config, $factory, $app, $input);
        $this->app = Factory::getApplication();
        $this->toolsHelper = new ToolsHelper;
        $this->back = '/administrator/index.php?option=com_ra_members&view=organisations';
        $this->callback = Factory::getApplication()->getUserState('com_ra_members.reports.callback');
// Import CSS
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('ramblers', 'com_ra_tools/ramblers.css');
    }

    public function addRole() {

    }

    public function addRoleRecord() {

    }

    public function cancel($key = null) {
        if ($this->callback === 'dashboard') {
            $this->setRedirect('/administrator/index.php?option=com_ra_tools&view=dashboard');

            return;
        }

        $this->setRedirect($this->back);
    }

    public function configure() {
        $code = Factory::getApplication()->input->getCmd('code', '');

        if (empty($code)) {
            Factory::getApplication()->enqueueMessage('Code parameter is required', 'error');
            $this->setRedirect('index.php?option=com_ra_tools&view=dashboard');

            return;
        }

        $db = Factory::getContainer()->get('DatabaseDriver');
        $query = $db->getQuery(true)
                ->select('id')
                ->from('#__ra_organisations')
                ->where('code = ' . $db->quote($code));

        $db->setQuery($query);
        $id = $db->loadResult();

        if (empty($id)) {
            Factory::getApplication()->enqueueMessage('Organisation with code ' . htmlspecialchars($code) . ' not found', 'error');
            $this->setRedirect('index.php?option=com_ra_tools&view=dashboard');

            return;
        }

        $return = base64_encode('index.php?option=com_ra_tools&view=dashboard');
        $this->setRedirect('index.php?option=com_ra_members&view=organisation&layout=edit&id=' . $id . '&return=' . $return);
    }

    public function getModel($name = 'Organisation', $prefix = 'Administrator', $config = ['ignore_request' => true]) {
        if ($name === '' || strcasecmp($name, 'Organisations') === 0) {
            $name = 'Organisation';
        }

        $model = parent::getModel($name, $prefix, $config);

        if ($model === false && strcasecmp($name, 'Organisation') !== 0) {
            $model = parent::getModel('Organisation', $prefix, $config);
        }

        return $model;
    }

    public function save($key = null, $urlVar = null) {
        $result = parent::save($key, $urlVar);

        if ($result) {
            if ($this->callback === 'dashboard') {
                $this->setRedirect('/administrator/index.php?option=com_ra_tools&view=dashboard');
            } else {
                $this->setRedirect($this->back);
            }
        }
    }

    public function deleteRole() {
        $id = Factory::getApplication()->input->getInt('id', '');
        $this->app->enqueueMessage('Role to be deleted ' . $id, 'error');
        $this->setRedirect('/administrator/index.php?option=com_ra_members&view=organisation&layout=edit');
    }

    public function showGroups() {
        $code = Factory::getApplication()->input->getCmd('area', '');
        $sql = 'SELECT name from #__ra_organisations WHERE code = ' . Factory::getContainer()->get('DatabaseDriver')->quote($code);
        $area = $this->toolsHelper->getValue($sql);
        ToolbarHelper::title('Groups in Organisation ' . $area);

        $sql = 'SELECT * from #__ra_groups WHERE code like ' . Factory::getContainer()->get('DatabaseDriver')->quote($code . '%') . ' ORDER BY name';

        $table = new ToolsTable;
        $table->add_header('Code,Name,Website,CO link,Location');
        $rows = $this->toolsHelper->getRows($sql);

        foreach ($rows as $row) {
            $table->add_item($row->code);
            $table->add_item($row->name);
            $table->add_item($row->website === '' ? '' : $this->toolsHelper->buildLink($row->website, $row->website, true));
            $table->add_item($row->co_url === '' ? '' : $this->toolsHelper->buildLink($row->co_url, $row->co_url, true));
            $table->add_item($this->toolsHelper->showLocation($row->latitude, $row->longitude, 'O'));
            $table->generate_line();
        }

        $table->generate_table();
        echo $this->toolsHelper->backButton($this->back);
    }

    public function showMembers() {
        $code = Factory::getApplication()->input->getCmd('code', '');
        $sql = 'SELECT name from #__ra_organisations WHERE code = ' . Factory::getContainer()->get('DatabaseDriver')->quote($code);
        $area = $this->toolsHelper->getValue($sql);
        ToolbarHelper::title('Members in Organisation ' . $area);

        $sql = 'SELECT * from #__ra_profiles ';

        if (strlen($code) === 2) {
            $sql .= 'WHERE home_group like ' . Factory::getContainer()->get('DatabaseDriver')->quote($code . '%') . ' ';
        } else {
            $sql .= 'WHERE home_group = ' . Factory::getContainer()->get('DatabaseDriver')->quote($code) . ' ';
        }

        $sql .= 'ORDER BY lastName, firstName ';

        $table = new ToolsTable;
        $table->add_header('Mem No,Preferred name,Home group,Join date,Expiry date,Member type,Member term,Status,Team status');
        $rows = $this->toolsHelper->getRows($sql);

        foreach ($rows as $row) {
            $table->add_item($row->membershipNo);
            $table->add_item($row->preferred_name);
            $table->add_item($row->home_group);
            $table->add_item(HTMLHelper::_('date', $row->membershipJoinDate, 'd M y'));
            $table->add_item(HTMLHelper::_('date', $row->membershipExpiry, 'd M y'));
            $table->add_item($row->memberType);
            $table->add_item($row->memberTerm);
            $table->add_item($row->membershipStatus);
            $table->add_item($row->teamStatus);
            $table->generate_line();
        }

        $table->generate_table();
        echo $this->toolsHelper->backButton($this->back);
    }

    public function showOrganisation() {
        $code = Factory::getApplication()->input->getCmd('code', 'NS');
        $sql = 'SELECT * FROM #__ra_organisations WHERE code = ' . Factory::getContainer()->get('DatabaseDriver')->quote($code);
        $area = $this->toolsHelper->getItem($sql);

        if ($area === false) {
            ToolbarHelper::title('Organisation lookup failed');
            echo 'Unable to load organisation ' . htmlspecialchars($code) . '. ' . htmlspecialchars((string) $this->toolsHelper->error) . '<br>';
            echo $this->toolsHelper->backButton($this->back);
            return;
        }

        if (is_null($area)) {
            ToolbarHelper::title('Organisation not found');
            echo 'No organisation found for code <b>' . htmlspecialchars($code) . '</b><br>';
            echo $this->toolsHelper->backButton($this->back);
            return;
        }

        ToolbarHelper::title($area->name);

        if ($area->record_type === 'A') {
            $sql = 'SELECT name from #__ra_nations WHERE id = ' . (int) $area->nation_id;
            $nation = $this->toolsHelper->getValue($sql);
            echo 'Nation <b>' . $nation . '</b><br>';
            echo 'Cluster <b>' . $area->cluster . '</b><br>';
        }

        echo 'Code <b>' . $area->code . '</b><br>';
        echo 'Name <b>' . $area->name . '</b><br>';
        echo 'Details <b>' . $area->details . '</b><br>';
        echo 'Website <b>' . $area->website . '</b><br>';
        echo 'Head office site <b>' . $area->co_url . '</b><br>';
        echo 'Latitude <b>' . $area->latitude . '</b><br>';
        echo 'Longitude <b>' . $area->longitude . '</b><br>';
        echo $this->toolsHelper->backButton($this->back);
    }

    public function showRoles() {
        $code = Factory::getApplication()->input->getCmd('code', '');
        $sql = 'SELECT name from #__ra_organisations WHERE code = ' . Factory::getContainer()->get('DatabaseDriver')->quote($code);
        $name = $this->toolsHelper->getValue($sql);
        ToolbarHelper::title('Roles for ' . $name);
        $target = 'administrator/index.php?option=com_ra_members&task=organisation.addRole&code=' . $code;
        echo $this->toolsHelper->buildButton($target, 'Add Role');
        $target_delete = 'administrator/index.php?option=com_ra_members&task=organisation.deleteRole&code=' . $code . '&id=';
        $sql = 'SELECT r.id, r.member_id, COALESCE(rt.role, r.role) AS role, COALESCE(r.modified, r.created) AS last_updated, p.preferred_name ';
        $sql .= 'FROM #__ra_member_roles AS r ';
        $sql .= 'LEFT JOIN #__ra_roles AS rt ON rt.id = r.role_id ';
        $sql .= 'LEFT JOIN #__ra_profiles AS p ON p.member_id = r.member_id ';
        $sql .= 'WHERE r.organisation_code = ' . Factory::getContainer()->get('DatabaseDriver')->quote($code) . ' ';
        $sql .= 'ORDER BY role ';

        $table = new ToolsTable;
        $table->add_header('Role,Member,Last updated,Action');
        $rows = $this->toolsHelper->getRows($sql);

        foreach ($rows as $row) {
            $table->add_item($row->role);
            $table->add_item($row->preferred_name);
            $table->add_item(HTMLHelper::_('date', $row->last_updated, 'd M y'));
            $link = $this->toolsHelper->buildButton($target_delete . $row->member_id, 'Delete Role', false, 'red');
            $table->add_item($link);
            $table->generate_line();
        }

        $table->generate_table();
        echo $this->toolsHelper->backButton($this->back);
    }

}
