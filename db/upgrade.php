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
 * Upgrades plugin database schema and data.
 *
 * @package   local_slow_queries
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_slow_queries\service\mdl_index_installer;

/**
 * Upgrades plugin database schema and data.
 *
 * @param int $oldversion The old plugin version.
 * @return bool True on success.
 *
 * @throws coding_exception
 * @throws ddl_exception
 */
function xmldb_local_slow_queries_upgrade(int $oldversion): bool {
    mdl_index_installer::execute();

    return true;
}
