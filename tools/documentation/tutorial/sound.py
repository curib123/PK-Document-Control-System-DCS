"""Local narration cache, frame-accurate cues and an original instrumental sound bed."""
from hashlib import sha256
import json
from math import ceil
import os
from pathlib import Path
import wave

import numpy as np

from lesson import scenes, chapters

TMP = Path(os.environ.get('PK_VIDEO', Path(__file__).resolve().parent / 'build'))
TMP.mkdir(parents=True, exist_ok=True)
VOICE = 'af_heart'
RATE = 24000
FPS = 24
SPEED = 1.015
SAMPLES = RATE // FPS
BASENAME = 'PK_DCS_Complete_Tutorial'


def spoken(words):
    return (words.replace('’', "'").replace('P K ', 'Pee Kay ').replace('PK ', 'Pee Kay ')
            .replace('Arnel', 'Arnell').replace('Softcopy', 'Soft copy').replace('softcopy', 'soft copy')
            .replace('Hardcopy', 'Hard copy').replace('hardcopy', 'hard copy').replace('QP-002', 'Q P zero zero two')
            .replace('QP-001', 'Q P zero zero one').replace('SUP-42', 'S U P forty two')
            .replace('REF-13', 'R E F thirteen').replace('PDF', 'P D F').replace('DCO', 'D C O'))


def timecode(frame, sep=','):
    seconds, ms = divmod(round(frame * 1000 / FPS), 1000)
    return f'{seconds // 3600:02d}:{seconds // 60 % 60:02d}:{seconds % 60:02d}{sep}{ms:03d}'


def plan():
    cache = TMP / 'audio'
    cache.mkdir(exist_ok=True)
    cursor = 0
    engine = None
    for i, scene in enumerate(scenes):
        chapter = scene['chapter']
        start = 'start' not in chapter
        chapter.setdefault('start', cursor)
        scene.update(start=cursor, first=start)
        for j, cue in enumerate(scene['cues']):
            words = spoken(cue['speech'])
            name = sha256(f'{VOICE}|{SPEED}|{words}'.encode()).hexdigest()[:18]
            source = cache / (name + '.npy')
            if not source.is_file():
                if engine is None:
                    import kokoro_onnx
                    engine = kokoro_onnx.Kokoro(str(TMP / 'kokoro-v1.0.int8.onnx'), str(TMP / 'voices-v1.0.bin'))
                x, rate = engine.create(words, voice=VOICE, speed=SPEED)
                assert rate == RATE and np.isfinite(x).all() and np.max(np.abs(x)) > .02
                np.save(source, x)
            samples = len(np.load(source, mmap_mode='r'))
            assert RATE * .55 < samples < RATE * 18, (words, samples)
            pause = (17 if start else 11) if j == 0 else 6
            begin = cursor + pause
            end = begin + ceil(samples / SAMPLES)
            cue.update(start=cursor, begin=begin, end=end, audio=name)
            cursor = end + (11 if j == len(scene['cues'])-1 else 4)
            if i == len(scenes)-1 and j == len(scene['cues'])-1:
                cursor += 30
            cue['stop'] = cursor
        scene['stop'] = cursor
        if i % 10 == 0:
            print(f'Scored {i+1} of {len(scenes)} scenes at {timecode(cursor)}', flush=True)
    print(f'{len(scenes)} scenes, {len(chapters)} chapters, {timecode(cursor)}', flush=True)
    (TMP / 'score.json').write_text(json.dumps(scenes, ensure_ascii=False), encoding='utf-8')
    return cursor


def master(length):
    # Mix at 24 kHz and leave room for the AAC encoder.
    track = np.zeros(length * SAMPLES, dtype=np.float32)
    captions = []
    meta = [';FFMETADATA1', 'title=PK Document Control | Complete tutorial', 'artist=PK Document Control']
    for i, chapter in enumerate(chapters):
        end = chapters[i+1]['start'] if i+1 < len(chapters) else length
        meta += ['[CHAPTER]', 'TIMEBASE=1/1000', f"START={round(1000*chapter['start']/FPS)}",
                 f'END={round(1000*end/FPS)}', 'title=' + chapter['name']]

    def note(frame, pitch, duration, gain, attack=.018):
        a = frame * SAMPLES
        t = np.arange(min(len(track)-a, round(duration * RATE)), dtype=np.float32) / RATE
        if not len(t):
            return
        phase = 2 * np.pi * 440 * 2**((pitch - 69)/12) * t
        envelope = (1-np.exp(-t/attack)) * np.exp(-4*t/duration) * np.clip((t[-1]-t)/.04, 0, 1)
        track[a:a+len(t)] += gain * envelope * (np.sin(phase) + .15*np.sin(2.001*phase))

    for i, scene in enumerate(scenes):
        start = scene['start']
        if scene['style'] in ('intro', 'end', 'types', 'route', 'roles'):
            # F major ninth, D minor ninth, B-flat major seventh, C suspended.
            for j, chord in enumerate(((41,53,60,64,67), (38,53,57,60,64), (34,50,53,57,65), (36,55,58,62,65))):
                when = start + 58*j
                if when > scene['stop']-24:
                    break
                for k, tone in enumerate(chord):
                    note(when+k*3, tone, 4.6, .041 if k < 2 else .025, .16)
        elif scene['style'] == 'result':
            for k, tone in enumerate((60,65,69)):
                note(start+4+k*3, tone, 1.35, .024)
        elif scene['first']:
            note(start+1, 53, 1.9, .026, .04)
            note(start+7, 60, 1.6, .016, .05)

        for cue in scene['cues']:
            x = np.load(TMP / 'audio' / (cue['audio']+'.npy'))
            rms = np.sqrt(np.mean(x*x))
            x *= min(.118 / rms, .92 / np.max(np.abs(x)), 3.4)
            x[:180] *= np.linspace(0, 1, 180)
            x[-360:] *= np.linspace(1, 0, 360)
            a = cue['begin'] * SAMPLES
            track[a:a+len(x)] += x
            captions.append((cue['begin'], cue['end']+3, cue['speech']))
            if scene['style'] == 'ui':
                note(cue['start'] + 8, 75, .13, .014, .004)
                note(cue['start'] + 8, 51, .10, .018, .003)
    with wave.open(str(TMP / 'mix.wav'), 'wb') as sound:
        sound.setparams((1, 2, RATE, 0, 'NONE', 'NONE'))
        sound.writeframes((np.clip(track, -.98, .98) * 32767).astype('<i2').tobytes())
    print(f'Voice mix peak {np.max(np.abs(track)):.3f}, {len(captions)} captions')
    srt = ''.join(f'{i}\n{timecode(start)} --> {timecode(end)}\n{txt}\n\n'
                  for i, (start, end, txt) in enumerate(captions, 1))
    (TMP / 'captions.srt').write_text(srt, encoding='utf-8')
    (TMP / 'chapters.txt').write_text('\n'.join(meta)+'\n', encoding='utf-8')


if __name__ == '__main__':
    master(plan())
