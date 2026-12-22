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

/**
 * Behat page URLs of auth_wallet.
 *
 * @package    auth_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat page URLs of auth_wallet.
 *
 * @package    auth_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_auth_wallet extends behat_base {
    /**
     * Convert page names to URLs.
     *
     * Recognised page names: "Sign up" and "Manual confirmation".
     *
     * @param string $page name of the page
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'sign up':
                return new moodle_url('/login/signup.php');

            case 'manual confirmation':
                return new moodle_url('/auth/wallet/manualconfirm.php');

            default:
                throw new Exception('Unrecognised auth_wallet page "' . $page . '".');
        }
    }

    /**
     * Convert page names and identifiers to URLs.
     *
     * Recognised page type: "Wrong confirmation link", identified by the username.
     *
     * @param string $type type of the page
     * @param string $identifier the username
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        switch (strtolower($type)) {
            case 'wrong confirmation link':
                return new moodle_url('/auth/wallet/confirm.php', ['p' => 'notthesecret', 's' => $identifier]);

            default:
                throw new Exception('Unrecognised auth_wallet page type "' . $type . '".');
        }
    }
}
