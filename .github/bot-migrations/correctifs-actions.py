"""Prépare un patch de sécurité à partir des avis relevés par zizmor."""

import argparse
import json
import re
import subprocess
from collections import defaultdict
from functools import cache
from pathlib import Path

WORKFLOWS = Path(".github/workflows")
USES = re.compile(
    r"[ \t]*(?:-[ \t]*)?uses:[ \t]*(?P<quote>['\"]?)"
    r"(?P<repo>[\w.-]+/[\w.-]+)(?:/[\w./-]+)?@(?P<ref>[^\s'\"#]+)"
    r"(?P=quote)(?:[ \t]*#.*)?[ \t]*"
)
VERSION = re.compile(r"v?(\d+)\.(\d+)\.(\d+)")
AVIS = re.compile(r"GHSA-[a-z0-9]{4}-[a-z0-9]{4}-[a-z0-9]{4}")


def alertes(rapport):
    resultat = defaultdict(set)
    for constat in rapport:
        if constat["ident"] != "known-vulnerable-actions":
            continue
        for lieu in constat["locations"]:
            symbole = lieu["symbolic"]
            if symbole["kind"] != "Primary":
                continue
            fichier = Path(symbole["key"]["Local"]["verbatim_path"])
            avis = symbole["annotation"]
            if fichier.parent != WORKFLOWS or not AVIS.fullmatch(avis):
                raise ValueError(f"Emplacement ou avis inattendu dans le rapport : {fichier}, {avis}")
            ligne = lieu["concrete"]["location"]["start_point"]["row"]
            resultat[fichier, ligne].add(avis)
    return resultat


@cache
def avis_github(identifiant):
    return json.loads(subprocess.check_output(
        ["gh", "api", f"advisories/{identifiant}"], timeout=30,
    ))


@cache
def tags_du_depot(repo):
    reponse = subprocess.check_output(
        ["git", "ls-remote", "--tags", f"https://github.com/{repo}.git"],
        text=True, timeout=30,
    )
    refs = {nom: sha for sha, nom in (ligne.split() for ligne in reponse.splitlines())}
    return {
        ref.removeprefix("refs/tags/"): refs.get(f"{ref}^{{}}", sha)
        for ref, sha in refs.items() if not ref.endswith("^{}")
    }


def choisir_version(repo, reference, identifiants):
    versions = set()
    for identifiant in identifiants:
        for vulnerabilite in avis_github(identifiant)["vulnerabilities"]:
            paquet = vulnerabilite["package"]
            version = VERSION.fullmatch(vulnerabilite["first_patched_version"] or "")
            if paquet["ecosystem"] == "actions" and paquet["name"].lower() == repo.lower() and version:
                versions.add(tuple(map(int, version.groups())))

    if not versions:
        return None
    tags = tags_du_depot(repo)
    commit = tags.get(reference, reference)
    versions_courantes = [
        tuple(map(int, version.groups())) for tag, sha in tags.items()
        if sha == commit and (version := VERSION.fullmatch(tag))
    ]
    if not versions_courantes:
        return None
    courante = max(versions_courantes)
    versions = sorted(versions, key=lambda version: (version[0] == courante[0], version), reverse=True)
    for version in versions:
        if version <= courante:
            continue
        numero = ".".join(map(str, version))
        for tag in (f"v{numero}", numero):
            if (sha := tags.get(tag)) and re.fullmatch(r"[0-9a-f]{40}", sha):
                return tag, sha
    return None


def preparer(rapport, zizmor, dossier):
    avant = alertes(json.loads(rapport.read_bytes()))
    fichiers = {}
    corrections = {}
    for (fichier, numero), identifiants in sorted(avant.items()):
        if fichier not in fichiers:
            fichiers[fichier] = fichier.read_bytes().decode("utf-8").splitlines(keepends=True)
        lignes = fichiers[fichier]
        ligne = lignes[numero]
        usage = USES.fullmatch(ligne.rstrip("\r\n"))
        if not usage:
            print(f"Vérification manuelle nécessaire pour {fichier}:{numero + 1}.")
            continue
        repo = usage["repo"]
        cible = choisir_version(repo, usage["ref"], identifiants)
        if not cible or cible[1] == usage["ref"]:
            print(f"Aucun tag correctif applicable pour {repo} ({', '.join(sorted(identifiants))}).")
            continue
        tag, sha = cible
        debut, fin = usage.span("ref")
        suffixe = re.sub(r"(#[ \t]+)v?\d+\.\d+\.\d+(?=[ \t]*[\r\n]*$)", rf"\g<1>{tag}", ligne[fin:])
        if "#" not in suffixe:
            suffixe = suffixe.rstrip(" \t\r\n") + f" # {tag}" + ligne[len(ligne.rstrip("\r\n")):]
        lignes[numero] = ligne[:debut] + sha + suffixe
        liens = ", ".join(f"[{avis}](https://github.com/advisories/{avis})" for avis in sorted(identifiants))
        corrections[fichier, numero] = f"- `{repo}` vers `{tag}` (`{sha[:12]}`) dans `{fichier}:{numero + 1}` ({liens})."

    if not corrections:
        return

    for fichier in {fichier for fichier, _ in corrections}:
        fichier.write_bytes("".join(fichiers[fichier]).encode("utf-8"))
    apres = alertes(json.loads(subprocess.check_output([
        str(zizmor), "--collect=workflows", "--strict-collection", "--no-progress",
        "--no-exit-codes", "--format=json-v1", ".",
    ], timeout=180)))
    nouveaux = any(avis - avant.get(position, set()) for position, avis in apres.items())
    if nouveaux or corrections.keys() & apres.keys():
        print("Le second audit retrouve une vulnérabilité sur une référence corrigée ou un nouvel avis. Vérification manuelle nécessaire.")
        return

    subprocess.run(["git", "diff", "--check", "--", str(WORKFLOWS)], check=True)
    patch = subprocess.check_output(["git", "diff", "--binary", "--", str(WORKFLOWS)])
    if patch:
        dossier.mkdir(parents=True, exist_ok=True)
        (dossier / "correctifs.patch").write_bytes(patch)
        (dossier / "actions.md").write_text(
            "### Correctifs de sécurité des actions GitHub\n\n" + "\n".join(corrections.values()) + "\n",
            encoding="utf-8",
        )


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("rapport", type=Path)
    parser.add_argument("zizmor", type=Path)
    parser.add_argument("dossier", type=Path)
    args = parser.parse_args()
    preparer(args.rapport, args.zizmor, args.dossier)
