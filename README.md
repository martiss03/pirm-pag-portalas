## PIRMOSIOS PAGALBOS PORTALAS ##

Ši svetainė skirta nustatyti paciento nusiskundimus ir leisti vartotojui registruotis pas reikiamos srities specialistą, kuris yra rekomenduojamas, kai yra pildoma registracijos forma ir yra pasirinkta apklausa.

## FUNKCIONALUMAS ##
Vartotojas gali susikurti paskyrą svetainėje, o jeigu ją jau turi - prisijungti;
Užpildyti nusiskundimų apklausą, kuri nustato, pas kokios srities specialistą reikia apsilankyti;
Registruotis vizitui pas specialistą;
Gauti reikiamos srities specialisto rekomendaciją, priklausomai nuo to, kokie yra paciento nusiskundimai;
Matyti savo artimiausius numatomus vizitus;
Matyti savo vizitų istoriją;
Keisti savo prisijungimo duomenis;
Atsijungti nuo svetainės.

## Instaliavimo instrukcija ##

## Norint paleisti šią svetainę, reikia: ##
- XAMPP (arba kito Apache + PHP + MySQL paketo)
- PHP (versija bent 7.x arba 8.x)
- MySQL
- phpMyAdmin (DB importavimui)

## Failų importavimas ##
Parsisiųskite šiuos failus į savo kompiuterį:
- apklausos.php
- data.php
- home.php
- index.php
- logout.php
- pirm_pag_portalas.sql
- reg_action.php
- register.php
- registruotis_vizitui.php
- vizitas_api.php

  Nukopijuokite šiuos failus į reikiamą direktoriją, pvz: Windows: C:\xampp\htdocs\

## Duomenų bazės sukūrimas ##
- Naršyklėje atidarykite: http://localhost/phpmyadmin;
- Sukurkite naują DB šabloną;
- Įrašykite DB pavadinimą: pirm_pag_portalas;
- Sukuriame DB
- Importuojame pirm_pag_portalas.sql failą į DB

## DB konfigūracija kode ##
Beveik visuose .php failuose surandame šią vietą:
$DB_HOST = '';
$DB_NAME = '';
$DB_USER = '';
$DB_PASS = '';

eilutėje $DB_HOST = ''; tarp esančių kabučių įrašome 127.0.0.1;
eilutėje $DB_NAME = ''; tarp esančių kabučių rašome pirm_pag_portalas;
eilutėse $DB_USER = ''; ir $DB_PASS = ''; įrašome savo prisijungimus prie phpmyadmin.

## PASTABOS ##
Šis projektas gali veikti bet kuriame vietiniame (local) serveryje, kuriame yra PHP ir MySQL.
Projekto failai gali būti redaguojami per VS Code arba bet kurį kitą PHP editorių.
