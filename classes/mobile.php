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

use core\exception\moodle_exception;
use core\lock\lock_config;

/**
 * The first payment in the Moodle app.
 *
 * @package    auth_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * What works in the app before the payment: login, the pages of the site policy, and adding balance by a coupon.
     * Names that end with "_" are prefixes. The content of the pages is checked in {@see self::is_allowed()}.
     * @var string[]
     */
    protected const ALLOWED = [
        'core_webservice_get_site_info',
        'core_user_add_user_device',
        'core_user_remove_user_device',
        'core_user_agree_site_policy',
        // The names of the courses only. Without it the user menu of the app never ends loading.
        'core_enrol_get_users_courses',
        'enrol_wallet_mobile_coupon',
        'tool_mobile_',
        'tool_policy_',
    ];

    /**
     * Stop a web service of the app if the current user did not make the first payment.
     *
     * @param  string $function the name of the web service.
     * @param  array  $params   its parameters, in the order of the definition.
     * @throws moodle_exception with what the user has to do.
     */
    public static function check_request(string $function, array $params): void {
        if (!get_config('auth_wallet', 'mobileblock')) {
            return;
        }

        $allowed = self::is_allowed($function, $params);

        // The wallet page always opens, but the fee is taken before it, so that it shows the right balance.
        if ($allowed && $function !== 'tool_mobile_get_content') {
            return;
        }

        if (!static::is_app_request() || !self::must_pay() || $allowed) {
            return;
        }

        $config = get_config('auth_wallet');
        $isfee = $config->criteria === 'fee';
        $amount = format_float((float)($isfee ? $config->required_fee ?? 0 : $config->required_balance ?? 0), 2);
        $currency = (string)get_config('enrol_wallet', 'currency');

        throw new moodle_exception(
            $isfee ? 'mobile_feerequired' : 'mobile_balancerequired',
            'auth_wallet',
            '',
            trim("$amount $currency")
        );
    }

    /**
     * Does this web service work before the payment?
     *
     * @param  string $function
     * @param  array  $params
     * @return bool
     */
    public static function is_allowed(string $function, array $params): bool {
        if ($function === 'tool_mobile_get_content') {
            // The pages of the plugins in the app: only the wallet, to see the balance and use a coupon.
            return ($params[0] ?? '') === 'enrol_wallet';
        }

        foreach (self::ALLOWED as $name) {
            if ($function === $name || (str_ends_with($name, '_') && str_starts_with($function, $name))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Is this request from the app?
     * @return bool
     */
    protected static function is_app_request(): bool {
        return WS_SERVER && self::is_app_token(optional_param('wstoken', '', PARAM_ALPHANUM));
    }

    /**
     * Does this token belong to the service of the app? The tokens of other services are never stopped.
     *
     * @param  string $token
     * @return bool
     */
    public static function is_app_token(string $token): bool {
        global $DB;

        return $token !== '' && $DB->record_exists_sql(
            'SELECT 1
               FROM {external_tokens} t
               JOIN {external_services} s ON s.id = t.externalserviceid
              WHERE t.token = :token AND s.shortname = :service',
            ['token' => $token, 'service' => MOODLE_OFFICIAL_MOBILE_SERVICE]
        );
    }

    /**
     * Must the current user still make the first payment? The rules are those of the website.
     * As there, the fee is taken here once the balance is enough.
     *
     * @return bool
     */
    public static function must_pay(): bool {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/auth/wallet/lib.php');

        if (
            !isloggedin() || isguestuser()
            || get_user_preferences('auth_wallet_balanceconfirm', false, $USER)
            || auth_wallet_is_exempt($USER)
            || !is_enabled_auth('wallet')
        ) {
            return false;
        }

        // The app sends many requests at the same time, only one of them may take the fee.
        $lock = lock_config::get_lock_factory('auth_wallet')->get_lock("confirm_{$USER->id}", 10);

        if (!$lock) {
            return !$DB->record_exists('auth_wallet_confirm', ['userid' => $USER->id, 'confirmed' => 1]);
        }

        try {
            return !auth_wallet_is_confirmed($USER);
        } finally {
            $lock->release();
        }
    }
}
