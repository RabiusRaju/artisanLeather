"""Print only allowlisted Caddy topology and migration states. Run on the VPS."""
import glob
import json
import os
import re
import subprocess
import urllib.request

def run(*args):
    return subprocess.check_output(args, stderr=subprocess.DEVNULL, text=True)

pid = int(run("systemctl", "show", "caddy", "-p", "MainPID", "--value"))
assert pid > 0
args = open(f"/proc/{pid}/cmdline", "rb").read().decode().split("\0")
base = os.readlink(f"/proc/{pid}/cwd")
config = os.path.join(base, args[args.index("--config")+1] if "--config" in args else "Caddyfile")
safe = re.compile(r"^/(?:etc/caddy|var/www|usr/local/etc/caddy)/[a-zA-Z0-9_./-]+$")
seen = set()
def inspect(path):
    path = os.path.realpath(path)
    if path in seen or not safe.fullmatch(path) or not os.path.isfile(path):
        print("unresolved or repeated import")
        return
    seen.add(path)
    print("source", path)
    for line in open(path):
        match = re.match(r'^\s*import\s+([^\s]+)', line)
        if match:
            pattern = os.path.join(os.path.dirname(path), match[1].strip('"'))
            if not re.fullmatch(r'[a-zA-Z0-9_./*?-]+', pattern):
                print("dynamic import withheld")
                continue
            files = sorted(glob.glob(pattern))
            if not files:
                print("snippet or unresolved import")
            for child in files:
                inspect(child)

print("resume", "--resume" in args)
inspect(config)
hosts = ['artisanleatherom.com','staging.artisanleatherom.com','api.artisanleatherom.com','api-staging.artisanleatherom.com']
def walk(node, depth=0):
    if isinstance(node, list):
        for item in node:
            walk(item, depth)
    if not isinstance(node, dict):
        return
    handler = node.get('handler')
    if handler in ('authentication','headers','rewrite','reverse_proxy','file_server','static_response','vars','subroute','encode'):
        print(' '*depth, handler, [h for h in hosts if any(str(u.get('dial','')).split(':')[0]==h for u in node.get('upstreams',[]))])
    for key in ('root','uri','path'):
        for value in (node.get(key) if isinstance(node.get(key),list) else [node.get(key)]):
            if isinstance(value,str) and re.fullmatch(r'/(?:[a-zA-Z0-9_./*{}-]*)',value) and value.startswith(('/var/www/artisanleather','/prerender','/blog','/collections','/product','/privacy','/terms','/returns','/index.html','/sitemap','/robots','/api','/admin','/assets')):
                print(' '*depth,key,value)
    if 'header_regexp' in node:
        print(' '*depth,'UA', [b for b in ['googlebot','bingbot','applebot','twitterbot','facebookexternalhit','whatsapp'] if b in str(node['header_regexp']).lower()])
    for key in ('routes','match','handle','not'):
        walk(node.get(key),depth+1)

try:
    client = urllib.request.build_opener(urllib.request.ProxyHandler({}))
    with client.open('http://127.0.0.1:2019/config/apps/http/servers/',timeout=4) as response:
        for server in json.load(response).values():
            for route in server.get('routes',[]):
                names = [h for h in hosts if any(h in m.get('host',[]) for m in route.get('match',[]))]
                if names:
                    print(names)
                    walk(route)
except Exception:
    print("Runtime inventory unavailable; do not share raw admin output")

for env, suffix, db in [('staging','-staging','artisan_leather_staging'),('production','','artisan_leather')]:
    print(env)
    try:
        os.chdir('/var/www/artisanleather'+suffix+'/backend')
        php = r"""require 'vendor/autoload.php'; $app=require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $db=Illuminate\Support\Facades\DB::connection();
        if ($app->environment()!==$argv[1] || $db->getDatabaseName()!==$argv[2] ||
            $db->selectOne('SELECT DATABASE() AS db')->db!==$argv[2]) exit(1);
        echo 'IDENTITY_OK';"""
        if run('php','-r',php,env,db).strip()!='IDENTITY_OK':
            raise ValueError()
        print('identity matched')
        result = run('php','artisan','migrate:status','--no-ansi','--no-interaction')
        for line in result.splitlines():
            match = re.search(r'2026_12_24_(00000[123])_.*?\b(Ran|Pending)\b',line)
            if match:
                print(*match.groups())
        print('total pending',len(re.findall(r'\bPending\b',result)))
    except Exception:
        print("identity or status unavailable")
