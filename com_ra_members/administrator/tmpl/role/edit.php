<?php
/**
 * 04/12/26 CB created for a single role type in #__ra_roles
 * 06/12/26 CB show allow_multiple
 */
// No direct access
defined('_JEXEC') or die;

use \Joomla\CMS\HTML\HTMLHelper;
use \Joomla\CMS\Router\Route;

$wa = $this->document->getWebAssetManager();
$wa->useScript('keepalive')
        ->useScript('form.validate');
?>

<form
    action="<?php echo Route::_('index.php?option=com_ra_members&view=role&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post" name="adminForm" id="role-form" class="form-validate form-horizontal">

    <div class="row-fluid">
        <div class="col-md-12 form-horizontal">
            <fieldset class="adminform">
                <?php
                echo $this->form->renderField('role');
                echo $this->form->renderField('allow_multiple');
                echo $this->form->renderField('state');
                echo $this->form->renderField('id');
                ?>
            </fieldset>
        </div>
    </div>

    <input type="hidden" name="task" value=""/>
    <?php echo HTMLHelper::_('form.token'); ?>

</form>
