# Signup with Wallet Balance Confirm #

[![Moodle Plugin CI](https://github.com/fmido88/moodle-auth_wallet/actions/workflows/moodle-ci.yml/badge.svg)](https://github.com/fmido88/moodle-auth_wallet/actions/workflows/moodle-ci.yml)

Self-registration auth plugin with email confirmation and/or minimum balance confirmation.

This plugin provide the ability to let users to self-register themselves and confirm the account by charging their wallet (provided by enrol wallet) by minimum amount also option to confirm by email (both confirmations could be coexist).

## Features ##

* Self-registration with the "Create new account" button of the login page.
* Two confirmation requirements: a minimum wallet balance, or a fee paid from the wallet.
* An optional extra fee taken from the balance on confirmation.
* Optional confirmation by email before the payment step.
* Optionally require the payment from users of other authentication methods too.
* Users who have not paid are sent to a payment page with the ways to top up the wallet.
* Optionally the same in the Moodle app: users who have not paid see what they have to pay.
* Administrators can confirm users by hand, one page for selected users and a bulk user action.
* A scheduled task deletes users who never confirmed.

## Require ##

* Moodle 5.0 to 5.3.
* [Wallet Enrolment (enrol_wallet)](https://github.com/fmido88/moodle-enrol_wallet) plugin 6.3.0 or later.

## Installing via uploaded ZIP file ##

1. Log in to your Moodle site as an admin and go to _Site administration >
   Plugins > Install plugins_.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
   extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually ##

The plugin can be also installed by putting the contents of this directory to

    {your/moodle/dirroot}/auth/wallet

Afterwards, log in to your Moodle site as an admin and go to _Site administration >
Notifications_ to complete the installation.

Alternatively, you can run

    $ php admin/cli/upgrade.php

to complete the installation from the command line.

## Settings ##

The settings are in _Site administration > Plugins > Authentication > Signup with Wallet Balance Confirm_.

| Setting | What it does |
|---------|--------------|
| Send confirmation email | The user first confirms the email address by the link sent to it, then pays. When it is off, the user goes to the payment page right after signing up. Off by default. |
| Apply to all | Require the balance or fee from users of all authentication methods, not only the users of this plugin. Off by default. |
| Require the payment in the Moodle app | Users who have not paid can log in to the app, but see a message with the required amount instead of their courses. They can still open the wallet page of the app. When it is off, they can use the app without paying. Off by default. |
| Confirmation Requirement | "Balance Required": the wallet must hold at least the required balance. "Fee Required": the required fee is taken from the wallet. |
| Min required balance. | The balance needed with "Balance Required". |
| Extra fee | An amount taken from the balance on confirmation, with "Balance Required". It cannot be more than the required balance. |
| Required fee | The amount taken with "Fee Required". |
| Enable reCAPTCHA element | Add reCAPTCHA to the sign up form. The site reCAPTCHA keys must be set. |
| Lock user fields | The usual Moodle field locking options for this authentication method. |

After upgrading from an older version, open this page, check the confirmation requirement and save it.

Site administrators are never sent to the payment page.

## Capabilities ##

| Capability | Allows | Default |
|------------|--------|---------|
| `auth/wallet:manualconfirm` | Confirm users without payment. | Manager |

## How to use ##

1. Install and set up enrol_wallet, including at least one way to add balance (payment account or coupons).
2. Go to _Site administration > Plugins > Authentication > Manage authentication_, enable
   "Signup with Wallet Balance Confirm" and choose it under "Self registration".
3. Set the confirmation requirement and the amounts in the plugin settings.
4. A new user creates an account on the login page. If email confirmation is on, the user opens the link in the email.
5. The user sees the payment page with the required amount and the current balance, and tops up the wallet.
6. Once the requirement is met the account is confirmed. Fees are taken one time.

To confirm users without payment:

* Open `/auth/wallet/manualconfirm.php` on your site, select the users and press "Confirm", or
* Go to _Site administration > Users > Bulk user actions_, select the users and choose "Payment confirm (auth wallet)".

The task "Cleanup non-confirmed users by wallet balance" runs every four hours. It follows the core setting
for deleting not fully set up users (`deleteunconfirmed`), and does nothing when that is set to never.
Users who paid into their wallet are kept.

## Privacy ##

The plugin stores for each user whether the payment confirmation is done and when (table `auth_wallet_confirm`),
and two user preferences: the confirmation state and the page to return to after signing up.
This data can be exported and deleted with the Moodle privacy tools. Wallet balances and transactions belong to enrol_wallet.

## Running the tests ##

With a PHPUnit and a Behat environment set up for your site:

    $ vendor/bin/phpunit --testsuite auth_wallet_testsuite
    $ php admin/tool/behat/cli/run.php --tags=@auth_wallet

GitHub Actions runs the Moodle plugin CI checks and tests on every push.

## Related plugins ##

* [enrol_wallet](https://github.com/fmido88/moodle-enrol_wallet)
* [availability_wallet](https://github.com/fmido88/moodle-availability_wallet)
* [block_wallet](https://github.com/fmido88/moodle-block_wallet)

## License ##

2023 Mohammad Farouk <phun.for.physics@gmail.com>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
