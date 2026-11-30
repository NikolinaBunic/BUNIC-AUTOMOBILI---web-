# BUNIĆ AUTOMOBILI d.o.o. – web stranica

Web stranica radionice BUNIĆ AUTOMOBILI d.o.o., Horvatsko 10, 42240 Ivanec.
Uživo: https://bunic-automobili.com

Autolimarija, termolakiranje, automehanika i vulkanizacija. Štete preko osiguranja.

## Sadržaj

| Mapa / datoteka | Što je |
|---|---|
| `public_html/` | Sve što ide na hosting, u mapu `public_html` |
| `public_html/index.html` | Cijela stranica (stilovi su ugrađeni) |
| `public_html/send.php` | Šalje upit iz obrasca na bunic.limarija@gmail.com preko SMTP-a |
| `public_html/js/` | GSAP 3.12.5 i ScrollTrigger (animacije) |
| `public_html/fonts/` | Space Grotesk, Plus Jakarta Sans, JetBrains Mono (lokalno, bez Google Fonts) |
| `public_html/img/` | Logotip i fotografije radova |
| `send-config.example.php` | Predložak postavki za slanje upita, **bez lozinke** |

## Postavljanje na hosting (cPanel)

1. Sadržaj mape `public_html/` učitajte u `public_html` na hostingu.
2. `send-config.example.php` kopirajte u **glavnu (Home) mapu hostinga, izvan public_html**,
   preimenujte u `send-config.php` i upišite lozinku adrese `web@bunic-automobili.com`.
3. Provjera: otvorite `https://bunic-automobili.com/send.php?provjera=1`
   – mora pisati `"prijava_smtp":"uspjela"`.

Datoteka `googlee7446d712aaa694a.html` (potvrda za Google Search Console) postoji samo na hostingu i ne smije se brisati.

## Važno

- **Nikad ne stavljajte `send-config.php` s lozinkom u Git.** `.gitignore` to već sprječava.
- Hosting ima isključenu PHP funkciju `mail()`, zato `send.php` šalje preko SMTP-a (mail.bunic-automobili.com:465).
- Stranica ne koristi kolačiće ni analitiku.

## Pravni podaci

BUNIĆ AUTOMOBILI d.o.o. · OIB 74399971732 · MBS 070059322 · Trgovački sud u Varaždinu · direktor Ivan Bunić
