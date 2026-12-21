<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsTable;

$wa = $this->document->getWebAssetManager();
$wa->useScript('keepalive')
        ->useScript('form.validate');
HTMLHelper::_('bootstrap.tooltip');
// Import CSS
$wa = Factory::getApplication()->getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('ramblers', 'com_ra_tools/ramblers.css');
?>

<form
    action="<?php echo Route::_('index.php?option=com_ra_members&view=organisation&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post" enctype="multipart/form-data" name="adminForm" id="adminForm" class="form-validate form-horizontal">

    <?php
    // Member_roleController returns with tab=roles after editing or deleting a role
    $activeTab = (Factory::getApplication()->getInput()->getCmd('tab', '') === 'roles') ? 'roles' : 'organisation';
    echo HTMLHelper::_('uitab.startTabSet', 'myTab', ['active' => $activeTab]);
    ?>

    <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'organisation', Text::_('Organisation', true)); ?>
    <div class="row-fluid">
        <div class="col-md-12 form-horizontal">
            <fieldset class="adminform">
                <?php
                echo $this->form->renderField('nation_id');
                echo $this->form->renderField('code');
                echo $this->form->renderField('name');
                echo $this->form->renderField('details');

                echo $this->form->renderField('website');
                echo $this->form->renderField('co_url');

                if ($this->item->record_type === 'A') {
                    echo $this->form->renderField('cluster');
                }

                echo $this->form->renderField('latitude');
                echo $this->form->renderField('longitude');
                echo $this->form->renderField('mailman_active');
                ?>
            </fieldset>
        </div>
    </div>
    <?php
    echo HTMLHelper::_('uitab.endTab');
    echo HTMLHelper::_('uitab.addTab', 'myTab', 'notes', Text::_('Notes', true));
    echo $this->form->renderField('notes');
    echo HTMLHelper::_('uitab.endTab');
    echo HTMLHelper::_('uitab.addTab', 'myTab', 'email_header', Text::_('Email Header', true));
    ?>
    <div class="row-fluid">
        <div class="col-md-12 form-horizontal">
            <fieldset class="adminform">
                <?php if ($this->form->getField('email_header')) : ?>
                    <?php echo $this->form->renderField('email_header'); ?>
                <?php endif; ?>
                <?php echo $this->form->renderField('logo'); ?>
                <?php if ($this->form->getField('logo_align')) : ?>
                    <?php echo $this->form->renderField('logo_align'); ?>
                <?php endif; ?>
                <?php if ($this->form->getField('colour_header')) : ?>
                    <?php echo $this->form->renderField('colour_header'); ?>
                <?php endif; ?>
                <?php if ($this->form->getField('colour_body')) : ?>
                    <?php echo $this->form->renderField('colour_body'); ?>
                <?php endif; ?>
                <?php if ($this->form->getField('colour_footer')) : ?>
                    <?php echo $this->form->renderField('colour_footer'); ?>
                <?php endif; ?>
            </fieldset>
        </div>
    </div>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>

    <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'welcome_letter', Text::_('Welcome Letter', true)); ?>
    <div class="row-fluid">
        <div class="col-md-12 form-horizontal">
            <fieldset class="adminform">
                <?php if ($this->form->getField('welcome_letter')) : ?>
                    <?php echo $this->form->renderField('welcome_letter'); ?>
                <?php endif; ?>
            </fieldset>
        </div>
    </div>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>

    <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'reminder_letter', Text::_('Reminder Letter', true)); ?>
    <div class="row-fluid">
        <div class="col-md-12 form-horizontal">
            <fieldset class="adminform">
                <?php if ($this->form->getField('reminder_letter')) : ?>
                    <?php echo $this->form->renderField('reminder_letter'); ?>
                <?php endif; ?>
            </fieldset>
        </div>
    </div>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>
    <?php
    echo HTMLHelper::_('uitab.addTab', 'myTab', 'roles', Text::_('Roles', true));

    if ((int) $this->item->id > 0) {
        // No Add Role button: it cannot be implemented unless a mechanism is provided to allow selection of member.
        // Edit and delete return to this tab (see Member_roleController)
        // If the JSON feed is the primary source of data, roles cannot be edited or deleted manually
        $feedEnabled = (int) \Joomla\CMS\Component\ComponentHelper::getParams('com_ra_members')->get('enable_json_feed', 1) === 1;
        $return_org = '&return_org=' . (int) $this->item->id;
        $target_edit = 'administrator/index.php?option=com_ra_members&task=member_role.edit' . $return_org . '&id=';
        $db = Factory::getContainer()->get('DatabaseDriver');
        $sql = 'SELECT r.id, r.state, COALESCE(rt.role, r.role) AS role, COALESCE(r.modified, r.created) AS last_updated, ';
        $sql .= 'p.preferred_name, p.home_group ';
        $sql .= 'FROM #__ra_member_roles AS r ';
        $sql .= 'LEFT JOIN #__ra_roles AS rt ON rt.id = r.role_id ';
        $sql .= 'LEFT JOIN #__ra_profiles AS p ON p.member_id = r.member_id ';
        $sql .= 'WHERE r.organisation_code = ' . $db->quote($this->item->code) . ' ';
        $sql .= 'ORDER BY role, p.preferred_name';
        $rows = $this->toolsHelper->getRows($sql);
        if ($rows) {
            $table = new ToolsTable;
            $table->add_header('Role,Member,Home group,Status,Last updated' . ($feedEnabled ? '' : ',Action'));

            foreach ($rows as $row) {
                $role_text = htmlspecialchars((string) $row->role, ENT_QUOTES, 'UTF-8');
                $table->add_item($feedEnabled ? $role_text : $this->toolsHelper->buildLink($target_edit . (int) $row->id, $role_text));
                $table->add_item(htmlspecialchars((string) $row->preferred_name, ENT_QUOTES, 'UTF-8'));
                // Highlight a member whose home group is not this organisation
                $home_group = trim((string) $row->home_group);
                $home_group_text = htmlspecialchars($home_group, ENT_QUOTES, 'UTF-8');
                if ($home_group !== '' && strcasecmp($home_group, (string) $this->item->code) !== 0) {
                    $home_group_text = '<span class="text-danger">' . $home_group_text . '</span>';
                }
                $table->add_item($home_group_text);
                $table->add_item(((int) $row->state === 1) ? 'Published' : 'Unpublished');
                $table->add_item(HTMLHelper::_('date', $row->last_updated, 'd M y'));
                // This tab is inside the organisation's adminForm, so the button submits that form
                if (!$feedEnabled) {
                    $table->add_item($this->toolsHelper->buildTaskButton('com_ra_members', 'member_role.deleteRole', 'Delete',
                            ['id' => (int) $row->id, 'callback' => 'organisation', 'callback_id' => (int) $this->item->id],
                            'red', 'adminForm'));
                }
                $table->generate_line();
            }
            $table->generate_table();
        } else {
            echo 'No roles found<br>';
        }
        if ($feedEnabled) {
            echo '<p>Roles are maintained from the JSON feed</p>';
        }
    } else {
        echo 'No roles until the organisation has been saved<br>';
    }

    echo HTMLHelper::_('uitab.endTab');
    ?>
    <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'publishing', Text::_('Publishing', true)); ?>
    <div class="row-fluid">
        <div class="col-md-12 form-horizontal">
            <fieldset class="adminform">
                <?php echo $this->form->renderField('id'); ?>
                <?php echo $this->form->renderField('state'); ?>
                <?php echo $this->form->renderField('created'); ?>
                <?php echo $this->form->renderField('created_by'); ?>
                <?php echo $this->form->renderField('modified'); ?>
                <?php echo $this->form->renderField('modified_by'); ?>
                <?php echo $this->form->renderField('last_updated'); ?>
            </fieldset>
        </div>
    </div>
    <?php echo HTMLHelper::_('uitab.endTab'); ?>

    <?php echo HTMLHelper::_('uitab.endTabSet'); ?>

    <input type="hidden" name="task" value=""/>
    <?php echo HTMLHelper::_('form.token'); ?>

</form>