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
 * Regression tests for slow-query database index installation.
 *
 * @package   local_slow_queries
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slow_queries;

use advanced_testcase;
use local_slow_queries\service\mdl_index_helper;
use xmldb_index;
use xmldb_table;

/**
 * Verify indexes are only created after their owning plugin tables exist.
 *
 * @covers \local_slow_queries\service\mdl_index_helper
 */
final class index_helper_test extends advanced_testcase {
    /**
     * A missing core plugin table must not prevent first-time Moodle installation.
     *
     * @return void
     */
    public function test_missing_core_plugin_table_is_skipped(): void {
        global $DB;
        $this->resetAfterTest();

        $table = new xmldb_table("slowqueries_absent");
        $this->assertFalse($DB->get_manager()->table_exists($table));

        // The logstore plugin table does not exist yet during the local plugin install hook.
        $this->assertFalse(mdl_index_helper::ensure_index("slowqueries_absent", ["userid", "timemodified"]));

        $this->assertFalse($DB->get_manager()->table_exists($table));
        $configkey = "index_processed_" . hash("sha256", "slowqueries_absent:userid,timemodified");
        $this->assertFalse(get_config("local_slow_queries", $configkey));
    }

    /**
     * Tracker references are emitted immediately as independent plain-text CLI messages.
     *
     * @return void
     */
    public function test_tracker_issue_notifications_are_independent(): void {
        $first = (object)[
            "context" => "First tracker context",
            "issue" => "MDL-87790 (https://moodle.atlassian.net/browse/MDL-87790)",
        ];
        $second = (object)[
            "context" => "Second tracker context",
            "issue" => "MDL-87788 (https://moodle.atlassian.net/browse/MDL-87788)",
        ];
        $this->expectOutputString(
            get_string("index_tracker_issue", "local_slow_queries", $first) . "\n" .
            get_string("index_tracker_issue", "local_slow_queries", $second) . "\n"
        );

        mdl_index_helper::mtrace_tracker_issue("MDL-87790", $first->context);
        mdl_index_helper::mtrace_tracker_issue("MDL-87788", $second->context);
    }

    /**
     * Both created and pre-existing indexes must remain absent after manual removal.
     * @return void
     */
    public function test_processed_indexes_are_not_recreated(): void {
        global $DB;
        $this->resetAfterTest();

        $dbman = $DB->get_manager();
        $tablename = "slowqueries_idx_test";
        $table = new xmldb_table($tablename);
        $table->add_field("id", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field("userid", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL);
        $table->add_field("timemodified", XMLDB_TYPE_INTEGER, "10", null, XMLDB_NOTNULL);
        $table->add_key("primary", XMLDB_KEY_PRIMARY, ["id"]);

        $created = new xmldb_index("userid", XMLDB_INDEX_NOTUNIQUE, ["userid"]);
        $existing = new xmldb_index("timemodified", XMLDB_INDEX_NOTUNIQUE, ["timemodified"]);
        $createdkey = "index_processed_" . hash("sha256", $tablename . ":userid");
        $existingkey = "index_processed_" . hash("sha256", $tablename . ":timemodified");

        $dbman->create_table($table);
        try {
            $dbman->add_index($table, $existing);
            $this->assertFalse(get_config("local_slow_queries", $createdkey));
            $this->assertFalse(get_config("local_slow_queries", $existingkey));

            $a = (object)["tablename" => $tablename, "columns" => "userid"];
            $this->expectOutputString(get_string("index_created", "local_slow_queries", $a) . "\n");
            $this->assertTrue(mdl_index_helper::ensure_index($tablename, ["userid"]));
            $this->assertTrue(mdl_index_helper::ensure_index($tablename, ["timemodified"]));

            $this->assertTrue($dbman->index_exists($table, $created));
            $this->assertTrue($dbman->index_exists($table, $existing));
            $this->assertSame("created", get_config("local_slow_queries", $createdkey));
            $this->assertSame("existing", get_config("local_slow_queries", $existingkey));

            $dbman->drop_index($table, $created);
            $dbman->drop_index($table, $existing);
            $this->assertTrue(mdl_index_helper::ensure_index($tablename, ["userid"]));
            $this->assertTrue(mdl_index_helper::ensure_index($tablename, ["timemodified"]));

            $this->assertFalse($dbman->index_exists($table, $created));
            $this->assertFalse($dbman->index_exists($table, $existing));
        } finally {
            $dbman->drop_table($table);
        }
    }
}
