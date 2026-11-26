# Goedkeuringsproces\label{Goedkeuringsproces}

Het portaal ondersteunt het goedkeuringsproces van verwerkingen middels overzichten en automatisering:

- het aanmaken van versies en het aanpassen van de status van een versie
- het ophalen van een akkoord bij Mandaathouders op een goedgekeurde versie
- het vaststellen van versies met een akkoord
- overzichten van openstaande acties

Dit hoofdstuk beschrijft stap voor stap het goedkeuringsproces voor iedereen betrokken.

Een versie heeft altijd een status uit de volgende lijst:

1. \textcolor{blue}{"In Review"}: Deze versie is ingediend door een Invoerder en moet nog beoordeeld worden door een Privacy Officer
2. \textcolor{orange}{"Goedgekeurd"}: Deze versie is goedgekeurd door een Privacy Officer en mag worden aangeboden aan Mandaathouders voor akkoord. Zijn er Mandaathouders uitgenodigd die nog niet allemaal akkoord hebben gegeven, dan toont het portaal deze versie als \textcolor{orange}{"Wacht op ondertekening"}. Hebben alle uitgenodigde Mandaathouders akkoord gegeven, dan staat er \textcolor{orange}{"Ondertekend"}. Heeft een Mandaathouder niet akkoord gegeven, dan staat er \textcolor{red}{"Afgewezen"}.
3. \textcolor{green}{"Vastgesteld"}: Deze versie heeft goedkeuring van een mandaathouder gekregen en is daarmee vastgesteld.
4. \textcolor{gray}{"Vervallen"}: Deze versie is komen te vervallen, mogelijk omdat een nieuwere versie is aangemaakt die dezelfde status heeft verkregen.

## Versie aanmaken

**Beschikbaar voor**: Invoerder, (Chief) Privacy Officer

Voor alle entiteiten in de registers en voor alle gerelateerde entiteiten is het mogelijk om een versie aan te maken.

Een nieuwe versie kan aangemaakt worden door een entiteit te openen en op de knop "Versie aanmaken" te klikken (Figuur \ref{fig:versie_aanmaken}, rechtsbovenin):

![Versie aanmaken\label{fig:versie_aanmaken}](./imgs/03_goedkeuringsproces/01_avg-responsible-processing-records_edit_versie.png)

Na het aanmaken opent de nieuwe versie direct. De versies van een entiteit staan ook op de pagina van die entiteit, in het blok "Versies". De nieuw aangemaakte versie zal de status "In review" hebben (Figuur \ref{fig:versie_selecteren}):

![Versie selecteren\label{fig:versie_selecteren}](./imgs/03_goedkeuringsproces/02_avg-responsible-processing-records_edit_versie_select.png)

> **Let op**: De inhoud van een versie staat vast zodra de versie is aangemaakt. Alleen de status kan daarna nog veranderen, en dat doet een Privacy Officer. Moet er toch iets aangepast worden? Wijzig dan de entiteit zelf, sla de wijzigingen op en maak een nieuwe versie aan. Die nieuwe versie doorloopt het goedkeuringsproces opnieuw.

## Goedkeuren\label{sec:goedkeuren}

**Beschikbaar voor**: (Chief) Privacy Officer

Het goedkeuren van een versie kan op de detailpagina van de desbetreffende versie. Het goedkeuren van een versie wil

Er is een overicht van alle versies te vinden in het navigatiemenu links (Figuur \ref{fig:versie_overzicht}). Deze tabel geeft een overzicht van alle versies en is te sorteren en filteren op *Entiteit-type*, *Naam versie*, *Versienummer* en *Status*.

De status is te filteren met de knoppen boven de tabel; het getal op een knop is het aantal versies met die status. De overige filters staan achter de knop "Filteren" (Figuur \ref{fig:versie_overzicht}).

![Versie overzicht\label{fig:versie_overzicht}](./imgs/03_goedkeuringsproces/05_organisation-snapshots.png)

> **Hint**: Dit overzicht kan gebruikt worden als To Do lijst. Filter op alle versies die de status "In review" hebben: dit geeft een overzicht van alle nieuwe versies die zijn aangemaakt waar een Invoerder een goedkeuring op wil hebben.

Is eenmaal een versie geselecteerd, dan kan een versie met de status "In review" goedgekeurd worden met de knop "Versie goedkeuren" onder de gegevens van de versie. De knop wordt actief nadat de publieke en private gegevens zijn doorgelezen. Dit geeft aan dat deze versie is goedgekeurd door een Privacy Officer en mag worden aangeboden aan Mandaathouders voor akkoord.

## Mandaathouders uitnodigen

**Beschikbaar voor**: Invoerder, (Chief) Privacy Officer

Na het goedkeuren kunnen Mandaathouders worden uitgenodigd om de versie te ondertekenen. Dit gebeurt op de detailpagina van de goedgekeurde versie, bij "Ondertekeningen" (Figuur \ref{fig:ondertekeningen_selecteren}):

![Ondertekeningen selecteren\label{fig:ondertekeningen_selecteren}](./imgs/03_goedkeuringsproces/03_snapshots_ondertekeningen.png)

De knop "Mandaathouders uitnodigen" toont een lijst met Mandaathouders: deze zijn te selecteren en kunnen worden uitgenodigd met de knop "Uitnodigen". Een uitgenodigde Mandaathouder krijgt een verzoek om te ondertekenen, afhankelijk van de eigen voorkeur voor email notificaties.

![Mandaathouder uitnodigen\label{fig:ondertekeningen_mandaathouder}](./imgs/03_goedkeuringsproces/04_snapshots_mandaathouder.png)

Het blok "Voortgang vaststellen" op de detailpagina laat zien hoeveel Mandaathouders al akkoord hebben gegeven, bijvoorbeeld "0 van 1 akkoord van mandaathouder".

## Akkoord geven

**Beschikbaar voor**: Mandaathouder

![Akkoord geven\label{fig:akkoord_geven}](./imgs/03_goedkeuringsproces/07_personal-snapshot-approvals_akkoord_geven.png)

Een Mandaathouder kan akkoord geven op een versie door op de versie detailpagina onderaan op "Akkoord" te klikken (Figuur \ref{fig:akkoord_geven}). De Mandaathouder kan hier ook op "Niet akkoord" drukken, wat de mogelijkheid biedt om een notitie achter te laten.

> **Hint**: Mandaathouders kunnen op hun profielpagina hun voorkeuren aangeven voor email notificaties. Het is mogelijk om een notificatie te krijgen bij iedere versie waarvoor de Mandaathouder is uitgenodigd en welke is goedgekeurd door een Privacy Officer. Dit kan een hoop emails opleveren indien er veel versies tegelijk ter akkoord worden aangeboden: het is daarom ook mogelijk om wekelijks 1 enkel overzicht te krijgen van alle versies waarvoor een akkoord gewenst is.

## Vaststellen

**Beschikbaar voor**: (Chief) Privacy Officer

Het vaststellen van een versie kan op de detailpagina van de desbetreffende versie, zodra de versie is goedgekeurd. De knop "Vaststellen" staat onderaan de pagina. Hebben nog niet alle uitgenodigde Mandaathouders akkoord gegeven, of is een gekoppeld onderdeel nog niet vastgesteld, dan toont het portaal daar een waarschuwing.

Na het vaststellen is deze versie de actuele versie. Een eerder vastgestelde versie vervalt. Bevat de versie publieke gegevens, dan wordt de publieke website bijgewerkt. De publieke website wordt iedere nacht bijgewerkt.

> **Hint**: Ook hier kan het overzicht gebruikt worden als To Do lijst. Filter op alle versies die de status "Ondertekend" hebben: dit zijn de goedgekeurde versies waarop alle uitgenodigde Mandaathouders akkoord hebben gegeven en die vastgesteld kunnen worden.
