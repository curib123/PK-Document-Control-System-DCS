"""Render the training film and mux the chapter index. Run sound.py first."""
from concurrent.futures import ProcessPoolExecutor, as_completed
from fractions import Fraction
import json
import os
from pathlib import Path
import subprocess
import time

import av
import imageio_ffmpeg
import numpy as np
import skia as sk

from art import D, G, TESTS, W, H, draw, meter
from lesson import scenes as script
from sound import FPS, TMP, BASENAME, timecode


def read_score():
    scenes = json.loads((TMP / 'score.json').read_text(encoding='utf-8'))
    assert len(scenes) == len(script), 'Rerun sound.py'
    for src, scene in zip(script, scenes):
        assert src['title'] == scene['title'] and src['screen'] == scene['screen']
        assert [c['speech'] for c in src['cues']] == [c['speech'] for c in scene['cues']]
        if scene['screen']:
            screen = scene['screen']
            for cue in scene['cues']:
                assert cue['mark'] in (D if screen in D else G)[screen]['marks']
    actions = {s['chapter']['key']:s['chapter']['name'] for s in scenes if s['style']=='result'}
    assert actions == D['_actions'] == G['_request_actions']
    assert set(actions) == set(TESTS)
    assert all(r['status'] == ('approved' if k=='softcopy_revision_template' else 'completed')
               for k,r in TESTS.items())
    return scenes


def render(scenes, number):
    dest = TMP / f'part-{number:02d}.mp4'
    out = av.open(str(dest), 'w', options={'movie_timescale':'24000'})
    track = out.add_stream('libx264', rate=FPS)
    track.width, track.height, track.pix_fmt = W,H,'yuv420p'
    track.codec_context.thread_count = 2
    track.options = {'preset':'veryfast', 'crf':'20', 'g':'144', 'keyint_min':'24', 'bf':'3',
                     'maxrate':'4200k','bufsize':'8000k','tune':'animation'}
    data = np.zeros((H,W,4), dtype=np.uint8)
    surface = sk.Surface(data,sk.kBGRA_8888_ColorType,sk.kPremul_AlphaType)
    canvas = surface.getCanvas()
    origin = scenes[0]['start']
    video = av.VideoFrame.from_numpy_buffer(data, format='bgra')
    for scene in scenes:
        for cue in scene['cues']:
            for frame in range(cue['start'],cue['stop']):
                t = frame-cue['start']
                # Hold the screen still after the camera reaches the next control.
                # Only the cue progress and narration indicator continue moving.
                if (scene['style']=='ui' and t> (53 if scene['screen']=='signin' else 31)
                        or scene['style']=='result' and t>50):
                    meter(canvas,cue,t)
                else:
                    draw(canvas,scene,frame)
                picture = video.reformat(format='yuv420p')
                picture.pts = frame-origin
                picture.time_base = Fraction(1,FPS)
                for packet in track.encode(picture):
                    out.mux(packet)
    for packet in track.encode():
        out.mux(packet)
    out.close()
    with av.open(str(dest)) as check:
        assert check.streams.video[0].frames == scenes[-1]['stop']-origin
    return dest


def mux(parts):
    (TMP/'parts.txt').write_text(''.join(f"file '{p.name}'\n" for p in parts),encoding='utf-8')
    subprocess.run([imageio_ffmpeg.get_ffmpeg_exe(), '-hide_banner', '-loglevel','error', '-y',
                    '-f','concat','-safe','0','-i','parts.txt', '-i','mix.wav','-f','ffmetadata',
                    '-i','chapters.txt', '-map','0:v','-map','1:a','-map_metadata','2','-map_chapters','2',
                    '-c:v','copy','-c:a','aac','-b:a','112k','-ar','48000','-metadata:s:a:0','language=eng',
                    '-movflags','+faststart',BASENAME+'.mp4'], check=True, cwd=TMP)
    return TMP/(BASENAME+'.mp4')


def main():
    start = time.monotonic()
    scenes = read_score()
    chapters = sorted({s['chapter']['index'] for s in scenes})
    parts = {}
    with ProcessPoolExecutor(max_workers=int(os.environ.get('PK_RENDER_JOBS', '3'))) as pool:
        futures = {pool.submit(render,[s for s in scenes if s['chapter']['index']==i],i):i for i in chapters}
        for fut in as_completed(futures):
            i = futures[fut]
            parts[i] = fut.result()
            print(f'{len(parts)}/{len(chapters)}   {parts[i].name}   {parts[i].stat().st_size/1e6:.2f} MB   '
                  f'{time.monotonic()-start:.1f}s', flush=True)
    movie = mux([parts[i] for i in chapters])
    with av.open(str(movie)) as mp4:
        assert mp4.streams.video[0].frames == scenes[-1]['stop']
        assert abs(mp4.duration/1e6-scenes[-1]['stop']/FPS)<.1
        print(movie.name, timecode(scenes[-1]['stop']), movie.stat().st_size, 'bytes')


if __name__ == '__main__':
    main()
