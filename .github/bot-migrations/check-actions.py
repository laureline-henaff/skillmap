"""Prépare une mise à jour des actions GitHub de Maintenance Skillmap."""

import argparse
import re
import subprocess
from pathlib import Path

WORKFLOW = Path(".github/workflows/migrations.yml")
ACTION = re.compile(
    r"(?m)^([ \t]*(?:-[ \t]*)?uses:[ \t]+)([\w.-]+/[\w.-]+)@v(\d+)(?=[ \t\r\n]|$)"
)


def latest_major(repo):
    tag = subprocess.check_output(
        ["gh", "api", f"repos/{repo}/releases/latest", "--jq", ".tag_name"],
        text=True,
        timeout=30,
    ).strip()
    stable = re.fullmatch(r"v?(\d+)(?:\.\d+){0,2}", tag)
    if not stable:
        raise RuntimeError(f"Version stable inattendue pour {repo} : {tag}")
    return int(stable[1])


def prepare(directory):
    workflow = WORKFLOW.read_text(encoding="utf-8")
    releases = {}
    updates = {}

    def replace(match):
        prefix, repo, current = match.groups()
        if repo not in releases:
            releases[repo] = latest_major(repo)
        latest = releases[repo]
        if latest <= int(current):
            return match[0]
        updates[(repo, current)] = f"- {repo} : v{current} → v{latest}"
        return f"{prefix}{repo}@v{latest}"

    candidate = ACTION.sub(replace, workflow)
    if updates:
        (directory / "migrations.yml").write_text(candidate, encoding="utf-8")
        (directory / "actions.md").write_text(
            "\n".join(updates.values()) + "\n", encoding="utf-8"
        )
    else:
        print("Les versions majeures des actions GitHub sont à jour.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("directory", type=Path)
    prepare(parser.parse_args().directory)
