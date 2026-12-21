<?php

/*
 * Package Installation script
 * 25/10/26 CB Created from ra-treasurer
 * 30/11/26 CB record original version in preflight; plain links in postflight (buildButton not available here)
 * 30/11/26 CB require pkg_ra_tools 4.4.3 (user plugin without per-user messages, needed for large imports)
 * 21/12/26 Claude postflight: add #__ra_roles.allow_multiple if missing; create a group for each area's
 *          unallocated members (moved from SystemController::createGroups)
 * 21/12/26 Claude fewer messages, as in pkg_ra_tools: one line per extension in the package (installed,
 *          updated from/to, or unchanged); progress messages removed; links built by ToolsHelper
 */
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;

class pkg_ra_membersInstallerScript {

    private const MINIMUM_MAILMAN_VERSION = '5.1.3';
    // com_ra_tools: every Tools class and method used by RA Members exists from 4.0.16
    private const MINIMUM_TOOLS_VERSION = '4.0.16';
    // pkg_ra_tools 4.4.3 brings plg_user_ra_profiles 1.0.16, which no longer queues
    // messages for every user created - needed for large member imports.
    // (com_ra_tools inside that package is still 4.4.2, so check the package itself)
    private const MINIMUM_TOOLS_PACKAGE_VERSION = '4.4.3';

    private bool $reconfigure_message = false;
    /** @var array  name => version of the package and each extension in it, read in preflight */
    private array $versionsBefore = [];

    private function getInstalledVersion(string $element = 'com_ra_members'): ?string {
        $db = Factory::getContainer()->get('DatabaseDriver');
        $query = $db->getQuery(true)
                ->select($db->quoteName('manifest_cache'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('element') . ' = ' . $db->quote($element));
        $db->setQuery($query);

        $manifestCache = $db->loadResult();

        if ($manifestCache === null) {
            return null;
        }

        $manifest = json_decode((string) $manifestCache, true);
        return is_array($manifest) && isset($manifest['version']) ? (string) $manifest['version'] : null;
    }

    private function fail(string $message): bool {
        Factory::getApplication()->enqueueMessage($message, 'error');
        Log::add($message, Log::ERROR, 'jerror');
        return false;
    }

    public function install($parent): bool {
        $this->reconfigure_message = true;
        return true;
    }

    /** A button built by ToolsHelper, or a plain link if it can't be loaded */
    private function button(string $url, string $text, string $colour = ''): string {
        try {
            if (class_exists(ToolsHelper::class)) {
                return (new ToolsHelper())->buildButton($url, $text, 0, $colour);
            }
        } catch (\Throwable $e) {
            // fall through to a plain link
        }

        return '<a href="' . htmlspecialchars(Uri::root(true) . '/' . $url, ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</a>';
    }

    /**
     * The package and each extension it installs, with the version Joomla has recorded for it
     * (null if it isn't installed). Names as in the package manifest: com_ra_members, plg_ra_members.
     *
     * @return  array  name => version|null, the package first
     */
    private function packageVersions($parent): array {
        $versions = ['pkg_ra_members' => $this->extensionVersion('package', '', 'pkg_ra_members')];
        $manifest = method_exists($parent, 'getManifest') ? $parent->getManifest() : null;
        if (!$manifest instanceof \SimpleXMLElement || !isset($manifest->files->file)) {
            return $versions;
        }
        foreach ($manifest->files->file as $file) {
            $type = (string) $file['type'];
            $id = (string) $file['id'];
            $folder = (string) $file['group'];
            $element = $id;
            if ($type === 'plugin') {
                // plg_ra_members (group console) is element ra_members
                $element = preg_replace('/^plg_(' . preg_quote($folder, '/') . '_)?/', '', $id);
            }
            $versions[$id] = $this->extensionVersion($type, $folder, $element);
        }

        return $versions;
    }

    /** The version in an extension's manifest cache, or null if it isn't installed */
    private function extensionVersion(string $type, string $folder, string $element): ?string {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
                ->select($db->quoteName('manifest_cache'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = :type')
                ->where($db->quoteName('element') . ' = :element')
                ->bind(':type', $type, ParameterType::STRING)
                ->bind(':element', $element, ParameterType::STRING);
        if ($type === 'plugin') {
            $query->where($db->quoteName('folder') . ' = :folder')->bind(':folder', $folder, ParameterType::STRING);
        }
        $cache = $db->setQuery($query)->loadResult();
        if ($cache === null) {
            return null;
        }
        $data = json_decode((string) $cache);

        return is_object($data) && isset($data->version) ? (string) $data->version : '';
    }

    /** One message for each extension: installed at, updated from/to, or unchanged at */
    private function reportVersions($parent): void {
        foreach ($this->packageVersions($parent) as $name => $after) {
            $before = $this->versionsBefore[$name] ?? null;
            if ($after === null) {
                $this->message($name . ' is not installed', 'warning');
            } elseif ($before === null) {
                $this->message($name . ' installed at ' . $after);
            } elseif ($before === $after) {
                $this->message($name . ' unchanged at ' . $after);
            } else {
                $this->message($name . ' updated from ' . $before . ' to ' . $after);
            }
        }
    }

    private function message(string $message, string $type = 'message'): void {
        Factory::getApplication()->enqueueMessage($message, $type);
    }

    public function postflight($type, $parent) {
        if ($type == 'uninstall') {
            return true;
        }
        $this->reportVersions($parent);

        $this->addAllowMultiple();
        $this->createUnallocatedGroups();

        if ($this->reconfigure_message == true) {
            $this->message('Please review and update the configuration settings for com_ra_members', 'warning');
        }
        $this->message('<b>Useful links</b><br>'
                . $this->button('administrator/index.php?option=com_ra_tools&view=dashboard', 'Dashboard', 'granite') . '<br>'
                . $this->button('administrator/index.php?option=com_config&view=component&component=com_ra_members', 'Configure'));
        return true;
    }

    private function getDatabase(): DatabaseInterface {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    private function tableExists(string $table): bool {
        $db = $this->getDatabase();
        return in_array(strtolower($db->replacePrefix($table)), array_map('strtolower', $db->getTableList()), true);
    }

    /**
     * 1.2.6 added #__ra_roles.allow_multiple: a role without it (e.g. Chair) may be held by only one member
     * in each group. Added here rather than in update SQL, so it is safe on sites that already have it.
     * When the column is added, the roles that may have several holders are set by name.
     */
    private function addAllowMultiple(): void {
        if (!$this->tableExists('#__ra_roles')) {
            return;
        }
        $db = $this->getDatabase();
        try {
            if (array_key_exists('allow_multiple', $db->getTableColumns('#__ra_roles'))) {
                return;
            }
            $db->setQuery('ALTER TABLE ' . $db->quoteName('#__ra_roles')
                    . ' ADD ' . $db->quoteName('allow_multiple') . ' TINYINT NOT NULL DEFAULT 0 AFTER ' . $db->quoteName('role'))->execute();
            $multiple = ['Walk leader', 'Wellbeing Walk leader', 'Other'];
            $query = $db->getQuery(true)
                    ->update($db->quoteName('#__ra_roles'))
                    ->set($db->quoteName('allow_multiple') . ' = 1')
                    ->whereIn($db->quoteName('role'), $multiple, ParameterType::STRING);
            $db->setQuery($query)->execute();
            $this->message('Database: ra_roles.allow_multiple added; set for ' . implode(', ', $multiple));
        } catch (\Throwable $exception) {
            $this->message('Unable to add ra_roles.allow_multiple: ' . $exception->getMessage(), 'warning');
        }
    }

    /**
     * Members whose group is not known are given the home group of their area followed by 96 (e.g. NS96).
     * Make sure each area has that group in #__ra_groups and #__ra_organisations, so they can be reported
     * like any other group. Only missing records are created, so this is safe to run on every update.
     */
    private function createUnallocatedGroups(): void {
        if (!$this->tableExists('#__ra_areas') || !$this->tableExists('#__ra_groups') || !$this->tableExists('#__ra_organisations')) {
            return;
        }
        $db = $this->getDatabase();
        try {
            $areas = $db->setQuery($db->getQuery(true)
                            ->select($db->quoteName(['id', 'code', 'name', 'nation_id', 'cluster', 'latitude', 'longitude']))
                            ->from($db->quoteName('#__ra_areas'))
                            ->order($db->quoteName('code')))->loadObjectList();
            $groups = $db->setQuery($db->getQuery(true)->select($db->quoteName('code'))->from($db->quoteName('#__ra_groups')))->loadColumn();
            $organisations = $db->setQuery($db->getQuery(true)->select($db->quoteName('code'))->from($db->quoteName('#__ra_organisations')))->loadColumn();
            $groups = array_flip(array_map('strtoupper', $groups));
            $organisations = array_flip(array_map('strtoupper', $organisations));

            $created = 0;
            foreach ($areas as $area) {
                $code = strtoupper(trim((string) $area->code)) . '96';
                if (strlen($code) !== 4) {
                    continue;
                }
                $name = preg_replace('/\s+Area$/i', '', trim((string) $area->name)) . ' unallocated';
                $latitude = (float) $area->latitude;
                $longitude = (float) $area->longitude;

                if (!isset($groups[$code])) {
                    $row = (object) [
                                'area_id' => (int) $area->id,
                                'code' => $code,
                                'name' => $name,
                                'group_type' => 'G',
                                'latitude' => $latitude,
                                'longitude' => $longitude,
                    ];
                    $db->insertObject('#__ra_groups', $row);
                    $created++;
                }
                if (!isset($organisations[$code])) {
                    $row = (object) [
                                'record_type' => 'G',
                                'code' => $code,
                                'nation_id' => $area->nation_id,
                                'cluster' => $area->cluster,
                                'name' => $name,
                                'details' => '',
                                'website' => '',
                                'co_url' => '',
                                'latitude' => $latitude,
                                'longitude' => $longitude,
                                'colour_body' => '',
                    ];
                    $db->insertObject('#__ra_organisations', $row);
                    $created++;
                }
            }
            if ($created > 0) {
                $this->message('Unallocated member groups: ' . $created . ' group/organisation records created');
            }
        } catch (\Throwable $exception) {
            $this->message('Unable to create unallocated member groups: ' . $exception->getMessage(), 'warning');
        }
    }

    public function preflight($type, $parent): bool {
        if ($type === 'uninstall') {
            return true;
        }

        // Check com_ra_tools
        $toolsVersion = $this->getInstalledVersion('com_ra_tools');
        if ($toolsVersion === null || version_compare($toolsVersion, self::MINIMUM_TOOLS_VERSION, '<')) {
            return $this->fail('RA Members requires com_ra_tools ' . self::MINIMUM_TOOLS_VERSION . ' or later; found ' . ($toolsVersion ?: 'not installed') . '.');
        }

        // Check the RA Tools package
        $toolsPackageVersion = $this->getInstalledVersion('pkg_ra_tools');
        if ($toolsPackageVersion === null || version_compare($toolsPackageVersion, self::MINIMUM_TOOLS_PACKAGE_VERSION, '<')) {
            return $this->fail('RA Members requires the RA Tools package (pkg_ra_tools) ' . self::MINIMUM_TOOLS_PACKAGE_VERSION
                    . ' or later; found ' . ($toolsPackageVersion ?: 'not installed') . '. Please upgrade RA Tools first.');
        }

        // Check com_ra_mailman
        $mailmanVersion = $this->getInstalledVersion('com_ra_mailman');
        if ($mailmanVersion === null) {
            return $this->fail('RA Members requires com_ra_mailman ' . self::MINIMUM_MAILMAN_VERSION . ' or later; com_ra_mailman is not installed.');
        }
        if (version_compare($mailmanVersion, self::MINIMUM_MAILMAN_VERSION, '<')) {
            return $this->fail('RA Members requires com_ra_mailman ' . self::MINIMUM_MAILMAN_VERSION . ' or later; found ' . $mailmanVersion . '. Please upgrade com_ra_mailman first.');
        }


        // Versions before anything is installed, for the summary in postflight
        $this->versionsBefore = $this->packageVersions($parent);

        return true;
    }

}
