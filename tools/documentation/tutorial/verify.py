"""Validate the encoded movie, captions and local playback in Edge."""
from pathlib import Path
import subprocess
import sys

import av
import imageio_ffmpeg
import numpy as np
from playwright.sync_api import sync_playwright

from film import read_score
from sound import TMP, BASENAME, FPS


def check_movie(path, scenes):
    chapters = [s['chapter'] for s in scenes if s['first']]
    length = scenes[-1]['stop']/FPS
    with av.open(str(path)) as movie:
        video, audio = movie.streams.video[0], movie.streams.audio[0]
        assert (video.codec_context.name, video.codec_context.width, video.codec_context.height) == ('h264',1920,1080)
        assert video.frames == scenes[-1]['stop']
        assert abs(float(video.average_rate)-FPS)<.01
        assert abs(video.duration * video.time_base - length)<.1
        assert audio.codec_context.name=='aac' and audio.codec_context.sample_rate==48000
        assert abs(audio.duration * audio.time_base - length)<.1
        assert len(movie.chapters())==len(chapters)
        for actual, expected in zip(movie.chapters(),chapters):
            assert actual['metadata']['title']==expected['name'],actual
            assert abs(actual['start'] * actual['time_base'] - expected['start']/FPS)<.02
        print('PASS',video.frames,'frames,',len(chapters),'chapters and matching audio duration',flush=True)
    ff = imageio_ffmpeg.get_ffmpeg_exe()
    # Decode the delivered audio, measuring each spoken passage after encoding.
    encoded = subprocess.check_output([ff,'-v','error','-xerror','-i',str(path),'-map','0:a:0',
                                       '-ar','24000','-ac','1','-f','f32le','-'])
    x = np.frombuffer(encoded,dtype='<f4')
    assert np.isfinite(x).all()
    cues = [c for s in scenes for c in s['cues']]
    for cue in cues:
        clip=x[cue['begin']*1000:cue['end']*1000]
        assert np.mean(clip**2) > .0004, cue['speech']
    print('PASS',len(cues),'voiced cues, encoded sample peak',round(float(np.abs(x).max()),3),flush=True)
    subprocess.run([ff,'-v','error','-xerror','-i',str(path),'-map','0:v:0','-f','null','-'],check=True)
    print('PASS full video decode',flush=True)


def check_menu(page_path, scenes):
    chapters = [s['chapter'] for s in scenes if s['first']]
    cues = [cue for s in scenes for cue in s['cues']]
    with sync_playwright() as pw:
        browser = pw.chromium.launch(channel='msedge',headless=True)
        p=browser.new_page(viewport={'width':1440,'height':900},offline=True)
        problems=[]
        p.on('pageerror',lambda exc:problems.append(str(exc)))
        p.set_default_timeout(12000)
        p.goto(page_path.as_uri())
        p.wait_for_function('document.querySelector("video").readyState>=1')
        p.screenshot(path=TMP/'menu-desktop.png')
        p.locator('video').evaluate('v=>v.muted=true')
        assert p.locator('#list button').count()==len(chapters)
        for i,ch in enumerate(chapters):
            p.locator(f'#item{i}').click()
            p.wait_for_function("""s=>{const v=document.querySelector('video');
               return !v.seeking && !v.paused && v.readyState>=2 && v.currentTime>=s && v.currentTime<s+2}""",
                               arg=ch['start']/FPS)
            assert p.locator('#title').inner_text()==ch['name']
            p.locator('video').evaluate('v=>v.pause()')
        assert p.locator('#next').is_disabled()
        p.locator('#prev').click()
        assert p.locator('#title').inner_text()==chapters[-2]['name']
        p.locator('#replay').click()
        p.locator('#next').click()
        p.locator('#speed').select_option('1.5')
        assert p.locator('video').evaluate('v=>v.playbackRate')==1.5
        p.locator('#transcript').click()
        assert p.locator('#list button').count()==len(cues)
        assert p.locator('#list span').all_text_contents()==[c['speech'].replace('P K Document','PK Document') for c in cues]
        p.locator('#filter').fill('physical handoff')
        p.locator('#list button').first.click()
        assert p.locator('#title').inner_text()=='Transfer Hardcopy Document'
        p.locator('#chapters').click()
        p.locator('#filter').fill('scanned')
        assert p.locator('#list button').count()==4
        p.locator('#filter').fill('')
        p.set_viewport_size({'width':390,'height':844})
        p.locator('#item3').click()
        p.wait_for_function('document.querySelector("video").currentTime>141.5')
        p.locator('video').evaluate('v=>v.pause()')
        assert 'physical original' in p.locator('#detail').inner_text()
        p.evaluate('window.scrollTo(0,0)')
        p.screenshot(path=TMP/'menu-phone.png')
        assert p.evaluate('document.documentElement.scrollWidth<=innerWidth')
        assert not problems, problems
        browser.close()
    print('PASS offline menu, chapter seeks, transcript search, playback controls and narrow viewport')


if __name__=='__main__':
    folder=Path(sys.argv[1]).resolve() if len(sys.argv)>1 else TMP
    score=read_score()
    check_movie(folder/(BASENAME+'.mp4'),score)
    check_menu(folder/(BASENAME+'.html'),score)
