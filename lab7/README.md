# Chwila v1.6/lab 7

## Uruchomienie w XAMPP

1. Umieść lab7 w C:\xampp\htdocs. Włącz Apache i MySQL.
2. W [phpMyAdmin] http://localhost/phpmyadmin/ zaimportuj [schemat] sql/schema.sql i [dane startowe] sql/seed.sql. Aby odtworzyć własne dane, zaimportuj kopię SQL do pustej bazy moja_strona.
3. W karcie SQL utwórz dwa konta i podstaw własne hasła. Uprawnienia istniejących kont sprawdzisz przez SHOW GRANTS.

```sql
CREATE USER 'chwila_cms'@'127.0.0.1' IDENTIFIED BY 'HASLO_ODCZYTU';
CREATE USER 'chwila_panel'@'127.0.0.1' IDENTIFIED BY 'HASLO_BAZY_PANELU';
GRANT SELECT ON moja_strona.page_list TO 'chwila_cms'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE ON moja_strona.page_list TO 'chwila_panel'@'127.0.0.1';
```

4. Skopiuj [cfg.example.php] cfg.example.php jako cfg.php i wpisz dane chwila_cms. Skopiuj [cfg_admin.example.php] admin/cfg_admin.example.php jako admin/cfg_admin.php, wpisz dane chwila_panel i ustaw $loginAdmin.
5. W PowerShell wygeneruj skrót osobnego hasła do panelu. Wklej wynik do $skrotHaslaAdmin.

```powershell
$hasloPanelu = Read-Host 'Podaj haslo do panelu'
$hasloPanelu | & 'C:\xampp\php\php.exe' -r 'echo password_hash(rtrim(fgets(STDIN), "\r\n"), PASSWORD_DEFAULT), PHP_EOL;'
Remove-Variable hasloPanelu
```

6. W katalogu lab7 uruchom composer install z PHP z XAMPP. Polecenie instaluje HTML Purifier według [composer.lock] composer.lock. Otwórz [sklep] http://localhost/lab7/ lub [panel] http://localhost/lab7/admin/admin.php.

## Pseudokod zapisu

POST → sprawdź CSRF i uprawnienia administratora → waliduj dane → oczyść HTML przy dodaniu i edycji → wykonaj zapytanie PDO → 303 → GET z komunikatem

## Testy w XAMPP

### 1. Dostęp do panelu

Otwórz panel bez logowania. W Elementach zmieniaj pole akcja formularza na dodaj, edytuj i usun. Za każdym razem użyj świeżego formularza, uzupełnij oba pola i wyślij go z obecnym tokenem.

Oczekiwany wynik: Widać formularz bez listy i edytora. Wszystkie trzy POST-y dają 403. Baza bez zmian.

Rzeczywisty wynik: GET 200 pokazał formularz bez listy i edytora. POST dodania, edycji i usunięcia dał 403. Pięć rekordów pozostało bez zmian.

### 2. Logowanie i sesja

W http://localhost/lab7-test/lab4.php zapisz wazon, 1 sztukę. Zaloguj się złym, potem dobrym hasłem. Porównaj identyfikator z Aplikacja → Cookies. Wyloguj się i sprawdź katalog oraz POST dodawania jak w próbie 1.

Oczekiwany wynik: Błędne hasło daje 400, formularz wraca i panel pozostaje zamknięty. Poprawne logowanie zmienia identyfikator sesji i pokazuje listę. Po wylogowaniu zapis daje 403, a katalog pamięta wybór.

Rzeczywisty wynik: Błędne hasło dało 400 i ponownie pokazało formularz. Poprawne logowanie dało POST 303 i GET 200 oraz zmieniło identyfikator sesji. Po wylogowaniu POST dał 403, a katalog zachował wazon i 1 sztukę.

### 3. Dodanie i publikacja

Dodaj szkic proba-lab7 z tytułem i krótką treścią. Sprawdź menu i [adres podstrony](http://localhost/lab7-test/index.php?idp=proba-lab7). Opublikuj wpis i sprawdź ponownie. Spróbuj dodać ten sam alias.

Oczekiwany wynik: Szkic ma status 0, jest ukryty w menu i daje 404. Publikacja ustawia 1, pokazuje wpis w menu i daje 200. Duplikat daje 409 bez nowego rekordu.

Rzeczywisty wynik: Szkic miał status 0, nie był widoczny w menu i dał 404. Po publikacji status zmienił się na 1, wpis pojawił się w menu, a adres dał 200. Duplikat dał 409 bez nowego rekordu.

### 4. Edycja i odświeżenie

Zmień tytuł i treść proba-lab7. Po zapisie odśwież listę. Otwórz edycję ponownie i zapisz bez zmian.

Oczekiwany wynik: Id i alias są te same. Zapis daje POST 303 i GET 200. F5 powtarza tylko GET. Zapis bez zmian też się udaje.

Rzeczywisty wynik: Edycja i zapis identycznych danych dały POST 303 i GET 200. Id i alias się nie zmieniły. Odświeżenie wykonało tylko GET.

### 5. Usuwanie i strona główna

Otwórz potwierdzenie dla proba-lab7, kliknij Anuluj i sprawdź bazę. Wróć i potwierdź usunięcie. Spróbuj usunąć glowna i osobno wyłączyć ją w edycji.

Oczekiwany wynik: GET i anulowanie zostawiają rekord. Potwierdzony POST usuwa tylko proba-lab7. Obie próby dotyczące glowna dają 409. Pozostałe strony działają.

Rzeczywisty wynik: GET i anulowanie zachowały wpis. Potwierdzony POST dał 303 i usunął tylko wpis testowy. Usunięcie i wyłączenie glowna dały 409. Strona główna, kontakt i filmy zwróciły 200.

### 6. Walidacja i CSRF

W dodawaniu sprawdź tytuł z samych spacji i alias Zly_alias. Do adresu panelu dopisz kolejno ?akcja=edytuj&id=0, ?akcja=edytuj&id[]=1 i ?akcja=edytuj&id=4294967295 (id ma być wolne). W poprawnie wypełnionym formularzu usuń pole csrf, a w kolejnej próbie zmień jego wartość.

Oczekiwany wynik: Tytuł, alias, id 0 i tablica dają 400. Brak rekordu daje 404. Brak lub zmiana tokenu daje 403. Baza bez zmian.

Rzeczywisty wynik: Pusty tytuł, niepoprawny alias, id 0 i tablica dały 400. Nieistniejące id dało 404. Brak i zmiana tokenu dały 403. Baza bez zmian.

### 7. HTML i stare funkcje

W opublikowanym wpisie testowym zapisz treść z polskimi znakami, <p onclick="">Test</p>, <script type="text/plain">Test</script> i </textarea>. Sprawdź panel, sklep i zapis w bazie. Otwórz trzy filmy, kliknij Sprawdź serwer i sprawdź zapis wyboru w katalogu.

Oczekiwany wynik: Skrypt i onclick są usunięte. Próbne zamknięcie textarea nie przerywa formularza. Polskie znaki i trzy filmy są widoczne, AJAX daje 200, katalog pamięta wybór.

Rzeczywisty wynik: Usunięto skrypt i onclick. Polskie znaki oraz textarea zachowały się prawidłowo. Po zapisie zostały trzy osadzenia YouTube. Kliknięcie przycisku AJAX dało GET 200 i tekst „PHP działa”, a katalog zachował wybór.

### 8. Awaria połączenia panelu

W kopii testowej ustaw w admin/cfg_admin.php wartość $portAdmin na 1. Otwórz panel i sklep, a potem przywróć port.

Oczekiwany wynik: Panel daje 500 bez szczegółów technicznych, sklep nadal daje 200. Po przywróceniu portu panel działa.

Rzeczywisty wynik: Błędny port dał 500 i ogólny komunikat, a szczegóły były w logu PHP. Sklep zwrócił 200. Po przywróceniu portu panel znów zwrócił 200.
