"""Voices, music and effects of the shorts „Баба и роботът“ and „Анонимни сайтове“. Usage: python audio.py baba|anon <voices dir> <out dir>. Needs numpy, scipy, soundfile, ffmpeg with rubberband.
Writes mix.wav and timeline.json. All music and effects are synthesised here, nothing is licensed."""
import json, subprocess, sys
import numpy as np, soundfile as sf
from scipy.signal import butter, resample_poly, sosfilt
SR, FPS = 48000, 30
clip, src, out = sys.argv[1:4]
rng = np.random.default_rng(4)
# id, hero, [files with semitones], gap before, tempo, caption („|“ = the caption changes there)
LINES = dict(baba=[
    ('bk1', 'kreo', [('bk1-1', 1)], .2, 1.08, 'Автосервиз,|с какво да помогна?'),
    ('bb1', 'baba', [('bb1-2', 0)], .6, 1.0, 'Ти ял ли си нещо?'),
    ('bk2', 'kreo', [('bk2-1', 1)], .8, 1.05, 'Аз съм робот.|Не ям.'),
    ('bb2', 'baba', [('bb2-1', 0)], .5, 1.05, 'Значи не си ял!'),
    ('bk3', 'kreo', [('bk3-1', 1)], 1.5, 1.05, 'Госпожо,|каква е колата?'),
    ('bb3', 'baba', [('bb3-1', 0)], .45, 1.05, 'Каква кола?|Студено ли ти е там?'),
    ('bk4', 'kreo', [('bk4-1', 1)], 1.75, 1.0, 'Записах ви за четвъртък.'),
    ('bb4', 'baba', [('bb4-1', 0)], .45, 1.05, 'Аз кола нямам, бе, бабе.'),
    ('bk5', 'kreo', [('bk5-1', 1)], 1.0, .95, 'Знам.|Ще дойда аз.'),
    ('bb5', 'baba', [('bb5-1', 0)], .5, 1.05, 'И си вземи шапка!'),
    ('bb6', 'baba', [('bb6-1', 0)], 2.3, 1.0, 'Яж, бабе!'),
    ('bk6', 'kreo', [('bk6-1', 1)], .4, 1.0, 'Аз не ям.'),
    ('bb7', 'baba', [('bb1-2', 0)], 4.9, 1.0, ''),
], anon=[
    ('as1', 'old', [('as1-1', 0)], .2, 1.06, 'Здравейте.|Не са ме обновявали от 2009 година.'),
    ('ah1', 'all', [('ah1-1', 0), ('as9-1', 2), ('ah1-1', -5), ('as9-1', -3)], .3, .97, 'Здравей, сайт!'),
    ('as2', 'old', [('as2-1', 0)], 1.55, 1.0, 'Имам четирима посетители.'),
    ('as3', 'old', [('as3-1', 0)], .45, .96, 'Трима от тях съм аз.'),
    ('ah2', 'host', [('ah2-2', 0)], .55, 1.0, 'Ами четвъртият?'),
    ('ak1', 'kreo', [('ak1-1', 1)], 3.0, 1.0, 'Търсех тоалетната.'),
    ('as4', 'old', [('as4-1', 0)], 2.1, .95, 'Значи са трима.'),
    ('al1', 'slow', [('al1-1', 3)], 3.4, .92, 'Здравей, сайт!'),
])[clip]
TAIL = dict(baba=.25, anon=1.3)[clip]

def filt(x, lo=None, hi=None):
    if lo: x = sosfilt(butter(2, lo, 'high', fs=SR, output='sos'), x)
    if hi: x = sosfilt(butter(2, hi, 'low', fs=SR, output='sos'), x)
    return x
def voice(name, hero, semis, tempo):
    x, sr = sf.read(f'{src}/{name}.wav'); x = resample_poly(x, SR // sr, 1)
    env = np.sqrt(np.convolve(x ** 2, np.ones(960) / 960, 'same')); on = np.where(env > max(.012, env.max() * .06))[0]
    x = x[max(0, on[0] - 2400):on[-1] + 5000].copy(); x[:480] *= np.linspace(0, 1, 480); x[-2400:] *= np.linspace(1, 0, 2400)
    sf.write(f'{out}/v.in.wav', x, SR)
    phone = 'highpass=f=260,lowpass=f=5200,' if hero == 'baba' and name != 'bb6-1' else 'highpass=f=85,'  # a voice message; at home she is in the room
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', f'{out}/v.in.wav', '-af', f'{phone}afftdn=nr=10:nf=-45,rubberband=pitch={2 ** (semis / 12):.4f}:tempo={tempo}:pitchq=quality,equalizer=f=3200:t=q:w=1:g=3,acompressor=threshold=-24dB:ratio=3:attack=6:release=90:makeup=3', '-ar', str(SR), '-ac', '1', f'{out}/v.wav'], check=True)
    y, _ = sf.read(f'{out}/v.wav')
    if hero == 'kreo':  # a light robot
        t = np.arange(len(y)) / SR; d = lambda ms: np.concatenate([np.zeros(int(ms * SR / 1000)), y])[:len(y)]
        y = .82 * y + .26 * d(7) + .18 * d(13) + .10 * y * np.sin(2 * np.pi * 70 * t)
    return np.tanh(y * (.17 / np.sqrt((y[np.abs(y) > .02] ** 2).mean())) * 1.1) / 1.1
def add(bus, t, x, g=1.0):
    i = int(t * SR); x = x[:max(0, len(bus) - i)]; bus[i:i + len(x)] += x * g
tt = lambda d: np.arange(int(SR * d)) / SR
noise = lambda d: rng.standard_normal(int(SR * d))
hz = lambda m: 440 * 2 ** ((m - 69) / 12)
def pluck(m, d, bright=.5):
    n, p = int(SR * d), int(SR / hz(m)); y = np.zeros(n); y[:p] = filt(rng.uniform(-1, 1, p), hi=2500 + 6000 * bright)[:n]
    for s in range(p, n, p): prev = y[s - p:s]; y[s:s + p] = (.496 * (prev + np.roll(prev, 1)))[:min(p, n - s)]
    return y * np.exp(-np.arange(n) / SR * 2.2)
def reed(m, d, g=.12):  # an accordion: three detuned saws
    t = tt(d); y = sum(((hz(m) * (1 + c) * t) % 1) * 2 - 1 for c in (-.004, 0, .005)); return filt(y, 250, 3400) * np.minimum(1, t * 60) * np.minimum(1, (d - t) * 40) * g
def soft(m, d): t = tt(d); return sum(np.sin(2 * np.pi * hz(m) * k * t) / k ** 2.2 for k in (1, 2, 3, 4)) * np.exp(-t * 1.6) * np.minimum(1, t * 200) * .3
def whoosh(d=.45): t = tt(d); return filt(noise(d), 500, 5000) * np.sin(np.pi * t / d) ** 2 * .35
def thud(): t = tt(.4); return np.sin(2 * np.pi * (75 * t - 40 * t ** 2)) * np.exp(-t * 11) * .8
def pop(f=520): t = tt(.12); return np.sin(2 * np.pi * (f * t + 3600 * t ** 2)) * np.exp(-t * 32) * .6
def ding(f, d=1.2): t = tt(d); return (np.sin(2 * np.pi * f * t) + .4 * np.sin(4 * np.pi * f * t)) * np.exp(-t * 4.5) * .3
def glassy(): t = tt(.5); return sum(np.sin(2 * np.pi * f * t) * np.exp(-t * d) for f, d in ((2100, 14), (3370, 18), (5200, 26))) * .22
def crunch(): y = np.zeros(int(SR * .4)); [add(y, k * .045 + rng.uniform(0, .02), filt(noise(.05), 900, 6500) * np.exp(-tt(.05) * 70), .5) for k in range(6)]; return y
def ping(): y = np.zeros(int(SR * .5)); add(y, 0, ding(988, .4)); add(y, .09, ding(1319, .4)); return y

t, rows, waves = 0, [], []
for i, hero, files, gap, tempo, cap in LINES:
    ys = [voice(n, hero, s, tempo) for n, s in files]; y = np.zeros(max(len(v) + 2400 * k for k, v in enumerate(ys)))
    for k, v in enumerate(ys): y[1100 * k:1100 * k + len(v)] += v * (1 if len(ys) == 1 else .55)  # the choir is a little apart
    t += gap; rows.append(dict(id=i, hero=hero, start=round(t, 3), end=round(t + len(y) / SR, 3), caption=cap.split('|'))); waves.append(y); t += len(y) / SR
total = round((t + TAIL) * FPS) / FPS; N = int(total * SR); vox, fx, mus = np.zeros(N), np.zeros(N), np.zeros(N); L = {r['id']: r for r in rows}
for r, y in zip(rows, waves):
    add(vox, r['start'], y); e = [float(np.sqrt((y[int(k * SR / FPS):int((k + 1) * SR / FPS)] ** 2).mean())) for k in range(int(len(y) / SR * FPS))]; r['env'] = [round(min(1, v / (max(e) * .7)), 3) for v in e]
    if len(r['caption']) == 2:  # the caption changes in the longest pause near the place where the text says
        share = len(r['caption'][0]) / len(''.join(r['caption'])); best, cut, run = 0, int(len(e) * share), 0
        for k in range(4, len(e) - 4):
            run = 0 if e[k] > max(e) * .1 else run + 1
            if run > best and abs(k / len(e) - share) < .12: best, cut = run, k + 1
        r['cut'] = round(r['start'] + cut / FPS, 3)
    r['words'], parts = [], [r['start'] + .03, *([r['cut']] if 'cut' in r else []), r['end'] - .09]
    for c, p, q in zip(r['caption'], parts, parts[1:]):
        n = np.cumsum([0] + [len(w) + 1 for w in c.split()]); r['words'] += [round(p + k * (q - p), 3) for k in n[:-1] / n[-1]]

s, e = (lambda i: L[i]['start']), (lambda i: L[i]['end'])
if clip == 'baba':
    ev = dict(jar=e('bb2') + .22, dress=e('bb3') + .18, hat=e('bb5') + .3, kitchen=e('bb5') + 1.35, bite=e('bk6') + 1.75, tag=e('bk6') + 2.55, again=s('bb7') - .3)
    # shop: a cheap happy waiting tune; it stops dead at every surprise
    b = 60 / 118; tune = [(0, 72), (.5, 76), (1, 79), (2, 77), (2.5, 74), (3, 71), (4, 72), (4.5, 76), (5, 81), (6, 79), (7, 76)]; bass = [(0, 48), (1, 55), (2, 50), (3, 55), (4, 48), (5, 55), (6, 53), (7, 55)]
    for a, z in ((0, ev['jar'] - .1), (s('bk3') - .15, ev['dress'] - .1), (s('bk4') - .1, s('bk5') - .6)):
        k = 0
        while a + k * b < z:
            for o, m in tune: a + (k + o) * b < z and add(mus, a + (k + o) * b, soft(m, .5), .30)
            for o, m in bass: a + (k + o) * b < z and add(mus, a + (k + o) * b, pluck(m, .5, .2), .55); a + (k + o + .5) * b < z and add(mus, a + (k + o + .5) * b, filt(noise(.05), 6000) * np.exp(-tt(.05) * 80), .07)
            k += 8
        mus[int(z * SR):int((z + .5) * SR)] = 0
    for k, m in enumerate((57, 64, 69, 73, 76)): add(mus, s('bk5') - .2 + k * .16, soft(m, 3), .4)  # tender
    mus[int((ev['hat'] - .02) * SR):] = 0
    # kitchen: a rachenitsa, 2+2+3, in hijaz
    u = .098; mel = [74, 75, 78, 79, 78, 75, 74, 72, 74, 75, 74, 72, 70, 72, 81, 79, 78, 79, 78, 75, 74, 75, 78, 75, 74, 74, 74, 74]
    for a, z in ((ev['kitchen'], s('bk6') - .12), (ev['bite'] + .32, ev['again'] - .05)):
        k = 0
        while a + k * u < z:
            p = a + k * u; add(mus, p, reed(mel[k % 28], u * 1.05), .75)
            if k % 7 in (0, 2, 4): add(mus, p, thud(), .5 if k % 7 == 4 else .32); add(mus, p, pluck(50 if k // 7 % 4 < 3 else 48, .3, .3), .6)
            else: add(mus, p, filt(noise(.04), 4000) * np.exp(-tt(.04) * 90), .12)
            k += 1
        mus[int(z * SR):int((z + .5) * SR)] = 0
    for i in ('bb1', 'bb2', 'bb3', 'bb4', 'bb5', 'bb7'): add(fx, s(i) - .3, ping(), .8)
    add(fx, ev['jar'], thud(), 1.6); add(fx, ev['jar'], glassy(), 1.1)
    add(fx, ev['dress'], thud(), 1.4); add(fx, ev['dress'] - .12, whoosh(.3), 1.1); [add(fx, ev['dress'] + .05 + k * .07, glassy(), .45) for k in range(6)]
    add(fx, ev['hat'] - .28, whoosh(.3), .7); add(fx, ev['hat'], pop(300), 1.1); add(fx, ev['kitchen'] - .15, whoosh(.3), .9)
    [add(fx, e('bk6') + .2 + k * .5, pop(1400), .12 if k % 2 else .16) for k in range(3)]  # the clock in the silence
    add(fx, ev['bite'] - .2, whoosh(.2), .6); add(fx, ev['bite'], pop(420), .8); [add(fx, ev['bite'] + .06 + k * .3, crunch(), 1.0) for k in range(3)]; add(fx, ev['tag'], ding(1319), .5)
else:
    ev = dict(load=e('ah1') + .12, look=e('ah2') + 1.0, hand=e('ah2') + 1.45, count=e('ak1') + 1.45, tag=e('as4') + .45)
    add(mus, 0, filt(np.sin(2 * np.pi * 100 * tt(total)) * .5 + noise(total) * .25, 80, 900), .035)  # the lamp hums
    for k, m in enumerate((57, 60, 64, 62, 60, 57)): add(mus, .1 + k * .55, soft(m, 2), .28)
    for k, m in enumerate((60, 64, 67, 72)): add(mus, s('as2') + .1 + k * .2, soft(m, 1.5), .30)
    for k, m in enumerate((69, 68, 67, 66)): add(mus, s('as3') + k * .32, soft(m - 12, 1.6), .42)
    for k in range(int((s('as2') - ev['load']) / .11)): add(fx, ev['load'] + k * .11, pop(900 + 60 * (k % 3)), .10)
    for a, z in ((e('ah2') + .3, s('ak1') - .3), (e('ak1') + .25, ev['count'] - .35)):  # crickets
        for k in range(int((z - a) / .55)):
            for q in range(3): add(fx, a + k * .55 + q * .055, np.sin(2 * np.pi * 4300 * tt(.04)) * np.sin(np.pi * tt(.04) / .04) ** 2, .16)
    add(fx, ev['hand'], whoosh(.9), .3); add(fx, ev['count'] - .06, pop(240), 1.0); add(fx, ev['count'], thud(), .7); add(fx, ev['count'] + .02, filt(noise(.05), 1500, 7000) * np.exp(-tt(.05) * 60), .9)
    for k, m in enumerate((67, 63, 60)): add(mus, ev['count'] + .25 + k * .22, soft(m - 12, 1.8), .5)
    b = 60 / 112
    for k in range(int((s('al1') - .3 - ev['tag']) / b)): add(mus, ev['tag'] + k * b, pluck((45, 52, 50, 52)[k % 4], .6, .2), .7); add(mus, ev['tag'] + (k + .5) * b, soft((69, 73, 74, 76)[k % 4], .5), .3)
    add(fx, s('al1') - .22, ding(1047), .7); add(fx, s('al1') - .12, ding(1568), .6); add(fx, e('al1') + .35, ding(784), .3)
duck = np.convolve((np.abs(vox) > .015).astype(float), np.ones(9600) / 9600, 'same'); room = np.zeros(N)
for ms, g in ((31, .10), (47, .08), (73, .05), (109, .04)): d = int(ms * SR / 1000); room[d:] += vox[:-d] * g * (1.6 if clip == 'anon' else .6)
mix = vox + filt(room, 200, 3500) + fx * .36 + mus * .5 * (1 - .5 * np.clip(duck * 1.5, 0, 1)); f = int(.12 * SR); mix[-f:] *= np.linspace(1, 0, f)
sf.write(f'{out}/premix.wav', mix / np.abs(mix).max() * .9, SR)
subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', f'{out}/premix.wav', '-af', 'loudnorm=I=-14:TP=-1.5:LRA=11', '-ar', str(SR), f'{out}/mix.wav'], check=True)
json.dump(dict(clip=clip, fps=FPS, total=total, frames=round(total * FPS), lines=rows, ev=ev), open(f'{out}/timeline.json', 'w'), ensure_ascii=False)
print(total, [(r['id'], r['start'], r['end'], r.get('cut')) for r in rows], ev)
