import subprocess
from pathlib import Path

import imageio_ffmpeg

ffmpeg = imageio_ffmpeg.get_ffmpeg_exe()
clips_dir = Path('storage/app/private/incident-clips')

for p in sorted(clips_dir.glob('*.mp4')):
    if p.name.endswith('.faststart.mp4'):
        continue
    data = p.read_bytes()
    moov = data.find(b'moov')
    mdat = data.find(b'mdat')
    if 0 <= moov < mdat:
        print(f'{p.name}: already seekable')
        continue
    tmp = p.with_name(p.stem + '.faststart.mp4')
    proc = subprocess.run(
        [ffmpeg, '-y', '-i', str(p), '-c', 'copy', '-movflags', '+faststart', str(tmp)],
        capture_output=True,
        text=True,
        timeout=120,
    )
    if proc.returncode != 0 or not tmp.is_file() or tmp.stat().st_size < 32:
        print(f'{p.name}: FAILED {(proc.stderr or "")[-300:]}')
        tmp.unlink(missing_ok=True)
        continue
    tmp.replace(p)
    data2 = p.read_bytes()
    print(f'{p.name}: fixed moov@{data2.find(b"moov")} mdat@{data2.find(b"mdat")}')
