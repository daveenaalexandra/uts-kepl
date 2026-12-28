"""Same command for Windows and Actions. No Docker socket inside Trivy."""
from pathlib import Path
import hashlib,re,tarfile,json,subprocess as sp,tempfile,sys,time,os
TRIVY='ghcr.io/aquasecurity/trivy:0.70.0@sha256:be1190afcb28352bfddc4ddeb71470835d16462af68d310f9f4bca710961a41e'
def summarize(doc):
    if doc.get('SchemaVersion')!=2 or not doc.get('Results') or not any(t.get('Class')=='os-pkgs' for t in doc['Results']):
        raise ValueError('Trivy tidak mengembalikan inventaris OS.')
    rows=[v for t in doc['Results'] for v in t.get('Vulnerabilities') or [] if v.get('Severity') in ('CRITICAL','HIGH')]
    return {s:sum(v['Severity']==s for v in rows) for s in ('CRITICAL','HIGH')} | {'packages':sorted(set(v['PkgName'] for v in rows)),'fixed':sum(bool(v.get('FixedVersion')) for v in rows)}
def database():
    repos=['ghcr.io/aquasecurity/trivy-db:2','docker.io/aquasec/trivy-db:2','mirror.gcr.io/aquasec/trivy-db:2']
    for n,repo in enumerate(repos,1):
        print('Database Trivy',n,'/ 3 |',repo,flush=True)
        cmd=['docker','run','--rm','-v','kepl-p12-trivy-cache:/root/.cache/trivy',TRIVY,'image','--download-db-only','--db-repository',repo,'--timeout','8m','--no-progress']
        try:
            if not sp.run(cmd,timeout=525).returncode:
                print('Database Trivy siap. Kedua image akan memakai cache yang sama.',flush=True)
                return
        except sp.TimeoutExpired:
            print('Waktu unduhan habis.',flush=True)
        if n<len(repos):print('Mencoba sumber berikutnya.',flush=True)
    raise RuntimeError('Database Trivy belum tersedia. Periksa koneksi dan ruang Docker. Hasil tidak diterbitkan.')

def digest(x):
    if not isinstance(x,str):return ''
    h=x.lower().removeprefix('sha256:')
    return 'sha256:'+h if re.fullmatch('[0-9a-f]{64}',h) else ''

def inspect_image(tag):
    data=json.loads(sp.check_output(['docker','image','inspect',tag],text=True,encoding='utf8'))[0]
    ident=digest(data.get('Id'))
    layers=[digest(x) for x in data['RootFS']['Layers']]
    if not ident or not layers or not all(layers):raise ValueError('Identitas Docker belum lengkap: '+tag)
    return ident,layers

def verify_report(doc,archive,ident,layers):
    meta=doc.get('Metadata') or {}
    trivy=digest(meta.get('ImageID'))
    diff=meta.get('DiffIDs') or (meta.get('ImageConfig') or {}).get('rootfs',{}).get('diff_ids')
    if diff and [digest(x) for x in diff]!=layers:
        raise ValueError('Urutan lapisan Trivy berbeda dari image aktif.')
    if trivy==ident:return 'Docker ID'
    with tarfile.open(archive,'r:') as tf:
        def read(name):
            entry=tf.getmember(name)
            if not entry.isfile() or entry.size>16777216:raise ValueError('Metadata arsip image tidak valid.')
            return tf.extractfile(entry).read()
        configs=set()
        for item in json.loads(read('manifest.json')):
            raw=read(item['Config'])
            obj=json.loads(raw)
            if obj.get('rootfs',{}).get('diff_ids')==layers:
                configs.add('sha256:'+hashlib.sha256(raw).hexdigest())
    if len(configs)!=1:raise ValueError('Konfigurasi image aktif tidak unik di arsip Docker.')
    cfg=next(iter(configs))
    print('Docker:',ident[:19],'| konfigurasi:',cfg[:19],'| Trivy:',trivy[:19] or 'tanpa ID',flush=True)
    if trivy==cfg:return 'Config digest + Docker layers'
    if not meta.get('ImageID') and diff:return 'Ordered DiffIDs + archive'
    raise ValueError('ID Trivy tidak sesuai dengan Docker maupun konfigurasi arsip. Hasil ditahan.')

def scan(dest):
    database()
    result={}
    for app in ('backend','frontend'):
        tag='kepl-p12-'+app+':1'
        print('Trivy |',tag,'| CRITICAL,HIGH | ignore-unfixed',flush=True)
        with tempfile.TemporaryDirectory() as td:
            path=Path(td)
            image_id,layers=inspect_image(tag)
            sp.run(['docker','image','save','--output',str(path/'image.tar'),tag],check=True,timeout=360)
            if inspect_image(tag)!=(image_id,layers):raise ValueError('Image berubah saat ekspor.')
            cmd=['docker','run','--rm','--mount','type=bind,source='+td+',target=/scan','-v','kepl-p12-trivy-cache:/root/.cache/trivy',TRIVY,'image','--skip-db-update','--input','/scan/image.tar','--scanners','vuln','--severity','CRITICAL,HIGH','--ignore-unfixed','--list-all-pkgs','--no-progress','--timeout','15m','--format','json','--output','/scan/report.json']
            for i in range(2):
                if not sp.run(cmd,timeout=1200).returncode:break
                if i:raise RuntimeError('Trivy gagal. Periksa koneksi registry dan DB.')
                print('Trivy mengulang pemeriksaan satu kali.',flush=True)
                time.sleep(5)
            doc=json.loads((path/'report.json').read_text(encoding='utf8'))
            method=verify_report(doc,path/'image.tar',image_id,layers)
            if inspect_image(tag)!=(image_id,layers):raise ValueError('Image berubah saat pemeriksaan.')
            result[app]=summarize(doc)
            result[app].update(image=image_id,verified_by=method)
            print(app,json.dumps(result[app]),flush=True)
            if dest:(dest/('trivy-'+app+'.json')).write_text(json.dumps(doc),encoding='utf8')
    if dest:(dest/'ringkasan.json').write_text(json.dumps(result,indent=2),encoding='utf8')
    return result
if __name__=='__main__':scan(Path(sys.argv[1]) if len(sys.argv)>1 else None)
