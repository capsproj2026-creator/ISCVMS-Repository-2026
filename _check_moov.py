from pathlib import Path

for p in sorted(Path('/var/www/smart-campus/storage/app/private/incident-clips').glob('*.mp4')):
    data = p.read_bytes()
    moov = data.find(b'moov')
    mdat = data.find(b'mdat')
    print(f'{p.name}: moov@{moov} mdat@{mdat} seekable={0 <= moov < mdat}')
