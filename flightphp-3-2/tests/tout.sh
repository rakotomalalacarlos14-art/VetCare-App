#!/usr/bin/env bash
# bash tests/tout.sh — lance tous les tests du niveau 3-2 en une seule commande.
#
# 1. Les scripts PHP de tests/ (OK ou ÉCHEC pour chacun, détail affiché en cas d'échec).
# 2. Les tests dans le navigateur (*.mjs), seulement si Node 22+ et Chrome sont installés ;
#    sinon ils sont signalés comme « ignorés », sans faire échouer l'ensemble.
#
# Les scripts qui lisent la base du projet reçoivent une base de démonstration temporaire
# (VETCARE_DB) et un fichier d'e-mails temporaire (VETCARE_MAIL_LOG) : la vraie base et
# storage/mails.log ne sont pas touchés. Code de sortie : 0 si tout réussit, 1 sinon.

set -u
cd "$(dirname "$0")/.." || exit 1

tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT

if ! php -r '$db = new PDO("sqlite:" . $argv[1]); $db->exec(file_get_contents("database/schema.sql")); $db->exec(file_get_contents("database/seed.sql"));' "$tmp/vetcare.sqlite"; then
    echo "Impossible de créer la base temporaire (PHP avec pdo_sqlite est-il installé ?)"
    exit 1
fi
export VETCARE_DB="$tmp/vetcare.sqlite"
export VETCARE_MAIL_LOG="$tmp/mails.log"

total=0
failed=0
skipped=0

run() { # run <nom affiché> <commande…>
    local name=$1
    shift
    total=$((total + 1))
    if "$@" > "$tmp/sortie.txt" 2>&1; then
        printf 'OK       %s  (%s)\n' "$name" "$(tail -n 1 "$tmp/sortie.txt")"
    else
        failed=$((failed + 1))
        printf 'ÉCHEC    %s\n' "$name"
        tail -n 5 "$tmp/sortie.txt" | sed 's/^/         /'
    fi
}

echo "--- Scripts PHP ---"
for f in tests/*.php; do
    run "$f" php "$f"
done

echo "--- Tests dans le navigateur ---"
chrome=${CHROME:-}
if [ -z "$chrome" ]; then
    for c in google-chrome chromium chromium-browser; do
        if command -v "$c" > /dev/null; then chrome=$c; break; fi
    done
fi
node_major=$(node -p 'process.versions.node.split(".")[0]' 2> /dev/null || echo 0)
for f in tests/*.mjs; do
    if [ "$node_major" -lt 22 ] || [ -z "$chrome" ]; then
        skipped=$((skipped + 1))
        printf 'IGNORÉ   %s  (Node 22 ou plus et Chrome nécessaires)\n' "$f"
    else
        run "$f" env CHROME="$chrome" node "$f"
    fi
done

echo
echo "$total tests lancés, $failed en échec, $skipped ignoré(s)."
[ "$failed" -eq 0 ]
