<?php
/**
 * 04/12/26 CB renamed from role; role chosen from #__ra_roles
 * 05/12/26 CB tabs Role and Publishing, return_org and return_member passed through
 */
// No direct access
defined('_JEXEC') or die;

use \Joomla\CMS\HTML\HTMLHelper;
use \Joomla\CMS\Router\Route;

$wa = $this->document->getWebAssetManager();
$wa->useScript('keepalive')
        ->useScript('form.validate');
HTMLHelper::_('bootstrap.tooltip');
?>

<form
    action="<?php echo Route::_('index.php?option=com_ra_members&view=member_role&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post" enctype="multipart/form-data" name="adminForm" id="member-role-form" class="form-validate form-horizontal">

    <?php echo HTMLHelper::_('uitab.startTabSet', 'myTab', ['active' => 'role', 'recall' => true, 'breakpoint' => 768]); ?>

    <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'role', 'Role'); ?>
    <div class="row-fluid">
        <div class="col-md-12 form-horizontal">
            <fieldset class="adminform">
                <?php
                echo $this->form->renderField('organisation_code');
                echo $this->form->renderField('member_id');
                echo $this->form->renderField('member_name');
                echo $this->form->renderField('role_id');
                ?>
            </fieldset>
        </div>
    </div>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>

    <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'publishing', 'Publishing'); ?>
    <div class="row-fluid">
        <div class="col-md-12 form-horizontal">
            <fieldset class="adminform">
                <?php
                echo $this->form->renderField('state');
                echo $this->form->renderField('created');
                echo $this->form->renderField('created_by');
                echo $this->form->renderField('modified');
                echo $this->form->renderField('modified_by');
                ?>
            </fieldset>
        </div>
    </div>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>

    <?php echo HTMLHelper::_('uitab.endTabSet'); ?>

    <input type="hidden" name="jform[id]" value="<?php echo isset($this->item->id) ? (int) $this->item->id : 0; ?>" />

    <input type="hidden" name="return_org" value="<?php echo (int) \Joomla\CMS\Factory::getApplication()->getInput()->getInt('return_org', 0); ?>" />
    <input type="hidden" name="return_member" value="<?php echo (int) \Joomla\CMS\Factory::getApplication()->getInput()->getInt('return_member', 0); ?>" />
    <input type="hidden" name="task" value=""/>
    <?php echo HTMLHelper::_('form.token'); ?>

</form>
