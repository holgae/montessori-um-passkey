# Montessori Wiki – Passkey-Anmeldung

Ein minimales WordPress-Plugin, das das [Ultimate Member](https://wordpress.org/plugins/ultimate-member/)-Anmeldeformular (Form-ID 6) um eine Passkey-Schaltfläche erweitert. Die eigentliche WebAuthn-Logik liefert das Plugin [WP 2FA](https://wordpress.org/plugins/wp-2fa/) (Passkeys-Erweiterung).

## Voraussetzungen

- WordPress mit HTTPS
- [Ultimate Member](https://wordpress.org/plugins/ultimate-member/) – Anmeldeformular mit ID `6`
- [WP 2FA](https://wordpress.org/plugins/wp-2fa/) mit aktivierter Passkeys-Erweiterung (stellt die REST-Routen `/wp-2fa-passkeys/v1/singin/*` bereit)
- PHP 7.4+
- Browser mit WebAuthn Level 3 (`PublicKeyCredential.parseRequestOptionsFromJSON`, `toJSON`)

## Installation

1. Ordner `montessori-um-passkey` in `wp-content/plugins/` kopieren.
2. Plugin im WordPress-Backend aktivieren.

## Funktionsweise

**PHP (`montessori-um-passkey.php`)**

- Hängt sich per `do_shortcode_tag`-Filter in die Ausgabe des Ultimate-Member-Shortcodes ein.
- Prüft, ob das Formular die ID 6 hat, der Nutzer nicht eingeloggt ist, HTTPS aktiv ist und die WP-2FA-REST-Routen verfügbar sind.
- Bindet `passkey.js` ein und umhüllt das UM-Formular mit einem `<div>`, das die REST-Endpunkt-URLs als Data-Attribute übergibt.
- Fügt per `rest_request_before_callbacks`-Filter eine zusätzliche Prüfung ein: Passkey-Anmeldung ist nur für Nutzer mit `account_status = approved` erlaubt (Ultimate-Member-Freigabestatus).

**JavaScript (`passkey.js`)**

- Blendet die Passkey-Schaltfläche ein, sobald der Browser WebAuthn unterstützt.
- Beim Klick: liest den Benutzernamen/die E-Mail aus dem UM-Formularfeld, ruft den WP-2FA-Request-Endpunkt auf, startet den Browser-Passkey-Dialog und schickt die Antwort an den Response-Endpunkt.
- Bei Erfolg leitet es zur WordPress-Startseite weiter; bei Fehler wird eine verständliche Fehlermeldung angezeigt.

## Sicherheitshinweise

- Alle Fetch-Anfragen laufen nur gegen denselben Origin.
- Der PHP-Filter verhindert Passkey-Logins für nicht freigegebene Accounts, unabhängig davon, ob WP 2FA selbst diese Prüfung durchführt.
