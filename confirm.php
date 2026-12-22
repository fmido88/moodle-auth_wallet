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
 * Confirm self registered user.
 *
 * @package     auth_wallet
 * @copyright   2023 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_wallet\output\topup_options;

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/auth.php');
require_once(__DIR__ . '/lib.php');
require_once($CFG->dirroot . '/enrol/wallet/locallib.php');
require_once($CFG->dirroot . '/login/lib.php');
require_once($CFG->libdir . '/authlib.php');
require_once($CFG->dirroot . '/user/editlib.php');

$p        = optional_param('p', '', PARAM_ALPHANUM);   // Parameter: secret.
$s        = optional_param('s', '', PARAM_RAW);        // Parameter: username.
$data     = optional_param('data', '', PARAM_RAW);
$redirect = optional_param('redirect', '', PARAM_URL);
if (empty($redirect)) {
    if (!empty($SESSION->wantsurl)) {
        $redirect = $SESSION->wantsurl;
    } else if ($base = get_user_preferences('auth_wallet_wantsurl', false)) {
        $redirect = $base;
    } else {
        $redirect = core_login_get_return_url();
    }
}
$redirect = new moodle_url($redirect);

if (!$redirect->is_local_url()) {
    // Never send a logged in user to an address outside this site (open redirect).
    $redirect = new moodle_url(core_login_get_return_url());
}

// Logout button pressed.
$logout = optional_param('logout', false, PARAM_BOOL);
if ($logout) {
    require_logout();
    redirect($CFG->wwwroot . '/');
    exit;
}

$emailconfirm = get_config('auth_wallet', 'emailconfirm');
$all = get_config('auth_wallet', 'all');

$PAGE->set_url('/auth/wallet/confirm.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('login');

// Installed is not enough, the plugin must be enabled.
if (!is_enabled_auth('wallet')) {
    throw new moodle_exception('confirmationnotenabled');
}

if (empty($all)) {
    $auth = signup_get_user_confirmation_authplugin();

    if (!$auth || $auth->authtype !== 'wallet') {
        throw new moodle_exception('confirmationnotenabled');
    }
}

$authplugin = new auth_plugin_wallet();
// True only when the request carries the secret of the user (the link sent to the user). A username alone proves nothing.
$validsecret = false;
// Part 1 of the code after pressing the confirmation link in email.
// Or redirected from the same page if email confirmation not required or already confirmed.
if ((!empty($p) && !empty($s)) || !empty($data)) {
    if (!empty($data)) {
        $dataelements = explode('/', $data, 2); // Stop after 1st slash. Rest is username.
        $usersecret = $dataelements[0];
        $username   = $dataelements[1];
    } else {
        $usersecret = $p;
        $username   = $s;
    }

    $user = get_complete_user_data('username', $username);
    if (!$user || isguestuser($user)) {
        // The same answer as for a wrong secret: it must not tell which usernames exist.
        redirect(new moodle_url('/login/index.php'), get_string('errorwhenconfirming'), null, 'error');
    }

    $validsecret = !empty($user->secret) && hash_equals((string)$user->secret, (string)$usersecret);

    // Check confirmation validation.
    $confirmed = $authplugin->user_confirm($username, $usersecret);

    switch ($confirmed) {
        case AUTH_CONFIRM_ALREADY:
        case AUTH_CONFIRM_OK:
            // The user has confirmed successfully, let's log them in.
            // Only a request that carries the secret of the user may log them in, and only to finish the confirmation:
            // the link of an account that is already confirmed is not a way to log in.
            $canlogin = $validsecret && $confirmed === AUTH_CONFIRM_OK;
            if (empty($user->suspended) && ($canlogin || (isloggedin() && $USER->id == $user->id))) {
                if (!isloggedin() || isguestuser() || $USER->id != $user->id) {
                    complete_user_login($user);

                    core\session\manager::apply_concurrent_login_limit($user->id, session_id());
                }

                // Check where to go, $redirect has a higher preference.
                if (!empty($redirect)) {
                    if (!empty($SESSION->wantsurl)) {
                        unset($SESSION->wantsurl);
                    }
                    redirect($redirect);
                }
            }
            break;
        default:
    }

    switch ($confirmed) {
        case AUTH_CONFIRM_ALREADY:
            // User already confirmed before.
            $PAGE->navbar->add(get_string("alreadyconfirmed"));
            $PAGE->set_title(get_string("alreadyconfirmed"));
            $PAGE->set_heading($COURSE->fullname);

            echo $OUTPUT->header();

            echo $OUTPUT->box_start('generalbox centerpara boxwidthnormal boxaligncenter');
            echo "<p>" . get_string("alreadyconfirmed") . "</p>\n";
            echo $OUTPUT->single_button(core_login_get_return_url(), get_string('courses'));
            echo $OUTPUT->box_end();

            echo $OUTPUT->footer();
            exit;
        case AUTH_CONFIRM_OK:
            $PAGE->navbar->add(get_string("confirmed"));
            $PAGE->set_title(get_string("confirmed"));
            $PAGE->set_heading($COURSE->fullname);

            echo $OUTPUT->header();

            echo $OUTPUT->box_start('generalbox centerpara boxwidthnormal boxaligncenter');
            echo "<h3>" . get_string("thanks") . ", " . fullname($USER) . "</h3>\n";
            echo "<p>" . get_string("confirmed") . "</p>\n";
            echo $OUTPUT->single_button(core_login_get_return_url(), get_string('continue'));
            echo $OUTPUT->box_end();

            echo $OUTPUT->footer();
            exit;
        case AUTH_CONFIRM_ERROR:
            // Error while confirming.
            redirect(new moodle_url('/login/index.php'), get_string('errorwhenconfirming'), null, 'error');
            exit;
        case AUTH_CONFIRM_FAIL:
            // If AUTH_CONFIRM_FAIL means that the user not confirmed yet, go to part 2 of the code.
            break;
        default:
            // Do nothing.
    }
}

// Part 2 of the code.
// The user confirmed by email or not required for confirmation.
// This will display the payment options.

// Get username from the passed parameters.
if (!empty($data)) {
    $dataelements = explode('/', $data, 2); // Stop after 1st slash. Rest is username.
    $username   = $dataelements[1];
} else if (!empty($s)) {
    $username   = $s;
}

// The user of the confirmation link (only with its secret), or the user already logged in for payments.
// A username without the secret never selects a user: it would let anybody act as that user.
if (!empty($username) && $validsecret) {
    $user = get_complete_user_data('username', $username);
} else if (isloggedin() && !isguestuser()) {
    global $USER;
    $user = fullclone($USER);
} else {
    $user = null;
}

if (!empty($user) && is_object($user) && !isguestuser($user)) {
    // Check if the user already confirmed by payments or not.
    $payconfirm = auth_wallet_is_confirmed($user);
    $all = get_config('auth_wallet', 'all');
    if (empty($user->suspended)) {
        if (
            !empty($user->confirmed)
            || empty($emailconfirm) // The user already confirmed by email or not required.
                && (
                    $user->auth == 'wallet' // This user auth must be wallet.
                    || ( // Or any other auth but with configuration all enabled.
                        !empty($all)
                        && (empty($user->secret) || !empty($user->confirmed))
                        )
                )
        ) {
            // Reaching this part of the code means either the user confirmed by email already and wait payment confirmation,
            // or confirmation by email is disabled.

            // Prepare redirection url.
            if (!empty($user->confirmed)) {
                $url = $redirect;
            } else {
                $params = [
                    's' => (empty($s)) ? $user->username : $s,
                ];
                if (empty($user->secret)) {
                    $user->secret = random_string(15);
                    $DB->set_field('user', 'secret', $user->secret, ['id' => $user->id]);
                }
                $params['p'] = $user->secret;
                $params['redirect'] = $redirect;
                $url = new moodle_url('/auth/wallet/confirm.php', $params);
            }

            // Login the user to enable payment, only when the secret of the confirmation link was given.
            if ((!isloggedin() || empty($user->id)) && $validsecret) {
                $user = complete_user_login($user);

                core\session\manager::apply_concurrent_login_limit($user->id, session_id());
            }

            require_login(null, false);

            if (!empty($payconfirm)) {
                // Already confirmed by payment.
                // Redirect to set them confirmed.
                redirect($url);
            } else {
                // Display the payment page.
                $PAGE->set_title($COURSE->fullname);
                $PAGE->set_heading($COURSE->fullname);

                echo $OUTPUT->header();

                echo $OUTPUT->box_start('generalbox centerpara boxwidthnormal boxaligncenter');
                $balance = (new enrol_wallet\local\wallet\balance($user->id))->get_total_balance();
                $confirmmethod = get_config('auth_wallet', 'criteria');

                $a = [
                    'balance'  => $balance,
                    'currency' => enrol_wallet\local\config::make()->currency,
                    'name'     => fullname($user),
                ];

                $renderer = enrol_wallet\output\helper::get_wallet_renderer();
                $topupoption = $renderer->render(new topup_options());

                if ($confirmmethod === 'balance') {
                    // Minimum balance required.
                    $extrafee = get_config('auth_wallet', 'extra_fee');
                    $a['required'] = get_config('auth_wallet', 'required_balance');
                    $a['rest'] = ($a['required'] - $balance);
                    $a['extrafee'] = !empty($extrafee) ? get_string('extrafeerequired', 'auth_wallet', $extrafee) : '';
                    echo get_string('payment_required', 'auth_wallet', $a);
                    echo $topupoption;
                } else if ($confirmmethod === 'fee') {
                    // Signup fee required.
                    $a['required'] = get_config('auth_wallet', 'required_fee');
                    $a['rest'] = ($a['required'] - $balance);

                    echo get_string('fee_required', 'auth_wallet', $a);
                    echo $topupoption;
                } else {
                    // Shouldn't happen.
                    echo $OUTPUT->notification(get_string('settingerror', 'auth_wallet'), 'error', false);
                }

                $url = new moodle_url('/auth/wallet/confirm.php', ['logout' => 1]);
                echo $OUTPUT->single_button($url, get_string('logout'));

                echo $OUTPUT->box_end();

                echo $OUTPUT->footer();
                exit;
            }
        }
    }
}

// Not recognized user, suspended user or not confirmed by email yet.
redirect(new moodle_url('/login/index.php'), get_string('errorwhenconfirming'), null, 'error');
