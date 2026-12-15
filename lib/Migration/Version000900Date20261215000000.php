<?php

declare(strict_types=1);

namespace OCA\X2Mail\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/** Tables that record which mails were handed to Context Chat. */
class Version000900Date20261215000000 extends SimpleMigrationStep
{
    /** @param Closure(): ISchemaWrapper $schemaClosure */
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        $schema = $schemaClosure();

        if (!$schema->hasTable('x2mail_cc_folders')) {
            $table = $schema->createTable('x2mail_cc_folders');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true]);
            $table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 1000]);
            $table->addColumn('uid_validity', Types::BIGINT, ['notnull' => true]);
            $table->addColumn('checked_at', Types::BIGINT, ['notnull' => true, 'default' => 0]);
            $table->setPrimaryKey(['id']);
            $table->addIndex(['user_id'], 'x2m_ccf_user');
        }

        if (!$schema->hasTable('x2mail_cc_items')) {
            $table = $schema->createTable('x2mail_cc_items');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true]);
            $table->addColumn('folder_id', Types::BIGINT, ['notnull' => true]);
            $table->addColumn('uid', Types::BIGINT, ['notnull' => true]);
            $table->addColumn('parts', Types::SMALLINT, ['notnull' => true, 'default' => 0]);
            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['folder_id', 'uid'], 'x2m_cci_folder_uid');
        }

        return $schema;
    }
}
