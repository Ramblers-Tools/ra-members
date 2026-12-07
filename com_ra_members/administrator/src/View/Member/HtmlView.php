<?php

/**
 * @version    1.1.7
 * @package    com_ra_members
 * @author     Charlie Bigley <charlie@bigley.me.uk>
 * @copyright  2026 Charlie Bigley
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 * 03/12/26 CB Add parametersto Role button
 * 04/12/26 CB roles from #__ra_member_roles joined to #__ra_roles and #__ra_organisations
 * 05/12/26 CB roles show both group codes, status (toggle), edit link and delete button
 */

namespace Ramblers\Component\Ra_members\Administrator\View\Member;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use \Joomla\CMS\Toolbar\ToolbarHelper;
use \Joomla\CMS\Factory;
use \Joomla\CMS\Language\Text;
use Ramblers\Component\Ra_mailman\Site\Helpers\Mailhelper;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsTable;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;

/**
 * View class for a single Role.
 *
 * @since  1.0.0
 */
class HtmlView extends BaseHtmlView {

    protected $state;
    protected $item;
    protected $form;
    protected $mailHelper;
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
        $this->item = $this->get('Item');
        $this->mailHelper = new Mailhelper;
        $this->toolsHelper = new ToolsHelper;
        //       $this->form = $this->get('Form');
        // Check for errors.
        if (count($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors));
        }
        Factory::getApplication()->input->set('hidemainmenu', true);
        ToolbarHelper::title(Text::_('Member'), "generic");

        parent::display($tpl);
    }

    /**
     * Add the page title and toolbar.
     *
     * @return void
     *
     * @throws Exception
     */
    protected function addToolbar() {


        ToolbarHelper::title(Text::_('Add Role'), "generic");
    }

    public function formatBoolean($value) {
        if ($value === 1) {
            return 'Yes';
        } elseif ($value === 0) {
            return 'No';
        } else {
            return 'Not given';
        }
    }

    /**
     * Format a date value.
     *
     * @param   string  $value  The date value to format.
     *
     * @return string  The formatted date or 'Not given' if the value is empty or null.
     */
    public function formatDate($value) {
        if ($value === '' || is_null($value)) {
            return 'Not given';
        }

        return HTMLHelper::_('date', $value, 'd/M/y');
    }

    public function showAudit() {
        $sql = 'SELECT * FROM #__ra_profiles_audit ';
        $sql .= 'WHERE object_id = ' . $this->item->id;
        $sql .= ' ORDER BY date_amended DESC';
        $rows = $this->toolsHelper->getRows($sql);
        if (!empty($rows)) {
            echo '<h4>Audit Trail</h4>';
            $table = new ToolsTable();
            $table->add_header("Updated,Field,Action,Value");
            foreach ($rows as $row) {
                $table->add_item(HTMLHelper::_('date', $row->date_amended, 'Y-m-d H:i'));
                $table->add_item($row->field_name); // ;
                $table->add_item($row->action);
                $table->add_item($row->field_value);
                $table->generate_line();
            }
            $table->generate_table();
        }
    }

    public function showRoles() {
        echo '<h4>Roles</h4>';
        $member_id = (int) $this->item->member_id;
        // If the JSON feed is the primary source of data, roles cannot be added, edited or deleted manually
        $feedEnabled = (int) \Joomla\CMS\Component\ComponentHelper::getParams('com_ra_members')->get('enable_json_feed', 1) === 1;
        // Edit and delete return to this view (see Member_roleController)
        $target_edit = 'administrator/index.php?option=com_ra_members&task=member_role.edit&return_member=' . $member_id . '&id=';
        $sql = 'SELECT mr.id, mr.organisation_code, mr.state, COALESCE(r.role, mr.role) AS role, ';
        $sql .= 'COALESCE(mr.modified, mr.created) AS last_updated, o.name ';
        $sql .= 'FROM `#__ra_member_roles` AS mr ';
        $sql .= 'LEFT JOIN `#__ra_roles` AS r ON r.id = mr.role_id ';
        $sql .= 'LEFT JOIN `#__ra_organisations` AS o ON o.code = mr.organisation_code ';
        $sql .= 'WHERE mr.member_id = ' . $member_id;
        $sql .= ' ORDER BY mr.organisation_code, role';
        $rows = $this->toolsHelper->getRows($sql);
        if (!empty($rows)) {
            $home_group = trim((string) $this->item->home_group);
            $canChange = !$feedEnabled && Factory::getApplication()->getIdentity()->authorise('core.edit.state', 'com_ra_members');
            $table = new ToolsTable();
            $table->add_header('Group,Home group,Role,Status,Last updated' . ($feedEnabled ? '' : ',Action'));
            foreach ($rows as $row) {
                // Highlight a role held in a group other than the member's home group
                $code = trim((string) $row->organisation_code);
                $code_text = htmlspecialchars($code . ' ' . (string) $row->name, ENT_QUOTES, 'UTF-8');
                if ($home_group !== '' && strcasecmp($code, $home_group) !== 0) {
                    $code_text = '<span class="text-danger">' . $code_text . '</span>';
                }
                $table->add_item($code_text);
                $table->add_item(htmlspecialchars($home_group, ENT_QUOTES, 'UTF-8'));
                $role_text = htmlspecialchars((string) $row->role, ENT_QUOTES, 'UTF-8');
                $table->add_item($feedEnabled ? $role_text : $this->toolsHelper->buildLink($target_edit . (int) $row->id, $role_text));
                if ($canChange) {
                    // Button shows the current status; clicking it switches to the other one
                    $published = ((int) $row->state === 1);
                    $table->add_item($this->toolsHelper->buildTaskButton('com_ra_members', 'member_role.toggleState',
                            $published ? 'Published' : 'Unpublished',
                            ['id' => (int) $row->id, 'callback' => 'member', 'callback_id' => $member_id],
                            $published ? 'darkgreen' : 'grey'));
                } else {
                    $table->add_item(((int) $row->state === 1) ? 'Published' : 'Unpublished');
                }
                $table->add_item(HTMLHelper::_('date', $row->last_updated, 'd M y'));
                // This view has no form, so buildTaskButton generates its own form with a token
                if (!$feedEnabled) {
                    $table->add_item($this->toolsHelper->buildTaskButton('com_ra_members', 'member_role.deleteRole', 'Delete',
                            ['id' => (int) $row->id, 'callback' => 'member', 'callback_id' => $member_id], 'red'));
                }
                $table->generate_line();
            }
            $table->generate_table('Role');
        }
        if ($feedEnabled) {
            echo '<p>Roles are maintained from the JSON feed</p>';
        } else {
            $target = 'administrator/index.php?option=com_ra_members&view=member_role&layout=edit&member_id=' . $member_id;
            $target .= '&organisation_code=' . urlencode((string) $this->item->home_group);
            echo $this->toolsHelper->buildButton($target, 'New Role');
        }
    }

    public function showSubscriptions() {
        $sql = 'SELECT DISTINCT ms.id, ms.list_id, ms.user_id, ms.record_type, ms.method_id, ms.created, ';
        $sql .= "ml.group_code,ml.name,mm.name as 'Method'  ";
        $sql .= 'FROM #__ra_mail_subscriptions AS ms ';
        $sql .= 'LEFT JOIN #__ra_mail_methods AS mm on mm.id = ms.method_id ';
        $sql .= 'LEFT JOIN #__ra_profiles as p ON p.id = ms.user_id ';
        $sql .= 'LEFT JOIN #__ra_mail_lists as ml ON ml.id = ms.list_id ';
        $sql .= 'WHERE ms.user_id = ' . $this->item->id;
        $sql .= ' ORDER BY ms.created DESC';
        $rows = $this->toolsHelper->getRows($sql);
        if (!empty($rows)) {
            echo '<h4>Subscriptions</h4>';
            $table = new ToolsTable();
            $table->add_header("Created,List,Access,Method");
            $rows = $this->toolsHelper->getRows($sql);
            foreach ($rows as $row) {
                $table->add_item(HTMLHelper::_('date', $row->created, 'Y-m-d H:i'));
                $table->add_item($row->group_code . '/' . $row->name);

                $table->add_item(($row->record_type == 1 ? 'Subscriber' : 'Author'));
                $table->add_item($row->Method);
                $table->generate_line();
            }
            $table->generate_table('Subscriptions');
        }
    }

}
