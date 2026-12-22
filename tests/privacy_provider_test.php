<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace auth_wallet\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\tests\provider_testcase;

/**
 * Privacy provider tests for auth_wallet.
 *
 * @package    auth_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \auth_wallet\privacy\provider
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\auth_wallet\privacy\provider::class)]
final class privacy_provider_test extends provider_testcase {
    /**
     * Create two users with a confirmation record each.
     *
     * @return array the two users
     */
    private function setup_data(): array {
        global $DB;
        $this->resetAfterTest();
        $u1 = $this->getDataGenerator()->create_user();
        $u2 = $this->getDataGenerator()->create_user();
        foreach ([$u1, $u2] as $u) {
            $DB->insert_record(
                'auth_wallet_confirm',
                ['userid' => $u->id, 'confirmed' => 1, 'timecreated' => time(), 'timemodified' => time()]
            );
        }
        return [$u1, $u2];
    }

    /**
     * The context list holds the system context only for users with data.
     */
    public function test_get_contexts_for_userid(): void {
        [$u1] = $this->setup_data();
        $nodata = $this->getDataGenerator()->create_user();

        $this->assertEquals([\context_system::instance()->id], provider::get_contexts_for_userid($u1->id)->get_contextids());
        $this->assertEmpty(provider::get_contexts_for_userid($nodata->id)->get_contextids());
    }

    /**
     * Both users are listed in the system context.
     */
    public function test_get_users_in_context(): void {
        [$u1, $u2] = $this->setup_data();
        $userlist = new userlist(\context_system::instance(), 'auth_wallet');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$u1->id, $u2->id], $userlist->get_userids());
    }

    /**
     * Exporting writes the record of the user.
     */
    public function test_export_user_data(): void {
        [$u1] = $this->setup_data();
        $context = \context_system::instance();
        provider::export_user_data(new approved_contextlist($u1, 'auth_wallet', [$context->id]));
        $this->assertTrue(\core_privacy\local\request\writer::with_context($context)->has_any_data());
    }

    /**
     * Deleting one user keeps the other user's record.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        [$u1, $u2] = $this->setup_data();
        provider::delete_data_for_user(new approved_contextlist($u1, 'auth_wallet', [\context_system::instance()->id]));
        $this->assertFalse($DB->record_exists('auth_wallet_confirm', ['userid' => $u1->id]));
        $this->assertTrue($DB->record_exists('auth_wallet_confirm', ['userid' => $u2->id]));
    }

    /**
     * Deleting a list of users and all users.
     */
    public function test_delete_data_for_users_and_all(): void {
        global $DB;
        [$u1, $u2] = $this->setup_data();
        $context = \context_system::instance();
        provider::delete_data_for_users(new approved_userlist($context, 'auth_wallet', [$u2->id]));
        $this->assertTrue($DB->record_exists('auth_wallet_confirm', ['userid' => $u1->id]));
        $this->assertFalse($DB->record_exists('auth_wallet_confirm', ['userid' => $u2->id]));

        provider::delete_data_for_all_users_in_context($context);
        $this->assertEquals(0, $DB->count_records('auth_wallet_confirm'));
    }
}
