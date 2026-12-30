"""Run a scoped axe-core check in Chromium. Nothing is loaded by the installed theme."""
import base64
import hashlib
import io
import tarfile
from functools import lru_cache
from urllib.request import urlopen


@lru_cache(maxsize=1)
def axe_source():
    integrity = "FHfa+lmNjQZfJz1q8wKqIDwC6DExcHt/pkjNQb09a3NPjCKg2rhu5qb2S4r76ASyFNNtuFooJpZe37OgudVGtQ=="
    with urlopen("https://registry.npmjs.org/axe-core/-/axe-core-4.14.1.tgz", timeout=30) as response:
        data = response.read()
    if hashlib.sha512(data).digest() != base64.b64decode(integrity):
        raise RuntimeError("Unexpected axe-core distribution")
    with tarfile.open(fileobj=io.BytesIO(data), mode="r:gz") as package:
        return package.extractfile("package/axe.min.js").read().decode()


def check_accessibility(page, *selectors):
    for selector in selectors:
        page.locator(selector).first.wait_for(state="visible")
    if not page.evaluate("!!window.axe"):
        page.add_script_tag(content=axe_source())
    failures = page.evaluate("""async selectors => {
        await document.fonts.ready;
        const result = await axe.run({include: selectors.map(s => [s])}, {
            runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']}
        });
        return result.violations.map(v => [v.id, v.nodes.map(n => [n.target, n.failureSummary])]);
    }""", list(selectors))
    assert not failures, failures
    print("axe-core checks passed", selectors)
