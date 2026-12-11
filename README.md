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
