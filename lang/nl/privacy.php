<?php

return [
    'title' => 'Privacyverklaring',

    'body' => <<<'MARKDOWN'
CurioGPT is een app van de opleiding Software Developer van Curio. Op deze pagina lees je welke gegevens CurioGPT van je bewaart, wie ze kan zien en wat er naar OpenAI gaat.

Deze pagina gaat alleen over CurioGPT. Hoe Curio verder met je gegevens omgaat, lees je op [curio.nl/privacy](https://www.curio.nl/privacy).

## Het belangrijkste

- We slaan alle berichten op die je verstuurt, en ook de antwoorden van de assistent.
- Docenten kunnen al je gesprekken lezen.
- Je berichten gaan naar OpenAI, het bedrijf achter de AI-modellen die we gebruiken.
- Zet daarom geen persoonlijke of gevoelige informatie in een chat. Denk aan wachtwoorden, adressen, medische informatie of gegevens van anderen.

## Wat we bewaren

- **Je account:** je gebruikers-ID, naam, e-mailadres en of je student, docent of beheerder bent. Die gegevens krijgen we van het inlogsysteem van de opleiding als je inlogt. Je groepen vragen we daar ook op, om te bepalen welke assistenten je kunt gebruiken.
- **Je gesprekken:** al je berichten, de antwoorden, de titel van het gesprek, de gebruikte assistent en de datum en tijd. Bewerk je een bericht, dan blijft ook het oorspronkelijke gesprek bewaard.
- **Je gebruik:** welk AI-model je gebruikt en hoeveel tokens dat kost.
- **Observaties:** opvallende momenten uit je gesprekken, als de docent monitoring heeft aangezet voor een assistent. Hieronder lees je hoe dat werkt.
- **Technische gegevens:** als er iets misgaat, leggen we de foutmelding vast om het probleem op te lossen. Daar kan je gebruikers-ID bij staan.

## Waarvoor we dit gebruiken

- Om CurioGPT te laten werken, bijvoorbeeld zodat je een eerder gesprek kunt voortzetten.
- Om je te begeleiden: docenten kunnen zien waar je vastloopt of welke goede vragen je stelt.
- Om misbruik te herkennen en de kosten in de gaten te houden.
- Om fouten op te lossen.

## Wie je gesprekken kan zien

Alle docenten en beheerders in CurioGPT kunnen alle gesprekken lezen en doorzoeken. Ze zien daarbij je naam. Ze kunnen ook zien hoeveel je CurioGPT gebruikt. Andere studenten kunnen je gesprekken niet zien.

Soms zie je een gesprek zelf niet meer terug, omdat een docent de geschiedenis van een assistent heeft uitgezet of ingetrokken. Docenten kunnen dat gesprek dan nog wel lezen.

### Monitoring

Een docent kan monitoring aanzetten voor een assistent. Een AI-model van OpenAI beoordeelt dan elk bericht dat je naar die assistent stuurt, en gebruikt daarbij de instructies van de docent. Vindt het model een bericht opvallend, dan slaat CurioGPT daar een observatie over op voor de docenten.

AI kan zich vergissen. CurioGPT neemt zelf geen beslissingen over jou op basis van observaties.

## Wat er naar OpenAI gaat

Voor elk antwoord stuurt CurioGPT deze gegevens naar OpenAI:

- je bericht en de eerdere berichten uit hetzelfde gesprek;
- de instructies en documenten die de docent aan de assistent heeft toegevoegd.

Ook voor de titel van een nieuw gesprek en voor monitoring gaat je bericht naar OpenAI.

CurioGPT stuurt je naam, e-mailadres en gebruikers-ID niet mee. Staan er persoonlijke gegevens in je bericht, dan krijgt OpenAI die wel.

OpenAI is een Amerikaans bedrijf. Je berichten kunnen dus buiten de Europese Unie worden verwerkt. [Volgens OpenAI](https://developers.openai.com/api/docs/guides/your-data) worden gegevens die via deze koppeling binnenkomen standaard niet gebruikt om modellen te trainen, en worden berichten en antwoorden standaard tot 30 dagen bewaard. Documenten van docenten blijven bij OpenAI staan tot ze worden verwijderd.

## Hoelang we gegevens bewaren

CurioGPT verwijdert accounts, gesprekken en observaties op dit moment niet automatisch. Je kunt een gesprek ook niet zelf verwijderen. Wil je dat we gegevens van je verwijderen? Mail dan naar [privacy@curio.nl](mailto:privacy@curio.nl).

## Cookies en lettertypen

CurioGPT gebruikt alleen cookies die nodig zijn om je ingelogd te houden en de app te beveiligen. Je browser onthoudt ook welk AI-model je het laatst hebt gekozen. We gebruiken geen cookies voor advertenties of om je te volgen.

De lettertypen laden we van [Bunny Fonts](https://fonts.bunny.net/about), een Europese dienst. Je browser maakt daarvoor verbinding met hun servers, en die ontvangen daarbij je IP-adres. Bunny Fonts zegt geen gegevens of logs te verzamelen.

## Je rechten

Welke privacyrechten je hebt en met wie je daarover contact kunt opnemen, lees je op [curio.nl/privacy](https://www.curio.nl/privacy).

## Wijzigingen

Als CurioGPT verandert, kan deze privacyverklaring ook veranderen. De laatste versie staat altijd op deze pagina.

Laatst bijgewerkt op 30 december 2026.
MARKDOWN,
];
