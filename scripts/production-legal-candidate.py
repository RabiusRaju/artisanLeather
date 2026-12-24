"""Fail closed on ambiguous production routes. Never print config values or load config."""
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile
import urllib.request

HOST = "artisanleatherom.com"
LABELS = {"/", "/blog/*", "/product/*", "/collections/*", "/sitemap.xml",
          "/robots.txt", "/api/*", "/admin/*", "/assets/*", "/storage/*",
          "/returns", "/privacy", "/terms", "/*"}
PASS = {"headers", "vars", "encode", "authentication"}
TYPES = PASS | {"subroute", "rewrite", "reverse_proxy", "file_server", "static_response"}


def require(value):
    if not value:
        raise ValueError()


def show(routes, depth=0):
    require(depth < 24)
    for i, route in enumerate(routes):
        matches = route.get("match", [])
        flags = [key for key in ("group", "terminal") if key in route]
        for m in matches:
            flags.extend(k if k in {"host", "path", "header_regexp", "method", "not",
                                     "file", "path_regexp", "header"} else "unknown" for k in m)
            flags.extend(p if p in LABELS else "other" for p in m.get("path", []))
        print("  "*depth, i, "sets", len(matches), *flags)
        for h in route.get("handle", []):
            name = h.get("handler")
            print("  "*depth, name if name in TYPES else "unsupported")
            if name == "subroute":
                show(h["routes"], depth+1)


def select(config):
    found = []
    for server in config["apps"]["http"]["servers"].values():
        require(not server.get("errors") and not server.get("named_routes"))
        for route in server["routes"]:
            matches = route.get("match", [])
            # A host-free OR branch, wildcard or dynamic host may shadow the site.
            require(matches)
            for m in matches:
                hosts = m.get("host")
                require(hosts and all(h.isascii() and all(c.isalnum() or c in ".-" for c in h) for h in hosts))
                if HOST in [h.lower().rstrip(".") for h in hosts]:
                    require(matches == [{"host": [HOST]}])
                    found.append((server, route))
    require(len(found) == 1)
    server, site = found[0]
    require(not server.get("errors") and not server.get("named_routes"))
    require(site.get("terminal") is True and not site.get("group"))
    require(len(site["handle"]) == 1 and site["handle"][0]["handler"] == "subroute")
    return site["handle"][0]["routes"]


def locate(routes):
    while True:
        require(routes)
        for i, rule in enumerate(routes):
            require(not set(rule) - {"handle", "match", "group", "terminal"})
            require(not rule.get("terminal") and not rule.get("group"))
            chain = rule["handle"]
            require(chain)
            matches = rule.get("match", [])
            require(len(matches) <= 1)
            if matches == [{"file": {"try_files": ["{http.request.uri.path}", "/index.html"]}}]:
                require(chain == [{"handler": "rewrite", "uri": "{http.matchers.file.relative}"}])
                require(i+2 == len(routes) and set(routes[i+1]) == {"handle"})
                require([v["handler"] for v in routes[i+1]["handle"]] == ["file_server"])
                return routes, i
            if matches:
                m = matches[0]
                require(set(m) <= {"path", "header_regexp"} and m.get("path"))
                require(set(m["path"]) <= LABELS - {"/*", "/privacy", "/returns", "/terms"})
                require(not (set(m["path"]) & {"/blog/*", "/product/*", "/collections/*", "/"} and "header_regexp" not in m))
                if "header_regexp" in m:
                    require(set(m["header_regexp"]) == {"User-Agent"})
                require(all(h["handler"] in TYPES - {"authentication"} for h in chain))
                require(all(h["handler"] in {"headers", "reverse_proxy", "file_server", "subroute", "static_response"} for h in chain))
                # Conditional subroutes may only be a fixed rewrite then a proxy.
                for h in chain:
                    if h["handler"] == "subroute":
                        nested = h["routes"]
                        require(all(set(n) <= {"handle"} for n in nested))
                        require([v["handler"] for n in nested for v in n["handle"]] == ["rewrite", "reverse_proxy"])
                continue
            if chain[0]["handler"] == "rewrite":
                require(set(chain[0]) == {"handler", "uri"})
                require(len(chain) == 1 and chain[0].get("uri") == "/index.html")
                require(i+2 == len(routes) and set(routes[i+1]) == {"handle"})
                require([v["handler"] for v in routes[i+1]["handle"]] == ["file_server"])
                return routes, i
            require(not rule.get("group"))
            if chain[-1]["handler"] == "subroute":
                require(i == len(routes)-1 and all(h["handler"] in PASS for h in chain[:-1]))
                routes = chain[-1]["routes"]
                break
            require(all(h["handler"] in PASS for h in chain))
        else:
            raise ValueError()


def adapt(path):
    result = subprocess.run(["caddy", "adapt", "--adapter", "caddyfile", "--config", str(path)],
                            capture_output=True, check=True, timeout=30)
    return json.loads(result.stdout)


def insert(active):
    routes, index = locate(select(active))
    sites = adapt(Path(__file__).with_name("legal-only.caddy"))["apps"]["http"]["servers"]
    require(len(sites) == 1)
    legal = next(iter(sites.values()))["routes"][0]["handle"][0]["routes"]
    require(len(legal) == 1 and len(legal[0]["match"]) == 1)
    require(set(legal[0]["match"][0]) == {"path", "header_regexp"})

    def remove_groups(node):
        if isinstance(node, dict):
            node.pop("group", None)
            for child in node.values():
                remove_groups(child)
        elif isinstance(node, list):
            for child in node:
                remove_groups(child)
    remove_groups(legal)
    routes.insert(index, legal[0])


def runtime():
    class NoRedirect(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *args):
            raise ValueError()
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}), NoRedirect())
    with opener.open("http://127.0.0.1:2019/config/", timeout=5) as response:
        return json.load(response)


def main():
    require(sys.argv[1:] in ([], ["--candidate"]))
    active = runtime()
    show(select(active))
    source = Path("/etc/caddy/Caddyfile")
    print("source import lines:", sum(line.strip().startswith("import ") for line in source.read_text().splitlines()))
    # Adapt resolves imported files. Never infer source provenance from runtime alone.
    require(adapt(source) == active)
    locate(select(active))
    print("PASS: source and runtime match; supported fallback")
    if len(sys.argv) == 1:
        return
    insert(active)
    os.umask(0o077)
    with tempfile.TemporaryDirectory(dir="/root", prefix="al-review-") as folder:
        candidate = Path(folder) / "candidate.json"
        with candidate.open("x") as stream:
            json.dump(active, stream)
        subprocess.run(["caddy", "validate", "--config", str(candidate)], check=True,
                       stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, timeout=45)
        require(runtime() == adapt(source))
        print("PASS full temporary JSON candidate; no activation")


if __name__ == "__main__":
    try:
        main()
    except Exception:
        sys.exit("STOP: runtime/source mismatch, unsupported routing or validation failure. No reload.")
