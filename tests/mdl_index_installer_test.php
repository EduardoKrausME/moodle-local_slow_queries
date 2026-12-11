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
 * Regression tests for one-time Moodle Tracker issue execution.
 *
 * @package   local_slow_queries
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_slow_queries;

use advanced_testcase;
use local_slow_queries\service\mdl_index_installer;

/**
 * Verify that Tracker issues are processed once, independently of index history.
 *
 * @covers \local_slow_queries\service\mdl_index_installer
 */
final class mdl_index_installer_test extends advanced_testcase {
    /**
     * Completed issues are skipped, while pending issues are recorded after processing.
     */
    public function test_issues_are_executed_once(): void {
        $this->resetAfterTest();

        // Keep all real database indexes untouched during this test.
        $indexes = [
            "page:timemodified",
            "course_completions:reaggregate,timecompleted,course,userid",
            "logstore_standard_log:anonymous,userid",
            "role_assignments:contextid,userid",
            "grade_grades:itemid,userid,finalgrade",
            "grade_items:courseid,itemtype",
            "grade_items:courseid,timemodified",
            "course_completion_criteria:criteriatype,course",
            "course_completion_crit_compl:criteriaid,userid",
        ];
        foreach ($indexes as $index) {
            set_config("index_processed_" . hash("sha256", $index), "existing", "local_slow_queries");
        }

        foreach (["87790", "87650", "87652", "87670"] as $issue) {
            set_config("mdl_" . $issue, 1, "local_slow_queries");
        }
        unset_config("mdl_87788", "local_slow_queries");
        unset_config("mdl_90948", "local_slow_queries");

        $expected = "";
        foreach (["87788", "90948"] as $issue) {
            $a = (object)[
                "context" => get_string("index_tracker_mdl_" . $issue, "local_slow_queries"),
                "issue" => "MDL-{$issue} (https://moodle.atlassian.net/browse/MDL-{$issue})",
            ];
            $expected .= get_string("index_tracker_issue", "local_slow_queries", $a) . "\n";
        }
        $this->expectOutputString($expected);

        mdl_index_installer::execute();
        $this->assertSame("1", (string)get_config("local_slow_queries", "mdl_87788"));
        $this->assertSame("1", (string)get_config("local_slow_queries", "mdl_90948"));

        // A second execution must not emit any of the Tracker references again.
        mdl_index_installer::execute();
    }
}
