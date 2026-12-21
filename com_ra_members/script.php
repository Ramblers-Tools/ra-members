<?php

/*
 * Installation script
 * 14/06/25 CB add link to dashboard
 * 09/08/25 CB ra_mail_lists / emails_outstanding
 * 06/04/26 CB add mail_list/description
 * 08/07/26 CB new fields for organisations
 * 30/08/26 CB consolidate installed component version lookup
 * 06/09/26 CB correct deleteFolder and invokation of buildButton
 * 24/01/26 CB dependent on tools 4.0.19 (shared js assets)
 * 21/12/26 Claude quiet, as in com_ra_tools: versions and links are reported by the package script;
 *          ra_organisations columns removed (the table belongs to com_ra_tools)
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Filesystem\Exception\FilesystemException;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Ramblers\Component\Ra_tools\Site\Helpers\SchemaHelper;
use Ramblers\Component\Ra_tools\Site\Helpers\ToolsHelper;

class Com_Ra_membersInstallerScript {

    private $component;
    private $schemaHelper;
    private $toolsHelper;

    private function deleteFile($target) {
// Not needed, could use a built in function (if details were known!)
        $file = JPATH_ROOT . $target;
        if (file_exists($file)) {
            echo 'File ' . $file . ' found,';
            File::delete($file);
            if (file_exists($file)) {
                echo ' deleted<br>';
            } else {
                echo ' but unable to delete<br>';
            }
        } else {
            echo "Unable to delete $file: file not found<br>";
        }
    }

    private function deleteFolder($target) {
// created 08/10/24 - does not seem to work
        $folder = JPATH_ROOT . $target;
        if (file_exists($folder)) {
            echo 'Folder ' . $folder . ' found,';
            Folder::delete($folder);
            if (file_exists($folder)) {
                echo ' but unable to delete<br>';
            } else {
                echo ' deleted<br>';
            }
        } else {
            echo 'Unable to delete ' . $folder . ': folder not found<br>';
        }
    }

    public function deleteView($view, $application = '') {
// first character of View must be upper case
        $component = 'com_ra_members';
        echo 'Deleting ';
        if ($application == '') {
            echo 'Site ';
        } else {
            echo $application . ' ';
        }
        echo 'files<br>';

        $this->deleteFile($application . '/components/' . $component . '/forms/filter_' . strtolower($view) . '.xml');
        $this->deleteFile($application . '/components/' . $component . '/src/Controller/' . $view . 'Controller.php');
        $this->deleteFile($application . '/components/' . $component . '/src/Model/' . $view . 'Model.php');
        $this->deleteFile($application . '/components/' . $component . '/src/table/' . $view . 'Table.php');
        $this->deleteFolder($application . '/components/' . $component . '/src/View/' . $view);
        $this->deleteFolder($application . '/components/' . $component . '/tmpl/' . strtolower($view));
    }

    private function fail(string $message): bool {
        Factory::getApplication()->enqueueMessage($message, 'error');
        Log::add($message, Log::ERROR, 'jerror');

        return false;
    }

    /**
     * Return the installed manifest version for a component.
     */
    private function getInstalledComponentVersion(string $component = 'com_ra_members'): ?string {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        $extensionType = 'component';

        $query->select($db->quoteName('e.manifest_cache'))
                ->from($db->quoteName('#__extensions', 'e'))
                ->where($db->quoteName('e.element') . ' = :component')
                ->where($db->quoteName('e.type') . ' = :extensionType')
                ->bind(':component', $component, ParameterType::STRING)
                ->bind(':extensionType', $extensionType, ParameterType::STRING);

        $db->setQuery($query);
        $manifestCache = $db->loadResult();

        if ($manifestCache === null) {
            return null;
        }

        try {
            $manifest = json_decode((string) $manifestCache, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException(
                            'Installer could not decode version information for ' . $component . '.',
                            0,
                            $exception
            );
        }

        if (!is_array($manifest)) {
            throw new \RuntimeException('Installer found invalid version information for ' . $component . '.');
        }

        $installedVersion = $manifest['version'] ?? null;

        return is_scalar($installedVersion) ? (string) $installedVersion : null;
    }

    private function getSchemaHelper(): SchemaHelper {
        if ($this->schemaHelper === null) {
            $this->schemaHelper = new SchemaHelper();
        }

        return $this->schemaHelper;
    }

    private function getToolsHelper(): ToolsHelper {
        if ($this->toolsHelper === null) {
            $this->toolsHelper = new ToolsHelper();
        }

        return $this->toolsHelper;
    }

    public function install($parent): bool {
        return true;
    }

    private function message(string $message, string $type = 'message'): void {
        Factory::getApplication()->enqueueMessage($message, $type);
    }

    public function postflight($type, $parent) {
        return true;
    }

    public function preflight($type, $parent): bool {
        if ($type == 'uninstall') {
            return true;
        }
        if (!ComponentHelper::isEnabled('com_ra_tools', true)) {
            return $this->fail('RA Members requires com_ra_tools to be installed and enabled.');
        }
        if (!class_exists(ToolsHelper::class)) {
            return $this->fail('RA Members could not load com_ra_tools helpers.');
        }
        if (!class_exists(SchemaHelper::class)) {
            return $this->fail('RA Members could not load com_ra_tools schema helper.');
        }

        $this->getToolsHelper();
        $this->getSchemaHelper();

        return true;
    }

    public function uninstall($parent): bool {
        try {
            $installedVersion = $this->getInstalledComponentVersion();
        } catch (\RuntimeException $exception) {
            Log::add($exception->getMessage(), Log::WARNING, 'jerror');
            $installedVersion = null;
        }
        $this->message('com_ra_members ' . ($installedVersion ?? '(version unknown)') . ' uninstalled');
        return true;
    }

    public function update($parent): bool {
//return true;
// You can have the backend jump directly to the newly updated component configuration page
// $parent->getParent()->setRedirectURL('index.php?option=com_ra_members');
        return true;
    }

}
