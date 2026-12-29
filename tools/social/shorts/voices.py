"""Bulgarian voices of the shorts, made on this computer with OmniVoice-BG (Apache-2.0); nobody real is copied. Usage: python voices.py <model dir> <out dir> [line ...].
The model needs the stress marks. The voice of the slow site is the letter and Kreo is Kreo from ../spam-clip/voices.py: copy cast-l.wav and cast-k.wav from there first."""
import torch, os, sys, numpy as np, soundfile as sf
from omnivoice import OmniVoice
torch.set_num_threads(4); O=sys.argv[2]; os.makedirs(O,exist_ok=True)
m=OmniVoice.from_pretrained(sys.argv[1],train=False,dtype=torch.float32)
C={'k':('male, young adult, moderate pitch',1,"Споко́йно! Аз съм Кре́о и пое́мам слу́чая. Сега́ ще опра́вим вси́чко за две мину́ти."),
'b':('female, elderly, moderate pitch',2,"Ба́бе, ти ял ли си? Студе́но е навъ́н, облечи́ се ху́баво. Ба́ба ти е сготви́ла."),
's':('male, elderly, low pitch',3,"Добъ́р ве́чер. Аз съм еди́н стар сайт. Ни́кой не ме е обновя́вал от мно́го годи́ни."),
'h':('female, middle-aged, low pitch',1,"Добре́ дошли́. Тук ни́кой не ви съ́жда. Седне́те и разкаже́те споко́йно."),
'l':None}
def say(f,seed,t,**v):
    if not os.path.exists(f): torch.manual_seed(seed); sf.write(f,np.asarray(m.generate(text=t,language='bg',num_step=20,**v)[0]).squeeze(),24000); print(f,flush=True)
    return f
P={}
for h,c in C.items():
    if h=='l': P[h]=m.create_voice_clone_prompt(ref_audio=f'{O}/cast-l.wav',ref_text="Не́, не́, не́! Чу́йте ме, мо́ля ви! Аз съм и́стинска офе́рта, кълна́ се!"); continue
    f=f'{O}/cast-k.wav' if h=='k' else say(f'{O}/cast-{h}.wav',c[1],c[2],instruct=c[0])
    P[h]=m.create_voice_clone_prompt(ref_audio=f,ref_text=c[2])
T=dict(
bk1='Автосе́рвиз, с какво́ да помо́гна?', bb1='Ти ял ли си?', bk2='Аз съм ро́бот. Не ям.', bb2='Зна́чи не си ял!', bk3='Госпо́жо, каква́ е кола́та?', bb3='Каква́ кола́? Студе́но ли ти е там?', bk4='Запи́сах ви за че́твъртък.', bb4='Аз кола́ ня́мам, бе, ба́бе.', bk5='Зна́м. Ще до́йда аз.', bb5='И си вземи́ ша́пка!',
as1='Здраве́йте. Не са́ ме обновя́вали от две хи́ляди и деве́та годи́на.', ah1='Здраве́й, сайт!', as9='Здраве́й, сайт!', al1='Здраве́й, сайт!', as2='И́мам чети́рима посети́тели.', as3='Три́ма от тях съм аз.', ah2='А четвъ́ртият?', ak1='Тъ́рсех тоале́тната.')
T.update(bb6='Яж, ба́бе!', bk6='Аз не ям.', bb7='Ти ял ли си?', as4='Зна́чи са три́ма.')
only=sys.argv[3:]
for s in (1,2):
    for i,t in T.items():
        if not only or i in only: say(f'{O}/{i}-{s}.wav',s*7,t,voice_clone_prompt=P[i[1]])
