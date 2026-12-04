## 1.0.0 (2026-02-23)
- Stan aplikacji na dzień 23 lutego 2026 roku

## 1.0.1 (2026-03-03 20:30)
- Wprowadzono stopkę z wersją systemu
- Dodano symfony/importmap-php do projektu wraz z przebudową pobierania plików css i js
- Zainstalowano paczkę symfony/ux-react w miejsce pobierania skryptów react przez cdn

## 1.0.2 (2026-03-22 20:00)
- Dodano crud encji tor w panelu administratora
- Dodano rozszerzenie sass do css
- Przetłumaczono stronę główną na język angielski
- Dodano tłumaczenia językowe do konfiguracji react

## 1.0.3 (2026-04-18 22:45)
- Dodano pole "country" do encji użytkownika
- Dodano interaktywną mapę do panelu administratora, gdzie można sprawdzić kraj pochodzenia użytkowników
- Rozbudowane encje sezonu i sezonu multiplayer o pola z datami tworzenia rekordów i rozpoczęcia/zakończenia sezonu
- Dodano wykres ilości rozgrywanych sezonów w panelu administratora

## 1.0.4 (2026-04-30 21:00)
- Dodano możliwość wybierania konkretnego zawodnika, pod którego wciela się użytkownik w sezonie offline
zamiast losowania zawodnika w wybranym zespole
- Dodano mapę z pinezką gdzie znajduje się dany tor do widoku na stronie głównej
- Dodano pole z nazwą toru obok nazwy wyścigu

## 1.0.5 (2026-09-26 22:15)
- Dodano crud encji użytkownik w panelu administratora
- Dodano możliwość blokowania użytkowników
- Dodano podstronę do zarządzania kontem oraz możliwość zmiany hasła

## 1.0.6 (2026-11-12 20:00)
- Dodano podstronę do zmiany adresu email użytkownika
- Wprowadzono wymóg używania `LF` jako znaku końca linii
- Dodano możliwość usuwania konta
- Dodano podstronę wyświetlającą listę rozegranych sezonów offline

## 1.0.7 (2026-11-24 21:30)
- Dodano moduł OutgoingApi

## 1.0.8 (2026-11-29 20:53)
- Update wersji php z 8.4.9 do 8.5.13
- Dodano plik AGENTS.md
- Dodano konfigurację ".gitattributes"
- Ujednolicono dokumentację swagger dla wszystkich kodów http
- Dodano endpoint zwracający listę wszystkich zawodników w module OutgoingApi
- Przeniesiono reprezentację JSON/XML zasobów API do modułu OutgoingApi
- Dodano moduł OutgoingApi do konfiguracji deptrac
- Naprawiono brak konfiguracji deptrac dla modułu Account
- Wyeliminowano problem n+1 przy zapytaniach do pobierania kierowców i zespołów
- Dodano moduły Admin, Elastic i DataFixtures do konfiguracji deptrac
- Odpowiedzi XML API zwracają nagłówek Content-Type zgodny z negocjowanym typem (text/xml lub application/xml)
- Dodano endpoint zwracający pojedynczego zawodnika w module OutgoingApi

## 1.0.9 (2026-12-02 17:45)
- Dodano funkcjonalność przypominania hasła
- Dodano politykę ponawiania wysyłki maila, jeśli pierwsza próba zawiodła
- Naprawiono 500 server error, gdy użytkownik API wpisał id w innym formacie niż liczba całkowita

## 1.0.10 (2026-12-04 19:50)
- Dodano endpointy dla zasobu toru oraz zespołu do modułu OutgoingApi
- W kilku miejscach w kodzie dodano transakcje podczas wykonywania operacji na bazie danych
- W kilku tabelach MySQL dodano kolumny created_at oraz updated_at dla ułatwienia diagnostyki systemu
