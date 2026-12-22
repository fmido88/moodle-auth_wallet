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
 * Tests of the hook callbacks.
 *
 * @package    auth_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \auth_wallet\callbacks
 */
#[\PHPUnit\Framework\Attributes\CoversClass(callbacks::class)]
final class callbacks_test extends \advanced_testcase {
    /**
     * The payment confirmation is offered as a bulk user action.
     */
    public function test_bulk_user_action_is_added(): void {
        $hook = new \core_user\hook\extend_bulk_user_actions();

        callbacks::bulk_user_actions($hook);

        $category = $hook->find_action_category('auth_wallet_bulk_confirm');
        $this->assertNotNull($category);
        $action = $hook->get_actions()[$category]['auth_wallet_bulk_confirm'];
        $this->assertSame('/auth/wallet/bulkconfirm.php', $action->url->out_as_local_url(false));
    }
}
