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

namespace auth_wallet\task;

use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests of the cleanup of not confirmed users.
 *
 * @package    auth_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \auth_wallet\task\nonconfirmed_cleanup
 */
#[\PHPUnit\Framework\Attributes\CoversClass(nonconfirmed_cleanup::class)]
final class nonconfirmed_cleanup_test extends \advanced_testcase {
    /**
     * Set the plugin up.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        set_config('all', 0, 'auth_wallet');
        set_config('criteria', 'balance', 'auth_wallet');
        set_config('required_balance', 50, 'auth_wallet');
        set_config('extra_fee', 0, 'auth_wallet');
        set_config('deleteunconfirmed', 1);
        config::make()->newusergift = 0;
    }

    /**
     * Create a wallet user who signed up some time ago.
     *
     * @param int $confirmed the state of the confirmation record
     * @param int $age seconds since the sign up
     * @return \stdClass
     */
    private function create_signup(int $confirmed = 0, int $age = DAYSECS): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user(['auth' => 'wallet', 'confirmed' => $confirmed]);
        $DB->insert_record('auth_wallet_confirm', [
            'userid' => $user->id,
            'confirmed' => $confirmed,
            'timecreated' => time() - $age,
            'timemodified' => time() - $age,
        ]);
        return $user;
    }

    /**
     * Run the task with an empty session cache.
     */
    private function run_task(): void {
        global $SESSION;
        unset($SESSION->auth_wallet_confirmed);

        ob_start();
        (new nonconfirmed_cleanup())->execute();
        ob_end_clean();
    }

    /**
     * Whether the user was deleted.
     *
     * @param \stdClass $user
     * @return bool
     */
    private function is_deleted(\stdClass $user): bool {
        global $DB;
        return (bool)$DB->get_field('user', 'deleted', ['id' => $user->id]);
    }

    /**
     * An old unconfirmed user is deleted with the confirmation record.
     */
    public function test_deletes_old_unconfirmed_user(): void {
        global $DB;
        $user = $this->create_signup();

        $this->run_task();

        $this->assertTrue($this->is_deleted($user));
        $this->assertFalse($DB->record_exists('auth_wallet_confirm', ['userid' => $user->id]));
    }

    /**
     * A new unconfirmed user and a confirmed user are kept.
     */
    public function test_keeps_recent_and_confirmed_users(): void {
        $recent = $this->create_signup(0, MINSECS);
        $confirmed = $this->create_signup(1);

        $this->run_task();

        $this->assertFalse($this->is_deleted($recent));
        $this->assertFalse($this->is_deleted($confirmed));
    }

    /**
     * A user who paid into the wallet is kept.
     */
    public function test_keeps_user_with_paid_balance(): void {
        global $DB;
        $user = $this->create_signup();
        (new balance_op($user->id))->credit(10, balance_op::C_PAYMENT);

        $this->run_task();

        $this->assertFalse($this->is_deleted($user));
        $this->assertTrue($DB->record_exists('auth_wallet_confirm', ['userid' => $user->id]));
    }

    /**
     * Nothing happens when the site never deletes unconfirmed users.
     */
    public function test_does_nothing_when_deleting_is_off(): void {
        global $DB;
        set_config('deleteunconfirmed', 0);
        $user = $this->create_signup();

        $this->expectOutputRegex('/deleteunconfirmed/');
        (new nonconfirmed_cleanup())->execute();

        $this->assertFalse($this->is_deleted($user));
        $this->assertTrue($DB->record_exists('auth_wallet_confirm', ['userid' => $user->id]));
    }
}
