# hotellerie

## 1-Base de donnée:
Il faut d'abord generer le sqlite:
- Aller dans le dossier database et lancer cette commande:

```bash
    sqlite3 ../app/database.sqlite < schema.sql && sqlite3 ../app/database.sqlite < seed.sql
```

- 

## 2-Lancement de l'application
A la racine du projet lancer la commande:
```bash
    composer start
```
