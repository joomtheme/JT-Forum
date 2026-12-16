<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Schema\ChangeSet;
use Joomla\Database\ParameterType;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use JoomlaTR\Component\JtForum\Administrator\Helper\Discovery;
use JoomlaTR\Component\JtForum\Administrator\Helper\TopicAlias;

\defined('_JEXEC') or die;

return new class implements InstallerScriptInterface, DatabaseAwareInterface {
    use DatabaseAwareTrait;

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            if ((int) ComponentHelper::getParams('com_jtforum')->get('allow_uninstall', 0) !== 1) {
                Log::add(Text::_('COM_JTFORUM_PROTECTED'), Log::WARNING, 'jerror');

                return false;
            }

            return true;
        }

        if (version_compare(PHP_VERSION, '8.3.0', '<')) {
            Log::add(Text::sprintf('JLIB_INSTALLER_MINIMUM_PHP', '8.3.0'), Log::WARNING, 'jerror');

            return false;
        }

        if (version_compare(JVERSION, '6.2.2', '<')) {
            Log::add(Text::sprintf('JLIB_INSTALLER_MINIMUM_JOOMLA', '6.2.2'), Log::WARNING, 'jerror');

            return false;
        }

        try {
            $this->reconcileMaintenanceSchema($adapter);
        } catch (\Throwable $error) {
            Log::add(Text::_('COM_JTFORUM_INSTALL_SCHEMA_REVIEW'), Log::ERROR, 'jerror');

            return false;
        }

        return true;
    }

    /**
     * Joomla 6.2.2 maintenance sorts filenames lexically, whereas the installer
     * sorts version IDs semantically. The RC's 0.8.0.sql may therefore have
     * reset an already installed 0.8.0.3 schema to 0.8.0.
     * Never skip the genuine migration if the view column is absent.
     */
    private function reconcileMaintenanceSchema(InstallerAdapter $adapter): void
    {
        $db = $this->getDatabase();
        $query = $db->createQuery()->select('s.extension_id, s.version_id')
            ->from($db->quoteName('#__schemas', 's'))
            ->join('INNER', $db->quoteName('#__extensions', 'e') . ' ON e.extension_id = s.extension_id')
            ->where("e.type = 'component' AND e.element = 'com_jtforum'");
        $record = $db->setQuery($query)->loadObject();

        if (!$record || !in_array($record->version_id, ['0.8.0', '0.8.0.1', '0.8.0.2'], true)) {
            return;
        }

        $table = $db->getPrefix() . 'jtforum_topics';
        $columns = $db->getTableColumns($table);
        if (!array_key_exists('view_count', $columns)) {
            return;
        }

        // The existing column must have the expected definition, not merely its name.
        $driver = $db->getServerType();
        $schema = match ($driver) {
            'mysql', 'mariadb' => 'DATABASE()',
            'postgresql' => 'current_schema()',
            default => throw new \RuntimeException('Unsupported database engine'),
        };
        $query = $db->createQuery()->select('data_type, is_nullable, column_default')
            ->from($db->quoteName('information_schema.columns'))
            ->where('table_schema = ' . $schema)
            ->where('table_name = :table')->bind(':table', $table)
            ->where("column_name = 'view_count'");
        $column = $db->setQuery($query)->loadAssoc();
        // MySQL returns INFORMATION_SCHEMA field labels in uppercase.
        $column = $column ? array_change_key_case($column, CASE_LOWER) : [];
        if (strtolower((string) ($column['data_type'] ?? '')) !== 'bigint'
            || ($column['is_nullable'] ?? '') !== 'NO'
            || !in_array((string) ($column['column_default'] ?? ''), ['0', '0::bigint', "'0'::bigint"], true)) {
            throw new \RuntimeException('Unexpected existing view_count definition');
        }

        // Only reconcile a schema whose preceding integration changes are present.
        foreach (['audit', 'queue', 'cleanup', 'limits'] as $name) {
            if (!in_array($db->getPrefix() . 'jtforum_' . $name, $db->getTableList(), true)) {
                throw new \RuntimeException('Incomplete integration schema');
            }
        }
        // Check against the incoming package, not the older RC's installed SQL files.
        $updates = $adapter->getParent()->getPath('source') . '/admin/sql/updates';

		if (!is_file($updates . '/' . $driver . '/1.1.2pl1.sql'))
		{
            throw new \RuntimeException('Incoming migration files missing');
        }
        $changes = new ChangeSet($db, $updates);

		if ($changes->getSchema() !== '1.1.2pl1')
		{
            throw new \RuntimeException('Incoming schema marker missing');
        }
		// The pending forum schema is installed after this legacy marker repair.

		foreach ($changes->check() as $change)
		{

			if (!in_array(basename($change->file), ['1.1.0.sql', '1.1.2pl1.sql'], true))
			{
				throw new \RuntimeException('Existing schema requires review');
			}
        }
        foreach ([
            "SELECT COUNT(*) FROM #__jtforum_limits WHERE user_id = 0",
            "SELECT COUNT(*) FROM #__mail_templates WHERE template_id = 'com_jtforum.notification' AND language = ''",
            "SELECT COUNT(*) FROM #__content_types WHERE type_alias = 'com_jtforum.forum'",
        ] as $sql) {
            if ((int) $db->setQuery($sql)->loadResult() !== 1) {
                throw new \RuntimeException('Missing or ambiguous integration record');
            }
        }

        $id = (int) $record->extension_id;
        $previous = (string) $record->version_id;
        $query = $db->createQuery()->update($db->quoteName('#__schemas'))
            ->set("version_id = '0.8.0.3'")
            ->where('extension_id = :id')->bind(':id', $id, ParameterType::INTEGER)
            ->where('version_id = :previous')->bind(':previous', $previous);
        $db->setQuery($query)->execute();
        if ($db->getAffectedRows() !== 1) {
            throw new \RuntimeException('Schema record changed during installation');
        }
    }

    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        Discovery::invalidate($this->getDatabase());

        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
		if ($type === 'update')
		{
			// CLI upgrades may still have the old extension namespace map.
			$helpers = $adapter->getParent()->getPath('extension_administrator') . '/src/Helper/';
			require_once $helpers . 'WritePolicy.php';
			require_once $helpers . 'TopicAlias.php';
			TopicAlias::backfill($this->getDatabase());
		}

        return true;
    }
};
