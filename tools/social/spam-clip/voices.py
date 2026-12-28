"""Bulgarian voices for the clip, made on this computer with OmniVoice-BG (Apache-2.0, preslaff/omnivoice-bg); nobody real is copied, the model invents the three voices.
Usage: python voices.py <model dir> <out dir> [line ...]. Needs torch, omnivoice, soundfile; about 50 s a line on 4 CPU cores. The model needs the stress marks."""
import os, sys
import numpy as np, soundfile as sf, torch
from omnivoice import OmniVoice
model, out, only = sys.argv[1], sys.argv[2], sys.argv[3:]
TAKES = 3
# hero: description, seed, the sentence that fixes the voice for every line
CAST = {
    'l': ('male, teenager, high pitch', 2, 'Не́, не́, не́! Чу́йте ме, мо́ля ви! Аз съм и́стинска офе́рта, кълна́ се!'),
    'p': ('male, middle-aged, low pitch', 2, 'А́х, прия́телю мой. И аз това́ ка́звам все́ки ден. Седни́, и́маме мно́го вре́ме.'),
    'k': ('male, young adult, moderate pitch', 1, 'Споко́йно! Аз съм Кре́о и пое́мам слу́чая. Сега́ ще опра́вим вси́чко за две мину́ти.'),
}
LINES = dict(
    l1='Пусне́те ме! Аз съм и́стинска офе́рта!', p1='И аз това́ ка́звам. От две хи́ляди и тре́та!', p2='За какво́ си въ́тре?', l2='Су́пер офе́рта. С три удиви́телни!', p3='У́ф! Те́жка ста́тия.',
    k1='Аз съм Кре́о! Пое́мам слу́чая!', k2='Въ́н! Въ́н! И ти́, въ́н!', k4='Сега́ пиши́ като чове́к.', l3='И това́ ли бе́ше?!', k3='Свобо́ден си!', p4='Е́й! Кажи́ им, че милио́ните са и́стински!')
os.makedirs(out, exist_ok=True)
m = OmniVoice.from_pretrained(model, train=False, dtype=torch.float32)

def say(path, seed, text, **voice):
    if not os.path.exists(path):
        torch.manual_seed(seed); sf.write(path, np.asarray(m.generate(text=text, language='bg', num_step=20, **voice)[0]).squeeze(), 24000)
    return path
who = {h: m.create_voice_clone_prompt(ref_audio=say(f'{out}/cast-{h}.wav', seed, text, instruct=about), ref_text=text) for h, (about, seed, text) in CAST.items()}
for take in range(1, TAKES + 1):
    for i, text in LINES.items():
        if not only or i in only: print(say(f'{out}/{i}-{take}.wav', take * 7, text, voice_clone_prompt=who[i[0]]), flush=True)
