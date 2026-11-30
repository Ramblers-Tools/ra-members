<?php

/*
 * Package Installation script
 * 25/10/26 CB Created from ra-treasurer
 * 30/11/26 CB record original version in preflight; plain links in postflight (buildButton not available here)
 * 30/11/26 CB require pkg_ra_tools 4.4.3 (user plugin without per-user messages, needed for large imports)
 */
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Language\Text;

class pkg_ra_membersInstallerScript {

    private const MINIMUM_MAILMAN_VERSION = '5.1.3';
    // com_ra_tools: every Tools class and method used by RA Members exists from 4.0.16
    private const MINIMUM_TOOLS_VERSION = '4.0.16';
    // pkg_ra_tools 4.4.3 brings plg_user_ra_profiles 1.0.16, which no longer queues
    // messages for every user created - needed for large member imports.
    // (com_ra_tools inside that package is still 4.4.2, so check the package itself)
    private const MINIMUM_TOOLS_PACKAGE_VERSION = '4.4.3';

    private ?string $original_version = null;
    private bool $reconfigure_message = false;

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
        // echo also helps surface the message in some installers
        $this->message('<p style="color:#c00;"><strong>' . htmlspecialchars($message) . '</strong></p>');
        return false;
    }

    public function install($parent): bool {
        $this->message('Installing RA Members package (pkg_ra_members).');
        $this->reconfigure_message = true;
        return true;
    }

    private function message(string $message): void {
        Factory::getApplication()->enqueueMessage($message, 'message');
    }

    public function postflight($type, $parent) {
        if ($type == 'uninstall') {
            return true;
        }
        $new_version = $this->getInstalledVersion();
        if ($this->original_version !== $new_version) {
            echo '<p>com_ra_members has been upgraded from ' . $this->original_version . ' to ' . $new_version . '</p>';
        } else {
            echo '<p>com_ra_members is unchanged at ' . $new_version . '</p>';
        }
        if ($this->reconfigure_message == true) {
            $this->red('Please review and update the configuration settings for com_ra_members.');
        }
        $message = '<b>Useful links</b><br>'
                . '<a class="btn btn-secondary btn-sm" href="index.php?option=com_ra_tools&view=dashboard">Dashboard</a> '
                . '<a class="btn btn-secondary btn-sm" href="index.php?option=com_config&view=component&component=com_ra_members">Configure</a>';
        echo $message;
        return true;
    }

    public function preflight($type, $parent): bool {
        $this->message('Preflight RA Members package (type=' . $type . ').');
        if ($type === 'uninstall') {
            return true;
        }
        $this->original_version = $this->getInstalledVersion();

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


        // All good
        return true;
    }

    public function red($text) {
        echo '<p><span style="color: #ff0000;"><strong>';
        echo $text;
        echo '</strong></span></p>';
    }

}
