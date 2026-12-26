# FUMURI – platforma de comenzi și precomenzi

Platforma oficială a restaurantului **FUMURI** (BBQ & Smokehouse, Târgu Mureș) – `restaurantfumuri.ro`.
Dezvoltator: VITIM SRL.

Aplicație PHP 8.3 + MySQL/MariaDB, fără framework, gândită pentru hosting cPanel standard: site public cinematic,
landing page-uri de campanie (Crăciun, Revelion), coș, precomenzi cu zi și interval orar, capacitate și stocuri,
promoții și cupoane, plăți Stripe Checkout, rezervări de mese, catering, FUMURI Club (puncte, portofel, carduri cadou), rapoarte de vânzări, emailuri automate și campanii de email, carduri cadou vândute online,
administrare proprie (FUMURI Control Center) cu modul de mentenanță, instalare și actualizări prin ZIP.

## Livrabile

| Ce | Unde |
|---|---|
| Arhiva de instalare | `dist/FUMURI-v1.11.0-install.zip` |
| Pachete de actualizare | `dist/FUMURI-v1.1.0-update.zip` (1.0.0 → 1.1.0), `dist/FUMURI-v1.2.0-update.zip` (1.1.0 → 1.2.0), `dist/FUMURI-v1.3.0-update.zip` (1.2.0 → 1.3.0), `dist/FUMURI-v1.4.0-update.zip` (1.3.0 → 1.4.0), `dist/FUMURI-v1.4.1-update.zip` (1.4.0 → 1.4.1), `dist/FUMURI-v1.5.0-update.zip` (1.4.1 → 1.5.0), `dist/FUMURI-v1.6.0-update.zip` (1.5.0 → 1.6.0), `dist/FUMURI-v1.7.0-update.zip` (1.6.0 → 1.7.0), `dist/FUMURI-v1.8.0-update.zip` (1.7.0 → 1.8.0), `dist/FUMURI-v1.9.0-update.zip` (1.8.0 → 1.9.0), `dist/FUMURI-v1.9.1-update.zip` (1.9.0 → 1.9.1), `dist/FUMURI-v1.10.0-update.zip` (1.9.1 → 1.10.0), `dist/FUMURI-v1.10.1-update.zip` (1.9.1 sau 1.10.0 → 1.10.1), `dist/FUMURI-v1.11.0-update.zip` (1.9.1, 1.10.0 sau 1.10.1 → 1.11.0) (se încarcă în Control Center → Actualizări) |
| Prezentare video | `docs/video/FUMURI-prezentare-video.mp4` (9 min 38 s, 1080p, explicații pe ecran în română, fără sunet): turul site-ului public, o comandă de test cap-coadă, Control Center, folosirea de pe telefon și pașii de făcut înainte de lansare. Filmată pe versiunea 1.9.1, în mediul de test, cu date demonstrative. |
| Film de prezentare pentru televizor | `docs/video/FUMURI-tv-prezentare.mp4` (Full HD 1920×1080, fără sunet, gândit să ruleze în buclă): restaurantul, cum lucrăm la smoker, preparatele, catering și rulotă, site-ul cu cod QR. Fără prețuri, cu textele de pe site. `docs/video/FUMURI-tv-craciun.mp4` este cadrul separat pentru preparatele de Crăciun (15 s). Filmul cu acest cadru inclus, `FUMURI-tv-prezentare-craciun.mp4`, se generează odată cu celelalte, dar nu este păstrat în depozit, din cauza mărimii. Se regenerează cu `node tools/video/tv.cjs shots` și `node tools/video/tv.cjs render` |
| Cod sursă | `src/` (aplicația), `frontend/` (surse CSS/JS), `tools/`, `tests/` |
| Prezentarea platformei (PDF) | [`docs/FUMURI-prezentare.pdf`](docs/FUMURI-prezentare.pdf) |
| Ghid ilustrat, cu capturi de ecran numerotate (PDF) | [`docs/FUMURI-ghid-ilustrat.pdf`](docs/FUMURI-ghid-ilustrat.pdf) – 56 de pagini: site-ul public și Control Center, pagină cu pagină, cu explicații la fiecare număr de pe captură. Capturi făcute pe versiunea 1.9.1, în mediul de test, cu date demonstrative. Se regenerează cu `node tools/guide/build.cjs` (textele sunt în `tools/guide/content.cjs`, imaginile în `docs/ghid-ilustrat/img/`). |
| Ghid de utilizare cap-coadă (PDF) | [`docs/FUMURI-ghid-de-utilizare.pdf`](docs/FUMURI-ghid-de-utilizare.pdf) · sursă: [`docs/ghid-utilizare.md`](docs/ghid-utilizare.md) |
| Instrucțiuni de instalare pe cPanel | [`docs/instalare-cpanel.md`](docs/instalare-cpanel.md) |
| Manualul administratorului | [`docs/manual-administrator.md`](docs/manual-administrator.md) |
| Checklist de lansare | [`docs/checklist-lansare.md`](docs/checklist-lansare.md) |
| Documentație tehnică | [`docs/documentatie-tehnica.md`](docs/documentatie-tehnica.md) |
| Structura bazei de date | [`docs/structura-baza-de-date.md`](docs/structura-baza-de-date.md), [`docs/schema.sql`](docs/schema.sql) |
| Raport de testare | [`docs/raport-testare.md`](docs/raport-testare.md) |
| Raport de audit (v1.4.0) | [`docs/raport-audit.md`](docs/raport-audit.md) |
| Analiza competitorilor | [`docs/analiza-competitori.md`](docs/analiza-competitori.md) |

## Pornire rapidă (dezvoltare)

```bash
cd src && composer install
cd ../frontend && npm ci && npm run build
php tools/dev-setup.php
PHP_CLI_SERVER_WORKERS=6 php -S 127.0.0.1:8080 -t src tools/dev-router.php
```

Site: <http://127.0.0.1:8080> · Administrare: <http://127.0.0.1:8080/control> (`admin@fumuri.test` / `Fumuri-Dev-2026!`, doar local).

```bash
php tests/run.php                      # suita automată (copie izolată + Stripe simulat)
php tests/upgrade-chain.php            # actualizare reală în lanț, de la v1.0.0 la versiunea curentă
php tools/build-release.php install    # arhiva de instalare în dist/
```

## Date care trebuie completate de restaurant

Platforma nu conține prețuri, gramaje, alergeni, adrese sau date juridice inventate. Meniul provine din
`Meniu_Digital_FUMURI.pdf`; ce lipsea din materiale este marcat „de completat” și apare în
Control Center → „Înainte de lansare”. Lista completă: [`docs/checklist-lansare.md`](docs/checklist-lansare.md).

## Cheia de semnare a actualizărilor

Pachetele de actualizare sunt semnate Ed25519. Cheia **privată** nu se află în acest repository și trebuie păstrată
în siguranță de dezvoltator; fără ea nu se pot emite actualizări pentru instalările existente.
Detalii: [`docs/documentatie-tehnica.md`](docs/documentatie-tehnica.md#9-livrare-și-actualizări).
