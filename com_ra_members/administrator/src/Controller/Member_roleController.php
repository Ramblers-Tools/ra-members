<?php

/**
 * 22/06/26 CB delete function
 * 30/11/26 CB replace getDbo - Joomla 6 compatibility
 * 04/12/26 CB renamed from RoleController; in Add mode, return to view Member
 * 05/12/26 CB return to view Organisation or Member if invoked from there; deleteRole and toggleState by POST with token
 * 07/12/26 CB no add, edit, change of status or delete if the JSON feed is enabled
 */

namespace Ramblers\Component\Ra_members\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Versioning\VersionableControllerTrait;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use \Joomla\Database\DatabaseInterface;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;

/**
 * Member role controller class.
 *
 * @since  1.0.0
 */
class Member_roleController extends FormController {

    use VersionableControllerTrait;

    protected $app;
    protected $db;
    protected $toolsHelper;
    protected $view_item = 'member_role';
    protected $view_list = 'member_roles';

    public function __construct(array $config = array(), \Joomla\CMS\MVC\Factory\MVCFactoryInterface $factory = null) {
        parent::__construct($config, $factory);
        $this->db = Factory::getContainer()->get(DatabaseInterface::class);
        $this->toolsHelper = new ToolsHelper;
        $this->app = Factory::getApplication();
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('ramblers', 'com_ra_tools/ramblers.css');
    }

    /**
     * If invoked from the Roles tab of view Organisation, return there afterwards;
     * otherwise, in Add mode, a role is added from view Member, so return there.
     */
    public function cancel($key = null) {
        $memberId = $this->getNewRecordMemberId();
        $orgId = $this->getReturnOrganisationId();
        $memberId = $this->input->getInt('return_member', 0) ?: $memberId;
        $result = parent::cancel($key);

        if ($orgId > 0) {
            $this->setRedirect($this->organisationUrl($orgId));
        } elseif ($memberId > 0) {
            $this->setRedirect($this->memberUrl($memberId));
        }

        return $result;
    }

    /**
     * True if the JSON feed is the primary source of member data (Members option enable_json_feed),
     * in which case roles cannot be added, edited or deleted manually
     */
    public static function feedEnabled(): bool {
        return (int) ComponentHelper::getParams('com_ra_members')->get('enable_json_feed', 1) === 1;
    }

    /**
     * New roles cannot be added manually if the JSON feed is enabled
     */
    protected function allowAdd($data = []) {
        if (self::feedEnabled()) {
            $this->app->enqueueMessage('Roles are maintained from the JSON feed, so cannot be added', 'warning');
            return false;
        }

        return parent::allowAdd($data);
    }

    /**
     * Existing roles cannot be edited manually if the JSON feed is enabled
     */
    protected function allowEdit($data = [], $key = 'id') {
        if (self::feedEnabled()) {
            $this->app->enqueueMessage('Roles are maintained from the JSON feed, so cannot be edited', 'warning');
            return false;
        }

        return parent::allowEdit($data, $key);
    }

    public function save($key = null, $urlVar = null) {
        $memberId = $this->getNewRecordMemberId();
        $orgId = $this->getReturnOrganisationId();
        $memberId = $this->input->getInt('return_member', 0) ?: $memberId;
        $result = parent::save($key, $urlVar);

        if ($result && $orgId > 0) {
            $this->setRedirect($this->organisationUrl($orgId), $this->message, $this->messageType);
        } elseif ($result && $memberId > 0) {
            $this->setRedirect($this->memberUrl($memberId), $this->message, $this->messageType);
        }

        return $result;
    }

    /**
     * Invoked by ToolsHelper::buildTaskButton, so the request is a POST with a form token.
     * Parameters: id of the member role; callback (view to return to) and optionally callback_id
     */
    public function deleteRole() {
        $this->checkToken();

        if (self::feedEnabled()) {
            $this->setMessage('Roles are maintained from the JSON feed, so cannot be deleted', 'warning');
            $this->redirectToCallback($this->app->input->getWord('callback', 'member_roles'), $this->app->input->getInt('callback_id', 0));
            return;
        }

        $id = $this->app->input->getInt('id', 0);
        $callback = $this->app->input->getWord('callback', 'member_roles');
        $callbackId = $this->app->input->getInt('callback_id', 0);
        try {
            $table = $this->getModel()->getTable();

// Load the record into memory and execute the delete
            if ($table->load($id)) {
                if ($table->delete()) {
                    $this->setMessage('Role deleted');
                } else {
                    $this->setMessage('Failed to delete the role', 'error');
                }
            } else {
                $this->setMessage('Role not found', 'warning');
            }
        } catch (\Exception $e) {
// Catch database or syntax exceptions safely
            $this->setMessage($e->getMessage(), 'error');
        }

        $this->redirectToCallback($callback, $callbackId);
    }

    /**
     * Switch a member role between published and unpublished.
     * Invoked by ToolsHelper::buildTaskButton, so the request is a POST with a form token.
     * Parameters: id of the member role; callback (view to return to) and optionally callback_id
     */
    public function toggleState() {
        $this->checkToken();

        $id = $this->app->input->getInt('id', 0);
        $callback = $this->app->input->getWord('callback', 'member_roles');
        $callbackId = $this->app->input->getInt('callback_id', 0);

        if (self::feedEnabled()) {
            $this->setMessage('Roles are maintained from the JSON feed, so their status cannot be changed', 'warning');
        } elseif (!$this->app->getIdentity()->authorise('core.edit.state', 'com_ra_members')) {
            $this->setMessage('You are not permitted to change the status of a role', 'error');
        } else {
            try {
                $table = $this->getModel()->getTable();
                if ($table->load($id)) {
                    $newState = ((int) $table->state === 1) ? 0 : 1;
                    if ($table->publish([$id], $newState, (int) $this->app->getIdentity()->id)) {
                        $this->setMessage('Role ' . ($newState === 1 ? 'published' : 'unpublished'));
                    } else {
                        $this->setMessage('Failed to change the status of the role', 'error');
                    }
                } else {
                    $this->setMessage('Role not found', 'warning');
                }
            } catch (\Exception $e) {
                $this->setMessage($e->getMessage(), 'error');
            }
        }

        $this->redirectToCallback($callback, $callbackId);
    }

    /**
     * Return to the view that invoked deleteRole or toggleState
     */
    private function redirectToCallback(string $callback, int $callbackId): void {
        if ($callback === 'organisation' && $callbackId > 0) {
            $this->setRedirect($this->organisationUrl($callbackId));
        } elseif ($callback === 'member' && $callbackId > 0) {
            $this->setRedirect($this->memberUrl($callbackId));
        } else {
            $this->setRedirect(Route::_('index.php?option=com_ra_members&view=' . $this->view_list, false));
        }
    }

    /**
     * Keep the organisation or member to return to when redirecting to the edit form
     */
    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id') {
        $append = parent::getRedirectToItemAppend($recordId, $urlVar);
        $orgId = $this->getReturnOrganisationId();
        if ($orgId > 0) {
            $append .= '&return_org=' . $orgId;
        }
        $returnMember = $this->input->getInt('return_member', 0);
        if ($returnMember > 0) {
            $append .= '&return_member=' . $returnMember;
        }

        return $append;
    }

    /**
     * Returns the member_id posted with a new record (id zero), otherwise zero.
     */
    private function getNewRecordMemberId(): int {
        $data = $this->input->post->get('jform', [], 'array');

        if ((int) ($data['id'] ?? 0) !== 0) {
            return 0;
        }

        return (int) ($data['member_id'] ?? 0);
    }

    /**
     * Returns the id of the organisation whose Roles tab invoked the form, otherwise zero.
     */
    private function getReturnOrganisationId(): int {
        return $this->input->getInt('return_org', 0);
    }

    private function organisationUrl(int $orgId): string {
        return Route::_('index.php?option=com_ra_members&view=organisation&layout=edit&id=' . $orgId . '&tab=roles', false);
    }

    private function memberUrl(int $memberId): string {
        return Route::_('index.php?option=com_ra_members&view=member&member_id=' . $memberId, false);
    }

}
