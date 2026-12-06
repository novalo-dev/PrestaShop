# ./vendor/bin/behat -c tests/Integration/Behaviour/behat.yml -s employee --tags employee-two-factor
@restore-all-tables-before-feature
@employee-two-factor
Feature: Two-step verification of an employee
  PrestaShop can ask a code from an authenticator application after the password
  As a BO user
  I must be able to turn it on with a valid code, turn it off and postpone its reminder

  Background:
    Given shop "shop1" with name "test_shop" exists
    And language "language1" with locale "en-US" exists
    And language "language2" with locale "fr-FR" exists

  Scenario: A new employee has no two-step verification and no postponed reminder
    Given I Add new employee "two_factor_employee" to shop "shop1" with the following details:
      | First name         | Lea                       |
      | Last name          | Martin                    |
      | Email address      | lea.martin@prestashop.com |
      | Password           | secretpassword            |
      | Default page       | Dashboard                 |
      | Language           | English (English)         |
      | Active             | true                      |
      | Permission profile | SuperAdmin                |
    Then employee "two_factor_employee" should have two-step verification turned off
    And the two-step verification reminder of employee "two_factor_employee" should not wait

  Scenario: A code that is no longer valid does not turn it on
    When I turn on two-step verification for employee "two_factor_employee" with the secret "JBSWY3DPEHPK3PXP" and the code of one hour ago
    Then I should get an error that the two-step verification code is not valid
    And employee "two_factor_employee" should have two-step verification turned off

  Scenario: A code that is not six digits does not turn it on
    When I turn on two-step verification for employee "two_factor_employee" with the secret "JBSWY3DPEHPK3PXP" and the code "12345"
    Then I should get an error that the two-step verification code is not valid
    And employee "two_factor_employee" should have two-step verification turned off

  Scenario: The code of the moment turns it on
    When I turn on two-step verification for employee "two_factor_employee" with the secret "JBSWY3DPEHPK3PXP" and the code of the moment
    Then employee "two_factor_employee" should have two-step verification turned on

  Scenario: It can be turned off, after a lost phone for instance
    When I turn off two-step verification for employee "two_factor_employee"
    Then employee "two_factor_employee" should have two-step verification turned off

  Scenario Outline: The reminder can be postponed by one of the delays offered
    When I postpone the two-step verification reminder of employee "two_factor_employee" by <days> days
    Then the two-step verification reminder of employee "two_factor_employee" should wait <days> days

    Examples:
      | days |
      | 1    |
      | 7    |
      | 30   |

  Scenario: Any other delay is refused
    When I postpone the two-step verification reminder of employee "two_factor_employee" by 3 days
    Then I should get an error indicating that employee field "two-step verification reminder delay" is invalid
