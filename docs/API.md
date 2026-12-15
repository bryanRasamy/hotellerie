# API des réservations

Cette API REST permet de lire, créer, modifier et supprimer les réservations de l'Hôtel Ravinala. Elle échange du JSON et existe en deux versions.

| Version | Adresse de base | État |
|---------|-----------------|------|
| v2 | `http://localhost:8000/api/v2` | stable, à utiliser pour tout nouveau client |
| v1 | `http://localhost:8000/api/v1` | dépréciée, retrait prévu le 30 juin 2027 |

Pour lancer le serveur en local, créez la base comme expliqué dans le [README](../README.md), puis lancez `composer start` à la racine du projet.

**L'API ne demande pas de connexion.** Toute personne qui accède au serveur peut modifier les réservations : elle est prévue pour un usage local, avec les données de démonstration.

## Règles communes aux deux versions

### Routes

| Verbe | Adresse | Description | Succès | Erreurs |
|-------|---------|-------------|--------|---------|
| GET | `/reservations` | Lister les réservations | 200 | v2 : 400 si le statut demandé n'existe pas |
| GET | `/reservations/{id}` | Lire une réservation | 200 | 404 |
| POST | `/reservations` | Créer une réservation | 201, avec l'en-tête `Location` | 400 |
| PUT | `/reservations/{id}` | Modifier une réservation | 200 | 400, 404, 409 |
| DELETE | `/reservations/{id}` | Supprimer une réservation | 204, sans corps | 404, 409 |

### Codes de retour

| Code | Signification |
|------|---------------|
| 200 | Lecture ou modification réussie |
| 201 | Réservation créée, son adresse est dans l'en-tête `Location` |
| 204 | Réservation supprimée |
| 400 | Corps JSON invalide ou données refusées |
| 404 | Réservation ou route inexistante |
| 405 | Verbe non autorisé, les verbes possibles sont dans l'en-tête `Allow` |
| 409 | L'état de la réservation ne permet pas l'opération |
| 500 | Erreur interne, le message contient une référence à transmettre |

### Champs à envoyer (POST et PUT)

Ajoutez l'en-tête `Content-Type: application/json`.

| Champ | Obligatoire | Valeur |
|-------|-------------|--------|
| `id_client` | oui | identifiant d'un client existant |
| `date_arrivee` | oui | `AAAA-MM-JJ`, pas dans le passé |
| `date_depart` | oui | `AAAA-MM-JJ`, après l'arrivée, 90 nuits au maximum |
| `nbr_personne` | oui | de 1 à 20, sans dépasser la capacité des chambres |
| `chambres` | oui | liste d'identifiants de chambres libres sur ces dates, par exemple `[2, 3]` |
| `canal` | non | `comptoir`, `telephone`, `email` (par défaut) ou `agence` |
| `acompte` | non | montant en ariary, 0 par défaut, sans dépasser le total |
| `notes` | non | texte de 500 caractères au maximum |

- L'API ne fournit pas la liste des clients ni des chambres. Leur identifiant est à la fin de l'adresse de leur page sur le site, par exemple `/clients/1` ou `/chambres/2`. La page des clients demande une connexion : les comptes de démonstration sont dans le [README](../README.md).
- Avec `PUT`, les champs obligatoires doivent tous être renvoyés. Un champ facultatif absent garde sa valeur.
- Dans un `PUT`, la date d'arrivée peut rester dans le passé si elle ne change pas.

### Règles de gestion

- **Montant :** il est calculé par le serveur (prix des chambres × nombre de nuits).
- **Statut :** il est aussi calculé. Une réservation est `confirmee` si l'acompte atteint 30 % du montant, sinon `en_attente`. Un `statut` envoyé est ignoré.
- **Modification :** seulement pour une réservation `en_attente` ou `confirmee`, sinon 409.
- **Suppression :** seulement pour une réservation `annulee`, sinon 409. L'annulation se fait sur le site, pas par l'API.

Les statuts possibles sont `en_attente`, `confirmee`, `en_cours`, `terminee` et `annulee`. La date et l'heure de création sont en UTC.

> Dans les exemples, le JSON est mis en forme et `...` remplace les éléments suivants. Les identifiants viennent de la base de démonstration neuve : adaptez-les à la vôtre.

## Version 2

La liste renvoie `data` (les réservations) et `meta` (la pagination). Les autres réponses renvoient un seul objet dans `data`.

### GET /api/v2/reservations

| Paramètre | Par défaut | Valeur |
|-----------|------------|--------|
| `page` | 1 | numéro de page |
| `limite` | 10 | éléments par page, de 1 à 100 |
| `statut` | aucun | un des statuts possibles |

Les réservations sont triées par date d'arrivée, de la plus récente à la plus ancienne. `meta.total` est le nombre total de réservations qui correspondent au filtre. Une page trop grande renvoie une liste vide.

```bash
curl -i "http://localhost:8000/api/v2/reservations?page=1&limite=5&statut=terminee"
```

```
HTTP/1.1 200 OK

{
  "data": [
    {
      "id": 8,
      "reference": "RES-2026-0398",
      "client": "Sarah Rabemananjara",
      "montant": {
        "valeur": 420000,
        "devise": "MGA"
      },
      "statut": "terminee",
      "date_creation": "2026-11-19 15:00:00",
      "date_arrivee": "2026-12-01",
      "date_depart": "2026-12-04"
    },
    ...
  ],
  "meta": {
    "page": 1,
    "limite": 5,
    "total": 7
  }
}
```

### GET /api/v2/reservations/{id}

```bash
curl -i http://localhost:8000/api/v2/reservations/2
```

```
HTTP/1.1 200 OK

{
  "data": {
    "id": 2,
    "reference": "RES-2025-0412",
    "client": "Rivo Andrianarisoa",
    "montant": {
      "valeur": 375000,
      "devise": "MGA"
    },
    "statut": "terminee",
    "date_creation": "2025-12-01 10:00:00",
    "date_arrivee": "2025-12-20",
    "date_depart": "2025-12-23"
  }
}
```

### POST /api/v2/reservations

```bash
curl -i -X POST http://localhost:8000/api/v2/reservations \
  -H "Content-Type: application/json" \
  -d '{"id_client":1,"date_arrivee":"2027-03-10","date_depart":"2027-03-12","nbr_personne":1,"chambres":[2]}'
```

```
HTTP/1.1 201 Created
Location: /api/v2/reservations/23

{
  "data": {
    "id": 23,
    "reference": "RES-2026-0425",
    "client": "Rivo Andrianarisoa",
    "montant": {
      "valeur": 170000,
      "devise": "MGA"
    },
    "statut": "en_attente",
    "date_creation": "2026-12-15 09:32:25",
    "date_arrivee": "2027-03-10",
    "date_depart": "2027-03-12"
  }
}
```

### PUT /api/v2/reservations/{id}

```bash
curl -i -X PUT http://localhost:8000/api/v2/reservations/23 \
  -H "Content-Type: application/json" \
  -d '{"id_client":1,"date_arrivee":"2027-03-10","date_depart":"2027-03-14","nbr_personne":1,"chambres":[2],"acompte":200000}'
```

```
HTTP/1.1 200 OK

{
  "data": {
    "id": 23,
    "reference": "RES-2026-0425",
    "client": "Rivo Andrianarisoa",
    "montant": {
      "valeur": 340000,
      "devise": "MGA"
    },
    "statut": "confirmee",
    "date_creation": "2026-12-15 09:32:25",
    "date_arrivee": "2027-03-10",
    "date_depart": "2027-03-14"
  }
}
```

### DELETE /api/v2/reservations/{id}

```bash
curl -i -X DELETE http://localhost:8000/api/v2/reservations/1
```

```
HTTP/1.1 204 No Content
```

### Erreurs de la v2

Une erreur contient toujours un `code` et un `message`. Une erreur de validation contient aussi `champs`, avec un message pour chaque champ refusé.

| `code` | Code HTTP | Cas |
|--------|-----------|-----|
| `CORPS_INVALIDE` | 400 | le corps n'est pas un objet JSON valide |
| `VALIDATION` | 400 | un ou plusieurs champs sont refusés |
| `INTROUVABLE` | 404 | réservation ou route inexistante |
| `METHODE_NON_AUTORISEE` | 405 | verbe non autorisé |
| `CONFLIT` | 409 | l'état de la réservation ne permet pas l'opération |
| `ERREUR_INTERNE` | 500 | erreur du serveur |

```bash
curl -i -X POST http://localhost:8000/api/v2/reservations \
  -H "Content-Type: application/json" \
  -d '{"id_client":1,"date_arrivee":"2027-08-10","date_depart":"2027-08-12","nbr_personne":-5,"chambres":[]}'
```

```
HTTP/1.1 400 Bad Request

{
  "erreur": {
    "code": "VALIDATION",
    "message": "Données invalides",
    "champs": {
      "nbr_personne": "Entre 1 et 20 personnes.",
      "chambres": "Choisissez au moins une chambre."
    }
  }
}
```

```bash
curl -i http://localhost:8000/api/v2/reservations/99999
```

```
HTTP/1.1 404 Not Found

{
  "erreur": {
    "code": "INTROUVABLE",
    "message": "Réservation introuvable"
  }
}
```

## Version 1 (dépréciée)

La liste renvoie directement un tableau avec toutes les réservations, sans pagination ni filtre.

### GET /api/v1/reservations

```bash
curl -i http://localhost:8000/api/v1/reservations
```

```
HTTP/1.1 200 OK

[
  {
    "id": 21,
    "reference": "RES-2026-0423",
    "client": "Société Madatours",
    "montant": 1200000,
    "statut": "en_attente",
    "date_reservation": "2026-12-07 14:22:00",
    "date_arrivee": "2026-12-24",
    "date_depart": "2026-12-27"
  },
  ...
]
```

### GET /api/v1/reservations/{id}

```bash
curl -i http://localhost:8000/api/v1/reservations/2
```

```
HTTP/1.1 200 OK

{
  "id": 2,
  "reference": "RES-2025-0412",
  "client": "Rivo Andrianarisoa",
  "montant": 375000,
  "statut": "terminee",
  "date_reservation": "2025-12-01 10:00:00",
  "date_arrivee": "2025-12-20",
  "date_depart": "2025-12-23"
}
```

### POST /api/v1/reservations

```bash
curl -i -X POST http://localhost:8000/api/v1/reservations \
  -H "Content-Type: application/json" \
  -d '{"id_client":1,"date_arrivee":"2027-02-10","date_depart":"2027-02-12","nbr_personne":1,"chambres":[2]}'
```

```
HTTP/1.1 201 Created
Location: /api/v1/reservations/22

{
  "id": 22,
  "reference": "RES-2026-0424",
  "client": "Rivo Andrianarisoa",
  "montant": 170000,
  "statut": "en_attente",
  "date_reservation": "2026-12-15 09:32:25",
  "date_arrivee": "2027-02-10",
  "date_depart": "2027-02-12"
}
```

### PUT /api/v1/reservations/{id}

```bash
curl -i -X PUT http://localhost:8000/api/v1/reservations/22 \
  -H "Content-Type: application/json" \
  -d '{"id_client":1,"date_arrivee":"2027-02-10","date_depart":"2027-02-14","nbr_personne":1,"chambres":[2],"acompte":200000}'
```

```
HTTP/1.1 200 OK

{
  "id": 22,
  "reference": "RES-2026-0424",
  "client": "Rivo Andrianarisoa",
  "montant": 340000,
  "statut": "confirmee",
  "date_reservation": "2026-12-15 09:32:25",
  "date_arrivee": "2027-02-10",
  "date_depart": "2027-02-14"
}
```

### DELETE /api/v1/reservations/{id}

```bash
curl -i -X DELETE http://localhost:8000/api/v1/reservations/12
```

```
HTTP/1.1 204 No Content
```

### Erreurs de la v1

L'erreur est un simple message. Si plusieurs champs sont refusés, seul le premier est indiqué.

```bash
curl -i -X POST http://localhost:8000/api/v1/reservations \
  -H "Content-Type: application/json" \
  -d '{"id_client":1,"date_arrivee":"2027-07-10","date_depart":"2027-07-12","nbr_personne":-5,"chambres":[]}'
```

```
HTTP/1.1 400 Bad Request

{
  "erreur": "nbr_personne : Entre 1 et 20 personnes."
}
```

```bash
curl -i http://localhost:8000/api/v1/reservations/99999
```

```
HTTP/1.1 404 Not Found

{
  "erreur": "Réservation introuvable"
}
```

## Différences entre la v1 et la v2

| # | Changement | v1 | v2 |
|---|------------|----|----|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Date de création de la réservation | `date_reservation` | `date_creation` |
| 3 | Forme du montant | `375000` | `{ "valeur": 375000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` et `meta` |
| 5 | Filtre | aucun | `?statut=terminee` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "...", "message": "...", "champs": {...} } }` |

Les champs à envoyer et les codes HTTP sont les mêmes dans les deux versions.

## Calendrier de retrait de la v1

| Date | Étape |
|------|-------|
| 15 décembre 2026 | La v1 est dépréciée. Elle fonctionne toujours, mais n'évolue plus. |
| 30 juin 2027, 23:59:59 GMT | Retrait prévu de la v1. |

Les réponses des routes de la v1 l'annoncent par trois en-têtes :

```
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/reservations>; rel="successor-version"
```

## Migrer un client de la v1 vers la v2

1. Remplacez `/api/v1` par `/api/v2` dans les adresses.
2. Lisez les réservations dans `data`, et parcourez les pages avec `page`, `limite` et `meta.total`.
3. Remplacez `date_reservation` par `date_creation`, et `montant` par `montant.valeur`.
4. Lisez les erreurs dans `erreur.message`, et le détail par champ dans `erreur.champs`.
5. Testez, puis basculez avant le 30 juin 2027.
