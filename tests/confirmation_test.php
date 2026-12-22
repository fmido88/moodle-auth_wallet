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

use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests of the payment confirmation rules.
 *
 * @package    auth_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::auth_wallet_check_conditions
 * @covers     ::auth_wallet_is_confirmed
 * @covers     ::auth_wallet_set_confirmed
 * @covers     ::auth_wallet_should_redirect
 * @covers     ::auth_wallet_check_extrafee_validation
 * @covers     \auth_plugin_wallet
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\auth_plugin_wallet::class)]
final class confirmation_test extends \advanced_testcase {
    /**
     * Load the plugin and set all of its settings.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/auth/wallet/auth.php');
        require_once($CFG->dirroot . '/auth/wallet/lib.php');
        $this->resetAfterTest();

        set_config('all', 0, 'auth_wallet');
        set_config('emailconfirm', 0, 'auth_wallet');
        set_config('criteria', 'balance', 'auth_wallet');
        set_config('required_balance', 50, 'auth_wallet');
        set_config('extra_fee', 0, 'auth_wallet');
        set_config('required_fee', 30, 'auth_wallet');
    }

    /**
     * Create a user and credit the wallet.
     *
     * @param float $amount the balance to add
     * @param array $record extra user fields
     * @return \stdClass
     */
    private function create_wallet_user(float $amount = 0, array $record = []): \stdClass {
        $user = $this->getDataGenerator()->create_user($record + ['auth' => 'wallet']);
        if ($amount > 0) {
            (new balance_op($user->id))->credit($amount, balance_op::C_PAYMENT);
        }
        return $user;
    }

    /**
     * The current total balance of a user.
     *
     * @param \stdClass $user
     * @return float
     */
    private function get_balance(\stdClass $user): float {
        return (new balance($user->id))->get_total_balance();
    }

    /**
     * Forget the confirmation state cached in the session.
     */
    private function reset_session(): void {
        global $SESSION;
        unset($SESSION->auth_wallet_confirmed);
    }

    /**
     * Cases for the confirmation conditions.
     *
     * @return array
     */
    public static function conditions_provider(): array {
        return [
            'balance enough' => ['balance', 0, 80, true, 80],
            'balance exactly the required' => ['balance', 0, 50, true, 50],
            'balance not enough' => ['balance', 0, 49, false, 49],
            'balance with extra fee' => ['balance', 5, 80, true, 75],
            'balance with extra fee not enough' => ['balance', 5, 20, false, 20],
            'fee enough' => ['fee', 0, 80, true, 50],
            'fee not enough' => ['fee', 0, 29, false, 29],
        ];
    }

    /**
     * The balance and fee criteria, and what is taken from the wallet.
     *
     * @dataProvider conditions_provider
     * @param string $criteria
     * @param float $extrafee
     * @param float $amount the balance of the user
     * @param bool $expected
     * @param float $balanceafter
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('conditions_provider')]
    public function test_check_conditions(
        string $criteria,
        float $extrafee,
        float $amount,
        bool $expected,
        float $balanceafter
    ): void {
        set_config('criteria', $criteria, 'auth_wallet');
        set_config('extra_fee', $extrafee, 'auth_wallet');
        $user = $this->create_wallet_user($amount);

        $this->assertSame($expected, auth_wallet_check_conditions($user));
        $this->assertEquals($balanceafter, $this->get_balance($user));
    }

    /**
     * An unconfirmed account never meets the conditions.
     */
    public function test_unconfirmed_user_does_not_meet_conditions(): void {
        $user = $this->create_wallet_user(80, ['confirmed' => 0]);

        $this->assertFalse(auth_wallet_check_conditions($user));
        $this->assertFalse((bool)auth_wallet_is_confirmed($user));
        $this->assertEquals(80, $this->get_balance($user));
    }

    /**
     * A user with a too low balance is not confirmed and nothing is stored.
     */
    public function test_is_confirmed_with_low_balance(): void {
        global $DB;
        $user = $this->create_wallet_user(10);

        $this->assertFalse((bool)auth_wallet_is_confirmed($user));
        $this->assertFalse($DB->record_exists('auth_wallet_confirm', ['userid' => $user->id, 'confirmed' => 1]));
    }

    /**
     * The fees are taken once, also when the user is checked again later.
     */
    public function test_fee_is_charged_once(): void {
        global $DB;

        foreach (['fee' => 50, 'balance' => 75] as $criteria => $balanceafter) {
            set_config('criteria', $criteria, 'auth_wallet');
            set_config('extra_fee', 5, 'auth_wallet');
            $user = $this->create_wallet_user(80);

            $this->reset_session();
            $this->assertTrue((bool)auth_wallet_is_confirmed($user));
            $this->assertEquals($balanceafter, $this->get_balance($user));

            $this->reset_session();
            $user = get_complete_user_data('id', $user->id);
            $this->assertTrue((bool)auth_wallet_is_confirmed($user));
            $this->assertEquals($balanceafter, $this->get_balance($user));
            $this->assertEquals(1, $DB->count_records('auth_wallet_confirm', ['userid' => $user->id]));
        }
    }

    /**
     * Setting a user as confirmed stores the record, the preference and confirms the account.
     */
    public function test_set_confirmed(): void {
        global $DB;
        $user = $this->create_wallet_user(0, ['confirmed' => 0]);

        auth_wallet_set_confirmed($user);

        $this->assertEquals(1, $DB->get_field('user', 'confirmed', ['id' => $user->id]));
        $this->assertEquals(1, $DB->get_field('auth_wallet_confirm', 'confirmed', ['userid' => $user->id]));
        $this->assertNotEmpty(get_user_preferences('auth_wallet_balanceconfirm', false, $user->id));
        $this->assertTrue(auth_wallet_is_session_confirmed($user->id));

        // A second call updates the same record.
        auth_wallet_set_confirmed($user);
        $this->assertEquals(1, $DB->count_records('auth_wallet_confirm', ['userid' => $user->id]));
    }

    /**
     * Users of other authentication methods are only checked when "Apply to all" is on.
     */
    public function test_other_auth_methods(): void {
        $user = $this->create_wallet_user(0, ['auth' => 'manual']);

        $this->assertTrue(auth_wallet_check_conditions($user));
        $this->assertTrue((bool)auth_wallet_is_confirmed($user));

        set_config('all', 1, 'auth_wallet');
        $this->reset_session();
        $this->assertFalse(auth_wallet_check_conditions($user));
        $this->assertFalse((bool)auth_wallet_is_confirmed($user));

        (new balance_op($user->id))->credit(60, balance_op::C_PAYMENT);
        $this->reset_session();
        $this->assertTrue((bool)auth_wallet_is_confirmed($user));
    }

    /**
     * Pages which never redirect to the payment page, and pages which do.
     */
    public function test_should_redirect(): void {
        $excluded = [
            '/auth/wallet/confirm.php',
            '/login/index.php',
            '/user/profile.php',
            '/user/edit.php',
            '/payment/gateway/paypal/index.php',
            '/enrol/wallet/extra/wallet.php',
        ];
        foreach ($excluded as $path) {
            $this->assertFalse(auth_wallet_should_redirect(new \moodle_url($path)), $path);
        }

        $this->assertTrue(auth_wallet_should_redirect(new \moodle_url('/course/view.php', ['id' => 2])));
        $this->assertTrue(auth_wallet_should_redirect(new \moodle_url('/my/courses.php')));
        $this->assertFalse(auth_wallet_should_redirect(new \moodle_url('https://elsewhere.invalid/course/view.php')));
    }

    /**
     * The state kept in the session is only used for its own user.
     */
    public function test_session_state_belongs_to_one_user(): void {
        $paid = $this->create_wallet_user(80);
        $unpaid = $this->create_wallet_user(10);

        $this->assertTrue((bool)auth_wallet_is_confirmed($paid));
        $this->assertFalse((bool)auth_wallet_is_confirmed($unpaid));
        $this->assertTrue((bool)auth_wallet_is_confirmed($paid));
    }

    /**
     * Nothing is taken from the wallet by a request with a wrong secret.
     */
    public function test_wrong_secret_takes_no_fee(): void {
        set_config('criteria', 'fee', 'auth_wallet');
        $user = $this->create_wallet_user(80, ['secret' => 'abc123']);
        $plugin = new \auth_plugin_wallet();

        $this->assertSame(AUTH_CONFIRM_FAIL, $plugin->user_confirm($user->username, 'wrong'));
        $this->assertEquals(80, $this->get_balance($user));

        $this->assertSame(AUTH_CONFIRM_ALREADY, $plugin->user_confirm($user->username, 'abc123'));
        $this->assertEquals(50, $this->get_balance($user));
    }

    /**
     * An unknown user name is an error.
     */
    public function test_user_confirm_unknown_user(): void {
        $this->assertSame(AUTH_CONFIRM_ERROR, (new \auth_plugin_wallet())->user_confirm('nobody', 'abc123'));
    }

    /**
     * A user who is confirmed and paid is already confirmed.
     */
    public function test_user_confirm_already(): void {
        $user = $this->create_wallet_user(80, ['secret' => 'abc123']);

        $result = (new \auth_plugin_wallet())->user_confirm($user->username, 'abc123');

        $this->assertSame(AUTH_CONFIRM_ALREADY, $result);
    }

    /**
     * A paid account which still has to use its link is confirmed, and the wanted page is restored.
     */
    public function test_user_confirm_ok(): void {
        global $DB, $SESSION;
        $user = $this->create_wallet_user(0, ['confirmed' => 0, 'secret' => 'abc123']);
        set_user_preference('auth_wallet_balanceconfirm', true, $user->id);
        set_user_preference('auth_wallet_wantsurl', 'https://www.example.com/moodle/course/view.php?id=2', $user->id);

        $result = (new \auth_plugin_wallet())->user_confirm($user->username, 'abc123');

        $this->assertSame(AUTH_CONFIRM_OK, $result);
        $this->assertEquals(1, $DB->get_field('user', 'confirmed', ['id' => $user->id]));
        $this->assertSame('https://www.example.com/moodle/course/view.php?id=2', $SESSION->wantsurl);
        $this->assertNull(get_user_preferences('auth_wallet_wantsurl', null, $user->id));
    }

    /**
     * A user of another authentication method is not confirmed by this plugin, whatever the secret is.
     */
    public function test_user_confirm_other_auth_method(): void {
        $user = $this->create_wallet_user(0, ['auth' => 'manual', 'secret' => 'abc123']);

        foreach (['', 'wrong', 'abc123'] as $secret) {
            $this->assertSame(AUTH_CONFIRM_ERROR, (new \auth_plugin_wallet())->user_confirm($user->username, $secret));
        }
    }

    /**
     * The extra fee cannot stay above the required balance.
     */
    public function test_extra_fee_is_limited_to_required_balance(): void {
        set_config('extra_fee', 70, 'auth_wallet');

        try {
            auth_wallet_check_extrafee_validation();
            $this->fail('A redirect with an error message was expected.');
        } catch (\moodle_exception $e) {
            $this->assertEquals(50, get_config('auth_wallet', 'extra_fee'));
        }
    }

    /**
     * A valid extra fee, or an extra fee with the fee criteria, is left as it is.
     */
    public function test_valid_extra_fee_is_kept(): void {
        set_config('extra_fee', 50, 'auth_wallet');
        auth_wallet_check_extrafee_validation();
        $this->assertEquals(50, get_config('auth_wallet', 'extra_fee'));

        set_config('criteria', 'fee', 'auth_wallet');
        set_config('extra_fee', 70, 'auth_wallet');
        auth_wallet_check_extrafee_validation();
        $this->assertEquals(70, get_config('auth_wallet', 'extra_fee'));
    }
}
