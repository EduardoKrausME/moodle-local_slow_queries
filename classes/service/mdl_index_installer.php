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
 * Applies recommended database indexes.
 *
 * @package   local_slow_queries
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slow_queries\service;

use coding_exception;
use ddl_exception;

/**
 * Applies recommended database indexes during installation and upgrades.
 */
class mdl_index_installer {
    /**
     * Process all recommended indexes and display related Tracker references.
     *
     * @throws coding_exception
     * @throws ddl_exception
     */
    public static function execute(): void {
        // MDL-87790.
        self::execute_issue(
            "MDL-87790",
            get_string("index_tracker_mdl_87790", "local_slow_queries"),
            "page",
            ["timemodified"]
        );

        // MDL-87788.
        self::execute_issue(
            "MDL-87788",
            get_string("index_tracker_mdl_87788", "local_slow_queries"),
            "course_completions",
            ["reaggregate", "timecompleted", "course", "userid"]
        );

        // MDL-87650.
        self::execute_issue(
            "MDL-87650",
            get_string("index_tracker_mdl_87650", "local_slow_queries"),
            "logstore_standard_log",
            ["anonymous", "userid"]
        );

        // MDL-87652.
        self::execute_issue(
            "MDL-87652",
            get_string("index_tracker_mdl_87652", "local_slow_queries"),
            "role_assignments",
            ["contextid", "userid"]
        );

        mdl_index_helper::ensure_index("grade_grades", ["itemid", "userid", "finalgrade"]);

        mdl_index_helper::ensure_index("grade_items", ["courseid", "itemtype"]);
        mdl_index_helper::ensure_index("grade_items", ["courseid", "timemodified"]);

        mdl_index_helper::ensure_index("course_completion_criteria", ["criteriatype", "course"]);

        mdl_index_helper::ensure_index("course_completion_crit_compl", ["criteriaid", "userid"]);

        // MDL-90948.
        self::execute_issue(
            "MDL-90948",
            get_string("index_tracker_mdl_90948", "local_slow_queries")
        );

        // MDL-87670.
        self::execute_issue(
            "MDL-87670",
            get_string("index_tracker_mdl_87670", "local_slow_queries")
        );
    }

    /**
     * Process a Tracker issue once, including its optional recommended index.
     *
     * @param string $issuekey Moodle Tracker issue key.
     * @param string $context Localized description of the issue.
     * @param string|null $tablename Table name without prefix, if an index is required.
     * @param string[] $columns Index columns in their original order.
     * @throws coding_exception
     * @throws ddl_exception
     */
    private static function execute_issue(
        string $issuekey,
        string $context,
        ?string $tablename = null,
        array $columns = []
    ): void {
        $configkey = strtolower(str_replace("-", "_", $issuekey));
        if ((bool)get_config("local_slow_queries", $configkey)) {
            return;
        }

        mdl_index_helper::mtrace_tracker_issue($issuekey, $context);

        if ($tablename !== null && !mdl_index_helper::ensure_index($tablename, $columns)) {
            // The target table is not available yet. Retry on the next install or upgrade.
            return;
        }

        set_config($configkey, 1, "local_slow_queries");
    }
}
