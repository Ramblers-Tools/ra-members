<?php
/**
 * @version    CVS: 1.0.3
 * @package    com_ra_members
 * @author     Charlie Bigley <charlie@bigley.me.uk>
 * @copyright  2026 Charlie Bigley
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

use \Joomla\CMS\HTML\HTMLHelper;
use \Joomla\CMS\Factory;
use \Joomla\CMS\Uri\Uri;
use \Joomla\CMS\Router\Route;
use \Joomla\CMS\Layout\LayoutHelper;
use \Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;

HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('behavior.multiselect');

// Import CSS
$wa = $this->document->getWebAssetManager();
$wa->registerAndUseStyle('ramblers', 'com_ra_tools/ramblers.css');

$user = Factory::getApplication()->getIdentity();
$userId = $user->get('id');
$listOrder = $this->state->get('list.ordering');
$listDirn = $this->state->get('list.direction');
$canOrder = $user->authorise('core.edit.state', 'com_ra_members');

if (!empty($saveOrder)) {
    $saveOrderingUrl = 'index.php?option=com_ra_members&task=member_roles.saveOrderAjax&tmpl=component&' . Session::getFormToken() . '=1';
    HTMLHelper::_('draggablelist.draggable');
}
?>

<form action="<?php echo Route::_('index.php?option=com_ra_members&view=member_roles'); ?>" method="post"
      name="adminForm" id="adminForm">
    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">
                <?php echo LayoutHelper::render('joomla.searchtools.default', array('view' => $this)); ?>

                <div class="clearfix"></div>
                <table class="table table-striped" id="memberRoleList">
                    <thead>
                        <tr>
                            <th class="w-1 text-center">
                                <input type="checkbox" autocomplete="off" class="form-check-input" name="checkall-toggle" value=""
                                       title="<?php echo Text::_('JGLOBAL_CHECK_ALL'); ?>" onclick="Joomla.checkAll(this)"/>
                            </th>
                            <th scope="col" class="w-1 text-center">
                                <?php echo HTMLHelper::_('searchtools.sort', 'Status', 'a.state', $listDirn, $listOrder); ?>
                            </th>
                            <th class='left'>
                                <?php echo HTMLHelper::_('searchtools.sort', 'Group', 'a.organisation_code', $listDirn, $listOrder); ?>
                            </th>
                            <th class='left'>
                                <?php echo HTMLHelper::_('searchtools.sort', 'Preferred Name', 'p.preferred_name', $listDirn, $listOrder); ?>
                            </th>
                            <th class='left'>
                                <?php echo HTMLHelper::_('searchtools.sort', 'Membership No', 'p.membershipNo', $listDirn, $listOrder); ?>
                            </th>
                            <th class='left'>
                                <?php echo HTMLHelper::_('searchtools.sort', 'Home Group', 'p.home_group', $listDirn, $listOrder); ?>
                            </th>
                            <th class='left'>
                                <?php echo HTMLHelper::_('searchtools.sort', 'Role', 'r.role', $listDirn, $listOrder); ?>
                            </th>
                            <th class='left'>
                                <?php echo HTMLHelper::_('searchtools.sort', 'Member id', 'a.member_id', $listDirn, $listOrder); ?>
                            </th>
                            <th scope="col" class="w-3 d-none d-lg-table-cell" >

                                <?php echo HTMLHelper::_('searchtools.sort', 'ID', 'a.id', $listDirn, $listOrder); ?>					</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr>
                            <td colspan="<?php echo isset($this->items[0]) ? count(get_object_vars($this->items[0])) : 10; ?>">
                                <?php echo $this->pagination->getListFooter(); ?>
                            </td>
                        </tr>
                    </tfoot>
                    <tbody <?php if (!empty($saveOrder)) : ?> class="js-draggable" data-url="<?php echo $saveOrderingUrl; ?>" data-direction="<?php echo strtolower($listDirn); ?>" <?php endif; ?>>
                        <?php
                        // If the JSON feed is the primary source of data, roles cannot be changed manually
                        $feedEnabled = (int) \Joomla\CMS\Component\ComponentHelper::getParams('com_ra_members')->get('enable_json_feed', 1) === 1;
                        foreach ($this->items as $i => $item) :
                            $ordering = ($listOrder == 'a.ordering');
                            $canCreate = $user->authorise('core.create', 'com_ra_members');
                            $canEdit = !$feedEnabled && $user->authorise('core.edit', 'com_ra_members');
                            $canCheckin = $user->authorise('core.manage', 'com_ra_members');
                            $canChange = !$feedEnabled && $user->authorise('core.edit.state', 'com_ra_members');
                            ?>
                            <tr class="row<?php echo $i % 2; ?>" data-draggable-group='1' data-transition>
                                <td class="text-center">
                                    <?php echo HTMLHelper::_('grid.id', $i, $item->id); ?>
                                </td>
                                <td class="text-center">
                                    <?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'member_roles.', $canChange); ?>
                                </td>


                                <td>
                                    <?php if (isset($item->checked_out) && $item->checked_out && ($canEdit || $canChange)) : ?>
                                        <?php echo HTMLHelper::_('jgrid.checkedout', $i, $item->uEditor, $item->checked_out_time, 'member_roles.', $canCheckin); ?>
                                    <?php endif; ?>

                                    <?php
                                    // Highlight a role held in a group other than the member's home group
                                    $code = htmlspecialchars((string) $item->organisation_code, ENT_QUOTES, 'UTF-8');
                                    $home_group = trim((string) $item->home_group);
                                    if ($home_group !== '' && strcasecmp(trim((string) $item->organisation_code), $home_group) !== 0) {
                                        echo '<span class="text-danger">' . $code . '</span></td>';
                                    } else {
                                        echo $code . '</td>';
                                    }
                                    echo '<td>' . $item->preferred_name . '</td>';    
                                    echo '<td>' . $item->membershipNo . '</td>';
                                    echo '<td>' . htmlspecialchars((string) $item->home_group, ENT_QUOTES, 'UTF-8') . '</td>';
                                    
                                    echo '<td>' . htmlspecialchars((string) $item->role_name, ENT_QUOTES, 'UTF-8') . '</td>';
                                    if ($canEdit) {
                                        $target = 'administrator/index.php?option=com_ra_members&task=member_role.edit&id=' . (int) $item->id;
                                        echo '<td>' . $this->toolsHelper->buildLink($target, $item->member_id) . '</td>';
                                    } else {
                                        echo '<td>' . $item->member_id . '</td>';
                                    }
                                    ?>

                                <td class="d-none d-lg-table-cell">
                                    <?php echo $item->id; ?>

                                </td>


                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <input type="hidden" name="task" value=""/>
                <input type="hidden" name="boxchecked" value="0"/>
                <input type="hidden" name="list[fullorder]" value="<?php echo $listOrder; ?> <?php echo $listDirn; ?>"/>
                <?php echo HTMLHelper::_('form.token'); ?>
            </div>
        </div>
    </div>
</form>
