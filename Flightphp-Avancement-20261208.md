# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | bryanRasamy |
| ETU 1 (numéro étudiant du membre 1) | ETU004018 |
| Membre 2 (user git) | 7-Rajerison-Hasinirina |
| ETU 2 (numéro étudiant du membre 2) | ETU003962 |
| Contexte choisi (gargote, papeterie, autre) | hotellerie |
| Nom du projet | Ravinala |
| Adresse du dépôt Git | https://github.com/bryanRasamy/hotellerie |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :**
Plus rien a corriger

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 08/12/26 |
| 2 | Commandes et lignes de commande | Terminé | 11/12/26 |
| 3 | Tri, recherche et filtres | À faire | … |
| 4 | Formulaires complets | À faire | … |
| 5 | Suppression logique et suppression définitive | À faire | … |
| 6 | Tableau de bord | À faire | … |
| 7 | Profil et paramètres | À faire | … |
| 8 | Navigation et retours à l'utilisateur | À faire | … |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 08/12/26 | ETU 1 |
| Liste des produits avec leur catégorie | [x] | 08/12/26 | ETU 2 |
| Détail d'un produit | [x] | 08/12/26 | ETU 2 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 08/12/26 | ETU 1 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 08/12/26 | ETU 1 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

…

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 08/12/26 | ETU 1 |
| Création d'une commande avec plusieurs lignes | [x] | 08/12/26 | ETU 1 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 08/12/26 | ETU 1 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 11/12/26 | ETU 1 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 11/12/26 | ETU 1 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 08/12/26 | ETU 1 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 11/12/26 | ETU 1 |
| Annulation d'une commande par le gestionnaire | [x] | 11/12/26 | ETU 1 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total n'est pas stocké : la vue `v_reservation_complete` additionne les sous-totaux des lignes (`prix_nuit × nuits`), donc il est juste après chaque modification des lignes ou des dates.
Le prix de la nuit est copié dans `detail_reservation.prix_nuit` au moment de la réservation, pour que le client paie le prix convenu même si le gestionnaire change le tarif de la chambre ensuite.
À la modification, une chambre gardée conserve son prix copié et une chambre ajoutée prend le prix actuel.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Connecté avec reception@ (rôle utilisateur) : `GET /reservations/22/modifier` et l'envoi direct `PUT /reservations/22` sur une réservation saisie par un autre employé renvoient 403. Sur sa propre réservation (21), la modification fonctionne. Le même compte reçoit 403 en tentant `PUT /reservations/21/statut` avec `statut=annulee` (annulation réservée au gestionnaire). Avec gestion@, la modification de la réservation 22 et l'annulation fonctionnent. Une transition interdite (En attente -> Terminée) est refusée avec un message.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [ ] | … | … |
| Recherche textuelle avec délai de déclenchement | [x] | 08/12/26 | ETU 1 |
| Filtres (statut, date, catégorie) | [ ] | … | … |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 08/12/26 | ETU 1 |
| Message clair quand aucun résultat ne correspond | [x] | 08/12/26 | ETU 1 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

…

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [ ] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| … | … | … |

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` présent sur les entités concernées
- [ ] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [ ] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [ ] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

…

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 2026-11-12 | ETU 2 |
| Bénéfice net estimé du jour | [x] | 2026-11-12 | ETU 2 |
| Commandes en attente | [x] | 2026-11-12 | ETU 2 |
| Choix de la période | [x] | 2026-11-12 | ETU 2 |
| Graphique d'évolution adapté à la donnée | [x] | 2026-11-12 | ETU 2 |
| Totaux identiques à ceux des listes | [x] | 2026-11-12 | ETU 2 |

**Calcul du bénéfice net estimé :** on part du chiffre d'affaires des séjours non annulés dont l'arrivée tombe dans le mois choisi (pour chaque chambre : prix de la nuit copié × nombre de nuits). L'application ne suit pas les dépenses de l'hôtel, donc les charges d'exploitation (personnel, énergie, linge, entretien) sont estimées à 35 % du chiffre d'affaires. Bénéfice net estimé = chiffre d'affaires × 0,65. Le taux est une constante (`TableauDeBordController::TAUX_CHARGES`) et il est affiché sur la carte. Au départ, une table `charge` servait à saisir les dépenses. Elle a été retirée car le cahier des charges ne la demande pas et la maquette du tableau de bord ne la prévoyait pas.

**Rapprochement des totaux :** le chiffre d'affaires, les acomptes et le nombre de séjours portent sur le même ensemble que la liste `/reservations?mois=AAAA-MM` (filtre sur la date d'arrivée), hors réservations annulées. La carte renvoie vers cette liste. Exemple vérifié avec le jeu de données : en décembre 2026, la liste affiche 13 réservations, dont 1 annulée, et le tableau de bord compte 12 séjours pour 6 859 000 Ar de chiffre d'affaires, soit un bénéfice net estimé de 4 458 350 Ar et 1 633 200 Ar d'acomptes. La même requête lancée dans `sqlite3` donne les mêmes montants. Les réservations en attente sont comptées sur toute la base, comme l'onglet « En attente » de la liste.

**Type de graphique choisi et justification :** graphique en barres du chiffre d'affaires (ou des acomptes) par jour d'arrivée du mois choisi. Les jours sont des catégories séparées et on compare des montants entre eux : des barres se lisent mieux qu'une courbe, qui laisserait croire à une évolution continue entre deux jours.

**Requête SQL de synthèse des principaux totaux** (`:mois` au format `AAAA-MM`) :

```sql
WITH
periode AS (
    SELECT date(:mois || '-01') AS debut,
           date(:mois || '-01', '+1 month') AS fin
),
sejours AS (
    SELECT COUNT(*) AS nombre,
           COALESCE(SUM(r.montant), 0) AS chiffre_affaires,
           COALESCE(SUM(r.acompte), 0) AS acomptes
    FROM v_reservation_complete r
    CROSS JOIN periode p
    WHERE r.supprime_le IS NULL
      AND r.statut <> 'annulee'
      AND r.date_arrivee >= p.debut
      AND r.date_arrivee < p.fin
),
commandes AS (
    SELECT COUNT(*) AS total
    FROM v_reservation_complete r
    CROSS JOIN periode p
    WHERE r.supprime_le IS NULL
      AND r.date_reservation >= p.debut
      AND r.date_reservation < p.fin
),
reservations_en_attente AS (
    SELECT COUNT(*) AS total
    FROM v_reservation_complete r
    WHERE r.supprime_le IS NULL
      AND r.statut = 'en_attente'
)
SELECT sejours.nombre AS sejours_du_mois,
       sejours.chiffre_affaires,
       sejours.acomptes,
       sejours.chiffre_affaires * 65 / 100 AS benefice_net_estime,
       commandes.total AS commandes_enregistrees,
       reservations_en_attente.total AS reservations_en_attente
FROM sejours
CROSS JOIN commandes
CROSS JOIN reservations_en_attente;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** POST `/profil` exécuté sur une base SQLite en mémoire avec `role=utilisateur`, `id_role=1` et `niveau=1` falsifiés. Le rôle du compte administrateur reste `admin` (`id_role=3`).

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (minimum mesuré : 4,56:1; seuil WCAG AA : 4,5:1)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Vérification des composants :** les boutons utilisent les niveaux petit, standard et grand; les champs s'appuient sur les styles communs `form-control` et `form-select`; les listes utilisent des tableaux responsives homogènes. Le calendrier et le tableau de détail de réservation gardent leurs variantes compactes adaptées à leur contenu.

**Mesure du contraste :** audit des styles rendus dans le navigateur sur 8 écrans (1 128 éléments textuels visibles); minimum observé de 4,56:1 sur les textes secondaires de l'accueil, aucun élément audité sous le seuil AA de 4,5:1.

**Remarques de la personne qui a testé et corrections apportées :**

-

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
