<?php

/**
 * 19/05/26 CB jointMembers
 * 05/06/26 CB show group code unless scope is G, use scope for Analysis of members by group
 * 22/06/26 CB new reports for Volunteers, Affiliates
 * 26/06/26 CB recentUpdates
 * 29/06/26 CB lapsedMembers / membershipJoinDate
 * 09/07/CB csv downloads
 * 13/07/26 CB recentJoiners - sort by date withing Group
 * 27/07/26 CB recentSubscriptions, reinstate resetUsers
 * 05/09/26 CB addressLabels
 * 30/11/26 CB replace getDbo - Joomla 6 compatibility
 * 02/12/26 CB correct quoting
 */

namespace Ramblers\Component\Ra_members\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Ramblers\Component\Ra_mailman\Site\Helpers\Mailhelper;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsTable;

/**
 * Reports list controller class.
 *
 * @since  1.0.0
 */
class ReportsController extends AdminController {

    protected $back = 'administrator/index.php?option=com_ra_members&view=reports';
    protected $breadcrumbs;
    protected $db;
    protected $app;
    protected $prefix;
    protected $query;
    protected $scope;
    protected $subheading;
    protected $toolsHelper;

    public function __construct() {
    
        parent::__construct();
        $this->db = Factory::getContainer()->get(DatabaseInterface::class);
        $this->toolsHelper = new ToolsHelper;
        $this->mailHelper = new MailHelper;
        $this->app = Factory::getApplication();
        $this->prefix = 'Reports: ';
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('ramblers', 'com_ra_tools/ramblers.css');
        $this->breadcrumbs = $this->toolsHelper->buildLink('administrator/index.php', 'Dashboard');
        $this->breadcrumbs .= '>' . $this->toolsHelper->buildLink('administrator/index.php?option=com_ra_tools&view=dashboard', 'RA Dashboard');
        $this->breadcrumbs .= '>' . $this->toolsHelper->buildLink($this->back, 'Membership Reports');
        $this->scope = $this->app->input->getWord('scope', '');
        $code = $this->mailHelper->getDefaultGroup();
        if (($this->scope == '') OR ($this->scope == 'N')) {
            $this->subheading = 'All records';
        } else {
            if ($code == '') {
                echo 'Unable to find default group<br>';
            } elseif ($this->scope == 'A') {
                $code = substr($code, 0, 2);
            }
            $sql = 'SELECT id, name ';
            $sql .= 'FROM #__ra_organisations ';
            $sql .= 'WHERE code="' . $code . '"';
            $item = $this->toolsHelper->getItem($sql);
            if ($item === false) {
                $this->subheading = $code . ' Query failed: ' . htmlspecialchars((string) $this->toolsHelper->error);
            } else {
                $this->subheading = $code . ' ' . (!empty($item->name) ? htmlspecialchars($item->name) : 'N/A');
            }
        }
    }

    public function addressLabels() {
        $mode = $this->app->input->getInt('mode', 1);

        if (!in_array($mode, array(1, 2), true)) {
            $mode = 1;
        }

        $sql = 'SELECT p.title, p.firstName, p.lastName, p.preferred_name, p.home_group,';
        $sql .= 'p.address1, p.address2, p.address3, p.town, p.county, p.country, p.postcode ';
        $sql .= 'FROM #__ra_profiles AS p ';
        $sql .= 'LEFT JOIN #__users AS u ON u.id = p.id ';
        $sql .= 'WHERE p.state = 1  ';
        $sql .= $this->buildCriterion('AND', 'p.home_group');

        if ($mode === 1) {
            $sql .= "AND (u.id IS NULL OR u.email IS NULL OR TRIM(u.email) = '') ";
            $reportName = 'AddressLabelsWithoutEmail';
        } else {
            $reportName = 'AddressLabelsAllMembers';
        }
        $sql .= 'ORDER BY p.lastName, p.firstName, p.membershipNo';
        $rows = $this->toolsHelper->getRows($sql);

        $table = new ToolsTable();
        $table->set_csv($reportName);
        $table->add_header(
                'Title,First name,Last name,Preferred name,Address line 1,Address line 2,'
                . 'Address line 3,Town,County,Country,Postcode'
        );

        if ($rows !== false) {
            foreach ($rows as $row) {
                $table->add_item($row->title);
                $table->add_item($row->firstName);
                $table->add_item($row->lastName);
                $table->add_item($row->preferred_name);
                $table->add_item($row->address1);
                $table->add_item($row->address2);
                $table->add_item($row->address3);
                $table->add_item($row->town);
                $table->add_item($row->county);
                $table->add_item($row->country);
                $table->add_item($row->postcode);
                $table->generate_line();
            }
        }

        $table->generate_table();
        $this->app->close();
    }

    public function analyseJoinedArea() {
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $field = 'areaJoinedDate';
        $table = ' #__ra_profiles';
        $title = 'Members joined Area, by month';
        $link = 'administrator/index.php?option=com_ra_members&task=reports.showMembersJoinedArea&scope=' . $this->scope;
        $back = 'administrator/index.php?option=com_ra_members&view=reports&scope=' . $this->scope;
        $criteria = $this->buildCriterion(' ', 'home_group');
        $this->toolsHelper->showMonthMatrix($field, $table, $criteria, $title, $link, $back);
    }

    public function analyseJoinedGroup() {
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $field = 'teamRelationshipFrom';
        $table = ' #__ra_profiles';
        $title = 'Members joined Group, by month';
        $link = 'administrator/index.php?option=com_ra_members&task=reports.showMembersJoinedGroup&scope=' . $this->scope;
        $back = 'administrator/index.php?option=com_ra_members&view=reports&scope=' . $this->scope;
        $criteria = $this->buildCriterion(' ', 'home_group');
        $this->toolsHelper->showMonthMatrix($field, $table, $criteria, $title, $link, $back);
    }

    public function analyseLapsing() {
        echo $this->breadcrumbs; // . $this->breadcrumbsExtra('
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $field = 'membershipEndDate';
        $table = ' #__ra_profiles';
        $title = 'Members lapsing, by month';
        $link = 'administrator/index.php?option=com_ra_members&task=reports.showMembersLapsing&scope=' . $this->scope;
        $back = 'administrator/index.php?option=com_ra_members&view=reports&scope=' . $this->scope;
        $criteria = $this->buildCriterion(' ', 'home_group');
        $this->toolsHelper->showMonthMatrix($field, $table, $criteria, $title, $link, $back);
    }

    public function analyseListMembership() {
        ToolBarHelper::title($this->prefix . 'Analysis of members by group');
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $header = 'Status,Group,Count';

        $sql = 'SELECT l.id, l.`group_code`, l.`name`';
        $sql .= 'FROM `#__ra_mail_lists` AS l ';
        $sql .= 'WHERE l.`group_code` = l.`group_primary`';
        $sql .= $this->buildCriterion('AND', 'l.group_code');
        $lists = $this->toolsHelper->getRows($sql);
        foreach ($lists as $list) {
            echo '<h4>' . $list->group_code . ': ' . $list->name . '</h4>';
            $table = new ToolsTable();
            $table->add_header($header);

            $sql = 'SELECT l.state, p.home_group, COUNT(l.id) As `Cnt`';
            $sql .= 'FROM `#__ra_mail_lists` AS l ';
            $sql .= 'INNER JOIN `#__ra_mail_subscriptions` AS s ON s.list_id = l.id ';
            $sql .= 'INNER JOIN `#__ra_profiles` AS p ON p.id = s.user_id ';
            $sql .= 'WHERE  l.`id`=' . $list->id;
            $sql .= ' GROUP BY l.state, l.`group_code`,p.home_group';
            $rows = $this->toolsHelper->getRows($sql);
            foreach ($rows as $row) {
                $table->add_item($row->state);
                $table->add_item($row->home_group);
                $table->add_item($row->Cnt);
                $table->generate_line();
            }
            $table->generate_table();
        }
        echo $this->toolsHelper->backButton($this->back);
    }

    private function breadcrumbsExtra($label, $report) {
// generates a link to be added to the standard breadcrumbs
        $target = 'administrator/index.php?option=com_ra_members&task=reports.' . $report;
        return '>' . $this->toolsHelper->buildLink($target, $label);
    }

    private function buildCriterion($operator, $field_name, $code = '') {
// If scope is blank, no additional criterion is required
        if ($this->scope == '') {
            $this->subheading = 'All records';
            return '';
        }
        if ($code == '') {
            $code = $this->mailHelper->getDefaultGroup();
        }
        $sql = $operator . ' (' . $field_name;
        if ($this->scope == 'A') {
            $area_code = substr($code, 0, 2);
            $sql .= ' LIKE ' . $this->db->quote($area_code . '%') . ') ';
        } else {
            $sql .= '=' . $this->db->quote($code) . ') ';
        }
        $sql_lookup = 'SELECT id, name ';
        $sql_lookup .= 'FROM #__ra_organisations ';
        $sql_lookup .= 'WHERE code=' . $this->db->quote($code);
        $item = $this->toolsHelper->getItem($sql_lookup);
        if ($item === false) {
            $this->subheading = $code . ' Query failed: ' . htmlspecialchars((string) $this->toolsHelper->error);
        } else {
            $this->subheading = $code . ' ' . (!empty($item->name) ? htmlspecialchars($item->name) : 'N/A');
        }
//       echo $sql . '<br>';
        return $sql;
    }

    public function changedGroup() {
// Show members who joined a group after first joining Ramblers within the current scope.
        ToolBarHelper::title('Changed group');
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';

        $select = array(
            'p.membershipNo',
            'u.email',
            'p.preferred_name',
            'p.teamRelationshipFrom',
        );
        $headers = array(
            'Membership number',
        );

        if ($this->scope == 'A') {
            $select[] = 'p.home_group AS group_code';
            $headers[] = 'Group code';
        }

        $headers[] = 'Preferred name';
        $headers[] = 'Email';
        $headers[] = 'Date joined Ramblers';
        $headers[] = 'Date joined Group';
        $headers[] = 'Days between';

        $sql = 'SELECT ' . implode(', ', $select) . ' ';
        $sql .= 'FROM #__ra_profiles AS p ';
        if (1) {
            $sql .= 'INNER JOIN #__users AS u ON u.id = p.id ';
        }
        $sql .= 'WHERE p.teamRelationshipFrom IS NOT NULL ';
        $sql .= $this->buildCriterion('AND', 'p.home_group');
        $sql .= ' ORDER BY p.teamRelationshipFrom, p.preferred_name';

        $rows = $this->toolsHelper->getRows($sql);
        $table = new ToolsTable();
        $table->add_header(implode(',', $headers));

        if ($rows !== false) {
            foreach ($rows as $row) {
                $table->add_item($row->membershipNo);

                if ($this->scope == 'A') {
                    $table->add_item($row->group_code);
                }

                $table->add_item($row->preferred_name);
                $table->add_item($row->email);
                $table->add_item(HTMLHelper::_('date', $row->teamRelationshipFrom, 'd M Y'));
                $table->generate_line();
            }
        }

        $table->generate_table('Y');
        echo $this->toolsHelper->backButton($this->back . '&scope=' . $this->scope);
    }

    public function chooseGroup(): void {
        $this->checkToken();

        if (!$this->toolsHelper->isSuperuser()) {
            throw new \RuntimeException('Only Super Users may change the report group.', 403);
        }

        $data = $this->app->input->post->get('jform', [], 'array');
        // AreaGroup fields may be rendered by Joomla with either the normal
        // jform[group_code] name or a direct group_code name. Accept both so
        // the modal selection cannot be lost during form submission.
        $postedGroup = $data['group_code'] ?? $this->app->input->post->getString('group_code', '');
        $group = strtoupper(trim((string) $postedGroup));
        $returnUrl = (string) ($data['return_url'] ?? 'index.php?option=com_ra_members&view=reports');

        if ($group !== 'N') {
            if (!preg_match('/^[A-Z0-9]{4}$/', $group)) {
                throw new \InvalidArgumentException('Select a valid four-character group code or All groups.');
            }

            $exists = $this->toolsHelper->getValue(
                    'SELECT code FROM #__ra_groups WHERE code=' . $this->db->quote($group) . ' LIMIT 1'
            );
            if (!$exists) {
                throw new \InvalidArgumentException('The selected group does not exist.');
            }
        }

        $this->app->setUserState('com_ra_members.reports.group', $group);
        $this->app->enqueueMessage($group === 'N' ? 'Reports now include all groups.' : 'Reports now use group ' . $group . '.', 'message');
        $this->setRedirect(Route::_($this->safeReportReturnUrl($returnUrl), false));
    }

    public function clearGroup(): void {
        // The reports view exposes this as a one-click GET link, so validate
        // the token from the query string rather than looking only in POST.
        $this->checkToken('get');

        if (!$this->toolsHelper->isSuperuser()) {
            throw new \RuntimeException('Only Super Users may change the report group.', 403);
        }

        $this->app->setUserState('com_ra_members.reports.group', '');
        $this->app->enqueueMessage('The report group override has been cleared.', 'message');
        $returnUrl = $this->app->input->getString('return_url', 'index.php?option=com_ra_members&view=reports');
        $this->setRedirect(Route::_($this->safeReportReturnUrl($returnUrl), false));
    }

    public function countByGroup() {
        if (!$this->toolsHelper->isSuperuser()) {
            throw new \RuntimeException('Only Super Users may access this report.', 403);
        }
        ToolBarHelper::title('Count by Group');
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';

        $sql = 'SELECT p.home_group, g.name, count(p.id) AS cnt ';
        $sql .= 'FROM #__ra_profiles AS p ';
        $sql .= 'INNER JOIN #__ra_groups AS g ON p.home_group = g.code ';
        $sql .= 'GROUP BY p.home_group ';
        $sql .= 'ORDER BY p.home_group ';
        $sql .= $this->buildCriterion('AND', 'home_group');
        $rows = $this->toolsHelper->getRows($sql);

        if (count($rows) == 0) {
            echo 'No members found for the selected group.<br>';
        } else {
            echo '<h4>Member count by group</h4>';
            $table = new ToolsTable();
            $table->add_header('Code, Group,Count');
            foreach ($rows as $row) {
                $table->add_item($row->home_group);
                $table->add_item($row->name);
                $table->add_item($row->cnt);
                $table->generate_line();
            }
        }
        $table->generate_table('Different groups');
        echo $this->toolsHelper->backButton($this->back);
    }

    public function duplicateNames() {
        ToolBarHelper::title('Users with duplicated names');
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';

// Check for Profiles with duplicated name
        $sql = 'SELECT home_group, preferred_name, count(id) ';
        $sql .= 'FROM #__ra_profiles GROUP BY home_group, preferred_name ';
        $sql .= 'HAVING COUNT(id) > 1 ';
        $sql .= $this->buildCriterion('AND', 'home_group');
        $sql .= 'ORDER BY preferred_name';
        $rows = $this->toolsHelper->getRows($sql);

        if (count($rows) == 0) {
            echo 'No duplicate names found for Member records<br>';
        } else {
            echo '<h4>Member records with duplicated names</h4>';
            $table = new ToolsTable();
            if ($this->scope == '') {
                $header = 'id,Group,';
            } else {
                $header = 'id,';
            }
            $header .= 'Membership,Preferred name, Real name,Email';
            $table->add_header($header);
            foreach ($rows as $row) {
                $sql_member = 'SELECT membershipNo ';
                $sql_member .= 'FROM #__ra_profiles ';
                $sql_member .= 'WHERE id=' . $row->id;
                $membership_number = $this->toolsHelper->getValue($sql_member);

                $sql_user = 'SELECT p.id, u.name, u.email ';
                $sql_user .= 'FROM #__ra_profiles AS p ';
                $sql_user .= 'LEFT JOIN #__users AS u ON u.id = p.id ';
                $sql_user .= 'WHERE p.preferred_name=' . $this->db->quote($row->preferred_name) . ' ';
//               echo "$sql_user<br>";
                $users = $this->toolsHelper->getRows($sql_user);
                foreach ($users as $user) {
                    $table->add_item($user->id);
                    if ($this->scope == '') {
                        $table->add_item($row->home_group);
                    }
                    $table->add_item($membership_number);
                    $table->add_item($row->preferred_name);
                    $table->add_item($user->name);
                    $table->add_item($user->email);
                    $table->generate_line();
                }
            }
            $table->generate_table();
            echo '<p style="color:red">Please edit the User records and change the name</p>';
        }
        echo $this->toolsHelper->backButton($this->back . '&scope=' . $this->scope);
    }

    public function exportMembers() {
        // Generate CSV data

        $sql = 'SELECT p.home_group, p.preferred_name, u.email, p.membershipNo ';
        $sql .= 'FROM #__ra_profiles AS p ';
        $sql .= 'INNER JOIN #__users AS u ON u.id = p.id ';
        $sql .= $this->buildCriterion('WHERE', 'p.home_group');
        $sql .= 'GROUP BY p.member_id, p.membershipEndDate, p.membershipNo, p.preferred_name, p.teamRelationshipFrom';
        $sql .= ' ORDER BY  p.preferred_name';
        $rows = $this->toolsHelper->getRows($sql);
        $headings .= 'Group,Name,Email,Membership No\n"';
        $csvData = $headings;

        foreach ($rows as $row) {
            $csvData .= $row->home_group . ',';
            $csvData .= $row->preferred_name . ',';
            $csvData .= $row->email . ',';
            $csvData .= $row->membershipNo;
            $csvData .= "\n";
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="members_' . date('Y-m-d') . '.csv"');
        echo $csvData;
        Factory::getApplication()->close();
    }

    public function generalReport() {
        $mode = $this->app->input->getWord('mode', 'V');
        if ($mode == 'A') {
            $title = 'Affiliate Report';
            $criterion = 'teamStatus="Affiliate" ';
        } elseif ($mode == 'V') {
            $title = 'Volunteer Report (Insight Volunteers or JSON teamStatus)';
            $criterion = '(teamStatus="Volunteer"';
            $criterion .= ' OR volunteer="1")';
        } else {
            echo $this->toolsHelper->buildDashboardReportBlock('System reports', $systemReports);
            return;
        }
        ToolBarHelper::title($title);
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $sql = 'SELECT p.home_group, p.preferred_name, p.teamStatus, p.membershipStatus, p.membershipNo, ';
        $sql .= 'p.teamStatus, p.volunteer, p.affiliateMemberPrimaryGroup, p.teamRelationshipFrom ';
        $sql .= 'FROM #__ra_profiles AS p ';
        $sql .= 'WHERE ' . $criterion;
        $sql .= $this->buildCriterion('AND', 'p.home_group');
        $sql .= 'ORDER BY p.home_group, p.preferred_name, p.membershipNo';
        if (JDEBUG) {
            echo "$sql<br>";
        }
        $table = new ToolsTable();
        if ($this->scope == 'G') {
            $heading = '';
        } else {
            $heading = 'Group,';
        }
        $heading .= 'Preferred_name, Membership No,Team Status,Volunteer,Affiliate Group, Joined Group';
        $table->add_header($heading);
//       echo $sql . '<br>';
        $rows = $this->toolsHelper->getRows($sql);
        foreach ($rows as $row) {
            if ($this->scope !== 'G') {
                $table->add_item($row->home_group);
            }
            $table->add_item($row->preferred_name);
            $table->add_item($row->membershipNo);
            $table->add_item($row->teamStatus);
            $table->add_item($row->volunteer);
            $table->add_item($row->affiliateMemberPrimaryGroup);
            $table->add_item($row->teamRelationshipFrom ? HTMLHelper::_('date', $row->teamRelationshipFrom, 'd M Y') : '');
            $table->generate_line();
        }
        $table->generate_table();
        echo $this->toolsHelper->backButton($this->back);
    }

    public function histogram() {
        echo $this->breadcrumbs . $this->breadcrumbsExtra('Histogram Menu', 'histogramMenu');
        echo '<h4>Scope ' . $this->subheading . '</h4>';

        $field = $this->getHistogramField();
        $this->scope = $this->app->input->getWord('scope', '');
        $fieldName = $this->db->quoteName($field);
        $sql = 'SELECT COUNT(*) AS cnt, ' . $fieldName . ' FROM #__ra_profiles ';
        $sql .= $this->buildCriterion('WHERE', 'home_group');
        $sql .= ' GROUP BY ' . $fieldName;
        $sql .= ' ORDER BY ' . $fieldName;
        $table = new ToolsTable();
        echo "$sql<br>";
        $table->add_header('Value,Count');
        echo '<b>Analysis by ' . $field . '</b><br>';
        $rows = $this->toolsHelper->getRows($sql);
        $count = 0;
        $target = 'administrator/index.php?option=com_ra_members&task=reports.showDetail' . '&scope=' . rawurlencode($this->scope);
        foreach ($rows as $row) {
            $table->add_item($row->$field);
            if ($row->cnt < 10) {
                $link = $target . '&field=' . rawurlencode($field);
                $link .= '&value=';
                if (is_null($row->$field)) {
                    $link .= 'NULL';
                } else {
                    $value = (string) $row->$field;
                    $link .= rawurlencode($value);
                }
                $table->add_item($this->toolsHelper->buildLink($link, $row->cnt, true));
            } else {
                $table->add_item($row->cnt);
            }
            $count += $row->cnt;
            $table->generate_line();
        }
        $table->generate_table();
        echo $count . ' records found<br>';
        $back = 'administrator/index.php?option=com_ra_members&task=reports.histogramMenu&scope=' . $this->scope;
        echo $this->toolsHelper->backButton($back);
    }

    private function getHistogramField(): string {
        $allowedFields = [
            'membershipstatus' => 'membershipStatus',
            'membertype' => 'MemberType',
            'memberterm' => 'MemberTerm',
            'teamstatus' => 'teamStatus',
            'volunteer' => 'volunteer',
        ];
        $requestedField = strtolower($this->app->input->getWord('field', ''));

        if (!isset($allowedFields[$requestedField])) {
            throw new \RuntimeException('Invalid histogram field.', 400);
        }

        return $allowedFields[$requestedField];
    }

    public function histogramMenu() {
        ToolBarHelper::title('Histogram Reports');
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        echo 'These reports show all the different values that are present for the given field<br>';
        $target = 'administrator/index.php?option=com_ra_members&task=reports.histogram&scope=' . $this->scope . '&field=';
        echo '<ul>';
        echo '<li>' . $this->toolsHelper->buildLink($target . 'membershipStatus', 'Membership status') . '</li>';
        echo '<li>' . $this->toolsHelper->buildLink($target . 'MemberType', 'Member type') . '</li>';
        echo '<li>' . $this->toolsHelper->buildLink($target . 'MemberTerm', 'Member term') . '</li>';
        echo '<li>' . $this->toolsHelper->buildLink($target . 'teamstatus', 'Team status') . '</li>';
        echo '<li>' . $this->toolsHelper->buildLink($target . 'volunteer', 'Volunteer') . '</li>';
        //       echo '<li>' . $this->toolsHelper->buildLink($target . '', 'Team status') . '</li>';

        echo '</ul>';

        echo $this->toolsHelper->backButton($this->back);
    }

    public function jointMembers() {
        ToolBarHelper::title('Joint Members');
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $sql = 'SELECT p.home_group, p.lastName, p.firstName, p.membershipNo, p.jointWith, ';
        $sql .= 'j.lastName AS jointLast, j.firstName AS jointFirst ';
        $sql .= 'FROM #__ra_profiles AS p ';
        $sql .= 'LEFT JOIN #__ra_profiles AS j ON j.membershipNo = p.jointWith ';
        $sql .= 'WHERE p.jointWith IS NOT NULL ';
        $sql .= $this->buildCriterion('AND', 'p.home_group');
        $sql .= 'ORDER BY p.home_group, p.lastName, p.firstName, p.membershipNo';
        $table = new ToolsTable();
        if ($this->scope == 'G') {
            $heading = '';
        } else {
            $heading = 'Group,';
        }
        $heading .= 'Surname,Forename,Mem No,Joint with,Joint Surname,Joint Forename,Joint Mem No';
        $table->add_header($heading);
//       echo $sql . '<br>';
        $rows = $this->toolsHelper->getRows($sql);
        foreach ($rows as $row) {
            if ($this->scope !== 'G') {
                $table->add_item($row->home_group);
            }
            $table->add_item($row->lastName);
            $table->add_item($row->firstName);
            $table->add_item($row->membershipNo);
            $table->add_item($row->jointWith);
            $table->add_item($row->jointLast);
            $table->add_item($row->jointFirst);
            $table->add_item($row->jointWith);
            $table->generate_line();
        }
        $table->generate_table();
        echo $this->toolsHelper->backButton($this->back);
    }

    public function lapsedMembers() {
// Show members whose expiry date has passed or is today within the current scope,
// including a count of matching role rows for each member.
        $csv = $this->app->input->getWord('csv', '');

        if ($csv == '') {
            ToolBarHelper::title('Lapsed members');
            echo $this->breadcrumbs;
            echo '<h4>Scope ' . $this->subheading . '</h4>';
        }

        $select = array(
            'p.membershipEndDate',
            'p.membershipNo',
            'p.preferred_name',
            'COUNT(r.id) AS role_count',
            'p.teamRelationshipFrom',
            'DATEDIFF(CURDATE(), p.membershipEndDate) AS days_lapsed',
            'u.email',
        );
        $headers = array(
            'Lapse date',
            'Membership number',
        );

        if ($this->scope !== 'G') {
            $select[] = 'p.home_group AS group_code';
            $headers[] = 'Group code';
        }

        $headers[] = 'Preferred name';
        $headers[] = 'Email';
        $headers[] = 'Roles';
        $headers[] = 'Ramblers joined';
        $headers[] = 'Group joined';
        $headers[] = 'Days since lapse';

        $sql = 'SELECT ' . implode(', ', $select) . ' ';
        $sql .= 'FROM #__ra_profiles AS p ';
        $sql .= 'LEFT JOIN #__ra_member_roles AS r ON r.member_id = p.member_id ';
        $sql .= 'LEFT JOIN #__users AS u ON u.id = p.id ';
        $sql .= 'WHERE p.membershipEndDate IS NOT NULL ';
        $sql .= 'AND p.membershipEndDate <= CURDATE() ';
        $sql .= $this->buildCriterion('AND', 'p.home_group');
        $sql .= 'GROUP BY p.member_id, p.membershipEndDate, p.membershipNo, p.preferred_name, p.teamRelationshipFrom';

        if ($this->scope !== 'G') {
            $sql .= ', p.home_group';
        }

        $sql .= ' ORDER BY p.membershipEndDate, p.preferred_name';

        $rows = $this->toolsHelper->getRows($sql);
        $table = new ToolsTable();
        $table->set_csv($csv);
        $table->add_header(implode(',', $headers));

        if ($rows !== false) {
            foreach ($rows as $row) {
                $table->add_item(HTMLHelper::_('date', $row->membershipEndDate, 'd M y'));
                $table->add_item($row->membershipNo);

                if ($this->scope !== 'G') {
                    $table->add_item($row->group_code);
                }

                $table->add_item($row->preferred_name);
                $table->add_item($row->email);
                $table->add_item((int) $row->role_count);
                $table->add_item($row->teamRelationshipFrom ? HTMLHelper::_('date', $row->teamRelationshipFrom, 'd M Y') : '');
                $table->add_item((int) $row->days_lapsed);
                $table->generate_line();
            }
        }

        $table->generate_table();

        if ($csv == '') {
            $count = is_array($rows) ? count($rows) : 0;
            echo $count . ' records found<br>';
            echo $this->toolsHelper->backButton($this->back . '&scope=' . $this->scope);
            $target = "administrator/index.php?option=com_ra_members&task=reports.lapsedMembers&csv=LapsedMembers&scope=" . $this->scope;
            echo $this->toolsHelper->buildButton($target, "Extract as CSV", False, 'lightgreen');
        } else {
            Factory::getApplication()->close();
        }
    }

    public function memberStatistics() {
        ToolBarHelper::title('Membership statistics');
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $table = new ToolsTable();
        $headers = 'Details,1,2,?';
        $table->add_header($headers);

        $sql = 'SELECT COUNT(*) as cnt FROM #__ra_profiles ';
        $sql .= $this->buildCriterion('WHERE', 'home_group');
        $tot = $this->toolsHelper->getValue($sql);
        echo 'Total members: ' . $tot . '<br>';

        if ($this->subheading == 'All records') {
            $sql = 'SELECT COUNT(*) as cnt FROM #__users ';
            $sql .= $this->buildCriterion('WHERE', 'home_group');
            $tot_users = $this->toolsHelper->getValue($sql);
            echo 'Total users: ' . $tot_users . '<br>';
        }


// Find out how many have an email address
        $table->add_item('1 With email / 2 Without email');
        $sql = 'SELECT COUNT(p.id) as cnt FROM #__ra_profiles AS p ';
        $sql .= 'INNER JOIN #__users AS u ON u.id = p.id ';
        $sql .= $this->buildCriterion('WHERE', 'home_group');
        $one = $this->toolsHelper->getValue($sql);
        $table->add_item($one);

        $sql = 'SELECT COUNT(*) as cnt FROM #__ra_profiles AS p  ';
        $sql .= 'LEFT JOIN #__users AS u ON p.id = u.id ';
        $sql .= $this->buildCriterion('WHERE', 'p.home_group');
        $sql .= ' AND u.email IS NULL ';
        $two = $this->toolsHelper->getValue($sql);
        $table->add_item($two);

        $balance = $tot - $one - $two;
        $table->add_item($balance);
        $table->generate_line();

        // Find out how many have a membership number
        $table->add_item('1 With Membership No / 2 Without Membership No');
        $sql = 'SELECT COUNT(*) as cnt FROM #__ra_profiles ';
        $sql .= 'WHERE membershipNo IS NOT NULL ';
        //       echo $sql . '<br>';
        $sql .= $this->buildCriterion('AND', 'home_group');

        $one = $this->toolsHelper->getValue($sql);
        $table->add_item($one);

        $sql = 'SELECT COUNT(*) as cnt FROM #__ra_profiles  ';
        $sql .= 'WHERE membershipNo IS NULL ';
        $sql .= $this->buildCriterion('AND', 'home_group');

//        echo $sql . '<br>';
        $two = $this->toolsHelper->getValue($sql);
        $table->add_item($two);
        $balance = $tot - $one - $two;
        $table->add_item($balance);
        $table->generate_line();

// Find out which types of member we have, and how many of each
        $sql = 'SELECT COUNT(*) as cnt FROM #__ra_profiles ';
        $sql .= $this->buildCriterion('WHERE', 'home_group');
        if ($this->scope == '') {
            $operator = ' WHERE ';
        } else {
            $operator = ' AND ';
        }

        /*
          $table->add_item('1 Member / 2 Affiliate');
          $criterion = $operator . 'teamStatus="';
          $one = $this->toolsHelper->getValue($sql . $criterion . 'Member' . '"');
          $two = $this->toolsHelper->getValue($sql . $criterion . 'Affiliate' . '"');
          $table->add_item($one);
          $table->add_item($two);
          $balance = $tot - $one - $two;
          $table->add_item($balance);
          $table->generate_line();
         */

        $table->add_item('1 Active / 2 Pending');
        $criterion = $operator . 'membershipStatus="';
        $one = $this->toolsHelper->getValue($sql . $criterion . 'Active' . '"');

        $two = $this->toolsHelper->getValue($sql . $criterion . 'payment pending' . '"');
        $table->add_item($one);
        $table->add_item($two);
        $balance = $tot - $one - $two;
        $table->add_item($balance);
        $table->generate_line();

        $table->add_item('1 Annual / 2 Life');
        $criterion = $operator . 'memberTerm="';
        $one = $this->toolsHelper->getValue($sql . $criterion . 'Annual' . '"');
        $two = $this->toolsHelper->getValue($sql . $criterion . 'Life' . '"');
//        echo $sql . $criterion . 'Annual' . '<br>';
        $table->add_item($one);
        $table->add_item($two);
        $balance = $tot - $one - $two;
        $table->add_item($balance);
        $table->generate_line();

        $table->add_item('1 Individual / 2 Joint');
        $criterion = $operator . 'memberTerm="';
        $lookup = $sql . $operator . 'memberType like "Individual%"';
        $one = $this->toolsHelper->getValue($lookup);
        $lookup = $sql . $operator . 'memberType like "Joint%"';
        $two = $this->toolsHelper->getValue($lookup);
        $table->add_item($one);
        $table->add_item($two);
        $balance = $tot - $one - $two;
        $table->add_item($balance);
        $table->generate_line();

        $table->add_item('1 Volunteer Yes/ 2 Volunteer No');
        $one = $this->toolsHelper->getValue($sql . $operator . ' volunteer="1"');
        $two = $this->toolsHelper->getValue($sql . $operator . ' volunteer="0"');
        $table->add_item($one);
        $table->add_item($two);
        $balance = $tot - $one - $two;
        $table->add_item($balance);
        $table->generate_line();

        $table->generate_table();
        $criterion = $operator . 'emailConsent="YES"';
        $one = $this->toolsHelper->getValue($sql . $criterion);
        echo 'Email Marketing Consent ' . $one . '<br>';

        $criterion = $operator . 'postConsent="YES"';
        $one = $this->toolsHelper->getValue($sql . $criterion);
        echo 'Post Direct Marketing Consent ' . $one . '<br>';

        $criterion = $operator . 'phoneConsent="YES"';
        $one = $this->toolsHelper->getValue($sql . $criterion);
        echo 'Telephone Direct Marketing Consent ' . $one . '<br>';

        $criterion = $operator . 'emailConsentWellbeingWalks="YES"';
        $one = $this->toolsHelper->getValue($sql . $criterion);
        echo 'Email Marketing Consent ' . $one . '<br>';
        /*
          $criterion = $operator . 'groupMarketingConsent="YES"';
          $one = $this->toolsHelper->getValue($sql . $criterion);
          echo 'Group Marketing Consent ' . $one . '<br>';

          $criterion = $operator . 'areaMarketingConsent="YES"';
          $one = $this->toolsHelper->getValue($sql . $criterion);
          echo 'Area Marketing Consent ' . $one . '<br>';
         */
        $criterion = $operator . 'noWalkProgram="YES"';
        $one = $this->toolsHelper->getValue($sql . $criterion);
        echo 'Walk Programme Opt-Out ' . $one . '<br>';
        echo '<br>';
        echo $this->toolsHelper->backButton($this->back);
    }

    public function membersByGroup() {
        ToolBarHelper::title('Members by Group');
        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $table = new ToolsTable();
        $headers = 'Group,Total members,With email,%';
        $table->add_header($headers);
        $sql = 'SELECT home_group, COUNT(*) as cnt FROM #__ra_profiles ';
        $sql .= $this->buildCriterion('WHERE', 'home_group');
        $sql .= ' GROUP BY home_group ';
        $sql .= 'ORDER BY home_group';
        $areas = $this->toolsHelper->getRows($sql);
        foreach ($areas as $area) {
            $table->add_item($area->home_group);
            $table->add_item($area->cnt);
            $tot = $area->cnt;
            $sql = 'SELECT COUNT(*) as cnt FROM #__ra_profiles AS p ';
            $sql .= 'INNER JOIN #__users AS u ON u.id = p.id ';
            $sql .= 'WHERE u.email IS NOT NULL ';
            $sql .= 'AND p.home_group="' . $area->home_group . '"';

            $with = $this->toolsHelper->getValue($sql);
            $table->add_item($with);
            $percent = $with * 100 / $tot;
            $table->add_item(round($percent));
            $table->generate_line();
        }
        $table->generate_table();
        echo $this->toolsHelper->backButton($this->back);
    }

    public function ramblersJoinedDate() {
        echo $this->breadcrumbs . $this->breadcrumbsExtra('Members joined Group, by month', 'analyseJoinedGroup');
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $year = $this->app->input->getInt('year', '2025');
        $month = $this->app->input->getInt('month', '5');
        ToolBarHelper::title('Members joined Group for ' . $month . '/' . $year);
        $sql = 'SELECT home_group, membershipNo, preferred_name, teamRelationshipFrom, membershipEndDate, ';
        $sql .= 'memberType, memberTerm, volunteer ';
        $sql .= 'FROM #__ra_profiles ';
        $sql .= 'WHERE YEAR(teamRelationshipFrom)="' . $year . '" AND MONTH(teamRelationshipFrom)="' . $month . '" ';
        $sql .= $this->buildCriterion('AND', 'home_group');
        $sql .= 'ORDER BY home_group, preferred_name';
        $rows = $this->toolsHelper->getRows($sql);
        $table = new ToolsTable;
        $table->add_header('Group,Membership Number,Preferred name,Join Date,Membership Expiry Date,Type,Term,Volunteer');
        foreach ($rows as $row) {
            $table->add_item($row->home_group);
            $table->add_item($row->membershipNo);
            $table->add_item($row->preferred_name);
            $table->add_item(HTMLHelper::_('date', $row->teamRelationshipFrom, 'd M Y'));
            $table->add_item(HTMLHelper::_('date', $row->membershipEndDate, 'd M y'));
            $table->add_item($row->memberType);
            $table->add_item($row->memberTerm);
            $table->add_item($row->volunteer);
            $table->generate_line();
        }
        $table->generate_table();
        echo count($rows) . ' Members joined Ramblers this month<br>';
        $back = 'administrator/index.php?option=com_ra_members&task=reports.analyseJoinedRamblers&scope=' . $this->scope;
        echo $this->toolsHelper->backButton($back);
    }

    public function recentJoiners() {
        $csv = $this->app->input->getWord('csv', '');
        $count = 30;
        if ($csv == '') {
            ToolBarHelper::title($count . ' most recent Members to have joined the Group');
            echo $this->breadcrumbs;
            echo '<h4>Scope ' . $this->subheading . '</h4>';
        }
        $table = new ToolsTable();
        $table->set_csv($csv);
        if ($this->scope == '') {
            $headers = 'Joined,Group,';
        } else {
            $headers = 'Joined,';
        }
        $headers .= 'Member No,Name,Email,Type,Term,Lapse date,Days ago';
        $table->add_header($headers);
        $sql = 'SELECT p.teamRelationshipFrom, p.home_group, p.membershipNo, p.preferred_name, ';
        $sql .= 'u.email, memberType, memberTerm, p.membershipEndDate, ';
        $sql .= 'DATEDIFF(CURRENT_DATE,p.teamRelationshipFrom) AS days_ago ';
        $sql .= 'FROM `#__ra_profiles` AS p ';
        $sql .= 'LEFT JOIN #__users AS u ON u.id = p.id ';
        $sql .= $this->buildCriterion('WHERE', 'home_group');
        $sql .= 'ORDER BY p.home_group, p.teamRelationshipFrom DESC ';
        $sql .= 'LIMIT ' . $count;
//       echo $sql;
        $rows = $this->toolsHelper->getRows($sql);
        foreach ($rows as $row) {
            $details = is_null($row->teamRelationshipFrom) ? '' : HTMLHelper::_('date', $row->teamRelationshipFrom, 'd M Y');
            $table->add_item($details);
            if ($this->scope == '') {
                $table->add_item($row->home_group);
            }
            $table->add_item($row->membershipNo);
            $table->add_item($row->preferred_name);
            $table->add_item($row->email);

            $table->add_item($row->memberType);
            $table->add_item($row->memberTerm);
            $details = is_null($row->membershipEndDate) ? '' : HTMLHelper::_('date', $row->membershipEndDate, 'd M y');
            $table->add_item($details);
            $table->add_item($row->days_ago);
            $table->generate_line();
        }

        $table->generate_table();
        if ($csv == '') {
            echo $this->toolsHelper->backButton($this->back);
            $target = "administrator/index.php?option=com_ra_members&task=reports.recentJoiners&csv=RecentJoiners";
            echo $this->toolsHelper->buildButton($target, "Extract as CSV", False, "lightgreen");
        } else {
            $this->app->close();
        }
    }

    public function recentUpdates() {
        $type = $this->app->input->getWord('type', '');
        $count = 30;
        $title = $count . ' most recent ';
        if ($type == 'subscriptions') {
            $title .= 'Subscriptions';
        } else {
            $title .= 'updates to Members';
        }
        ToolBarHelper::title($title);
        echo $this->breadcrumbs; // . $this->breadcrumbsExtra('Members joined Area, by month', 'analyseJoinedArea');
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $table = new ToolsTable();
        if ($this->scope == '') {
            $headers = 'Date,Group,';
        } else {
            $headers = 'Date,';
        }

        if ($type == 'subscriptions') {
            $sql = 'SELECT p.teamRelationshipFrom, p.home_group, p.membershipNo, p.preferred_name, ';
            $sql .= 'a.created AS date_amended, l.name AS field_name,  ';
            $sql .= 'CONCAT("Subscription ",a.new_value) AS field_value,  ';
            $sql .= 'DATEDIFF(CURRENT_DATE,a.created) AS days_ago ';
            $sql .= 'FROM `#__ra_mail_subscriptions_audit` AS a ';
            $sql .= 'INNER JOIN `#__ra_mail_subscriptions` AS ms ON ms.id = a.object_id ';
            $sql .= 'INNER JOIN `#__ra_mail_lists` AS l ON l.id = ms.list_id ';
            $sql .= 'LEFT JOIN `#__ra_profiles` AS p ON p.id = ms.user_id ';
            $sql .= 'WHERE field_name="Record" ';
            $sql .= $this->buildCriterion('AND', 'p.home_group');
            $sql .= 'ORDER BY a.created DESC ';
            $headers .= 'Name,Member No,List,Details,Days ago';
        } else {
            $sql = 'SELECT p.teamRelationshipFrom, p.home_group, p.membershipNo, p.preferred_name, ';
            $sql .= 'a.date_amended, a.field_name, a.field_value, ';
            $sql .= 'DATEDIFF(CURRENT_DATE,a.date_amended) AS days_ago ';
            $sql .= 'FROM `#__ra_profiles_audit` AS a ';
            $sql .= 'INNER JOIN `#__ra_profiles` AS p ON p.id = a.object_id ';
            $sql .= $this->buildCriterion('WHERE', 'p.home_group');
            $sql .= 'AND NOT (field_name="sourceRetrievedAt") ';
            $sql .= 'ORDER BY a.date_amended DESC ';
            $headers .= 'Name,Member No,Field,Details,Days ago';
        }
        $sql .= 'LIMIT ' . $count;
        $table->add_header($headers);
        if (JDEBUG) {
            echo "$sql<br>";
        }
        $rows = $this->toolsHelper->getRows($sql);
        foreach ($rows as $row) {
            $table->add_item(HTMLHelper::_('date', $row->date_amended, 'd M y H.i'));

            if ($this->scope == '') {
                $table->add_item($row->home_group);
            }
            $table->add_item($row->preferred_name);
            $table->add_item($row->membershipNo);
            //$table->add_item($row->email);
            $table->add_item($row->field_name);
            $table->add_item($row->field_value);
            $table->add_item($row->days_ago);
            $table->generate_line();
        }
        $table->generate_table('Y');

        echo $this->toolsHelper->backButton($this->back);
    }

    private function safeReportReturnUrl(string $url): string {
        return (str_starts_with($url, 'index.php?option=com_ra_members&view=reports') || str_starts_with($url, 'index.php?option=com_ra_members&view=members')) ? $url : 'index.php?option=com_ra_members&view=reports';
    }

    public function sharedAddress() {
        $this->sharedMemberDetails('address');
    }

    public function sharedEmail() {
        $this->sharedMemberDetails('email');
    }

    private function sharedMemberDetails($mode) {

        echo $this->breadcrumbs;
        echo '<h4>Scope ' . $this->subheading . '</h4>';

        if ($this->scope == '') {
            $headers = 'Joined,Group,';
        } else {
            $headers = 'Joined,';
        }

        if ($mode == 'address') {
            $title = 'Members sharing an address';
            $duplicateCriteria = 'd.postcode IS NOT NULL ';
            $duplicateCriteria .= 'AND TRIM(d.postcode) <> "" ';
            $duplicateCriteria .= 'AND d.address1 IS NOT NULL ';
            $duplicateCriteria .= 'AND TRIM(d.address1) <> "" ';
            $duplicateCriteria .= 'AND LOWER(TRIM(d.postcode)) = LOWER(TRIM(p.postcode)) ';
            $duplicateCriteria .= 'AND LOWER(TRIM(d.address1)) = LOWER(TRIM(p.address1)) ';
            $where = 'WHERE p.postcode IS NOT NULL ';
            $where .= 'AND TRIM(p.postcode) <> "" ';
            $where .= 'AND p.address1 IS NOT NULL ';
            $where .= 'AND TRIM(p.address1) <> "" ';
            $order = 'p.postcode, p.address1, p.home_group, p.preferred_name';
            $headers .= 'Member No,Name,Address1,Post code,Type,Term,Lapse date,Days ago';
        } else {
            $title = 'Members sharing an email address';
            $duplicateCriteria = 'duplicate_user.email IS NOT NULL ';
            $duplicateCriteria .= 'AND TRIM(duplicate_user.email) <> "" ';
            $duplicateCriteria .= 'AND LOWER(TRIM(duplicate_user.email)) = LOWER(TRIM(u.email)) ';
            $where = 'WHERE u.email IS NOT NULL ';
            $where .= 'AND TRIM(u.email) <> "" ';
            $order = 'u.email, p.home_group, p.preferred_name';
            $headers .= 'Member No,Name,Email,Type,Term,Lapse date,Days ago,ID';
        }
        ToolBarHelper::title($title);
        $table = new ToolsTable();

        $table->add_header($headers);

        $sql = 'SELECT p.teamRelationshipFrom, p.home_group, p.membershipNo, p.preferred_name, ';
        $sql .= 'u.email, p.address1, p.postcode,p.memberType, p.memberTerm, p.membershipEndDate, ';
        $sql .= 'DATEDIFF(CURRENT_DATE, p.teamRelationshipFrom) AS days_ago, p.id ';
        $sql .= 'FROM #__ra_profiles AS p ';
        $sql .= 'LEFT JOIN #__users AS u ON u.id = p.id ';
        $sql .= $where;
        $sql .= 'AND EXISTS (';
        $sql .= 'SELECT 1 FROM #__ra_profiles AS d ';

        if ($mode == 'email') {
            $sql .= 'INNER JOIN #__users AS duplicate_user ON duplicate_user.id = d.id ';
        }

        $sql .= 'WHERE d.member_id <> p.member_id ';
        $sql .= 'AND ' . $duplicateCriteria;
        $sql .= $this->buildCriterion('AND', 'd.home_group');
        $sql .= ') ';
        $sql .= $this->buildCriterion('AND', 'p.home_group');
        $sql .= 'ORDER BY ' . $order;

        $rows = $this->toolsHelper->getRows($sql);
        if ($rows !== false) {
            foreach ($rows as $row) {
                $details = is_null($row->teamRelationshipFrom) ? '' : HTMLHelper::_('date', $row->teamRelationshipFrom, 'd M Y');
                $table->add_item($details);
                if ($this->scope == '') {
                    $table->add_item($row->home_group);
                }
                $table->add_item($row->membershipNo);
                $table->add_item($row->preferred_name);
                if ($mode == 'email') {
                    $table->add_item($row->email);
                } else {
                    $table->add_item($row->address1);
                    $table->add_item($row->postcode);
                }
                $table->add_item($row->memberType);
                $table->add_item($row->memberTerm);
                $details = is_null($row->membershipEndDate) ? '' : HTMLHelper::_('date', $row->membershipEndDate, 'd M y');
                $table->add_item($details);
                $table->add_item($row->days_ago);
                $table->generate_line();
            }
        }

        $table->generate_table('Shared records');
        echo $this->toolsHelper->backButton($this->back);
    }

    public function showDashboard() {
        $this->setRedirect('index.php?option=com_ra_tools&view=dashboard');
    }

    public function showDetail() {
        $field = $this->getHistogramField();
        $value = $this->app->input->getString('value', '');
        $this->scope = $this->app->input->getWord('scope', '');
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        echo 'Selecting members where ' . $field . ' = ' . $this->db->quote($value);
        $sql = 'SELECT p.home_group, p.preferred_name, p.teamStatus, p.membershipStatus, p.membershipNo, ';
        $sql .= 'p.teamStatus, p.volunteer, p.affiliateMemberPrimaryGroup, p.teamRelationshipFrom ';
        $sql .= 'FROM #__ra_profiles AS p ';

        if ($value == 'NULL') {
            $sql .= 'WHERE ' . $this->db->quoteName('p.' . $field) . ' IS NULL ';
        } else {
            $sql .= 'WHERE ' . $this->db->quoteName('p.' . $field) . ' = ' . $this->db->quote($value) . ' ';
        }
        $sql .= $this->buildCriterion('AND', 'p.home_group');
        $sql .= 'ORDER BY p.home_group, p.preferred_name, p.membershipNo'; //
        //       echo "$sql<br>";
        $table = new ToolsTable();
        if ($this->scope == 'G') {
            $heading = '';
        } else {
            $heading = 'Group,';
        }
        $heading .= 'Preferred_name, Membership No,Team Status,Volunteer,Affiliate Group, Joined Group';
        $table->add_header($heading);
//       echo $sql . '<br>';
        $rows = $this->toolsHelper->getRows($sql);
        foreach ($rows as $row) {
            if ($this->scope !== 'G') {
                $table->add_item($row->home_group);
            }
            $table->add_item($row->preferred_name);
            $table->add_item($row->membershipNo);
            $table->add_item($row->teamStatus);
            $table->add_item($row->volunteer);
            $table->add_item($row->affiliateMemberPrimaryGroup);
            $table->add_item($row->teamRelationshipFrom ? HTMLHelper::_('date', $row->teamRelationshipFrom, 'd M Y') : '');
            $table->generate_line();
        }
        $table->generate_table('Members');
        echo "Close this tab to return to the previous page<br>";
    }

    public function showMembersJoinedArea() {
        echo $this->breadcrumbs . $this->breadcrumbsExtra('Members joined Area, by month', 'analyseJoinedArea');
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $year = $this->app->input->getInt('year', '2025');
        $month = $this->app->input->getInt('month', '5');
        ToolBarHelper::title('Members joined Area for ' . $month . '/' . $year);
        $sql = 'SELECT home_group, membershipNo, preferred_name, areaJoinedDate, membershipEndDate, ';
        $sql .= 'memberType, memberTerm, volunteer ';
        $sql .= 'FROM #__ra_profiles ';
        $sql .= 'WHERE YEAR(areaJoinedDate)="' . $year . '" AND MONTH(areaJoinedDate)="' . $month . '" ';
        $sql .= $this->buildCriterion('AND', 'home_group');
        $sql .= 'ORDER BY home_group, preferred_name';
        $rows = $this->toolsHelper->getRows($sql);
        $table = new ToolsTable;
        $table->add_header('Group,Membership No,Preferred name,Join Date,Membership Expiry Date,Type,Term,Volunteer');
        foreach ($rows as $row) {
            $table->add_item($row->home_group);
            $table->add_item($row->membershipNo);
            $table->add_item($row->preferred_name);
            $table->add_item(HTMLHelper::_('date', $row->areaJoinedDate, 'd M Y'));
            $table->add_item(HTMLHelper::_('date', $row->membershipEndDate, 'd M y'));
            $table->add_item($row->memberType);
            $table->add_item($row->memberTerm);
            $table->add_item($row->volunteer);
            $table->generate_line();
        }
        $table->generate_table();
        echo count($rows) . ' Members joined Ramblers this month<br>';
        $back = 'administrator/index.php?option=com_ra_members&task=reports.analyseJoinedArea&scope=' . $this->scope;
        echo $this->toolsHelper->backButton($back);
    }

    public function showMembersLapsing() {
        echo $this->breadcrumbs . $this->breadcrumbsExtra('Members lapsing, by month', 'analyseLapsing');
        echo '<h4>Scope ' . $this->subheading . '</h4>';
        $year = $this->app->input->getInt('year', '2025');
        $month = $this->app->input->getInt('month', '5');
        ToolBarHelper::title('Members lapsing, for ' . $month . '/' . $year);
        $sql = 'SELECT home_group, membershipNumber, preferred_name, membershipJoinDate, membershipEndDate, ';
        $sql .= 'memberType, memberTerm, volunteer ';
        $sql .= 'FROM #__ra_profiles ';
        $sql .= 'WHERE YEAR(membershipEndDate)="' . $year . '" AND MONTH(membershipEndDate)="' . $month . '" ';
        $sql .= $this->buildCriterion('AND', 'home_group');
        $sql .= 'ORDER BY home_group, preferred_name';
//       echo $sql . '<br>';
//       die;
        $rows = $this->toolsHelper->getRows($sql);
        if ($rows == false) {
//             echo $sql . '<br>';
            echo 'No lapsing members found for this month';
            echo $this->toolsHelper->backButton($this->back);
            return;
        }
        $table = new ToolsTable;
        $table->add_header('Group,Membership Number,Preferred name,Join Date,Membership Expiry Date,Type,Term,Volunteer');
        foreach ($rows as $row) {
            $table->add_item($row->home_group);
            $table->add_item($row->membershipNo);
            $table->add_item($row->preferred_name);
            $table->add_item(HTMLHelper::_('date', $row->membershipJoinDate, 'd M Y'));
            $table->add_item(HTMLHelper::_('date', $row->membershipEndDate, 'd M y'));
            $table->add_item($row->memberType);
            $table->add_item($row->memberTerm);
            $table->add_item($row->volunteer);
            $table->generate_line();
        }
        $table->generate_table();
        echo count($rows) . ' Members lapsing this month<br>';
        $back = 'administrator/index.php?option=com_ra_members&task=reports.analyseLapsing&scope=' . $this->scope;
        echo $this->toolsHelper->backButton($back);
    }

}
