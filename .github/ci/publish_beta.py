"""Publish a tested beta ZIP, then submit the same public package to Moodle Marketplace."""
import hashlib
import io
import json
import os
from pathlib import Path
import re
import subprocess
import sys
from urllib.request import urlopen
from zipfile import ZipFile

mode, component, filename = sys.argv[1:]
folder = component.split("_", 1)[1]
tag = "v0.0.1-beta"
repo = os.environ["GITHUB_REPOSITORY"]
sha = os.environ["GITHUB_SHA"]
work = Path(os.environ["RUNNER_TEMP"]) / "moodle-beta"
work.mkdir(exist_ok=True)
canonical = work / filename
# The API returns a version ID. A revision attached through the signed-in review page shows its review ticket.
receipt_pattern = re.compile(r"<!-- moodle-receipt build=(\d{10}) (id=\d+|ticket=MMR-\d+) sha256=([0-9a-f]{64}) -->")


def gh(*args):
    return subprocess.check_output(["gh", *args], text=True).strip()


def api(path, *args):
    return json.loads(gh("api", "repos/" + repo + path, *args) or "null")


def manifest(content):
    with ZipFile(io.BytesIO(content)) as archive:
        files = {p: archive.read(p) for p in archive.namelist() if not p.endswith("/")}
    if not all(p.startswith(folder + "/") for p in files):
        raise ValueError("Unexpected install directory")
    version = files[folder + "/version.php"].decode()
    for field in [f"$plugin->component = '{component}';", "$plugin->release = '0.0.1-beta';"]:
        if field not in version:
            raise ValueError("Unexpected Moodle component or beta release")
    return int(re.search(r"\$plugin->version\s*=\s*(\d{10});", version)[1]), files


def asset_api(asset, method, *args):
    return api("/releases/assets/" + str(asset["id"]), "-X", method, *args)


def publish():
    if api("/branches/main")["commit"]["sha"] != sha:
        print("A newer main revision will be published after its tests pass.")
        return
    release = api("/releases/tags/" + tag)
    if not release["prerelease"] or release.get("immutable"):
        raise ValueError("Expected an editable beta release")
    oldtag = api("/git/ref/tags/" + tag)["object"]["sha"]
    if api("/compare/" + oldtag + "..." + sha)["status"] not in {"ahead", "identical"}:
        raise ValueError("Cannot fast-forward the existing source tag")
    assets = {a["name"]: a for a in release["assets"]}
    current, backup = assets.get(filename), assets.get(filename + ".previous")
    if not current and backup:
        current = asset_api(backup, "PATCH", "-f", "name=" + filename)
        backup = None
    gh("run", "download", os.environ["GITHUB_RUN_ID"], "-n", folder + "-install-package", "-D", str(work), "--repo", repo)
    tested = (work / (folder + ".zip")).read_bytes()
    build, files = manifest(tested)
    with urlopen(current["browser_download_url"], timeout=60) as response:
        public = response.read()
    oldbuild, oldfiles = manifest(public)
    changed = {p for p in files.keys() | oldfiles.keys() if files.get(p) != oldfiles.get(p)}
    if build < oldbuild or (build == oldbuild and changed):
        raise ValueError("Increase the numeric Moodle build when the install ZIP contents change")
    if changed:
        name = filename + ".candidate"
        candidate = assets.get(name)
        digest = "sha256:" + hashlib.sha256(tested).hexdigest()
        if candidate and candidate["digest"] != digest:
            asset_api(candidate, "DELETE")
            candidate = None
        if not candidate:
            (work / name).write_bytes(tested)
            gh("release", "upload", tag, str(work / name), "--repo", repo)
            candidate = next(a for a in api("/releases/tags/" + tag)["assets"] if a["name"] == name)
        if candidate["digest"] != digest:
            raise ValueError("The uploaded candidate failed checksum verification")
        if backup:
            asset_api(backup, "DELETE")
        backup = asset_api(current, "PATCH", "-f", "name=" + filename + ".previous")
        try:
            asset_api(candidate, "PATCH", "-f", "name=" + filename)
        except subprocess.CalledProcessError:
            asset_api(backup, "PATCH", "-f", "name=" + filename)
            raise
        public = tested
    if backup:
        asset_api(backup, "DELETE")
    api("/git/refs/tags/" + tag, "-X", "PATCH", "-f", "sha=" + sha, "-F", "force=false")
    marker = "<!-- rolling-beta-build -->"
    receipt = receipt_pattern.search(release["body"] or "")
    notes = (release["body"] or "").split(marker)[0].rstrip()
    notes = re.sub(r"Build \*{0,2}\d{10}\*{0,2}\.\s*\[[^\]]+\]\([^)]+\)\.?", "", notes)
    tests = f"https://github.com/{repo}/actions/runs/{os.environ['GITHUB_RUN_ID']}"
    status = f"Current Moodle build **{build}**. [Acceptance tests]({tests})."
    if receipt:
        status += "\n" + receipt[0]
        if int(receipt[1]) == build and receipt[3] == hashlib.sha256(public).hexdigest():
            (work / "already-received").write_text(receipt[2])
    api("/releases/" + str(release["id"]), "-X", "PATCH", "-f", "body=" + notes.rstrip() + "\n\n" + marker + "\n" + status)
    canonical.write_bytes(public)
    print(f"Published build {build}, SHA-256 {hashlib.sha256(public).hexdigest()}.")


def submit():
    if not canonical.exists():
        return
    if (work / "already-received").exists():
        print("Verified prior Marketplace receipt for this exact ZIP:", (work / "already-received").read_text())
        return
    token = os.environ["MARKETPLACE_TOKEN"]
    if not token:
        raise RuntimeError("Configure MOODLE_MARKETPLACE_TOKEN in the publishing environment")
    content = canonical.read_bytes()
    build, files = manifest(content)
    endpoint = f"https://marketplace.moodle.com/api/plugins/{component}/versions"
    result = work / "marketplace-response"
    def request(*args):
        return subprocess.check_output(
            ["curl", "--silent", "--show-error", "--max-time", "90", "--proto", "=https", "--header", "@-",
             "--output", str(result), "--write-out", "%{http_code}", *args],
            input="Authorization: Bearer " + token + "\n", text=True)
    status = request("--location", "--proto-redir", "=https", f"{endpoint}/{build}/download")
    if status == "200":
        if manifest(result.read_bytes())[1] != files:
            raise ValueError("Marketplace has different files for this build; increase the Moodle build")
        print(f"Verified build {build} is already on Marketplace.")
        return
    if status not in {"403", "404"}:
        raise RuntimeError("Marketplace download check returned HTTP " + status)
    status = request("--form", f"file=@{canonical};type=application/zip",
                     "--form-string", "vcsRepositoryUrl=https://github.com/" + repo,
                     "--form-string", "vcsBranch=main", "--form-string", "vcsTag=" + tag, endpoint)
    if status != "201":
        # Report the service's validation fields without printing request headers or raw responses.
        try:
            info = json.loads(result.read_bytes())
        except ValueError:
            info = {}
        raise RuntimeError(f"Marketplace upload HTTP {status}: {str(info.get('detail', 'See the submission page'))[:350]}")
    answer = json.loads(result.read_bytes())
    if str(answer["version"]) != str(build):
        raise ValueError("Marketplace acknowledged an unexpected build")
    receipt = f"<!-- moodle-receipt build={build} id={int(answer['id'])} sha256={hashlib.sha256(content).hexdigest()} -->"
    (work / "new-receipt").write_text(receipt)
    print(f"Marketplace received build {build}, version ID {answer['id']}, status {answer['status']}.")


if mode == "github":
    publish()
elif mode == "marketplace":
    submit()
elif mode == "receipt":
    if (work / "new-receipt").exists():
        release = api("/releases/tags/" + tag)
        notes = receipt_pattern.sub("", release["body"] or "").rstrip()
        api("/releases/" + str(release["id"]), "-X", "PATCH", "-f", "body=" + notes + "\n" + (work / "new-receipt").read_text())
else:
    raise ValueError("Unknown publishing step")
