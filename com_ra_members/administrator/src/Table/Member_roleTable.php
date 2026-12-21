<?php

/**
 * 04/12/26 CB renamed from RoleTable, now stores #__ra_member_roles
 * 05/12/26 CB check prevents duplicate member / organisation / role
 * 06/12/26 CB a role without allow_multiple may be held by only one member in each group
 */

namespace Ramblers\Component\Ra_members\Administrator\Table;

// No direct access
defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\Table\Table as Table;
use \Joomla\CMS\Versioning\VersionableTableInterface;
use \Joomla\Database\DatabaseDriver;
use \Joomla\Database\DatabaseInterface;

/**
 * Member role table: one row for each role a member holds in an organisation
 *
 * @since 1.0.0
 */
class Member_roleTable extends Table implements VersionableTableInterface {

    /**
     * Indicates that columns fully support the NULL value in the database
     *
     * @var    boolean
     * @since  4.0.0
     */
    protected $_supportNullValue = true;

    /**
     * Constructor
     *
     * @param   DatabaseDriver  $db  A database connector object
     */
    public function __construct(DatabaseDriver $db) {
        $this->typeAlias = 'com_ra_members.member_role';
        parent::__construct('#__ra_member_roles', 'id', $db);
        $this->setColumnAlias('published', 'state');
    }

    /**
     * Get the type alias for the history table
     *
     * @return  string  The alias as described above
     */
    public function getTypeAlias() {
        return $this->typeAlias;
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

        // Ensure group code is upper case
        if (isset($array['organisation_code'])) {
            $array['organisation_code'] = strtoupper(trim((string) $array['organisation_code']));
        }

        return parent::bind($array, $ignore);
    }

    /**
     * Overloaded check function
     *
     * @return bool
     */
    public function check() {
        if ((int) $this->member_id <= 0) {
            $this->setError('A member must be specified');
            return false;
        }
        if ((int) $this->role_id <= 0 && trim((string) $this->role) === '') {
            $this->setError('A role must be specified');
            return false;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $code = strtoupper(trim((string) $this->organisation_code));

        // A member may hold a given role only once in a group
        $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__ra_member_roles'))
                ->where($db->quoteName('member_id') . ' = ' . (int) $this->member_id)
                ->where($db->quoteName('organisation_code') . ' = ' . $db->quote($code))
                ->where($db->quoteName('id') . ' <> ' . (int) $this->id);
        if ((int) $this->role_id > 0) {
            $query->where($db->quoteName('role_id') . ' = ' . (int) $this->role_id);
        } else {
            // Role held only as text (from the feed)
            $query->where('LOWER(' . $db->quoteName('role') . ') = ' . $db->quote(strtolower(trim((string) $this->role))));
        }
        if ((int) $db->setQuery($query)->loadResult() > 0) {
            $this->setError('This member already holds this role in ' . $code);
            return false;
        }

        // Unless the role allows multiple holders (e.g. Walk leader), only one
        // member may hold it in each group (e.g. Chair). Other groups are not affected.
        if ((int) $this->role_id > 0) {
            $role = $db->setQuery(
                            $db->getQuery(true)
                                    ->select($db->quoteName(['role', 'allow_multiple']))
                                    ->from($db->quoteName('#__ra_roles'))
                                    ->where($db->quoteName('id') . ' = ' . (int) $this->role_id)
                    )->loadObject();
            if ($role && (int) $role->allow_multiple !== 1) {
                $holder = $db->setQuery(
                                $db->getQuery(true)
                                        ->select('COALESCE(' . $db->quoteName('p.preferred_name') . ', ' . $db->quote('another member') . ')')
                                        ->from($db->quoteName('#__ra_member_roles', 'a'))
                                        ->join('LEFT', $db->quoteName('#__ra_profiles', 'p') . ' ON ' . $db->quoteName('p.member_id') . ' = ' . $db->quoteName('a.member_id'))
                                        ->where($db->quoteName('a.role_id') . ' = ' . (int) $this->role_id)
                                        ->where($db->quoteName('a.organisation_code') . ' = ' . $db->quote($code))
                                        ->where($db->quoteName('a.member_id') . ' <> ' . (int) $this->member_id)
                                        ->where($db->quoteName('a.id') . ' <> ' . (int) $this->id),
                                0, 1
                        )->loadResult();
                if ($holder !== null) {
                    $this->setError($role->role . ' in ' . $code . ' is already held by ' . $holder);
                    return false;
                }
            }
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
        if ($this->id > 0) {
            $this->modified_by = Factory::getApplication()->getIdentity()->id;
            $this->modified = Factory::getDate()->toSql();
        }

        return parent::store($updateNulls);
    }

}
