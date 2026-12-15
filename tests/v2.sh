#!/bin/bash
VERSION=v2
source "$(dirname "$0")/commun.sh"

VALIDE='{"id_client":1,"date_arrivee":"2030-08-10","date_depart":"2030-08-12","nbr_personne":1,"chambres":[2]}'
MODIFIE='{"id_client":1,"date_arrivee":"2030-08-10","date_depart":"2030-08-13","nbr_personne":1,"chambres":[2],"acompte":100000}'
INVALIDE='{"id_client":"","date_arrivee":"2030-08-10","date_depart":"2030-08-12","nbr_personne":-5,"chambres":[2]}'

appel liste "$BASE/reservations"
appel liste_page2 "$BASE/reservations?page=2&limite=5"
appel liste_filtre "$BASE/reservations?page=1&limite=5&statut=terminee"
appel liste_page_vide "$BASE/reservations?page=50"
appel liste_statut_inconnu "$BASE/reservations?statut=payee"
appel une "$BASE/reservations/2"
appel introuvable "$BASE/reservations/99999"
appel route_inconnue "$BASE/inconnu"
appel verbe_interdit -X PATCH "$BASE/reservations/2"
appel creation -X POST "$BASE/reservations" -d "$VALIDE"
masquer creation date_creation
NOUVELLE=$(grep -oE '"id":[0-9]+' "$RESULTAT/creation.json" | head -1 | cut -d: -f2)
appel chambre_occupee -X POST "$BASE/reservations" -d "$VALIDE"
appel json_invalide -X POST "$BASE/reservations" -d '{oups'
appel validation -X POST "$BASE/reservations" -d "$INVALIDE"
appel modification -X PUT "$BASE/reservations/$NOUVELLE" -d "$MODIFIE"
masquer modification date_creation
appel modification_validation -X PUT "$BASE/reservations/$NOUVELLE" -d "$INVALIDE"
appel modification_introuvable -X PUT "$BASE/reservations/99999" -d "$VALIDE"
appel modification_refusee -X PUT "$BASE/reservations/2" -d "$VALIDE"
appel suppression_refusee -X DELETE "$BASE/reservations/2"
appel suppression -X DELETE "$BASE/reservations/12"
appel suppression_introuvable -X DELETE "$BASE/reservations/12"

conclure "$1"
