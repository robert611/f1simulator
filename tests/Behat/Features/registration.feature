Feature: Rejestracja
    Scenario: Wyświetlenie strony rejestracji
        Given I am on "/register"
        Then the response status should be "200"
        And the page title should be "F1Simulator - Rejestracja"

    Scenario: Poprawna rejestracja
        When I register as "fast_driver" with email "fast_driver@example.com"
        Then a confirmation email should be sent to "fast_driver@example.com"
        And I should be redirected to "/register"
        When I follow the redirect
        Then I should see "Rejestracja przebiegła pomyślnie"

    Scenario: Nowe konto wymaga potwierdzenia przed zalogowaniem
        When I register as "fast_driver" with email "fast_driver@example.com"
        And I log in as "fast_driver" with password "Password1..."
        Then I should not be logged in
        When I follow the redirect
        Then I should see "Twoje konto jest nie potwierdzone"

    Scenario: Rejestracja, potwierdzenie konta i logowanie
        When I register as "fast_driver" with email "fast_driver@example.com"
        Then a confirmation email should be sent to "fast_driver@example.com"
        When I open the confirmation link from the email
        Then I should be redirected to "/login"
        When I follow the redirect
        Then I should see "Konto zostało potwierdzone, możesz się teraz zalogować"
        When I log in as "fast_driver" with password "Password1..."
        Then I should be logged in

    Scenario: Nazwa użytkownika musi być unikalna
        Given there is a user "legacy_fighter"
        When I register as "legacy_fighter" with email "other@example.com"
        Then I should see "Konto z tą nazwą użytkownika już istnieje"

    Scenario: Adres e-mail musi być unikalny
        Given there is a user "legacy_fighter"
        When I register as "other_driver" with email "legacy_fighter@example.com"
        Then I should see "Ten adres e-mail jest już używany."

    # Each case checked in detail in tests/Functional/Security/RegisterControllerTest.php
    Scenario Outline: Niepoprawne dane w formularzu
        When I register with "<field>" set to "<value>"
        Then I should be on "/register"
        And I should see "<message>"

        Examples:
            | field             | value            | message                                                     |
            | username          | short            | Nazwa użytkownika musi mieć co najmniej 8 znaków            |
            | username          | admin_driver     | Nazwa użytkownika zawiera niedozwolone słowo                |
            | email             | invalid_email    | Proszę podać poprawny adres e-mail                          |
            | password          | Ce5!             | Hasło musi zawierać co najmniej 12 znaków                   |
            | password          | new_driverA.123  | Hasło nie może zawierać nazwy użytkownika ani adresu e-mail |
            | repeated password | Password1...X    | Podane hasła się różnią                                     |
            | country           |                  | Proszę wybrać państwo                                       |
            | terms             | not accepted     | Musisz zaakceptować nasz regulamin                          |

    Scenario: Zalogowany użytkownik nie widzi strony rejestracji
        Given I am logged in
        When I go to "/register"
        Then I should be redirected to "/home"
