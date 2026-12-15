RACINE="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORT="${PORT:-8099}"
BASE="http://localhost:$PORT/api/$VERSION"
REFERENCE="$RACINE/tests/reference/$VERSION"
TRAVAIL="$(mktemp -d)"
RESULTAT="$TRAVAIL/resultat"
SERVEUR=""

nettoyer() {
  [ -n "$SERVEUR" ] && kill "$SERVEUR" 2>/dev/null
  rm -rf "$TRAVAIL"
}
trap nettoyer EXIT

if curl -s -o /dev/null "http://localhost:$PORT/"; then
  echo "Le port $PORT est déjà utilisé. Relancez avec : PORT=8100 $0"
  exit 1
fi

mkdir "$RESULTAT"
cp -r "$RACINE/app" "$RACINE/public" "$RACINE/vendor" "$TRAVAIL/"
rm -f "$TRAVAIL/app/database.sqlite"
sqlite3 "$TRAVAIL/app/database.sqlite" < "$RACINE/database/schema.sql"
sqlite3 "$TRAVAIL/app/database.sqlite" < "$RACINE/database/seed.sql"
php -S "localhost:$PORT" -t "$TRAVAIL/public" > "$TRAVAIL/serveur.log" 2>&1 &
SERVEUR=$!
for essai in $(seq 1 50); do
  curl -s -o /dev/null "http://localhost:$PORT/" && break
  sleep 0.1
done

appel() {
  local nom="$1"
  shift
  curl -s -w '\n%{http_code}\n' -H "Content-Type: application/json" "$@" > "$RESULTAT/$nom.json"
}

masquer() {
  sed -i -E "s/\"$2\":\"[^\"]*\"/\"$2\":\"MASQUE\"/; s/RES-[0-9]{4}-[0-9]{4}/RES-MASQUE/" "$RESULTAT/$1.json"
}

conclure() {
  if [ "$1" = "reference" ]; then
    rm -rf "$REFERENCE"
    mkdir -p "$REFERENCE"
    cp "$RESULTAT"/*.json "$REFERENCE/"
    echo "Référence $VERSION enregistrée : $(ls "$REFERENCE" | wc -l) réponses"
    return 0
  fi
  if diff -r "$REFERENCE" "$RESULTAT"; then
    echo "$VERSION : $(ls "$RESULTAT" | wc -l) réponses identiques à la référence"
    return 0
  fi
  echo "$VERSION : des réponses ont changé"
  return 1
}
