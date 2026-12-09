#!/usr/bin/env python3
"""Build an installable WordPress ZIP from a committed Git revision."""

import argparse
import io
from pathlib import Path, PurePosixPath
import re
import subprocess
import tarfile
import zipfile


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("ref", nargs="?", default="HEAD", help="Git commit/tag (default: HEAD)")
    args = parser.parse_args()
    root = Path(__file__).resolve().parents[1]
    commit = subprocess.check_output(
        ["git", "rev-parse", "--verify", "--end-of-options", args.ref + "^{commit}"],
        cwd=root, text=True,
    ).strip()
    archive = subprocess.check_output(["git", "archive", "--format=tar", commit], cwd=root)
    files = {}
    with tarfile.open(fileobj=io.BytesIO(archive)) as source:
        for member in source.getmembers():
            path = PurePosixPath(member.name)
            if path.is_absolute() or ".." in path.parts or member.issym() or member.islnk():
                raise ValueError(f"Unsupported archive entry: {member.name}")
            if member.isfile():
                files[member.name] = source.extractfile(member).read()

    for required in ("ps-dashboard.php", "readme.txt", "LICENSE"):
        if required not in files:
            raise ValueError(f"Missing {required} in {args.ref}; commit release files first")
    header = files["ps-dashboard.php"].decode("utf-8")
    readme = files["readme.txt"].decode("utf-8")
    tested = re.search(r"^Tested up to:\s*(\d+\.\d+(?:\.\d+)?)\s*$", readme, re.M)
    if not tested:
        raise ValueError("readme.txt must include a numeric Tested up to WordPress version")
    version = re.search(r"^\s*\* Version:\s*(\S+)\s*$", header, re.M)
    stable = re.search(r"^Stable tag:\s*(\S+)\s*$", readme, re.M)
    if not version or not re.fullmatch(r"\d+\.\d+\.\d+", version[1]):
        raise ValueError("Plugin Version must be a numeric X.Y.Z release")
    if not stable or stable[1] != version[1]:
        raise ValueError("readme.txt Stable tag must match the plugin Version")
    if f"= {version[1]} =" not in readme:
        raise ValueError("Add a changelog entry for this version to readme.txt")
    for field in ("Requires at least", "Requires PHP", "License", "License URI"):
        plugin_value = re.search(r"^\s*\* " + field + r":\s*(.+?)\s*$", header, re.M)
        readme_value = re.search(r"^" + field + r":\s*(.+?)\s*$", readme, re.M)
        if not plugin_value or not readme_value or plugin_value[1] != readme_value[1]:
            raise ValueError(f"{field} must match in the plugin header and readme.txt")

    output = root / "dist" / f"ps-dashboard-{version[1]}.zip"
    output.parent.mkdir(exist_ok=True)
    with zipfile.ZipFile(output, "w", compression=zipfile.ZIP_DEFLATED) as target:
        for name, contents in sorted(files.items()):
            info = zipfile.ZipInfo(f"ps-dashboard/{name}", date_time=(1980, 1, 1, 0, 0, 0))
            info.compress_type = zipfile.ZIP_DEFLATED
            info.external_attr = 0o100644 << 16
            target.writestr(info, contents)
    print(f"Built {output.relative_to(root)} from {commit}")
    print("Only committed files are included; working tree changes are excluded.")


if __name__ == "__main__":
    try:
        main()
    except (ValueError, subprocess.CalledProcessError) as error:
        raise SystemExit(str(error)) from error
