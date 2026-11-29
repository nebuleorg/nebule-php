#!/bin/bash
#
# Exécute la suite de tests nebule (scripts tests/**/test_*.php).
#
# Usage :
#   tests/run-tests.sh             tous les tests
#   tests/run-tests.sh motif       seulement les tests dont le chemin contient "motif"
#
# Code retour : 0 si tous les tests passent, 1 si au moins un échoue, 2 si erreur.

set -u
cd "$(dirname "$0")/.." || exit 2

filter="${1:-}"
total=0
failed=0
failed_list=""

while IFS= read -r test; do
    if [ -n "$filter" ]; then
        case "$test" in
            *"$filter"*) ;;
            *) continue ;;
        esac
    fi
    total=$((total + 1))
    echo "=== $test"
    if php "$test"; then
        :
    else
        failed=$((failed + 1))
        failed_list="$failed_list
  - $test"
    fi
    echo
done < <(find tests -type f -name 'test_*.php' | sort)

if [ "$total" -eq 0 ]; then
    echo "Aucun test trouvé (filtre : '$filter')."
    exit 2
fi

echo "============================================================"
echo "Bilan : $((total - failed))/$total test(s) passent."
if [ "$failed" -gt 0 ]; then
    echo "En échec :$failed_list"
    exit 1
fi
exit 0
