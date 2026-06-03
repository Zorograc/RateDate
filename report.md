# Poročilo: RateDate

## Podatki

- Ime aplikacije: RateDate
- Avtor: Jan Zorc
- Šolsko leto: 2025/26
- Vpisna številka: 63240362

## Opis problema

Veliko ljudi si želi spremljati svoje počutje, vendar navadni zapiski pogosto niso dovolj pregledni. Če si uporabnik vsak dan zapiše samo besedilo, kasneje težko opazi vzorce, na primer kateri dnevi so bili boljši, kateri slabši in kako se razpoloženje spreminja skozi čas. Problem je tudi zasebnost, saj so zapiski o počutju lahko osebni in jih uporabnik ne želi vedno deliti z drugimi.

Aplikacija RateDate rešuje ta problem tako, da omogoča dnevno ocenjevanje dneva z oceno od 1 do 10, izbiro občutja, zasebni zapis, javni kratek zapis, dogodke dneva in slike. Uporabniki aplikacije so posamezniki, ki želijo voditi preprost dnevnik počutja. Aplikacijo uporabljajo tako, da se registrirajo, prijavijo in vsak dan dodajo nov vnos. Za vsak vnos lahko določijo, ali ostane zaseben ali pa se del podatkov prikaže javno.

## Opis rešitve

Rešitev je spletna aplikacija, izdelana v PHP in MySQL. Aplikacija ima javno začetno stran, kjer so prikazani javno deljeni vnosi in statistika, ter zasebni del za prijavljene uporabnike. Prijavljen uporabnik lahko na nadzorni plošči vidi letni pregled svojih dni, dodaja nove vnose, ureja obstoječe vnose in nastavi čas opomnika v profilu.

Vsak dnevni vnos je povezan z uporabnikom in občutjem. Občutja so shranjena v posebni tabeli, kjer imajo ime, Font Awesome ikono in barvo. Uporabnik lahko pri vnosu doda tudi več dogodkov dneva in več slik. Vidnost vnosa določa, ali je vnos popolnoma zaseben, javno prikazan samo z oceno in občutjem ali pa javno prikazan tudi s kratkim javnim zapisom. Administrator ima dodatno pravico, da lahko odpre, ureja in izbriše tudi vnose drugih uporabnikov.

## Shema podatkovne baze

```mermaid
erDiagram
    users ||--o{ day_entries : ima
    moods ||--o{ day_entries : opisuje
    day_entries ||--o{ events : vsebuje
    day_entries ||--o{ entry_images : vsebuje

    users {
        int id PK
        varchar username
        varchar email
        varchar password_hash
        enum role
        time reminder_time
        timestamp created_at
    }

    moods {
        int id PK
        varchar name
        varchar emoji
        char color
    }

    day_entries {
        int id PK
        int user_id FK
        int mood_id FK
        date rating_date
        tinyint rating
        text private_note
        varchar public_note
        enum visibility
        timestamp created_at
        timestamp updated_at
    }

    events {
        int id PK
        int entry_id FK
        varchar title
        text description
        timestamp created_at
    }

    entry_images {
        int id PK
        int entry_id FK
        varchar file_path
        varchar original_name
        timestamp uploaded_at
    }
```

### Razlaga tabel

Tabela `users` hrani uporabniške račune. Atribut `password_hash` hrani zgoščeno geslo, ne navadnega gesla. Atribut `role` določa, ali je uporabnik navaden uporabnik ali administrator. Atribut `reminder_time` hrani uro dnevnega opomnika.

Tabela `moods` hrani možna občutja. Atribut `emoji` v aplikaciji vsebuje ime Font Awesome ikone, na primer `fa-face-smile`. Atribut `color` določa barvo občutja v koledarskem pregledu.

Tabela `day_entries` je glavna tabela dnevnika. Vsak uporabnik ima lahko za isti datum samo en vnos. Atribut `rating` je ocena dneva od 1 do 10. Atribut `visibility` določa prikaz vnosa: `private` pomeni zasebno, `public_mood` pomeni javno samo ocena in občutje, `public_full` pa javno ocena, občutje in javni zapis.

Tabeli `events` in `entry_images` sta povezani z dnevnim vnosom. V tabeli `events` so shranjeni dogodki dneva, v tabeli `entry_images` pa podatki o naloženih slikah.

## Sitemap

```text
index.php
├── login.php
├── register.php
├── view_entry.php?id=...
└── po prijavi
    ├── dashboard.php
    │   └── view_entry.php?id=...
    ├── entry.php
    ├── entry.php?id=...
    ├── profile.php
    ├── delete_entry.php
    └── logout.php
```

## Glavne strani

- `index.php`: javna začetna stran s trendom in zadnjimi javnimi vnosi.
- `login.php`: prijava uporabnika.
- `register.php`: registracija novega uporabnika.
- `dashboard.php`: zasebni letni pregled uporabnikovih vnosov.
- `entry.php`: dodajanje ali urejanje dnevnega vnosa.
- `view_entry.php`: ogled posameznega vnosa.
- `profile.php`: urejanje nastavitev profila in opomnika.
- `logout.php`: odjava uporabnika.
- `delete_entry.php`: brisanje vnosa prek POST zahtevka.

## Zaključek

RateDate omogoča preprosto spremljanje počutja skozi čas. Uporabnik lahko vodi zaseben dnevnik, po želji pa del podatkov deli tudi javno. Aplikacija uporablja relacijsko podatkovno bazo, prijavo uporabnikov, validacijo podatkov, povezane tabele in osnovno ločevanje pravic med navadnim uporabnikom in administratorjem.
