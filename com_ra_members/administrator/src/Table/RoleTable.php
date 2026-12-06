<?php

/**
 * 04/12/26 CB created for the role types in #__ra_roles
 * 05/12/26 CB seq used as the ordering column for drag-and-drop
 */

namespace Ramblers\Component\Ra_members\Administrator\Table;

// No direct access
defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\Table\Table as Table;
use \Joomla\Database\DatabaseDriver;
use \Joomla\Database\DatabaseInterface;

/**
 * Role table: the list of roles a member can hold
 */
class RoleTable extends Table {

    /**
     * Indicates that columns fully support the NULL value in the database
     *
     * @var    boolean
     */
    protected $_supportNullValue = true;

    /**
     * Constructor
     *
     * @param   DatabaseDriver  $db  A database connector object
     */
    public function __construct(DatabaseDriver $db) {
        $this->typeAlias = 'com_ra_members.role';
        parent::__construct('#__ra_roles', 'id', $db);
        $this->setColumnAlias('published', 'state');
        // Joomla's standard ordering (saveorder, draggable list) uses seq
        $this->setColumnAlias('ordering', 'seq');
    }

    /**
     * Overloaded bind function
     *
     * @param   array  $array   Named array
     * @param   mixed  $ignore  Optional array or list of parameters to ignore
     *
     * @return  boolean  True on success.
     */
    public function bind($array, $ignore = '') {
        if (empty($array['id'])) {
            $array['created'] = Factory::getDate()->toSql();
            $array['created_by'] = Factory::getApplication()->getIdentity()->id;
        }

        return parent::bind($array, $ignore);
    }

    /**
     * The role must be present and not duplicate another role
     *
     * @return bool
     */
    public function check() {
        $this->role = trim((string) $this->role);

        if ($this->role === '') {
            $this->setError('The role must not be blank');
            return false;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__ra_roles'))
                ->where('LOWER(' . $db->quoteName('role') . ') = ' . $db->quote(strtolower($this->role)))
                ->where($db->quoteName('id') . ' <> ' . (int) $this->id);

        if ((int) $db->setQuery($query)->loadResult() > 0) {
            $this->setError('Role ' . $this->role . ' already exists');
            return false;
        }

        return parent::check();
    }

    /**
     * Method to store a row in the database from the Table instance properties.
     *
     * @param   boolean  $updateNulls  True to update fields even if they are null.
     *
     * @return  boolean  True on success.
     */
    public function store($updateNulls = true) {
        // A new role goes to the end of the sequence
        if (empty($this->id) && empty($this->seq)) {
            $this->seq = $this->getNextOrder();
        }
        if ($this->id > 0) {
            $this->modified_by = Factory::getApplication()->getIdentity()->id;
            $this->modified = Factory::getDate()->toSql();
        }

        return parent::store($updateNulls);
    }

    /**
     * A role that is still held by a member cannot be deleted; unpublish it instead
     *
     * @param   mixed  $pk  Primary key value to delete. Optional
     *
     * @return bool
     */
    public function delete($pk = null) {
        $id = (int) ($pk ?? $this->id);
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__ra_member_roles'))
                ->where($db->quoteName('role_id') . ' = ' . $id);
        $count = (int) $db->setQuery($query)->loadResult();

        if ($count > 0) {
            $this->setError('Role ' . $id . ' is held by ' . $count . ' member(s) and cannot be deleted; unpublish it instead');
            return false;
        }

        return parent::delete($pk);
    }

}
