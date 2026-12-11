# hotellerie

## 1-Base de donnée:
Il faut d'abord generer le sqlite:
- Aller dans le dossier database et lancer cette commande:

```bash
    sqlite3 ../app/database.sqlite < schema.sql && sqlite3 ../app/database.sqlite < seed.sql
```

## 2-Lancement de l'application
A la racine du projet lancer la commande:
```bash
    composer start
```

## 3-Réglages (`app/config/config.php`)
- `'debug' => false` : en cas d'erreur, l'utilisateur voit une page « 500 » avec une référence d'incident, sans détail technique. Le détail est enregistré dans `app/log/` (`error.log` + un fichier `exception--….html`), retrouvable avec la référence. Mettre `true` pendant le développement pour retrouver Tracy (barre de debug et trace de l'erreur).
- `'demo' => true` : aucun e-mail n'est envoyé, donc la page « Mot de passe oublié » affiche directement le lien de réinitialisation. Mettre `false` si un vrai envoi d'e-mail est branché.

## Compte de demo:
administrateur: `admin@hotel-ravinala.mg`
gestionnaire: `gestion@hotel-ravinala.mg`
réception: `reception@hotel-ravinala.mg`

Mot de passe : `Hotel2026!`

## Fonctions non terminées

| Fonction | État |
|---|---|
| Vérification de l'adresse e-mail | Champ et jeton créés ; envoi, renvoi et validation du lien à faire |
| Changement d'adresse e-mail avec confirmation | À faire |
| Écran du journal (`/admin/journal`) | Actions enregistrées ; écran et filtres à faire |
| Gestion des rôles et des utilisateurs | À faire |
| Alertes du tableau de bord | À faire |
| Préférences (langue, notifications) | À faire |
| Gestion hors ligne et réessai | Doublons bloqués ; le reste à faire |
| Envoi réel d'e-mails | Simulé (mode démo) |
