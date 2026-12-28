"""Voices, music and effects of the clip. Usage: python audio.py <dir with <line>-<take>.wav, see voices.py> <out dir>. Needs numpy, scipy, soundfile, ffmpeg with rubberband.
Writes mix.wav and timeline.json (when each line starts, its loudness per video frame). All music and effects are synthesised here, nothing is licensed."""
import json, subprocess, sys
import numpy as np, soundfile as sf
from scipy.signal import butter, resample_poly, sosfilt
SR, FPS = 48000, 30
src, out = sys.argv[1], sys.argv[2]
rng = np.random.default_rng(4)
# id, hero, take number, gap before, semitones, tempo, caption
LINES = [
    ('l1', 'letter', 1, .06, 3.0, 1.06, 'Пуснете ме!|Аз съм истинска оферта!'),
    ('p1', 'prince', 1, .16, -3.5, 1.05, 'И аз това казвам.|От 2003 година!'),
    ('p2', 'prince', 1, .22, -3.5, 1.05, 'За какво си вътре?'),
    ('l2', 'letter', 1, .14, 3.0, 1.06, 'Супер оферта.|С три удивителни!'),
    ('p3', 'prince', 1, .22, -3.5, 1.0, 'Уф!|Тежка статия.'),
    ('k1', 'kreo', 1, .75, 1.0, 1.05, 'Аз съм Крео!|Поемам случая!'),
    ('k2', 'kreo', 1, .22, 1.0, 1.0, 'Вън! Вън!|И ти, вън!'),
    ('k4', 'kreo', 1, .2, 1.0, 1.05, 'Сега пиши като човек.'),
    ('l3', 'letter', 1, .4, 3.0, 1.03, 'И това ли беше?!'),
    ('k3', 'kreo', 1, .12, 1.0, 1.0, 'Свободен си!'),
    ('p4', 'prince', 1, 1.75, -2.5, 1.08, 'Ей! Кажи им,|че милионите са истински!'),
]
TAIL = 2.0

def filt(x, lo=None, hi=None):
    if lo: x = sosfilt(butter(2, lo, 'high', fs=SR, output='sos'), x)
    if hi: x = sosfilt(butter(2, hi, 'low', fs=SR, output='sos'), x)
    return x

def voice(i, hero, take, semis, tempo):
    x, sr = sf.read(f'{src}/{i}-{take}.wav'); x = resample_poly(x, SR // sr, 1)
    env = np.sqrt(np.convolve(x ** 2, np.ones(960) / 960, 'same'))
    on = np.where(env > max(.012, env.max() * .06))[0]
    x = x[max(0, on[0] - 2400):on[-1] + 5000].copy()
    n = 480; x[:n] *= np.linspace(0, 1, n); x[-2400:] *= np.linspace(1, 0, 2400)
    sf.write(f'{out}/{i}.in.wav', x, SR)
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', f'{out}/{i}.in.wav', '-af',
        f'highpass=f=85,afftdn=nr=10:nf=-45,rubberband=pitch={2 ** (semis / 12):.4f}:tempo={tempo}:pitchq=quality,'
        'equalizer=f=3200:t=q:w=1:g=3,acompressor=threshold=-24dB:ratio=3:attack=6:release=90:makeup=3', '-ar', str(SR), '-ac', '1', f'{out}/{i}.wav'], check=True)
    y, _ = sf.read(f'{out}/{i}.wav')
    if hero == 'kreo':  # a light robot: two very short echoes and a little ring
        t = np.arange(len(y)) / SR
        d = lambda ms: np.concatenate([np.zeros(int(ms * SR / 1000)), y])[:len(y)]
        y = .82 * y + .26 * d(7) + .18 * d(13) + .10 * y * np.sin(2 * np.pi * 70 * t)
    loud = np.sqrt((y[np.abs(y) > .02] ** 2).mean())
    return np.tanh(y * (.17 / loud) * 1.1) / 1.1

def add(bus, t, x, g=1.0):
    i = int(t * SR); x = x[:max(0, len(bus) - i)]; bus[i:i + len(x)] += x * g

def pluck(f, d, bright=.5):
    n = int(SR * d); p = int(SR / f); buf = filt(rng.uniform(-1, 1, p), hi=2500 + 6000 * bright); y = np.zeros(n)
    y[:p] = buf
    for s in range(p, n, p):  # Karplus-Strong, one period at a time
        prev = y[s - p:s]; nxt = .496 * (prev + np.roll(prev, 1)); y[s:s + p] = nxt[:max(0, min(p, n - s))]
    return y * np.exp(-np.arange(n) / SR * 2.2)
noise = lambda d: rng.standard_normal(int(SR * d))
tt = lambda d: np.arange(int(SR * d)) / SR
def whoosh(d=.45): t = tt(d); return filt(noise(d), 500, 5000) * np.sin(np.pi * t / d) ** 2 * .35
def pop(f=520): t = tt(.12); return np.sin(2 * np.pi * (f * t + 900 * t ** 2 * 4)) * np.exp(-t * 32) * .6
def clank(f=310, d=.7): t = tt(d); return sum(np.sin(2 * np.pi * f * r * t) * np.exp(-t * (5 + 3 * k)) / (k + 1.4) for k, r in enumerate((1, 2.76, 5.4, 8.93))) * .35 + filt(noise(d), 1500) * np.exp(-t * 60) * .3
def thud(): t = tt(.4); return np.sin(2 * np.pi * (75 * t - 40 * t ** 2)) * np.exp(-t * 11) * .8
def ding(f, d=1.2): t = tt(d); return (np.sin(2 * np.pi * f * t) + .4 * np.sin(4 * np.pi * f * t)) * np.exp(-t * 4.5) * .3

t, rows, waves = 0, [], []
for i, hero, take, gap, semis, tempo, cap in LINES:
    y = voice(i, hero, take, semis, tempo); t += gap
    rows.append(dict(id=i, hero=hero, start=round(t, 3), end=round(t + len(y) / SR, 3), caption=cap.split('|'))); waves.append(y); t += len(y) / SR
total = round((t + TAIL) * FPS) / FPS
N = int(total * SR); vox, fx, mus = np.zeros(N), np.zeros(N), np.zeros(N)
L = {r['id']: r for r in rows}
for r, y in zip(rows, waves):
    add(vox, r['start'], y)
    e = [float(np.sqrt((y[int(k * SR / FPS):int((k + 1) * SR / FPS)] ** 2).mean())) for k in range(int(len(y) / SR * FPS))]
    r['env'] = [round(min(1, v / (max(e) * .7)), 3) for v in e]
    c = np.array(e) > max(e) * .1
    # where the longest pause inside the line is: the caption changes there
    if len(r['caption']) == 2:
        best, cut, run = 0, len(e) // 2, 0
        for k in range(4, len(e) - 4):
            run = 0 if c[k] else run + 1
            if run > best: best, cut = run, k + 1
        r['cut'] = round(r['start'] + (cut if best >= 3 else len(e) * .52) / FPS, 3)
def onsets(r):  # where the sound comes back after a dip: the three „Вън!“
    e = np.array(r['env']); on, k = [], 0
    while k < len(e):
        if e[k] > .45 and (not on or k - on[-1] > 8 and e[on[-1]:k].min() < .3): on.append(k)
        k += 1
    return [r['start'] + k / FPS for k in on]
hits = onsets(L['k2']); bangs = [hits[0], hits[1] if len(hits) > 2 else L['k2']['start'] + .55, hits[-1]]
ev = dict(door=L['k1']['start'] - .62, bangs=bangs, rewrite=L['k4']['start'] + .45, free=L['k3']['end'] + .02, fly=L['k3']['end'] + .3, inbox=L['k3']['end'] + .95, back=L['p4']['start'] - .16)
for k in range(6): add(fx, .05 + k * .14, clank(420 + 40 * (k % 2), .25), .16)
add(fx, L['p1']['start'] - .2, whoosh(.3), .5); add(fx, L['l2']['start'] - .1, whoosh(.25), .5); add(fx, L['l2']['start'] + .05, thud(), .6)
for k in range(3): add(fx, L['l2']['cut'] + .1 + .16 * k, pop(420 + 90 * k), .35)
add(fx, ev['door'], clank(150, 1.1), .9); add(fx, ev['door'], thud(), 1.0); add(fx, ev['door'] + .1, whoosh(.6), .7)
for k, s in enumerate(ev['bangs']): add(fx, s, pop(600 + 140 * k), .8); add(fx, s, thud(), 1.0); add(fx, s, whoosh(.3), .6)
add(fx, ev['rewrite'], ding(880), .5); add(fx, ev['rewrite'] + .09, ding(1320), .4)
add(fx, ev['free'], clank(240, .8), .7); add(fx, ev['fly'], whoosh(.7), 1.1)
for k, f in enumerate((1047, 1319, 1568)): add(fx, ev['inbox'] + .07 * k, ding(f), .6)
add(fx, ev['back'], whoosh(.25), .5)
for k in range(5): add(fx, L['p4']['start'] + .1 + k * .2, clank(300 + 30 * (k % 2), .3), .2)
add(fx, L['p4']['end'] + .12, clank(130, 1.3), .9); add(fx, L['p4']['end'] + .12, thud(), .9)
add(fx, L['p3']['start'], thud(), 1.1); add(fx, L['p3']['start'], clank(98, 1.2), .6)
# a sneaky bass line with a beat in A minor; it opens in major when the letter is free
beat = 60 / 126; note = lambda m: 440 * 2 ** ((m - 69) / 12)
sneaky = [(0, 45), (.75, 45), (1.5, 48), (2, 52), (2.75, 51), (3.5, 50), (4, 45), (4.75, 45), (5.5, 53), (6, 52), (6.75, 48), (7.5, 44)]
happy = [(0, 45), (.5, 57), (1, 61), (1.5, 64), (2, 50), (2.5, 62), (3, 66), (3.5, 69)]
kick = np.sin(2 * np.pi * (48 * tt(.25) + 9 * (1 - np.exp(-tt(.25) * 38)))) * np.exp(-tt(.25) * 13)
clap = filt(noise(.16), 900, 6500) * np.exp(-tt(.16) * 26)
hush = [(ev['door'] - .25, L['k1']['start'] - .1), (L['p3']['start'] - .1, L['p3']['start'] + .5), (L['p4']['end'], L['p4']['end'] + .4)]
b = 0
while b * beat < total:
    free = ev['free'] < b * beat < ev['back'] - .3
    say = lambda o, x, g: add(mus, (b + o) * beat, x, g) if (b + o) * beat < total - .25 and not any(p < (b + o) * beat < q for p, q in hush) else None
    for o, m in (happy if free else sneaky): say(o, pluck(note(m + 12), .6, .5), .5); say(o, pluck(note(m), .7, .1), .7)
    for o in range(4 if free else 8): say(o, kick, .55 if o % 2 == 0 else 0); say(o, clap, .22 if o % 2 else 0); say(o + .5, filt(noise(.04), 7000) * np.exp(-tt(.04) * 90), .13)
    b += 4 if free else 8
duck = np.convolve((np.abs(vox) > .015).astype(float), np.ones(9600) / 9600, 'same')
room = np.zeros(N)
for ms, g in ((31, .16), (47, .12), (73, .09), (109, .06)): d = int(ms * SR / 1000); room[d:] += vox[:-d] * g  # the stone cell
i0, i1 = int(ev['fly'] * SR), int(ev['back'] * SR); room[i0:i1] = 0
mix = vox + filt(room, 200, 3500) + fx * .33 + mus * .42 * (1 - .55 * np.clip(duck * 1.5, 0, 1))
f = int(.35 * SR); mix[-f:] *= np.linspace(1, 0, f)
sf.write(f'{out}/premix.wav', mix / np.abs(mix).max() * .9, SR)
subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', f'{out}/premix.wav', '-af', 'loudnorm=I=-14:TP=-1.5:LRA=9', '-ar', str(SR), f'{out}/mix.wav'], check=True)
for r in rows:  # word times, by length: the captions follow them
    ws = [w for c in r['caption'] for w in c.split()]; n = np.cumsum([0] + [len(w) + 1 for w in ws]) / sum(len(w) + 1 for w in ws)
    r['words'] = [round(r['start'] + .03 + k * (r['end'] - r['start'] - .12), 3) for k in n[:-1]]
json.dump(dict(fps=FPS, total=total, frames=round(total * FPS), lines=rows, ev=ev), open(f'{out}/timeline.json', 'w'), ensure_ascii=False)
print(total, [(r['id'], r['start'], r['end'], r.get('cut')) for r in rows], ev)
