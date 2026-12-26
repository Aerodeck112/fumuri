# Instalarea FUMURI pe hosting cPanel

Durată: aproximativ 15 minute. Ai nevoie de acces la cPanel pentru domeniul `restaurantfumuri.ro` și de arhiva `FUMURI-v1.11.0-install.zip`.

## Cerințe

| Cerință | Unde verifici în cPanel |
|---|---|
| PHP 8.3 sau mai nou | **Select PHP Version** sau **MultiPHP Manager** |
| Extensii PHP: `pdo_mysql`, `mbstring`, `curl`, `openssl`, `sodium`, `zip`, `fileinfo`, `gd` (recomandat și `intl`, `exif`) | **Select PHP Version → Extensions** |
| MySQL 5.7+ sau MariaDB 10.3+ | **MySQL Databases** |
| Certificat SSL activ (HTTPS) | **SSL/TLS Status** (AutoSSL) |
| Apache sau LiteSpeed cu `.htaccess` și `mod_rewrite` | standard pe cPanel |

Installerul verifică singur toate cerințele și îți spune exact ce lipsește.

## Pasul 1 – Certificatul SSL

În **SSL/TLS Status** apasă **Run AutoSSL** pentru `restaurantfumuri.ro` și `www.restaurantfumuri.ro`. Instalează site-ul direct pe `https://`, ca parola de administrator să nu circule necriptat.

## Pasul 2 – Baza de date

În **MySQL Databases**:

1. **Create New Database** – de exemplu `cont_fumuri`.
2. **Add New User** – de exemplu `cont_fumuri`, cu o parolă generată (păstreaz-o).
3. **Add User To Database** – alege utilizatorul și baza de date, bifează **ALL PRIVILEGES**.

Notează numele complete (cPanel le prefixează cu numele contului, de exemplu `restaur1_fumuri`).

## Pasul 3 – Versiunea PHP

În **Select PHP Version** alege **8.3** (sau mai nou) pentru domeniu și bifează extensiile din tabelul de mai sus. Valori recomandate în **Options** / **MultiPHP INI Editor**:

- `upload_max_filesize = 32M`, `post_max_size = 32M` (pentru fotografii și pachete de actualizare)
- `memory_limit = 256M`, `max_execution_time = 120`

## Pasul 4 – Încărcarea fișierelor

1. Deschide **File Manager** și intră în directorul domeniului (de obicei `public_html`).
2. Dacă există fișiere vechi (de exemplu `index.html` implicit), mută-le sau șterge-le.
3. **Upload** → alege `FUMURI-v1.11.0-install.zip`.
4. Selectează arhiva → **Extract** → extrage direct în `public_html`.
5. Activează **Settings → Show Hidden Files (dotfiles)** și verifică faptul că există fișierul `.htaccess` în `public_html`.
6. Șterge arhiva `.zip` de pe server.

După extragere trebuie să vezi: `app/`, `assets/`, `install/`, `storage/`, `uploads/`, `vendor/`, `index.php`, `.htaccess`.

Permisiuni: directoarele `storage/` și `uploads/` (cu subdirectoarele lor) trebuie să fie `755`, iar utilizatorul contului să poată scrie în ele – așa sunt implicit pe cPanel.

## Pasul 5 – Installerul

Deschide `https://restaurantfumuri.ro/install/`.

1. **Verificarea serverului** – toate rândurile trebuie să fie „OK”.
2. **Baza de date** – numele bazei, utilizatorul și parola de la pasul 2; serverul rămâne `localhost`.
3. **Site și administrator** – adresa site-ului (`https://restaurantfumuri.ro`, fără slash la final), numele, emailul și parola contului de proprietar (minimum 12 caractere, cu litere mici, litere mari și cifre).
4. **Instalează FUMURI** – se creează tabelele și se încarcă meniul (produse, prețuri, gramaje), paginile-model și campaniile de Crăciun și Revelion în stare **inactivă**.

La final installerul se dezactivează singur. Pentru siguranță suplimentară poți șterge directorul `install/` din File Manager.

## Pasul 6 – Sarcina programată (cron)

Eliberează la timp rezervările neplătite și face curățenie în jurnale. În **Cron Jobs** adaugă, la fiecare 5 minute (`*/5 * * * *`), comanda afișată în **Control Center → Setări generale**, de forma:

```
wget -q -O /dev/null "https://restaurantfumuri.ro/cron/CHEIA-TA"
```

Fără cron, aceleași sarcini rulează automat la vizitele pe site, dar mai rar.

## Pasul 7 – Emailul

Creează în cPanel (**Email Accounts**) adresa `office@restaurantfumuri.ro`, apoi în **Control Center → Emailuri și notificări** alege **SMTP** și completează:

- server: de obicei `mail.restaurantfumuri.ro`, port `465`, criptare `SSL` (sau `587` cu `TLS`)
- utilizator: adresa completă de email; parola contului de email

Apasă **Trimite email de test**. În **Email Deliverability** din cPanel verifică faptul că înregistrările **SPF** și **DKIM** sunt valide, altfel confirmările pot ajunge în spam.

## Pasul 8 – Configurarea din Control Center

Intră în `https://restaurantfumuri.ro/control` și parcurge lista **„Înainte de lansare”** din panoul principal. Detalii în `manual-administrator.md` și `checklist-lansare.md`.

## Verificări după instalare

Deschide în browser (trebuie să primești „403 Forbidden” la toate):

- `https://restaurantfumuri.ro/storage/config.php`
- `https://restaurantfumuri.ro/app/bootstrap.php`
- `https://restaurantfumuri.ro/vendor/autoload.php`

Dacă vreuna dintre adrese afișează altceva, fișierele `.htaccess` nu sunt active: contactează furnizorul de hosting înainte de lansare.

## Probleme frecvente

| Simptom | Cauză și rezolvare |
|---|---|
| Pagină albă sau „500 Internal Server Error” imediat după extragere | versiunea PHP este sub 8.3 sau lipsește fișierul `.htaccess` (nu a fost extras / fișierele ascunse nu sunt afișate) |
| Installerul spune „Lipsește directorul vendor/” | arhiva nu a fost extrasă complet; extrage din nou |
| „Conexiunea a eșuat” la baza de date | numele au prefixul contului cPanel; utilizatorul nu a fost adăugat la baza de date cu toate privilegiile |
| Paginile interne dau 404 (doar prima pagină merge) | `mod_rewrite` / `.htaccess` inactiv – solicită activarea la hosting |
| Nu se pot încărca fotografii | `uploads/` fără drept de scriere sau limită `upload_max_filesize` prea mică |
| Emailurile nu ajung | folosește SMTP (nu funcția `mail()`), verifică SPF/DKIM |

## Mutarea pe alt server

1. **Control Center → Backup → Creează backup** (cu fotografii) și descarcă arhiva.
2. Copiază separat fișierul `storage/config.php` (conține cheia aplicației).
3. Pe serverul nou instalează aceeași versiune, apoi înlocuiește valoarea `app_key` din noul `storage/config.php` cu cea veche (altfel cheile Stripe și parola SMTP salvate trebuie introduse din nou).
4. Dezarhivează backupul pe calculator: importă `database.sql` în baza de date nouă cu **phpMyAdmin → Import** și copiază conținutul directorului `uploads/` peste cel de pe server.

## Reinstalare completă

Șterge `storage/config.php` și `storage/installed.lock`, golește baza de date și deschide din nou `/install/`. **Toate comenzile și setările se pierd** – fă întâi un backup.
