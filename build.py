#!/usr/bin/env python3
"""Fabrique une version de Résidence en ligne et son annonce signée.
Usage : build.py <thème : dossier calme-copropriete ou son zip> <dossier copro-residence> <dossier de sortie> <cle-privee.pem> [adresse des fichiers] [notes]
À côté de la clé : mots-interdits.txt, les noms de résidences qui ne doivent jamais sortir.
Sortie : residence-en-ligne-<version>.zip et version.json, à publier ensemble. {version} est remplacé dans l'adresse.
Avant chaque sortie : augmenter Version et COPRO_VERSION dans copro-residence.php, et le même numéro dans le thème (style.css et CALME_VERSION dans functions.php).
Changer le nom commercial : NOM ici, plus l'en-tête et COPRO_PRODUIT dans copro-residence.php, et readme.txt."""
import base64, hashlib, io, json, re, sys, zipfile
from pathlib import Path
from cryptography.hazmat.primitives.serialization import Encoding, PublicFormat, load_pem_private_key
NOM = 'Résidence en ligne'
ADRESSE = 'https://github.com/Leonigas/meleze_wp_theme/releases/download/v{version}/residence-en-ligne-{version}.zip'
theme, ext, sortie, cle = map(Path, sys.argv[1:5])
adresse = sys.argv[5] if len(sys.argv) > 5 and sys.argv[5] else ADRESSE
notes = sys.argv[6] if len(sys.argv) > 6 else ''
# Mots propres aux clients (une expression par ligne), gardés à côté de la clé et jamais publiés.
mots = [m for m in (cle.parent / 'mots-interdits.txt').read_text().splitlines() if m.strip()]
if not mots: sys.exit('mots-interdits.txt est vide.')
INTERDITS = re.compile('|'.join(mots).encode(), re.I)
prive = load_pem_private_key(cle.read_bytes(), None)
publique = base64.b64encode(prive.public_key().public_bytes(Encoding.Raw, PublicFormat.Raw))
def controle(nom, d):
    if INTERDITS.search(nom.encode()) or INTERDITS.search(d): sys.exit(f'Contenu propre à une résidence dans {nom}')
if theme.is_dir():
    brut = io.BytesIO()
    with zipfile.ZipFile(brut, 'w') as z:
        for f in sorted(theme.rglob('*')):
            if f.is_file(): z.write(f, f'calme-copropriete/{f.relative_to(theme).as_posix()}')
    theme = brut
tampon = io.BytesIO(); version_theme = None
with zipfile.ZipFile(theme) as src, zipfile.ZipFile(tampon, 'w', zipfile.ZIP_DEFLATED) as dst:
    for i in src.infolist():
        if i.is_dir(): continue
        d = src.read(i)
        if i.filename.endswith(('.php', '.txt', 'style.css')):
            # Seul le nom affiché change : dossier et fonctions restent ceux du thème commun.
            t = d.decode()
            t = t.replace('Theme Name: Calme Copropriété', f'Theme Name: {NOM}').replace('=== Calme Copropriété ===', f'=== {NOM} ===').replace('Thème Calme', f'Thème {NOM}')
            if i.filename.endswith('/style.css'):
                version_theme = re.search(r'^Version: (\S+)', t, re.M).group(1)
                t = t.replace(f'Version: {version_theme}', f'Version: {version_theme}\nUpdate URI: https://copro-residence.invalid/', 1)
            d = t.encode().replace(b'@@CLE@@', publique)
        controle(i.filename, d); dst.writestr(i.filename, d)
principal = (ext / 'copro-residence.php').read_text()
version = re.search(r'Version: (\S+)', principal).group(1)
if version_theme != version: sys.exit('Le thème et l\'extension doivent porter le même numéro (style.css, CALME_VERSION).')
if f"'COPRO_VERSION', '{version}'" not in principal: sys.exit('Version et COPRO_VERSION sont différentes.')
cible = sortie / f'residence-en-ligne-{version}.zip'
with zipfile.ZipFile(cible, 'w', zipfile.ZIP_DEFLATED) as z:
    for f in sorted(ext.rglob('*')):
        if not f.is_file() or f.suffix == '.zip': continue
        d = f.read_bytes().replace(b'@@CLE@@', publique)
        nom = f'copro-residence/{f.relative_to(ext).as_posix()}'
        controle(nom, d); z.writestr(nom, d)
    z.writestr('copro-residence/theme/calme-copropriete.zip', tampon.getvalue())
    z.writestr('copro-residence/theme/version.txt', version_theme)
exige = lambda c: re.search(c + r': (\S+)', principal).group(1)
annonce = json.dumps({'produit': 'copro-residence', 'version': version, 'theme': version_theme, 'fichier': adresse.replace('{version}', version),
    'sha256': hashlib.sha256(cible.read_bytes()).hexdigest(), 'wordpress': exige('Requires at least'), 'php': exige('Requires PHP'),
    'teste': '7.2', 'notes': notes}, ensure_ascii=False).encode()
(sortie / 'version.json').write_text(json.dumps({'annonce': base64.b64encode(annonce).decode(), 'signature': base64.b64encode(prive.sign(annonce)).decode()}))
print(cible, 'thème', version_theme)
