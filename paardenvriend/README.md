# Thema HSV De Paardenvriend – v2.2.0

Bootstrap 5-thema in de stijl van de mockup (Lora + PT Sans, lokaal gehost). Bevat de **sponsoren**. De agenda, startlijsten en uitslagen komen uit de plugin **HSV Wedstrijden** (eerst installeren).

## Installatie

1. Plugin `hsv-wedstrijden.zip` uploaden en activeren.
2. Thema `paardenvriend.zip` uploaden en activeren (maakt de sponsorcategorieën aan).
3. Instellingen → Permalinks: één keer opslaan.
4. Pagina's aanmaken: *Home* (instellen als statische voorpagina), *Over ons*, *Sponsoren* (slug `sponsoren`), *Leden*, *Contact*, privacyverklaring.
5. Weergave → Menu's: hoofdmenu met o.a. Agenda en Uitslagen (staan onder "Berichttype-archieven").
6. Customizer:
   - **Homepage**: kopfoto, teksten, blok "Inschrijven", seizoenskalender, mededelingsbalk, welke sponsorcategorieën op de homepage.
   - **Verenigingsgegevens**: adres, telefoon, e-mail, Facebook, Instagram, KVK. (Standaard al ingevuld met Bergerhofweg 2, Reuver.)
   - **Site-identiteit**: logo (anders wordt het meegeleverde logo gebruikt).

## Sponsoren

- **Sponsoren → Nieuwe sponsor**: naam, website, logo (rechts), categorie.
- Alle logo's staan in een **vierkant (1:1) vak**; een vierkant of liggend logo met weinig witruimte werkt het best.
- Categorieën: Hoofdsponsor, Stersponsor, Sponsor. Uit te breiden; per categorie een **volgorde** (pagina Sponsoren) en een **gewicht** (1–10).
- **Sponsorbalk** (homepage en boven de footer): bij elk bezoek een willekeurige selectie van *n* logo's (Customizer → Homepage, standaard 6). Het gewicht bepaalt hoe vaak een categorie voorkomt; standaard Hoofdsponsor 5, Stersponsor 3, Sponsor 1. De selectie gebeurt in de browser, dus ook met paginacache wisselt hij per bezoek.
- De pagina **Sponsoren** toont iedereen, per categorie.
- Shortcode: `[sponsoren]` (alles), `[sponsoren categorie="hoofdsponsor,stersponsor"]`, `[sponsoren aantal="6"]` (willekeurige, gewogen selectie).

## Tijdlijn (geschiedenis)

- Berichttype **Tijdlijn**: elke mijlpaal heeft een jaartal (zijbalk), titel, tekst en optioneel een foto.
- Mijlpalen in hetzelfde jaar komen samen te staan; "Volgorde" bepaalt de volgorde binnen een jaar.
- Shortcode: `[tijdlijn]` (nieuwste bovenaan), `[tijdlijn volgorde="oud"]`, `[tijdlijn aantal="5"]`.

## Documenten (lesindeling, reglementen)

- Berichttype **Documenten** met groepen (standaard Lessen, Reglementen, Nieuwe leden; volgorde per groep instelbaar).
- Per document één bestand (PDF, Word of Excel). Nieuwe versie = "Nieuwe versie kiezen" en opslaan; de vorige versie wordt standaard verwijderd.
- Vaste link `/documenten/<naam>/` stuurt altijd door naar de nieuwste versie (geen cache, noindex, niet in sitemaps).
- Word/Excel mag, maar de beheerder krijgt een tip om in Word "Opslaan als PDF" te gebruiken.
- Shortcode: `[documenten]` (alles, per groep) of `[documenten groep="reglementen"]`.

## Contactpagina en footer

- `page-contact.php` (pagina met slug `contact`): Google Maps over de volle breedte met knop "Route plannen", daaronder de inhoud op volle containerbreedte.
- Adres voor kaart/route: Customizer → Verenigingsgegevens (leeg = het gewone adres).
- Volle-breedte blokken (`alignfull`) werken in de inhoud; de groep met klasse `pv-contactbalk` wordt de groene contactbalk.
- KNHS-logo in de footer op elke pagina (meegeleverd); vervangen, link aanpassen of uitzetten via Customizer → Footer.

## Contactformulier (Contact Form 7)

- Stijl voor CF7-formulieren zit in het thema. Velden in een `<div class="pv-cf-grid">` komen naast elkaar (op mobiel onder elkaar).

## Homepage

- Customizer → Homepage: **Kopfoto 1 t/m 5**. Met meer dan één foto wordt de kop een slider (wisselt elke 6 s, puntjes, swipen op mobiel, pauze bij hover).
- **Blok "Inschrijven"** met een echte editor (vet, lijst, links). Leeg = blok verborgen.
- De seizoenskalender-optie is vervallen.

## Menu en footer

- Eigen menu (geen Bootstrap-navbar): submenu opent bij hover/focus op desktop, met het pijltje op mobiel. Hoofditems met submenu zijn gewone links.
- Een menu-item met de CSS-klasse `pv-cta` (Weergave → Menu's → Schermopties → CSS-klassen) wordt een groene knop.
- Footer in drie kolommen: logo (+ bondslogo), contactgegevens, snelle links (Footermenu, anders het hoofdmenu). Onderaan: "Development by Bongersonline.nl".

## Snelheid

- Bootstrap ingekort tot de gebruikte klassen (`assets/vendor/bootstrap`) en inline in de head. Nieuwe Bootstrap-klassen in templates? Draai `purge.mjs` opnieuw.
- Font Awesome in één bestand, niet-blokkerend geladen; lettertypes inline in de head en vooraf geladen; eerste kopfoto met voorrang (preload).
- Contact Form 7 laadt alleen op pagina's met een formulier; alleen CSS van gebruikte blokken.
- Nieuwe uploads krijgen WebP-verkleiningen.
- Server (Plesk, nginx): gzip, browsercache van 1 jaar voor statische bestanden, beveiligingsheaders, xmlrpc/readme/wp-config/dotfiles geblokkeerd.

## Snelheid (PageSpeed)

- Bootstrap, `style.css` en de CSS van HSV Wedstrijden staan inline in de head: geen blokkerende CSS-bestanden.
- `inc/cache.php` zet bij het eerste bezoek aan het beheer een blok *HSV Paardenvriend cache* in de `.htaccess` (1 jaar browsercache voor afbeeldingen, lettertypes, CSS en JS; documenten niet). Weg bij het wisselen van thema.
- Het headerlogo krijgt een passende `sizes`, zodat er geen 768px-versie geladen wordt.

## Iconen

- Font Awesome Free 7 (solid + brands) staat lokaal in `assets/vendor/fontawesome` (geen CDN). Gebruik: `<i class="fa-solid fa-download"></i>`. De plugin HSV Wedstrijden gebruikt dezelfde iconen.
- Alleen de iconen uit `assets/vendor/fontawesome/icons.txt` zitten erin (±8 kB i.p.v. 230 kB). Ander icoon nodig? Naam toevoegen aan `icons.txt`, `python3 subset.py` draaien (vereist `pip install fonttools brotli`) en het thema opnieuw uploaden. De volledige set staat in `src/` (hoeft niet mee in de zip).

## Gebruikersrol "Websitebeheerder"

Voor het bestuur/de webredactie (Gebruikers → Nieuwe gebruiker → Rol: *Websitebeheerder*). Wordt automatisch aangemaakt door het thema (`inc/rollen.php`).

- Mag: alle pagina's, berichten en media; wedstrijden, startlijsten, uitslagen; sponsoren, tijdlijn, documenten; categorieën; reacties; Contact Form 7-formulieren.
- Mag ook: de volledige Customizer (incl. site-identiteit en homepage-instellingen), menu's en widgets.
- Mag niet: plugins, thema's wisselen/installeren, gebruikers beheren, overige WordPress-instellingen.
- Rechten aangepast? `PV_ROL_VERSIE` ophogen, dan wordt de rol bijgewerkt.

## Overig

- `[contactgegevens]` – adres, telefoon, mail, Facebook en Instagram uit de Customizer.
- Blokstijl "Grijs kader met groene lijn" voor groepen, alinea's en citaten.
