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

namespace auth_wallet;

use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests of the first payment in the Moodle app.
 *
 * @package    auth_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \auth_wallet\mobile
 * @covers     ::auth_wallet_is_exempt
 * @covers     ::auth_wallet_override_webservice_execution
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\auth_wallet\mobile::class)]
final class mobile_test extends \advanced_testcase {
    /**
     * A fee of 30 is required, also in the app.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/auth/wallet/lib.php');
        $this->resetAfterTest();

        set_config('auth', 'email,wallet');
        $settings = ['all' => 0, 'criteria' => 'fee', 'required_fee' => 30, 'required_balance' => 50, 'extra_fee' => 0];

        foreach ($settings + ['mobileblock' => 1] as $name => $value) {
            set_config($name, $value, 'auth_wallet');
        }
    }

    /**
     * Log in a new user.
     *
     * @param  float  $amount the balance.
     * @param  string $auth
     * @return \stdClass
     */
    private function login_user(float $amount = 0, string $auth = 'wallet'): \stdClass {
        $user = $this->getDataGenerator()->create_user(['auth' => $auth]);

        if ($amount > 0) {
            (new balance_op($user->id))->credit($amount, balance_op::OTHER);
        }
        $this->setUser($user);

        return $user;
    }

    /**
     * Send a request as the app does. Tests are not web service requests, so only that check is replaced.
     *
     * @param  string $function
     * @param  array  $params
     * @return string the error code, empty if the request is not stopped.
     */
    private function send(string $function = 'core_course_get_contents', array $params = []): string {
        $app = new class extends mobile {
            #[\Override]
            protected static function is_app_request(): bool {
                return true;
            }
        };

        try {
            $app::check_request($function, $params);
        } catch (\moodle_exception $e) {
            $this->assertSame('auth_wallet', $e->module);
            $this->assertStringContainsString((string)$e->a, $e->getMessage());

            return $e->errorcode;
        }

        return '';
    }

    /**
     * Only login and the wallet work before the payment, and nothing is stopped when the setting is off.
     */
    public function test_unpaid_user(): void {
        $this->login_user(10);

        $this->assertSame('mobile_feerequired', $this->send());
        $this->assertSame('mobile_feerequired', $this->send('enrol_wallet_mobile_enrol'));
        $this->assertSame('mobile_feerequired', $this->send('tool_mobile_get_content', ['block_wallet', 'mobile_block', []]));
        $this->assertSame('mobile_feerequired', $this->send('core_webservice_get_site_info_other'));

        $this->assertSame('', $this->send('core_webservice_get_site_info'));
        $this->assertSame('', $this->send('tool_mobile_call_external_functions'));
        $this->assertSame('', $this->send('tool_mobile_get_content', ['enrol_wallet', 'mobile_wallet', []]));
        $this->assertSame('', $this->send('enrol_wallet_mobile_coupon'));
        $this->assertSame('', $this->send('core_enrol_get_users_courses', [1]));

        set_config('criteria', 'balance', 'auth_wallet');
        $this->assertSame('mobile_balancerequired', $this->send());

        set_config('mobileblock', 0, 'auth_wallet');
        $this->assertSame('', $this->send());
    }

    /**
     * The fee is taken one time, also when each request has a new session as in the app.
     */
    public function test_fee_is_taken_once(): void {
        global $SESSION;
        $user = $this->login_user(100);

        // Login takes nothing, the first request that needs the payment does.
        $this->assertSame('', $this->send('core_webservice_get_site_info'));
        $this->assertEqualsWithDelta(100, (new balance($user->id))->get_total_balance(), 0.001);

        for ($i = 0; $i < 3; $i++) {
            $this->assertSame('', $this->send());
            unset($SESSION->auth_wallet_confirmed);
            $this->setUser(\core_user::get_user($user->id));
        }
        $this->assertEqualsWithDelta(70, (new balance($user->id))->get_total_balance(), 0.001);
    }

    /**
     * The wallet page is opened after the fee is taken, not before it.
     */
    public function test_wallet_page_takes_the_fee(): void {
        $user = $this->login_user(100);

        $this->assertSame('', $this->send('tool_mobile_get_content', ['enrol_wallet', 'mobile_wallet', []]));
        $this->assertEqualsWithDelta(70, (new balance($user->id))->get_total_balance(), 0.001);
        $this->assertSame('', $this->send());
        $this->assertEqualsWithDelta(70, (new balance($user->id))->get_total_balance(), 0.001);
    }

    /**
     * Administrators and the users of other methods are not stopped, unless it applies to all.
     */
    public function test_exempt_users(): void {
        $this->setAdminUser();
        $this->assertSame('', $this->send());

        $this->login_user(0, 'manual');
        $this->assertSame('', $this->send());

        // The state of the session is that of one setting, a real request has a new session.
        set_config('all', 1, 'auth_wallet');
        $this->login_user(0, 'manual');
        $this->assertSame('mobile_feerequired', $this->send());

        $this->setAdminUser();
        $this->assertSame('', $this->send());

        // Without the plugin there is no page to pay.
        set_config('auth', 'email');
        $this->login_user(0, 'manual');
        $this->assertSame('', $this->send());
    }

    /**
     * Only the tokens of the app are checked. Other requests, such as those of the website, are never stopped.
     */
    public function test_other_requests(): void {
        global $DB;
        $user = $this->login_user();
        $create = function (int $serviceid) use ($DB, $user): string {
            $token = md5(random_string(20));
            $DB->insert_record('external_tokens', (object)[
                'token' => $token, 'tokentype' => EXTERNAL_TOKEN_PERMANENT, 'userid' => $user->id, 'creatorid' => $user->id,
                'externalserviceid' => $serviceid, 'contextid' => SYSCONTEXTID, 'timecreated' => time(),
            ]);

            return $token;
        };
        $app = $DB->get_field('external_services', 'id', ['shortname' => MOODLE_OFFICIAL_MOBILE_SERVICE], MUST_EXIST);
        $other = $DB->insert_record('external_services', (object)[
            'name' => 'Other', 'enabled' => 1, 'restrictedusers' => 0, 'shortname' => 'other', 'timecreated' => time(),
        ]);

        $this->assertTrue(mobile::is_app_token($create($app)));
        $this->assertFalse(mobile::is_app_token($create($other)));
        $this->assertFalse(mobile::is_app_token(''));
        $this->assertFalse(auth_wallet_override_webservice_execution((object)['name' => 'core_course_get_contents'], []));
    }
}
