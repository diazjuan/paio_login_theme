<?php

/**
 * Stand-ins for the OpenEMR permission check and database, for the dashboard tests.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Common\Acl {
    class AclMain
    {
        /** @var string[] Permissions of the user, as "section/value". */
        public static array $granted = [];

        public static function aclCheckCore(string $section, string $value): bool
        {
            return in_array($section . '/' . $value, self::$granted, true);
        }
    }
}

namespace OpenEMR\Common\Database {
    class QueryUtils
    {
        /** @var \Closure(string, array): array|null Answers the queries of the module. */
        public static ?\Closure $answer = null;

        public static function fetchRecords(string $query, array $binds = []): array
        {
            return self::$answer === null ? [] : (self::$answer)($query, $binds);
        }

        /** @param \ArrayIterator<int, array<string, mixed>> $result */
        public static function fetchArrayFromResultSet(\ArrayIterator $result): array|false
        {
            $row = $result->current();
            $result->next();
            return $row ?? false;
        }

        public static function inTransaction(callable $action): mixed
        {
            return $action();
        }
    }
}
