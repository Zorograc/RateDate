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

## Zagon z Dockerjem

Potrebujete Docker z vtičnikom Docker Compose. V korenski mapi projekta zaženite:

```sh
docker compose up --build -d
```

Ob prvem zagonu Compose zgradi PHP/Apache sliko, zažene MySQL ter ustvari tabele in testne podatke iz `db.sql`. Aplikacija je na voljo na [http://localhost:8080](http://localhost:8080). Vrata lahko spremenite z nastavitvijo `APP_PORT`, na primer `APP_PORT=9000 docker compose up --build -d`.

Podatkovna baza in naložene slike se hranijo v trajnih Docker zvezkih (`db_data` in `uploads`), zato ostanejo ohranjeni tudi po ustavitvi vsebnikov. Zaustavite jih z `docker compose down`; `docker compose down -v` izbriše tudi oba zvezka in s tem vse shranjene podatke.

Privzeta gesla v `compose.yaml` so samo za lokalni razvoj. Pred javno objavo jih zamenjajte z močnimi skrivnostmi (prek okolijskih spremenljivk `DB_PASS` in `DB_ROOT_PASSWORD`) ter poskrbite za HTTPS in varnostne kopije. `db.sql` se samodejno izvede samo pri praznem podatkovnem zvezku; obstoječa baza se ne ponastavi pri vsakem zagonu.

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
