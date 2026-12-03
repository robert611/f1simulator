Feature: Strona logowania
    Scenario: Wyświetlenie strony logowania
        Given I am on "/login"
        Then I should see "Logowanie"
        And the response status should be "200"
        And the page title should be "F1Simulator - Logowanie"

    Scenario: Poprawne logowanie
        Given there is a user "John"
        When I log in as "John" with password "Password1..."
        Then I should be logged in
        And I should be redirected to "/"

    Scenario: Logowanie z błędnym hasłem
        Given there is a user "John"
        When I log in as "John" with password "wrong-password"
        Then I should not be logged in
        When I follow the redirect
        Then I should be on "/login"
        And I should see "Podany login i hasło są nieprawidłowe."

    Scenario: Logowanie na nieistniejące konto
        When I log in as "nobody" with password "Password1..."
        Then I should not be logged in
        When I follow the redirect
        Then I should be on "/login"
        And I should see "Podany login i hasło są nieprawidłowe."

    Scenario Outline: Logowanie na konto, które nie jest aktywne
        Given there is a user with status "<status>"
        When I log in as "<username>" with password "password"
        Then I should not be logged in
        When I follow the redirect
        Then I should see "<message>"

        Examples:
            | status     | username          | message                           |
            | unverified | super_fast_driver | Twoje konto jest nie potwierdzone |
            | blocked    | blocked_user      | Konto zablokowane                 |
            | deleted    | deleted_user      | Twoje konto zostało usunięte.     |

    Scenario: Zalogowany użytkownik nie widzi strony logowania
        Given I am logged in
        When I go to "/login"
        Then I should be redirected to "/home"

    Scenario: Zapamiętanie zalogowania
        Given there is a user "John"
        When I log in as "John" with password "Password1..." and check remember me
        Then I should be logged in
        And I should receive a "REMEMBERME" cookie

    Scenario: Logowanie bez zapamiętania
        Given there is a user "John"
        When I log in as "John" with password "Password1..."
        Then I should not receive a "REMEMBERME" cookie

    Scenario: Wylogowanie
        Given I am logged in
        When I go to "/logout"
        Then I should be redirected to "/"
        When I follow the redirect
        Then I should not be logged in
