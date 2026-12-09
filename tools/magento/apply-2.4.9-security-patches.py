#!/usr/bin/env python3
"""Apply Adobe's 2026 isolated fixes to a fresh Magento Open Source 2.4.9 build.

Run after Composer installs the application scaffold and before DI compilation or
static content deployment. Replace this version-specific sequence when updating
to a full Adobe release that incorporates these isolated patches.
"""

import argparse
import hashlib
import io
import json
import shutil
import subprocess
import tempfile
import urllib.request
import zipfile
from pathlib import Path


ADOBE_PATCH_REPOSITORY = "https://repo.magento.com/patch/"
# Bulletin, official ZIP, SHA-256 of ZIP, exact member, SHA-256 of member.
# Member hashes match Adobe's patch-registry.json at the repository above.
PATCHES = (
    (
        "APSB26-73",
        "2-4-9-jul-2026.zip",
        "650e8e34e925653a1b3980ce053b9cb993dc2b22e72ee80b5557e03f36848984",
        "2.4.9_jul_2026/249-2026-07-001-CE.patch",
        "1a51872724b0cd2ab75075265d7b321c15273082d382952d1ef997940c9fa8c9",
    ),
    (
        "APSB26-92",
        "2-4-9-aug-2026.zip",
        "0f300d043b5f7f9558d2d1ffe13b91ec84b5766549adbaec1fc73278ff72b0e1",
        "2.4.9_aug_2026/249-2026-08-001-CE.patch",
        "292c6579eb3d87e5ad69d2508856d247dd386510ba735a5d3477ab5f188d103f",
    ),
    (
        "APSB26-138",
        "2-4-9-sep-2026.zip",
        "9fe17a9681d94deaaeb2ca9245e1e1bcd9fad9b3478fbcaaa8ab1a94ee4cd686",
        "2.4.9_sep_2026/249-2026-09-001-CE.patch",
        "b92de99cdc27f72c7953d837dd2e9112dd011e7578026dcf4330ffe7d1100042",
    ),
    (
        "APSB26-153",
        "2-4-9-oct-2026.zip",
        "1d995f5998a65dc46c76c31bb4cff799ebaf26121ca933ec18a708393b2f1d30",
        "2.4.9_oct_2026/249-2026-10-001-CE.patch",
        "9cecb600c0fbb71ac3e52e10926ef4f0f5b8cd770d0c502cd8dce4f5642eff81",
    ),
    (
        "APSB26-146",
        "VULN-39341-composer-patches.zip",
        "5f98d409e627c0ac77fb9cbff4bf139c17ad69550dc06411a4b4d0aeadd669e1",
        "VULN_39341_composer_patches/VULN-39341_249.patch",
        "8df23110e1909e2d5f0c2f0ecbe7f803670dfb0c9c3d15a527371c04b7825bf7",
    ),
)
MAX_ARCHIVE_BYTES = 1024 * 1024
APPLY = ["git", "apply", "--whitespace=nowarn"]


def check_release(root):
    expected_package = "magento/product-community-edition"
    for filename in ("composer.lock", "vendor/composer/installed.json"):
        packages = json.loads((root / filename).read_text(encoding="utf-8"))["packages"]
        versions = {item["name"]: item["version"] for item in packages}
        if versions.get(expected_package) != "2.4.9":
            raise ValueError(f"{filename} must contain Magento Open Source 2.4.9")


def read_archive(name, archive_dir):
    if archive_dir is not None:
        with (archive_dir / name).open("rb") as archive:
            return archive.read(MAX_ARCHIVE_BYTES + 1)

    url = ADOBE_PATCH_REPOSITORY + name
    with urllib.request.urlopen(url, timeout=30) as response:
        if response.geturl() != url:
            raise ValueError(f"Unexpected Adobe patch redirect for {name}")
        return response.read(MAX_ARCHIVE_BYTES + 1)


def prepare_patches(archive_dir, temporary_dir):
    paths = []
    for bulletin, archive_name, archive_digest, member, member_digest in PATCHES:
        data = read_archive(archive_name, archive_dir)
        if len(data) > MAX_ARCHIVE_BYTES or hashlib.sha256(data).hexdigest() != archive_digest:
            raise ValueError(f"{bulletin} archive hash mismatch for {archive_name}")
        with zipfile.ZipFile(io.BytesIO(data)) as archive:
            patch = archive.read(member)
        if hashlib.sha256(patch).hexdigest() != member_digest:
            raise ValueError(f"{bulletin} patch hash mismatch for {member}")
        path = temporary_dir / Path(member).name
        path.write_bytes(patch)
        paths.append(path)
    return paths


def snapshot_paths(root, destination, patches):
    destination.mkdir()
    numstat = subprocess.check_output(
        [*APPLY, "--numstat", "--", *(str(patch) for patch in patches)],
        universal_newlines=True,
    )
    for name in {line.split("\t", 2)[2] for line in numstat.splitlines()}:
        relative = Path(name)
        source = root / relative
        if relative.is_absolute() or ".." in relative.parts or source.resolve() != source:
            raise ValueError(f"Unsafe patch target {name}")
        if source.exists():
            target = destination / relative
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(source, target)


def reproduce(root, directory, patches, verify_only):
    original = directory / "original"
    snapshot_paths(root, original, patches)
    verification = directory / "verification"
    shutil.copytree(original, verification)
    for patch in reversed(patches):
        reverse = subprocess.run(
            [*APPLY, "--reverse", "--", str(patch)],
            cwd=str(verification),
            stdout=subprocess.PIPE,
            stderr=subprocess.PIPE,
        )
        if reverse.returncode:
            break
    else:
        return

    if verify_only:
        raise ValueError("The complete Magento 2.4.9 patch sequence could not be verified")

    # Adobe's August patch updates the utility created by July. Replay the
    # sequence on a scratch copy before applying the resulting changes together.
    candidate = directory / "candidate"
    shutil.copytree(original, candidate)
    for patch in patches:
        subprocess.run([*APPLY, "--", str(patch)], cwd=str(candidate), check=True)

    diff = subprocess.run(
        ["git", "diff", "--no-index", "--no-ext-diff", "--binary", "--", original.name, candidate.name],
        cwd=str(directory),
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )
    if diff.returncode != 1 or not diff.stdout:
        raise ValueError("Could not generate the applied Adobe patch sequence")
    apply = [*APPLY, "-p2"]
    subprocess.run([*apply, "--check"], cwd=str(root), input=diff.stdout, check=True)
    subprocess.run(apply, cwd=str(root), input=diff.stdout, check=True)
    subprocess.run([*apply, "--reverse", "--check"], cwd=str(root), input=diff.stdout, check=True)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("root", type=Path, help="Magento Open Source 2.4.9 build directory")
    parser.add_argument("--archives", type=Path, help="Use Adobe ZIPs from this local directory")
    parser.add_argument("--verify", action="store_true", help="Check applied patches without writing")
    args = parser.parse_args()
    root = args.root.resolve(strict=True)
    check_release(root)

    with tempfile.TemporaryDirectory(prefix="magento-security-") as directory:
        temporary_dir = Path(directory)
        paths = prepare_patches(args.archives, temporary_dir)
        reproduce(root, temporary_dir, paths, args.verify)

    print("Verified all five Adobe Magento Open Source 2.4.9 security patches.")


if __name__ == "__main__":
    try:
        main()
    except (OSError, ValueError, KeyError, subprocess.CalledProcessError, zipfile.BadZipFile) as error:
        raise SystemExit(str(error)) from None
