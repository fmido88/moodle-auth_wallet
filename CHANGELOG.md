# Changelog #

## V 6.0.2 ##
- Security: the confirmation page checks the secret of the link before it logs a user in. Please update.
- Security: the confirmation state kept in the session is used only for its own user, and a fee is only taken from a user who is logged in or used their own link.
- Privacy: the plugin can now export and delete the data it stores about users.
- Added the Arabic language strings.
- The default of "Confirmation Requirement" is now "Balance Required". The old default was not one of the choices. After upgrading, check this setting and save it.
- Added PHPUnit and Behat tests, a GitHub CI workflow, a workflow that submits releases to Moodle Marketplace, and this changelog.
- Code style fixes.

## V 6.0.0 ##
- Version number raised to 6.0.0.
- Redirect handling after confirmation was changed (2026-02-28).
- Updated for the new enrol_wallet namespaces (2025-09-13).
- Added hook callbacks and a check after each page load that sends users who have not paid to the payment page (2024-10 to 2025-02).

## V 3.0.0 ##
- Release 3.0.0.

## V 2.6.0 ##
- Fixes of the confirmation logic and the confirmation page, and privacy metadata.

## V 2.0.0 ##
- Release 2.0.0.
