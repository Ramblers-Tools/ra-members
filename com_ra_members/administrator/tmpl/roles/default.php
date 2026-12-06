<?php
/**
 * 04/12/26 CB created for the list of role types in #__ra_roles
 * 05/12/26 CB drag-and-drop ordering by seq
 */
// No direct access
defined('_JEXEC') or die;

use \Joomla\CMS\HTML\HTMLHelper;
use \Joomla\CMS\Factory;
use \Joomla\CMS\Router\Route;
use \Joomla\CMS\Layout\LayoutHelper;
use \Joomla\CMS\Session\Session;

HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('behavior.multiselect');

$wa = $this->document->getWebAssetManager();
$wa->registerAndUseStyle('ramblers', 'com_ra_tools/ramblers.css');

$user = Factory::getApplication()->getIdentity();
$listOrder = $this->state->get('list.ordering');
$listDirn = $this->state->get('list.direction');
$canEdit = $user->authorise('core.edit', 'com_ra_members');
$canChange = $user->authorise('core.edit.state', 'com_ra_members');

// Drag-and-drop is available when the list is sorted by sequence
$saveOrder = ($listOrder === 'a.seq');
if ($saveOrder && !empty($this->items)) {
    $saveOrderingUrl = 'index.php?option=com_ra_members&task=roles.saveOrderAjax&tmpl=component&' . Session::getFormToken() . '=1';
    HTMLHelper::_('draggablelist.draggable');
}
?>

<form action="<?php echo Route::_('index.php?option=com_ra_members&view=roles'); ?>" method="post"
      name="adminForm" id="adminForm">
    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">
                <?php echo LayoutHelper::render('joomla.searchtools.default', array('view' => $this)); ?>

                <div class="clearfix"></div>
                <table class="table table-striped" id="roleList">
                    <thead>
                        <tr>
                            <th scope="col" class="w-1 text-center d-none d-md-table-cell">
                                <?php echo HTMLHelper::_('searchtools.sort', '', 'a.seq', $listDirn, $listOrder, null, 'asc', 'Sequence', 'icon-sort'); ?>
                            </th>
                            <th class="w-1 text-center">
                                <input type="checkbox" autocomplete="off" class="form-check-input" name="checkall-toggle" value=""
                                       title="Check all" onclick="Joomla.checkAll(this)"/>
                            </th>
                            <th class="w-1 text-center">
                                <?php echo HTMLHelper::_('searchtools.sort', 'Status', 'a.state', $listDirn, $listOrder); ?>
                            </th>
                            <th class="left">
                                <?php echo HTMLHelper::_('searchtools.sort', 'Role', 'a.role', $listDirn, $listOrder); ?>
                            </th>
                            <th class="left">
                                <?php echo HTMLHelper::_('searchtools.sort', 'Members', 'member_count', $listDirn, $listOrder); ?>
                            </th>
                            <th scope="col" class="w-3 d-none d-lg-table-cell">
                                <?php echo HTMLHelper::_('searchtools.sort', 'ID', 'a.id', $listDirn, $listOrder); ?>
                            </th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr>
                            <td colspan="6">
                                <?php echo $this->pagination->getListFooter(); ?>
                            </td>
                        </tr>
                    </tfoot>
                    <tbody<?php if ($saveOrder) : ?> class="js-draggable" data-url="<?php echo $saveOrderingUrl; ?>" data-direction="<?php echo strtolower($listDirn); ?>" data-nested="true"<?php endif; ?>>
                        <?php foreach ($this->items as $i => $item) : ?>
                            <tr class="row<?php echo $i % 2; ?>" data-draggable-group="0">
                                <td class="text-center d-none d-md-table-cell">
                                    <?php
                                    $iconClass = '';
                                    if (!$canChange) {
                                        $iconClass = ' inactive';
                                    } elseif (!$saveOrder) {
                                        $iconClass = ' inactive" title="Sort by sequence to enable drag-and-drop';
                                    }
                                    ?>
                                    <span class="sortable-handler<?php echo $iconClass; ?>">
                                        <span class="icon-ellipsis-v" aria-hidden="true"></span>
                                    </span>
                                    <?php if ($canChange && $saveOrder) : ?>
                                        <input type="text" name="order[]" size="5" value="<?php echo (int) $item->seq; ?>" class="width-20 text-area-order hidden">
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo HTMLHelper::_('grid.id', $i, $item->id); ?>
                                </td>
                                <td class="text-center">
                                    <?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'roles.', $canChange); ?>
                                </td>
                                <td>
                                    <?php
                                    $role = htmlspecialchars((string) $item->role, ENT_QUOTES, 'UTF-8');
                                    if ($canEdit) {
                                        echo '<a href="' . Route::_('index.php?option=com_ra_members&task=role.edit&id=' . (int) $item->id) . '">' . $role . '</a>';
                                    } else {
                                        echo $role;
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php echo (int) $item->member_count; ?>
                                </td>
                                <td class="d-none d-lg-table-cell">
                                    <?php echo (int) $item->id; ?>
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
