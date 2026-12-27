from pathlib import Path
import zipfile,re
base=Path(__file__).resolve().parent
slug='ait-multilingual-translate'
files=(base/'runtime-files.txt').read_text().splitlines()
version=re.search(r'Stable tag: ([.0-9]+)',(base/'readme.txt').read_text())[1]
assert ('Version: '+version) in (base/(slug+'.php')).read_text()
assert ("'AITMT_VERSION', '"+version+"'") in (base/'includes/engine.php').read_text()
dist=base/'dist'
dist.mkdir(exist_ok=True)
archive=dist/(slug+'.'+version+'.zip')
with zipfile.ZipFile(archive,'w') as z:
 for name in files:
  f=(base/name).resolve()
  assert base in f.parents and f.is_file() and not name.startswith(('.', '/')) and '..' not in Path(name).parts
  info=zipfile.ZipInfo(slug+'/'+name,(2026,12,27,12,0,0))
  info.external_attr=0o100644<<16
  z.writestr(info,f.read_bytes(),compress_type=zipfile.ZIP_DEFLATED,compresslevel=9)
print(archive)
