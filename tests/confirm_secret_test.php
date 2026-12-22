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

namespace auth_wallet;

/**
 * Tests that the confirmation of a wallet user needs the secret of that user.
 *
 * @package    auth_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \auth_plugin_wallet
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\auth_plugin_wallet::class)]
final class confirm_secret_test extends \advanced_testcase {
    /**
     * Create an unconfirmed wallet user with a secret and set the plugin up.
     *
     * @return \stdClass the user
     */
    private function create_pending_user(): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/auth/wallet/auth.php');
        require_once($CFG->dirroot . '/auth/wallet/lib.php');
        $this->resetAfterTest();
        set_config('all', 0, 'auth_wallet');
        set_config('emailconfirm', 0, 'auth_wallet');
        set_config('criteria', 'balance', 'auth_wallet');
        set_config('required_balance', 50, 'auth_wallet');
        set_config('extra_fee', 0, 'auth_wallet');
        set_config('required_fee', 0, 'auth_wallet');
        return $this->getDataGenerator()->create_user([
            'auth' => 'wallet',
            'confirmed' => 0,
            'secret' => 'rightsecret123',
        ]);
    }

    /**
     * A wrong secret must not confirm the user.
     */
    public function test_wrong_secret_does_not_confirm(): void {
        global $DB;
        $user = $this->create_pending_user();

        $result = (new \auth_plugin_wallet())->user_confirm($user->username, 'wrongsecret');

        $this->assertSame(AUTH_CONFIRM_FAIL, $result);
        $this->assertEquals(0, $DB->get_field('user', 'confirmed', ['id' => $user->id]));
    }

    /**
     * An empty secret must not confirm the user, even if the stored secret is empty too.
     */
    public function test_empty_secret_does_not_confirm(): void {
        global $DB;
        $user = $this->create_pending_user();

        $result = (new \auth_plugin_wallet())->user_confirm($user->username, '');
        $this->assertSame(AUTH_CONFIRM_FAIL, $result);
        $this->assertEquals(0, $DB->get_field('user', 'confirmed', ['id' => $user->id]));

        // A user without a stored secret cannot be confirmed with any value.
        $DB->set_field('user', 'secret', '', ['id' => $user->id]);
        $result = (new \auth_plugin_wallet())->user_confirm($user->username, 'anything');
        $this->assertSame(AUTH_CONFIRM_FAIL, $result);
        $this->assertEquals(0, $DB->get_field('user', 'confirmed', ['id' => $user->id]));
    }

    /**
     * The right secret confirms the account, and the payment is still required afterwards.
     */
    public function test_right_secret_confirms_but_payment_is_still_required(): void {
        global $DB;
        $user = $this->create_pending_user();

        $result = (new \auth_plugin_wallet())->user_confirm($user->username, 'rightsecret123');

        $this->assertSame(AUTH_CONFIRM_FAIL, $result, 'The required balance was not paid yet.');
        $this->assertEquals(1, $DB->get_field('user', 'confirmed', ['id' => $user->id]));
    }
}
