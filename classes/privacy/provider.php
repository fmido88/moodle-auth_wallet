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
 * Privacy Subsystem implementation for auth_wallet.
 *
 * @package    auth_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_wallet\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy Subsystem for auth_wallet: the confirmation record of each user (system context).
 *
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe the data stored by this plugin.
     *
     * @param  collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('auth_wallet_confirm', [
            'userid'    => 'privacy:metadata:auth_wallet_confirm:userid',
            'confirmed' => 'privacy:metadata:auth_wallet_confirm:confirmed',
        ], 'privacy:metadata:auth_wallet_confirm');

        $collection->add_user_preference('auth_wallet_balanceconfirm', 'privacy:metadata:preference:auth_wallet_balanceconfirm');
        $collection->add_user_preference('auth_wallet_wantsurl', 'privacy:metadata:preference:auth_wallet_wantsurl');

        return $collection;
    }

    /**
     * Export the user preferences of the plugin.
     *
     * @param int $userid
     * @return void
     */
    public static function export_user_preferences(int $userid): void {
        $context = \context_system::instance();
        foreach (['auth_wallet_balanceconfirm', 'auth_wallet_wantsurl'] as $name) {
            $value = get_user_preferences($name, null, $userid);
            if ($value !== null) {
                writer::with_context($context)->export_user_preference(
                    'auth_wallet',
                    $name,
                    $value,
                    get_string('privacy:metadata:preference:' . $name, 'auth_wallet')
                );
            }
        }
    }

    /**
     * Get the contexts holding data of the user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {auth_wallet_confirm} c ON c.userid = :userid
                 WHERE ctx.contextlevel = :level";
        $contextlist->add_from_sql($sql, ['userid' => $userid, 'level' => CONTEXT_SYSTEM]);
        return $contextlist;
    }

    /**
     * Add the users having data in the system context.
     *
     * @param userlist $userlist
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        if (!$userlist->get_context() instanceof \context_system) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {auth_wallet_confirm}', []);
    }

    /**
     * Export the confirmation record of the user.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_system) {
                continue;
            }
            $records = $DB->get_records('auth_wallet_confirm', ['userid' => $user->id], 'id ASC');
            $data = [];
            foreach ($records as $record) {
                $data[] = (object)[
                    'confirmed' => (int)$record->confirmed,
                    'timecreated' => \core_privacy\local\request\transform::datetime($record->timecreated),
                    'timemodified' => \core_privacy\local\request\transform::datetime($record->timemodified),
                ];
            }
            if ($data) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'auth_wallet')],
                    (object)['confirmation' => $data]
                );
            }
        }
    }

    /**
     * Delete the data of all users in the context.
     *
     * @param \context $context
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context instanceof \context_system) {
            $DB->delete_records('auth_wallet_confirm');
        }
    }

    /**
     * Delete the data of one user.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_system) {
                $DB->delete_records('auth_wallet_confirm', ['userid' => $contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Delete the data of the listed users.
     *
     * @param approved_userlist $userlist
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        if (!$userlist->get_context() instanceof \context_system) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $DB->delete_records_select('auth_wallet_confirm', "userid $insql", $params);
    }
}
