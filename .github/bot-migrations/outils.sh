# Fonctions partagées par les jobs du bot migrations (à charger avec « source »).

# Exécuter du SQL dans un conteneur MySQL : sql <conteneur> [options du client mysql]
# (la requête est passée avec -e "…" ou sur l'entrée standard)
sql() {
  local conteneur="$1"; shift
  docker exec -i "$conteneur" \
    mysql -u"$DB_USER" -p"$DB_PASSWORD" -h127.0.0.1 --default-character-set=utf8mb4 -N -B "$@" \
    2> >(grep -v 'Using a password on the command line' >&2)
}

# Attendre qu'un conteneur MySQL accepte les connexions TCP
# (le serveur temporaire de l'initialisation, lui, n'écoute pas en TCP).
attendre_mysql() {
  local conteneur="$1"
  for _ in $(seq 1 120); do
    if sql "$conteneur" -e "SELECT 1" >/dev/null 2>&1; then
      return 0
    fi
    if [ "$(docker inspect -f '{{.State.Running}}' "$conteneur" 2>/dev/null)" != "true" ]; then
      echo "Le conteneur $conteneur s'est arrêté :"
      docker logs --tail 50 "$conteneur" 2>&1
      return 1
    fi
    sleep 2
  done
  echo "MySQL ne répond pas dans $conteneur après 4 minutes :"
  docker logs --tail 50 "$conteneur" 2>&1
  return 1
}

# Contenu complet des tables de skillmap, trié, pour comparer avant / après
contenu_base() {
  sql "$1" "$DB_NAME" -e "
    SELECT 'employes', matricule, nom, prenom FROM employes ORDER BY matricule;
    SELECT 'competences', codeC, nomC FROM competences ORDER BY codeC;
    SELECT 'avoir', matricule, codeC FROM avoir ORDER BY matricule, codeC;
    SELECT 'migrations_schema', fichier, checksum FROM migrations_schema ORDER BY fichier;"
}

# Écrire un bloc du rapport : section <fichier> <titre> <résultat de l'étape> <journal>
section() {
  local sortie="$RAPPORTS/$1.md" titre="$2" resultat="$3" journal="$4" icone ouvert=""
  case "$resultat" in
    success)   icone="✅" ;;
    failure)   icone="❌"; ouvert=" open" ;;
    cancelled) icone="🚫" ;;
    *)         icone="⏭️" ;;
  esac
  {
    echo "<details$ouvert><summary>$icone $titre</summary>"
    echo
    echo '```'
    if [ -s "$journal" ]; then cat "$journal"; else echo "(étape non exécutée)"; fi
    echo '```'
    echo "</details>"
    echo
  } > "$sortie"
}
