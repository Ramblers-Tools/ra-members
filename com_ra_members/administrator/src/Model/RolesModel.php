<?php

/**
 * 04/12/26 CB created for the list of role types in #__ra_roles
 * 05/12/26 CB ordered by seq, drag-and-drop
 */

namespace Ramblers\Component\Ra_members\Administrator\Model;

// No direct access.
defined('_JEXEC') or die;

use \Joomla\CMS\MVC\Model\ListModel;
use \Joomla\CMS\Factory;
use \Joomla\Database\DatabaseInterface;

/**
 * Methods supporting a list of role types.
 */
class RolesModel extends ListModel {

    /**
     * Constructor.
     *
     * @param   array  $config  An optional associative array of configuration settings.
     */
    public function __construct($config = array()) {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = array(
                'id', 'a.id',
                'seq', 'a.seq',
                'role', 'a.role',
                'state', 'a.state',
                'member_count',
            );
        }

        parent::__construct($config);
    }

    /**
     * Method to auto-populate the model state.
     *
     * @param   string  $ordering   Elements order
     * @param   string  $direction  Order direction
     *
     * @return void
     */
    protected function populateState($ordering = 'a.seq', $direction = 'ASC') {
        parent::populateState($ordering, $direction);
    }

    /**
     * Method to get a store id based on model configuration state.
     *
     * @param   string  $id  A prefix for the store id.
     *
     * @return  string A store id.
     */
    protected function getStoreId($id = '') {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.state');

        return parent::getStoreId($id);
    }

    /**
     * Build an SQL query to load the list data.
     *
     * @return  \Joomla\Database\DatabaseQuery
     */
    protected function getListQuery() {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);

        // Count of members holding each role
        $count = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__ra_member_roles', 'mr'))
                ->where($db->quoteName('mr.role_id') . ' = ' . $db->quoteName('a.id'));

        $query->select($this->getState('list.select', 'a.id, a.role, a.state, a.seq, a.created, a.modified'))
                ->select('(' . $count . ') AS member_count')
                ->from($db->quoteName('#__ra_roles', 'a'));

        // Filter by published state
        $state = (string) $this->getState('filter.state');
        if (is_numeric($state)) {
            $query->where($db->quoteName('a.state') . ' = ' . (int) $state);
        }

        // Filter by search in role
        $search = $this->getState('filter.search');
        if (!empty($search)) {
            if (stripos($search, 'id:') === 0) {
                $query->where($db->quoteName('a.id') . ' = ' . (int) substr($search, 3));
            } else {
                $query->where($db->quoteName('a.role') . ' LIKE ' . $db->quote('%' . $db->escape($search, true) . '%'));
            }
        }

        // Add the list ordering clause.
        $orderCol = $this->state->get('list.ordering', 'a.seq');
        $orderDirn = $this->state->get('list.direction', 'ASC');
        $query->order($db->escape($orderCol . ' ' . $orderDirn));

        return $query;
    }

}
