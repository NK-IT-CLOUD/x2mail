<?php

declare(strict_types=1);

namespace OCA\X2Mail\ContextChat;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class DbIndexStore implements IndexStore
{
    public const TABLE_FOLDERS = 'x2mail_cc_folders';
    public const TABLE_ITEMS = 'x2mail_cc_items';

    public function __construct(private IDBConnection $db)
    {
    }

    public function folders(string $userId): array
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id', 'user_id', 'name', 'uid_validity', 'checked_at')
            ->from(self::TABLE_FOLDERS)
            ->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
            ->orderBy('id');
        $result = $qb->executeQuery();
        $folders = [];
        while ($row = $result->fetch()) {
            $folders[] = self::folderFromRow($row);
        }
        $result->closeCursor();
        return $folders;
    }

    public function folder(int $folderId): ?IndexedFolder
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id', 'user_id', 'name', 'uid_validity', 'checked_at')
            ->from(self::TABLE_FOLDERS)
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($folderId, IQueryBuilder::PARAM_INT)));
        $result = $qb->executeQuery();
        $row = $result->fetch();
        $result->closeCursor();
        return false === $row ? null : self::folderFromRow($row);
    }

    public function addFolder(string $userId, string $name, int $uidValidity): IndexedFolder
    {
        $qb = $this->db->getQueryBuilder();
        $qb->insert(self::TABLE_FOLDERS)->values([
            'user_id' => $qb->createNamedParameter($userId),
            'name' => $qb->createNamedParameter($name),
            'uid_validity' => $qb->createNamedParameter($uidValidity, IQueryBuilder::PARAM_INT),
            'checked_at' => $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT),
        ]);
        $qb->executeStatement();
        return new IndexedFolder($qb->getLastInsertId(), $userId, $name, $uidValidity, 0);
    }

    public function removeFolder(int $folderId): void
    {
        foreach ([[self::TABLE_ITEMS, 'folder_id'], [self::TABLE_FOLDERS, 'id']] as [$table, $column]) {
            $qb = $this->db->getQueryBuilder();
            $qb->delete($table)
                ->where($qb->expr()->eq($column, $qb->createNamedParameter($folderId, IQueryBuilder::PARAM_INT)));
            $qb->executeStatement();
        }
    }

    public function touchFolder(int $folderId, int $checkedAt): void
    {
        $qb = $this->db->getQueryBuilder();
        $qb->update(self::TABLE_FOLDERS)
            ->set('checked_at', $qb->createNamedParameter($checkedAt, IQueryBuilder::PARAM_INT))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($folderId, IQueryBuilder::PARAM_INT)));
        $qb->executeStatement();
    }

    public function items(int $folderId): array
    {
        $qb = $this->db->getQueryBuilder();
        $qb->select('uid', 'parts')
            ->from(self::TABLE_ITEMS)
            ->where($qb->expr()->eq('folder_id', $qb->createNamedParameter($folderId, IQueryBuilder::PARAM_INT)));
        $result = $qb->executeQuery();
        $items = [];
        while ($row = $result->fetch()) {
            $items[(int) $row['uid']] = (int) $row['parts'];
        }
        $result->closeCursor();
        return $items;
    }

    public function addItem(int $folderId, int $uid, int $parts): void
    {
        $qb = $this->db->getQueryBuilder();
        $qb->insert(self::TABLE_ITEMS)->values([
            'folder_id' => $qb->createNamedParameter($folderId, IQueryBuilder::PARAM_INT),
            'uid' => $qb->createNamedParameter($uid, IQueryBuilder::PARAM_INT),
            'parts' => $qb->createNamedParameter($parts, IQueryBuilder::PARAM_INT),
        ]);
        $qb->executeStatement();
    }

    public function removeItems(int $folderId, array $uids): void
    {
        foreach (\array_chunk($uids, 500) as $chunk) {
            $qb = $this->db->getQueryBuilder();
            $qb->delete(self::TABLE_ITEMS)
                ->where($qb->expr()->eq('folder_id', $qb->createNamedParameter($folderId, IQueryBuilder::PARAM_INT)))
                ->andWhere($qb->expr()->in('uid', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)));
            $qb->executeStatement();
        }
    }

    public function removeUser(string $userId): void
    {
        foreach ($this->folders($userId) as $folder) {
            $this->removeFolder($folder->id);
        }
    }

    /** @param array<string, mixed> $row */
    private static function folderFromRow(array $row): IndexedFolder
    {
        return new IndexedFolder(
            (int) $row['id'],
            (string) $row['user_id'],
            (string) $row['name'],
            (int) $row['uid_validity'],
            (int) $row['checked_at'],
        );
    }
}
