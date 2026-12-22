@auth @auth_wallet
Feature: Confirm an account with the wallet balance
  In order to use the site after signing up
  As a new user
  I need to charge my wallet with the required amount

  Background:
    Given the following config values are set as admin:
      | auth             | wallet  |             |
      | registerauth     | wallet  |             |
      | passwordpolicy   | 0       |             |
      | emailconfirm     | 0       | auth_wallet |
      | all              | 0       | auth_wallet |
      | recaptcha        | 0       | auth_wallet |
      | criteria         | balance | auth_wallet |
      | required_balance | 50      | auth_wallet |
      | extra_fee        | 0       | auth_wallet |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |

  Scenario: Signing up without email confirmation leads to the payment page
    Given I am on the "auth_wallet > Sign up" page
    And I set the following fields to these values:
      | Username      | newuser             |
      | Password      | newuser             |
      | Email address | newuser@example.com |
      | Email (again) | newuser@example.com |
      | First name    | Nada                |
      | Last name     | Newcomer            |
    When I press "Create my new account"
    Then I should see "you must have a balance of 50"
    And I should see "Your current balance is 0"

  Scenario: A user with enough balance is confirmed and gets in
    Given the following "users" exist:
      | username | firstname | lastname | email             | auth   |
      | payer    | Sam       | Payer    | payer@example.com | wallet |
    And the following "course enrolments" exist:
      | user  | course | role    |
      | payer | C1     | student |
    And the following "enrol_wallet > balances" exist:
      | user  | balance |
      | payer | 80      |
    When I am on the "C1" "Course" page logged in as "payer"
    Then I should see "Course 1"
    And I should not see "you must have a balance of"

  Scenario: A user with a too low balance is sent to the payment page
    Given the following "users" exist:
      | username | firstname | lastname | email             | auth   |
      | poor     | Pat       | Poor     | poor@example.com  | wallet |
    And the following "course enrolments" exist:
      | user | course | role    |
      | poor | C1     | student |
    And the following "enrol_wallet > balances" exist:
      | user | balance |
      | poor | 10      |
    When I am on the "C1" "Course" page logged in as "poor"
    Then I should see "you must have a balance of 50"
    And I should see "Your current balance is 10"

  Scenario: A wrong secret in the confirmation link does not log anyone in
    Given the following "users" exist:
      | username | firstname | lastname | email               | auth   | confirmed | secret       |
      | waiting  | Wael      | Waiting  | waiting@example.com | wallet | 0         | rightsecret1 |
    When I am on the "waiting" "auth_wallet > Wrong confirmation link" page
    Then I should see "You are not confirmed yet because an error occurred."
    And I should not see "you must have a balance of"
    And "Log in" "button" should exist

  @javascript
  Scenario: An administrator confirms a user manually
    Given the following "users" exist:
      | username | firstname | lastname | email             | auth   |
      | friend   | Farah     | Friend   | friend@example.com | wallet |
    And the following "course enrolments" exist:
      | user   | course | role    |
      | friend | C1     | student |
    And I am on the "auth_wallet > Manual confirmation" page logged in as "admin"
    And I set the field "Select users" to "Farah Friend"
    When I press "Confirm"
    Then I should see "1 user(s) has been confirmed."
    And I am on the "C1" "Course" page logged in as "friend"
    And I should see "Course 1"
    And I should not see "you must have a balance of"
