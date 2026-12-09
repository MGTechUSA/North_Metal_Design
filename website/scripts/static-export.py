#!/usr/bin/env python3
"""Static preview export of the local WordPress site (review only, not the production build).

Crawls the local site, saves every page as <path>/index.html, copies the theme's
assets, rewrites the local origin to BASE and switches forms to preview mode
(nothing is sent). Remote photos stay as Jetpack CDN URLs, so they load in the
reviewer's browser.

Usage: python3 scripts/static-export.py OUT_DIR BASE_URL [LOCAL_ORIGIN]
  e.g. python3 scripts/static-export.py /tmp/nmd-preview https://user.github.io/repo
"""
import os
import re
import shutil
import sys
import urllib.error
import urllib.request
from urllib.parse import urljoin, urlparse

OUT, BASE = sys.argv[1], sys.argv[2].rstrip('/')
ORIGIN = (sys.argv[3] if len(sys.argv) > 3 else 'http://localhost:8080').rstrip('/')
THEME = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'theme', 'northmetal')
SKIP = re.compile(r'/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|feed|comments)(/|$)|admin-post\.php|\?|/wp-sitemap')
ATTR = re.compile(r'''(?:href|src|data-src|poster)=["']([^"']+)["']|srcset=["']([^"']+)["']''')


def get(url):
    req = urllib.request.Request(url, headers={'X-NMD-Real': '1', 'User-Agent': 'nmd-export'})
    try:
        with urllib.request.urlopen(req, timeout=60) as r:
            return r.status, r.headers.get('Content-Type', ''), r.read()
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get('Content-Type', ''), e.read()


def local_path(url):
    p = urlparse(url).path
    if p.endswith('/') or not os.path.splitext(p)[1]:
        p = p.rstrip('/') + '/index.html'
    return os.path.join(OUT, p.lstrip('/'))


def rewrite(html):
    # No server behind the preview: drop REST/oEmbed discovery links.
    html = re.sub(r'<link[^>]+(oembed|api\.w\.org|EditURI)[^>]*>\n?', '', html)
    html = html.replace(ORIGIN, BASE).replace(ORIGIN.replace('/', '\\/'), BASE.replace('/', '\\/'))
    # Preview mode: forms show their success state without sending anything.
    return html.replace('</body>', '<script>if(window.NMD){NMD.demo=true}</script>\n</body>', 1)


def save(path, data):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, 'wb') as f:
        f.write(data)


def main():
    if os.path.exists(OUT):
        sys.exit(f'{OUT} already exists; choose a new folder')
    queue, seen, assets = [ORIGIN + '/'], set(), set()
    while queue:
        url = queue.pop(0).split('#')[0]
        if url in seen:
            continue
        seen.add(url)
        status, ctype, body = get(url)
        if status != 200 or 'text/html' not in ctype:
            print('skip', status, url)
            continue
        html = body.decode('utf-8')
        for m in ATTR.finditer(html):
            vals = [m.group(1)] if m.group(1) else [s.strip().split(' ')[0] for s in m.group(2).split(',')]
            for v in vals:
                u = urljoin(url, v.replace('&#038;', '&').replace('&amp;', '&'))
                if not u.startswith(ORIGIN) or SKIP.search(u):
                    continue
                ext = os.path.splitext(urlparse(u).path)[1].lower()
                if ext in ('', '.html'):
                    if u.split('#')[0] not in seen:
                        queue.append(u)
                elif '/wp-content/themes/northmetal/' not in u and ext not in ('.xml', '.php'):
                    assets.add(u.split('?')[0])
        save(local_path(url), rewrite(html).encode('utf-8'))
        print('page', url)

    status, _, body = get(ORIGIN + '/nmd-preview-missing-page/')
    save(os.path.join(OUT, '404.html'), rewrite(body.decode('utf-8')).encode('utf-8'))

    shutil.copytree(os.path.join(THEME, 'assets'), os.path.join(OUT, 'wp-content/themes/northmetal/assets'),
                    ignore=shutil.ignore_patterns('*.map', 'admin.*', 'editor.css'))
    for a in sorted(assets):
        status, _, body = get(a)
        if status == 200:
            save(os.path.join(OUT, urlparse(a).path.lstrip('/')), body)
            print('asset', a)
    save(os.path.join(OUT, '.nojekyll'), b'')
    save(os.path.join(OUT, 'robots.txt'), b'User-agent: *\nDisallow: /\n')
    print(f'done: {len(seen)} urls crawled, {len(assets)} extra assets')


main()
