<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Simple helper to secure indexes via XMLDB.
 *
 * @package   local_slow_queries
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slow_queries\service;

use coding_exception;
use core\output\notification;
use ddl_exception;
use html_writer;
use xmldb_index;
use xmldb_table;

/**
 * Simple helper to secure indexes via XMLDB.
 */
class mdl_index_helper {
    /**
     * Prints a short reference to a Moodle Tracker issue during upgrades.
     *
     * @param string $issuekey Issue key, e.g. "MDL-87790".
     * @param string $context Description of why the issue is referenced.
     */
    public static function mtrace_tracker_issue(string $issuekey, string $context): void {
        $url = "https://moodle.atlassian.net/browse/" . rawurlencode($issuekey);
        $a = (object)[
            "context" => CLI_SCRIPT ? $context : s($context),
            "issue" => CLI_SCRIPT ? "{$issuekey} ({$url})" : html_writer::link($url, s($issuekey)),
        ];
        self::notify(get_string("index_tracker_issue", "local_slow_queries", $a));
    }

    /**
     * Process an index once, respecting subsequent manual removal.
     *
     * @param string $tablename Table name WITHOUT prefix (e.g., 'page')
     * @param string[] $columns Index columns
     * @return bool True if processed, false if the table is not available yet.
     * @throws ddl_exception
     * @throws coding_exception
     */
    public static function ensure_index(string $tablename, array $columns): bool {
        global $DB;

        // Use the logical definition, independent of database prefix and generated index name.
        $configkey = "index_processed_" . hash("sha256", $tablename . ":" . implode(",", $columns));
        if (get_config("local_slow_queries", $configkey) !== false) {
            return true;
        }

        $table = new xmldb_table($tablename);
        $index = new xmldb_index(self::make_name($columns), XMLDB_INDEX_NOTUNIQUE, $columns);

        $dbman = $DB->get_manager();
        // Some core plugin tables, such as logstore_standard_log, are installed later.
        // Skip indexes on absent tables so a fresh Moodle installation can complete.
        if (!$dbman->table_exists($table)) {
            return false;
        }
        if ($dbman->index_exists($table, $index)) {
            // Do not claim ownership of an index that already exists.
            set_config($configkey, "existing", "local_slow_queries");
            return true;
        }

        $dbman->add_index($table, $index);
        // Record only after successful DDL, so a failed creation can be retried.
        set_config($configkey, "created", "local_slow_queries");

        $a = (object)[
            "tablename" => CLI_SCRIPT ? $tablename : s($tablename),
            "columns" => CLI_SCRIPT ? implode(", ", $columns) : s(implode(", ", $columns)),
        ];
        self::notify(get_string("index_created", "local_slow_queries", $a));

        return true;
    }

    /**
     * Display an informational message in the current execution environment.
     *
     * @param string $message Localized notification text.
     */
    private static function notify(string $message): void {
        global $OUTPUT;

        if (CLI_SCRIPT) {
            mtrace($message);
            return;
        }

        $notification = new notification($message, notification::NOTIFY_INFO);
        $notification->set_show_closebutton();
        echo $OUTPUT->render($notification);
    }

    /**
     * Build an index name from columns, respecting max name length per DB family.
     *
     * Rule: start with "col1_col2_col3". If too long, remove ONE character from the end of
     * EVERY column (that still has > 1 char) per iteration, until it fits.
     *
     * Notes:
     * - Limits are in BYTES (not Unicode chars).
     * - If we cannot shrink enough (edge case), we fall back to a truncated name + hash.
     *
     * @param string[] $columns
     * @return string
     * @throws coding_exception
     */
    private static function make_name(array $columns): string {
        global $DB;

        switch ($DB->get_dbfamily()) {
            case "postgres":
                $maxbytes = 63;
                break;
            case "mysql":
                $maxbytes = 64;
                break;
            case "mariadb":
                $maxbytes = 64;
                break;
            case "oracle":
                $maxbytes = 30;
                break;
            case "mssql":
                throw new coding_exception(
                    "Do not use Moodle on Windows/MSSQL. Use Linux with PostgreSQL/MySQL/MariaDB (or Oracle)."
                );
            default:
                $maxbytes = 30;
        }

        $origcolumns = array_values($columns);
        $work = $origcolumns;

        $name = implode("_", $work);
        while (strlen($name) > $maxbytes) {
            $changed = false;

            // Remove ONE character from EACH column (per iteration) until the name fits.
            foreach ($work as $i => $col) {
                if (strlen($col) > 1) {
                    $work[$i] = substr($col, 0, -1);
                    $changed = true;
                }
            }

            $name = implode("_", $work);

            // Safety net: if nothing can be shortened anymore, stop shrinking.
            if (!$changed) {
                break;
            }
        }

        // Edge-case fallback: still too long (e.g., many columns and all are 1 char already).
        if (strlen($name) > $maxbytes) {
            $hash = substr(sha1(implode("_", $origcolumns)), 0, 6);
            $keep = max(0, $maxbytes - 7); // Start "_" + 6 hash chars.
            $name = substr($name, 0, $keep) . "_{$hash}";
        }

        return $name;
    }
}
