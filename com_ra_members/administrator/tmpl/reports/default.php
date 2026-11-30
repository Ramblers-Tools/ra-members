<?php
/**
 * @version     1.1.7
 * @package     com_ra_members
 * @copyright   Copyright (C) 2020. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Charlie <webmaster@bigley.me.uk> - https://www.stokeandnewcastleramblers.org.uk
 * 25/04/26 CB created
 * 22/06/26 CB new reports for Volunteers, Affilites
 * 16/07/26 CB new formatting
 * 27/07/26 CB recentSubscriptions
 */
defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Ramblers\Component\Ra_mailman\Site\Helpers\Mailhelper;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsTable;

ToolBarHelper::title('Membership reports');

// Import CSS
$this->wa = $this->document->getWebAssetManager();
$this->wa->registerAndUseStyle('ramblers', 'com_ra_tools/ramblers.css');
$this->wa->registerAndUseStyle('dashboard', 'com_ra_tools/dashboard.css');

$back = 'administrator/index.php?option=com_ra_tools&view=dashboard';
$breadcrumbs = $this->toolsHelper->buildLink('administrator/index.php', 'Dashboard');
$breadcrumbs .= '>' . $this->toolsHelper->buildLink($back, 'RA Dashboard');
echo $breadcrumbs;

// find current scope
$mailHelper = new MailHelper;
$code = $mailHelper->getDefaultGroup();

// See if we are running the full version of MailMan, or the corporate sub-set
if (!empty($code) && $code !== 'N') {
    $sql = 'SELECT id, name ';
    $sql .= 'FROM #__ra_organisations ';
    $sql .= 'WHERE code="' . $code . '"';
    $item = $this->toolsHelper->getItem($sql);
    if ($item === false) {
        $subheading = $code . ' Query failed: ' . htmlspecialchars((string) $this->toolsHelper->error);
    } else {
        $subheading = $code . ' ' . (!empty($item->name) ? htmlspecialchars($item->name) : 'N/A');
    }
    $group_report_heading = 'Group reports for ' . $code;
} else {
    $subheading = 'All records';
    $group_report_heading = 'Group reports';
}
echo '<h4>Scope ' . $subheading . '</h4>';
if (!empty($this->isSuper)) {
    $selectUrl = '/administrator/index.php?option=com_ra_members&view=groupselect&return_url=' . rawurlencode('index.php?option=com_ra_members&view=reports');
    echo '<p><a class="btn btn-primary" href="' . Route::_($selectUrl) . '">Choose report group</a> ';
    $groupOverride = Factory::getApplication()->getUserState('com_ra_members.reports.group', '');
    if ($groupOverride !== '') {
        $token = Factory::getApplication()->getSession()->getFormToken();
        echo '<a class="btn btn-secondary" href="' . Route::_('index.php?option=com_ra_members&task=reports.clearGroup&' . $token . '=1') . '">Clear group override</a>';
    }
    echo '</p>';
}
?>

<?php
$admin_reports = [
    // only show these reports to superusers
    'Count by Group' => 'administrator/index.php?option=com_ra_members&task=reports.countByGroup',
    'Users awaiting password reset' => 'administrator/index.php?option=com_ra_mailman&task=reports.resetUsers',
//    'Search all Logfile records' => 'administrator/index.php?option=com_ra_tools&view=logfiles&callback=dashboard',
    'Show recent Logfile records' => 'administrator/index.php?option=com_ra_tools&task=reports.showLogfile&option=com_ra_mailman',
];

$reports = [
    'Membership statistics' => 'administrator/index.php?option=com_ra_members&task=reports.memberStatistics',
//    'Members by Group' => 'administrator/index.php?option=com_ra_members&task=reports.membersByGroup',
//    'Analysis of members by group' => 'administrator/index.php?option=com_ra_members&task=reports.analyseListMembership',
    'Recent updates to Members' => 'administrator/index.php?option=com_ra_members&task=reports.recentUpdates',
    'Recent Subscriptions' => 'administrator/index.php?option=com_ra_members&task=reports.recentUpdates&type=subscriptions',
    'Recent joiners' => 'administrator/index.php?option=com_ra_members&task=reports.recentJoiners',
    'Changed group' => 'administrator/index.php?option=com_ra_members&task=reports.changedGroup',
    'Volunteers' => 'administrator/index.php?option=com_ra_members&task=reports.generalReport&mode=V',
    'Affiliate Members' => 'administrator/index.php?option=com_ra_members&task=reports.generalReport&mode=A',
    'Lapsed members' => 'administrator/index.php?option=com_ra_members&task=reports.lapsedMembers',
    'Histogram of values' => 'administrator/index.php?option=com_ra_members&task=reports.histogramMenu',
    'Members with duplicate names' => 'administrator/index.php?option=com_ra_members&task=reports.duplicateNames',
    'Members joined Area, by month' => 'administrator/index.php?option=com_ra_members&task=reports.analyseJoinedArea',
    'Members joined Group, by month' => 'administrator/index.php?option=com_ra_members&task=reports.analyseJoinedGroup',
    'Members lapsing, by month' => 'administrator/index.php?option=com_ra_members&task=reports.analyseLapsing',
    'Export members' => 'administrator/index.php?option=com_ra_members&task=reports.exportMembers',
];
//if ($code !== 'N') {
//    $reports[] = 'Export members' => 'administrator/index.php?option=com_ra_members&task=reports.exportMembers';
//}
$joint_reports = [
    'All Joint members' => 'administrator/index.php?option=com_ra_members&task=reports.jointMembers&scope=G',
    'Shared Email' => 'administrator/index.php?option=com_ra_members&task=reports.sharedEmail&scope=G',
    'Shared Address' => 'administrator/index.php?option=com_ra_members&task=reports.sharedAddress&scope=G',
];
$address_labels = [
    'Address labels - members without email' => 'administrator/index.php?option=com_ra_members&task=reports.addressLabels&scope=G&mode=1',
    'Address labels - all members' => 'administrator/index.php?option=com_ra_members&task=reports.addressLabels&scope=G&mode=2',
];

$systemReports = array();

if ($this->toolsHelper->isSuperuser()) {
    $systemReports = $admin_reports;
}

if (($this->toolsHelper->isSuperuser()) || ($code == 'N')) {
    $systemReports = array_merge($systemReports, $reports);
}

// Whether or not to show area-level reports is a configuration
$areaReports = array();
$show_area_reports = $this->params->get('show_area_reports', 0);

if ($show_area_reports == '1') {
    foreach ($reports as $caption => $task) {
        $areaReports[$caption] = $task . '&scope=A';
    }
    $areaReports['Members by Group'] = 'administrator/index.php?option=com_ra_members&task=reports.membersByGroup&scope=A';
}

$groupReports = array();

if ($code !== 'N') {
    foreach ($reports as $caption => $task) {
        $groupReports[$caption] = $task . '&scope=G';
    }
}
?>
<form action="<?php echo JRoute::_('index.php?option=com_ra_tools&view=reports'); ?>" method="post" name="reportsForm" id="reportsForm">
    <div id="j-main-container" class="span10">
        <div class="clearfix"> </div>
        <?php
        echo '<div class="dashboard-grid">';
        echo $this->toolsHelper->buildDashboardReportBlock('Global reports', $systemReports);
        if ($show_area_reports == '1') {
            echo $this->toolsHelper->buildDashboardReportBlock('Area reports', $areaReports);
        }
        echo $this->toolsHelper->buildDashboardReportBlock($group_report_heading, $groupReports);
        echo $this->toolsHelper->buildDashboardReportBlock('Joint members', $joint_reports);
        echo $this->toolsHelper->buildDashboardReportBlock('Address labels', $address_labels);
        echo '</div>';
        echo $this->toolsHelper->backButton($back);
        ?>
        <input type="hidden" name="task" value="" />
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</div>
</form>
