# ─────────────────────────────────────────────────────────────────────────────
#  Autocomplétion bash pour le CLI MabDJULU (mabika)
#  Usage : source completions/mabika.bash   (ou ligne ajoutée dans ~/.bashrc)
# ─────────────────────────────────────────────────────────────────────────────

_mabika() {
    local cur prev
    COMPREPLY=()
    cur="${COMP_WORDS[COMP_CWORD]}"
    prev="${COMP_WORDS[COMP_CWORD-1]}"

    # Chemin du projet (adapter si le projet est déplacé)
    local PROJET="/home/iusosaisie/Projets/mabgrh"

    local commandes="migrate particulier run all rollback rollbackplus fresh freshplus freshall status seed create logs db:backup db help m mp rb rbp f fp fa st s c l lt"
    local types_scaffold="migration seeder controller model view all"

    # Seeders disponibles (noms de classes)
    local seeders=""
    if [[ -d "$PROJET/app/Perso/Database/Seeds/data" ]]; then
        seeders=$(ls "$PROJET/app/Perso/Database/Seeds/data" 2>/dev/null | sed 's/\.php$//' | tr '\n' ' ')
    fi

    # Sous-commandes des journaux
    if [[ "$cur" == logs:* ]]; then
        COMPREPLY=( $(compgen -W "logs:show logs:tail logs:clear logs:prune" -- "$cur") )
        return 0
    fi
    if [[ "$cur" == l:* ]]; then
        COMPREPLY=( $(compgen -W "l:show l:tail l:clear l:prune" -- "$cur") )
        return 0
    fi

    # seed:Nom / s:Nom — compléter avec les seeders
    if [[ "$prev" == seed || "$prev" == s ]] && [[ "$cur" == *:* ]]; then
        COMPREPLY=( $(compgen -W "$seeders" -- "${cur#*:}") )
        return 0
    fi

    # create / c — compléter les types de scaffolding
    if [[ "$prev" == create || "$prev" == c ]]; then
        COMPREPLY=( $(compgen -W "$types_scaffold" -- "$cur") )
        return 0
    fi
    if [[ "$prev" == migration || "$prev" == seeder || "$prev" == controller || "$prev" == model || "$prev" == view || "$prev" == all ]]; then
        return 0
    fi

    # Commande principale
    COMPREPLY=( $(compgen -W "$commandes" -- "$cur") )
    return 0
}

complete -F _mabika mabika
complete -F _mabika ./mabika
