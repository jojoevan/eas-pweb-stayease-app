"""Membuat demo statis StayEase untuk GitHub Pages.

Aplikasi PHP dijalankan sungguhan (server bawaan PHP + MySQL), lalu setiap
halaman GET dirender dan disimpan sebagai .html:
  - halaman publik   -> sebagai pengunjung (belum login)
  - halaman tamu/    -> login sebagai Andi Pratama (tamu)
  - halaman admin/   -> login sebagai admin
Tautan .php diubah ke file .html hasil render. Form ditangani demo.js.

Pemakaian: python3 buat_demo.py <url-aplikasi> <folder-app> <folder-keluaran>
"""
import html
import http.cookiejar
import json
import os
import re
import shutil
import sys
import urllib.parse
import urllib.request
from collections import deque
from html.parser import HTMLParser
from datetime import datetime, timedelta, timezone

BASE, APP, OUT = sys.argv[1].rstrip('/') + '/', sys.argv[2], sys.argv[3]
MAKS_HALAMAN = 400
AKUN = {
    'tamu': ('andi.pratama@example.com', 'tamu1234'),
    'admin': ('admin@example.com', 'admin123'),
}
AWAL = ['index.php', 'ketersediaan.php', 'login.php', 'daftar.php', 'tamu/reservasi_saya.php',
        'admin/dashboard.php', 'admin/reservasi.php', 'admin/tipe_kamar.php', 'admin/kamar.php', 'admin/tamu.php']
ATRIBUT = re.compile(r'\b(href|action)="([^"]*)"')


def sesi_baru():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))


def baca(opener, url, data=None):
    with opener.open(url, data) as r:
        return r.geturl(), r.read().decode('utf-8')


def login(peran):
    opener = sesi_baru()
    _, isi = baca(opener, BASE + 'login.php')
    token = re.search(r'name="csrf" value="([0-9a-f]+)"', isi).group(1)
    email, sandi = AKUN[peran]
    data = urllib.parse.urlencode({'csrf': token, 'email': email, 'password': sandi, 'next': ''}).encode()
    akhir, _ = baca(opener, BASE + 'login.php', data)
    if akhir.endswith('login.php'):
        sys.exit(f'Login {peran} gagal')
    return opener


SESI = {'publik': sesi_baru(), 'tamu': login('tamu'), 'admin': login('admin')}


def peran_untuk(jalur):
    return 'admin' if jalur.startswith('admin/') else 'tamu' if jalur.startswith('tamu/') else 'publik'


def kunci(url):
    """URL aplikasi -> (jalur, pasangan query terurut tanpa nilai kosong); None bila bukan halaman .php kita."""
    if not url.startswith(BASE):
        return None
    u = urllib.parse.urlsplit(url)
    jalur = u.path[len(urllib.parse.urlsplit(BASE).path):]
    if not jalur.endswith('.php') or jalur == 'logout.php':
        return None
    pasangan = sorted((k, v) for k, v in urllib.parse.parse_qsl(u.query) if v != '')
    return jalur, tuple(pasangan)


class FormGet(HTMLParser):
    """Kumpulkan form GET (filter/pencarian): nilai bawaan + setiap pilihan dropdown."""

    def __init__(self):
        super().__init__()
        self.form, self.hasil, self.select = None, [], None

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'form' and (a.get('method') or 'get').lower() == 'get':
            self.form = {'action': a.get('action') or '', 'isian': [], 'pilihan': {}}
        elif self.form is None:
            return
        elif tag == 'input' and a.get('name') and a.get('type') not in ('submit', 'button', 'checkbox', 'radio'):
            self.form['isian'].append([a['name'], a.get('value') or ''])
        elif tag == 'select' and a.get('name'):
            self.select = a['name']
            self.form['isian'].append([self.select, None])
            self.form['pilihan'][self.select] = []
        elif tag == 'option' and self.select:
            nilai = a.get('value', '')
            self.form['pilihan'][self.select].append(nilai)
            isian = next(i for i in self.form['isian'] if i[0] == self.select)
            if isian[1] is None or 'selected' in a:
                isian[1] = nilai

    def handle_endtag(self, tag):
        if tag == 'select':
            self.select = None
        elif tag == 'form' and self.form is not None:
            self.hasil.append(self.form)
            self.form = None


def url_form_get(halaman_url, isi):
    p = FormGet()
    p.feed(isi)
    for f in p.hasil:
        dasar = urllib.parse.urljoin(halaman_url, f['action']).split('?')[0]
        bawaan = [(n, v or '') for n, v in f['isian']]
        yield dasar + '?' + urllib.parse.urlencode(bawaan)
        for nama, opsi in f['pilihan'].items():
            for o in opsi:
                yield dasar + '?' + urllib.parse.urlencode([(n, o if n == nama else v) for n, v in bawaan])


def teks_kunci(k):
    return k[0] + '|' + json.dumps([list(p) for p in k[1]], ensure_ascii=False, separators=(',', ':'))


def nama_file(k):
    jalur, pasangan = k
    dasar = jalur[:-4]
    if pasangan:
        dasar += '--' + re.sub(r'[^0-9A-Za-z]+', '-', '_'.join(f'{a}-{b}' for a, b in pasangan)).strip('-')[:120]
    return dasar + '.html'


# ---- 1. Telusuri semua halaman GET (aplikasi tidak mengubah data lewat GET) ----
halaman, alias = {}, {}
antrian = deque(BASE + j for j in AWAL)
dilihat = set()
while antrian and len(halaman) < MAKS_HALAMAN:
    url = antrian.popleft()
    k = kunci(url)
    if not k or k in dilihat:
        continue
    dilihat.add(k)
    akhir, isi = baca(SESI[peran_untuk(k[0])], url)
    ka = kunci(akhir)
    if ka is None:
        continue
    if ka != k:
        alias[k] = ka
        if ka in halaman:
            continue
        dilihat.add(ka)
    halaman[ka] = (akhir, isi)
    for _, nilai in ATRIBUT.findall(isi):
        antrian.append(urllib.parse.urljoin(akhir, html.unescape(nilai)))
    antrian.extend(url_form_get(akhir, isi))

print(f'{len(halaman)} halaman dirender, {len(alias)} alias')
peta = {teks_kunci(k): nama_file(k) for k in halaman}
peta.update({teks_kunci(k): nama_file(v) for k, v in alias.items() if v in halaman})
dasar_ada = {k[0] for k in halaman if not k[1]}


def tujuan(k):
    """File .html untuk kunci tertentu; jatuh ke halaman tanpa query bila varian itu tidak dirender."""
    if k in halaman:
        return nama_file(k)
    if k in alias and alias[k] in halaman:
        return nama_file(alias[k])
    if k[0] in dasar_ada:
        return nama_file((k[0], ()))
    return None


# ---- 2. Tulis file .html dengan tautan yang sudah diubah ----
if os.path.exists(OUT):
    shutil.rmtree(OUT)
for folder in ('assets', 'uploads'):
    shutil.copytree(os.path.join(APP, folder), os.path.join(OUT, folder))
shutil.copytree(os.path.join(os.path.dirname(__file__), 'statis'), os.path.join(OUT, 'demo'))

for k, (url, isi) in halaman.items():
    file_ini = nama_file(k)
    folder_ini = os.path.dirname(file_ini)
    akar = os.path.relpath('.', folder_ini or '.').replace(os.sep, '/')
    akar = '' if akar == '.' else akar + '/'

    def ganti(m):
        atribut, nilai = m.group(1), m.group(2)
        mentah = html.unescape(nilai)
        if mentah.startswith(('#', 'http://', 'https://', 'mailto:', 'tel:', 'javascript:')):
            return m.group(0)
        absolut = urllib.parse.urljoin(url, mentah)
        if not absolut.startswith(BASE):
            return m.group(0)
        jalur = urllib.parse.urlsplit(absolut).path[len(urllib.parse.urlsplit(BASE).path):]
        if jalur == 'logout.php':
            target = 'index.html'
        elif jalur.endswith('.php'):
            k2 = kunci(absolut)
            if atribut == 'action':  # form: simpan alamat .php aslinya untuk demo.js
                return f'action="#" data-demo-php="{html.escape(jalur)}"'
            target = tujuan(k2) or 'index.html'
        else:
            return m.group(0)
        rel = os.path.relpath(target, folder_ini or '.').replace(os.sep, '/')
        return f'{atribut}="{html.escape(rel)}"'

    hasil = ATRIBUT.sub(ganti, isi)
    # form tanpa atribut action mengirim ke halaman ini sendiri
    hasil = re.sub(r'<form(?![^>]*\b(?:action|data-demo-php)=)', f'<form action="#" data-demo-php="{k[0]}"', hasil)
    hasil = re.sub(r'(name="csrf" value=")[0-9a-f]+"', r'\1demo"', hasil)
    hasil = hasil.replace('</body>', f'<script src="{akar}demo/peta.js"></script>\n'
                                     f'<script src="{akar}demo/demo.js" data-akar="{akar}"></script>\n</body>')
    tujuan_file = os.path.join(OUT, file_ini)
    os.makedirs(os.path.dirname(tujuan_file) or OUT, exist_ok=True)
    with open(tujuan_file, 'w', encoding='utf-8') as f:
        f.write(hasil)

wib = datetime.now(timezone(timedelta(hours=7))).strftime('%Y-%m-%d %H.%M')
with open(os.path.join(OUT, 'demo', 'peta.js'), 'w', encoding='utf-8') as f:
    f.write('window.DEMO_PETA = ' + json.dumps(peta, ensure_ascii=False, sort_keys=True) + ';\n')
    f.write(f'window.DEMO_WAKTU = "{wib} WIB";\n')
print(f'Demo ditulis ke {OUT}')
