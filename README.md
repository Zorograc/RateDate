# RateDate

RateDate je PHP/MySQL spletna aplikacija za ocenjevanje dneva, zasebne zapiske, dogodke, slike in javno statistiko razpoloženja.

## Zagon v XAMPP

1. Mapo `code` kopirajte v `D:\xampp\htdocs\RateDate`.
2. V phpMyAdmin ustvarite oziroma uvozite bazo iz datoteke `db.sql`.
3. Preverite nastavitve baze v `config.php`:
   - host: `127.0.0.1`
   - database: `ratedate`
   - user: `root`
   - password: prazno
4. Odprite `http://localhost/RateDate/`.

Mapa `uploads` mora imeti dovoljenje za pisanje, ker aplikacija omogoča nalaganje slik pri dnevnih vnosih.

## Testni uporabniki

- Navaden uporabnik: `demo` / `Test12345!`
- Administrator: `admin` / `Admin12345!`

Administrator lahko odpre, ureja in izbriše tudi vnose drugih uporabnikov, če pozna povezavo do posameznega vnosa.

## Glavne funkcionalnosti

- registracija, prijava in odjava;
- dodajanje in urejanje dnevnih vnosov;
- ocena dneva od 1 do 10;
- izbira razpoloženja s Font Awesome ikonami;
- zasebni zapis, javni kratek zapis, dogodki dneva in slike;
- nastavitev vidnosti vnosa;
- javna statistika in zadnji javni vnosi;
- osebni letni pregled vnosov;
- profil z dnevnim opomnikom.
