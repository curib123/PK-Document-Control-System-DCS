"""Vector animation and camera choreography for the PK DCS training film."""
from functools import lru_cache
from math import cos, sin, pi
from pathlib import Path
import json

import skia as sk

HERE = Path(__file__).resolve().parent
ASSETS = HERE.parents[2] / 'public/assets'
GUIDE = HERE.parent / 'screenshots/guide'
DEMO = HERE / 'examples'
G = json.loads((GUIDE / 'manifest.json').read_text(encoding='utf-8'))
D = json.loads((DEMO / 'examples.json').read_text(encoding='utf-8'))
TESTS = D['_tests']
W, H = 1920, 1080
INK, DARK, GREY, PAPER, RED = '27182D', '211329', '635967', 'FBF9F7', 'A5063C'
MINT, LEAF, ROSE, PEACH, WHITE = '8FE9CD', '036A5A', 'F24E69', 'FFBEAB', 'FFFFFF'
PLUM, BERRY = '481535', '840732'
FACES = {w: sk.Typeface.MakeFromFile(str(ASSETS / 'fonts' / f'Poppins-{w}.ttf'))
         for w in ('Regular', 'Medium', 'SemiBold', 'Bold', 'ExtraBold')}
LOGO = sk.Image.open(str(ASSETS / 'images/peanut-kisses.png'))
R = sk.Rect.MakeXYWH
LINEAR = sk.SamplingOptions(sk.FilterMode.kLinear)
CUBIC = sk.SamplingOptions(sk.CubicResampler.Mitchell())
ROLES = {'staff': ('Josephine', 'Requester'), 'controller': ('Nova', 'Document Control'),
         'leader': ('Arnel', 'Staff leader'), 'manager': ('Dennis', 'Plant Manager')}
TARGETS = {
    'softcopy_create': 'Receiving Checklist', 'softcopy_revise': 'Receiving Checklist',
    'softcopy_revision_template': 'Receiving Checklist', 'external_create': 'Supplier Packing Guide',
    'external_revise': 'Sample Supplier Reference', 'scanned_category_create': 'Receiving Records',
    'scanned_create': 'Signed Delivery Slip', 'scanned_update': 'Signed Delivery Slip',
    'scanned_delete': 'Signed Delivery Slip', 'transfer': 'Receiving Log', 'access': 'Sample Quality Procedure',
    'assignment': 'Sample Quality Procedure', 'disposal': 'Expired Stock Card'
}


def clamp(v, lo=0, hi=1):
    return min(max(lo, v), hi)


def ease(t):
    t = clamp(t)
    return t*t*(3 - 2*t)


def out(t):
    return 1-(1-clamp(t))**3


def mix(a, b, t):
    return a + (b-a)*t


def color(css, alpha=1):
    return (int(clamp(alpha)*255) << 24) | int(css, 16)


def paint(css, alpha=1, stroke=0):
    p = sk.Paint(Color=color(css, alpha), AntiAlias=True)
    if stroke:
        p.setStyle(sk.Paint.kStroke_Style)
        p.setStrokeWidth(stroke)
        p.setStrokeCap(sk.Paint.kRound_Cap)
        p.setStrokeJoin(sk.Paint.kRound_Join)
    return p


def rect(c, x, y, w, h, r, fill, a=1, stroke=0):
    if w > 0 and h > 0:
        c.drawRoundRect(R(x, y, w, h), r, r, paint(fill, a, stroke))


def disk(c, x, y, r, fill, a=1, stroke=0):
    c.drawCircle(x, y, r, paint(fill, a, stroke))


def line(c, x, y, u, v, fill, stroke=2, a=1):
    c.drawLine(x, y, u, v, paint(fill, a, stroke))


def path(c, pts, fill, stroke=0, a=1):
    shape = sk.Path()
    shape.moveTo(*pts[0])
    for xy in pts[1:]:
        shape.lineTo(*xy)
    if not stroke:
        shape.close()
    c.drawPath(shape, paint(fill, a, stroke))


def clip(c, x, y, w, h, radius):
    c.clipRRect(sk.RRect.MakeRectXY(R(x,y,w,h), radius, radius), True)


@lru_cache(None)
def font(sz, weight):
    f = sk.Font(FACES[weight], sz)
    f.setSubpixel(True)
    f.setHinting(sk.FontHinting.kNone)
    f.setEdging(sk.Font.Edging.kAntiAlias)
    return f


@lru_cache(6000)
def width(s, sz, weight='Medium'):
    return font(sz, weight).measureText(s)


def text(c, x, y, s, sz, fill=INK, weight='Medium', a=1, align='left', limit=0):
    if limit:
        while width(s, sz, weight) > limit and sz > 16:
            sz -= 1
        assert width(s, sz, weight) <= limit, s
    length = width(s, sz, weight)
    pos = x - length * {'right':1, 'left':0, 'center':.5}[align]
    c.drawString(s, pos, y, font(sz, weight), paint(fill, a))


@lru_cache(2048)
def wrap(s, sz, weight, limit):
    lines = []
    current = ''
    for word in s.split():
        trial = (current + ' ' + word).strip()
        if current and width(trial, sz, weight) > limit:
            lines.append(current)
            current = ''
        current = (current + ' ' + word).strip()
    if current:
        lines.append(current)
    return lines


def headline(c, title, x, y, maxw, sz, fill, progress=1):
    while sz > 40:
        lines = wrap(title, sz, 'Bold', maxw)
        if len(lines) <= 3 and all(width(st, sz, 'Bold') <= maxw for st in lines):
            break
        sz -= 2
    for n, st in enumerate(lines):
        p = out(progress*1.3 - .15*n)
        text(c, x, y+sz*(.85+n*1.15)+28*(1-p), st, sz, fill, 'Bold', p)
    return y + len(lines)*sz*1.15


def tick(c, x, y, size, col, progress=1, stroke=5):
    q = clamp(progress*3)
    line(c, x-size*.48, y-size*.03, x-size*.48+size*.33*q, y-size*.03+size*.33*q, col, stroke)
    if progress > .33:
        q = clamp((progress-.33)*1.5)
        line(c, x-size*.15, y+size*.3, x-size*.15+size*.65*q, y+size*.3-size*.68*q, col, stroke)


def gradient(c, a, b, cols):
    brush = sk.Paint()
    brush.setShader(sk.GradientShader.MakeLinear([a, b], [color(t) for t in cols]))
    c.drawRect(R(0,0,W,H), brush)


@lru_cache(3)
def background(mode):
    surface = sk.Surface(W,H)
    c = surface.getCanvas()
    if mode == 'light':
        gradient(c, (40,960), (1700,140), ['FBF9F7','F7F3F4','EEE4EC'])
        for radius in range(580, 920, 55):
            disk(c, 1510, 520, radius, RED, .043, 1.5)
        for x in range(1180, 1930, 26):
            for y in range(122, 936, 26):
                disk(c, x, y, 1.7, RED, .12)
        rect(c, 650, 175, 1185, 702, 32, BERRY, .055)
        p = paint(INK, .13)
        p.setMaskFilter(sk.MaskFilter.MakeBlur(sk.BlurStyle.kNormal_BlurStyle, 29))
        c.drawRoundRect(R(649,176,1195,701), 33, 33, p)
    else:
        gradient(c, (30,650), (1920,0), (['221528','36172D','760D37'] if mode == 'dark'
                                          else ['14262D','17373B','084741']))
        for i in range(10):
            disk(c,1565,418,310+i*66, WHITE,.073,1.4)
        for x in range(72,1900,25):
            for y in range(164,915,25):
                if x>1570 or x<298 and y>680:
                    disk(c,x,y,1.55,WHITE,.16)
    return surface.makeImageSnapshot()


def header(c, chapter, dark, label=None):
    fg, accent = (WHITE, MINT) if dark else (INK, RED)
    rect(c, 76, 31, 128, 67, 15, WHITE)
    c.drawImageRect(LOGO, R(83,36,114,56), LINEAR)
    text(c, 226, 76, 'PK DCS', 34, fg, 'Bold')
    line(c, 380, 48, 380, 83, fg, 2, .22)
    text(c, 407, 75, label or chapter['section'].upper(), 22, fg, 'SemiBold', .84)
    part = chapter['index']
    right = (f'SAMPLE  {part-7:02d} / 13' if chapter['key'] else f'CHAPTER  {part:02d}')
    text(c, 1629, 75, chapter['name'], 25, fg, 'SemiBold', align='right', limit=735)
    line(c, 1654, 46, 1654, 83, fg, 2, .23)
    text(c, 1844, 75, right, 21, accent, 'Bold', align='right', limit=170)
    line(c, 76, 122, 1844, 122, fg, 1.7, .14)


@lru_cache(16)
def shot(key):
    root, meta = (DEMO,D) if key in D else (GUIDE,G)
    src = meta[key]
    return sk.Image.open(str(root / src['file'])), src


def context(s):
    screen, chapter = s['screen'], s['chapter']
    key = chapter['key']
    if screen=='scan-register':
        return 'Scanned Documents', 'Document register'
    if key:
        if screen.endswith('-review'):
            actor = ROLES[TESTS[key]['stages'][0]]
            return 'My Tasks', actor[0] + '   /   ' + actor[1]
        if screen.startswith('final-') or screen == 'approve-template':
            return 'My Tasks', 'Nova   /   Document Control'
        if screen in ('noted','move-Accept'):
            return 'My Tasks', 'Arnel   /   Staff'
        if screen == 'move-Dispatch':
            return 'My Tasks', 'Josephine   /   Staff'
        return 'My Requests', 'Josephine   /   Staff'
    chapter_id = chapter['index']
    return {1: ('Sign In' if screen == 'signin' else 'Overview','Administrator'),
            2: ('Roles & Permissions','Administrator'),3: ('User Management','Administrator')
            if screen != 'first-password' else ('Sign In','New user'),
            4: ({'hc-view':'Hardcopy','view-files':'Softcopy','scan-view':'Scanned','ext-register':'External'}[screen]
                if chapter_id == 4 else '', 'Document register'),
            5: ('My Requests', 'Requester'),6: ('My Tasks','Arnel   /   Staff') if screen != 'req-returned'
            else ('My Requests','Josephine   /   Staff'),7: ('Workflow Builder','Administrator')}[chapter_id]


def viewport(meta, mark, w, h):
    # Keep the whole target inside a safe area. Oversize documents scroll behind a fixed frame.
    x,y,tw,th = (meta['marks'][mark][k] for k in ('x','y','width','height'))
    mw,mh = meta['width'],meta['height']
    z = min(2.05, (w-65)/tw, (h-80)/th, max(1.5, min(2.25,(w-20)/mw)))
    if mw>1080 and tw<480:
        z = min(1.83, (h-75)/th)
    if mw<=510:
        z = min(2.23, (w-30)/mw, (h-50)/th)
    def offset(size, view, center):
        if size*z < view:
            return (view-size*z)/2
        return clamp(view/2-center*z,view-size*z,0)
    if meta['file'] in ('req-timeline.png','req-log.png','demo-timeline.png'):
        z = w/mw
        return 0, max(h-mh*z, 63-y*z),z
    if meta['file']=='sc-template-request.png':
        z = (h-4)/mh
        return (w-mw*z)/2,2,z
    if meta['file']=='admin-role.png':
        z = (w-44)/mw
        return 22,(h-mh*z)/2,z
    return offset(mw,w,x+tw/2), offset(mh,h,y+th/2),z


def pointer(c, x, y, t):
    if t < 0:
        return
    wave = clamp((t-10)/13)
    scale = (1 - .16*sin(pi*clamp((t-8)/6)))*out(t/5)
    disk(c,x,y,10+37*wave,RED,.53*sin(pi*wave),3)
    c.save()
    c.translate(x+43*(1-out(t/11)),y+65*(1-out(t/11)))
    c.scale(scale,scale)
    arrow = [(0,0),(5,42),(15,32),(26,52),(35,47),(24,28),(40,26)]
    path(c, arrow+[arrow[0]], WHITE, 7)
    path(c, arrow, DARK)
    c.restore()


def camera(c, s, n, t, elapsed):
    screen = s['screen']
    # Show the enabled buttons of a filled form once an action has been selected.
    if screen=='req-picker' and n:
        screen='sc-template-request'
    img, meta = shot(screen)
    cue = s['cues'][n]
    mark = cue['mark']
    target = meta['marks'][mark]
    x,y,w,h = 648,222,1196,648
    dx,dy,z = viewport(meta,mark,w,h)
    previous = s['cues'][max(0,n-1)]['mark']
    if n and previous in meta['marks'] and not (s['screen']=='req-picker' and n==1):
        px,py,pz = viewport(meta,previous,w,h)
    else:
        pz = z*.91
        px,py = dx*.91+.045*w, dy*.91+.045*h
    p = ease(t/16)
    dx,dy,z = (mix(a,b,p) for a,b in zip((px,py,pz),(dx,dy,z)))
    loc, user = context(s)
    rise = 36*(1-out(elapsed/14))
    c.save()
    c.translate(0, rise)
    rect(c,x-2,151,w+4,h+71+2,29,WHITE)
    clip(c,x-1,151,w+2,h+72,29)
    rect(c,x-2,151,w+4,71,0,DARK)
    for j, col in enumerate([ROSE,PEACH,MINT]):
        disk(c, x+36+j*24,186,7,col)
    text(c,x+120,195,loc,24,WHITE,'SemiBold')
    text(c,x+w-37,195,user,22,'F8DFE5','Medium',align='right')
    clip(c,x,y,w,h,0)
    # Neutral canvas makes compact application dialogs legible in the same frame.
    rect(c,x,y,w,h,0,'FFFEFE')
    sx,sy = x+dx,y+dy
    if screen.endswith('-review'):
        # Show the identifying details and the decision bar from the same submission.
        scale = w/img.width()
        compact = screen.startswith('scanned_') or screen in ('softcopy_revision_template-review','disposal-review')
        crop = (417 if compact else 521) * img.width()/1650
        c.drawImageRect(img,R(0,0,img.width(),crop),R(x,y,w,crop*scale),LINEAR)
        band = y+crop*scale
        rect(c,x,band,w,y+h-band,0,'F1EBF0')
        baseline = (band+y+h-151)*.5+8
        text(c,x+36,baseline,'REVIEW IN MY TASKS',21,RED,'Bold')
        text(c,x+w-38,baseline,'Check the details before approving',25,INK,'Medium',align='right')
        sx,z = x,1.75
        sy = y+h-meta['height']*z
        c.save()
        c.clipRect(R(x,y+h-151,w,151))
        c.drawImageRect(img,R(sx,sy,meta['width']*z,meta['height']*z),LINEAR)
        c.restore()
    else:
        c.drawImageRect(img, R(sx,sy,meta['width']*z,meta['height']*z),LINEAR)
    if screen=='signin':
        # Demonstrate entry with the disposable username and a fixed number of dots.
        for j,key in enumerate(('username','password')):
            field = meta['marks'][key]
            entered = 10 if n>j else int(clamp((t-23)/27)*10) if n==j else 0
            if entered:
                fx,fy=sx+field['x']*z,sy+field['y']*z
                rect(c,fx+9,fy+8,field['width']*z-18,field['height']*z-16,10,WHITE)
                text(c,fx+23,fy+54,('demo-admin' if j==0 else '••••••••••')[:entered],27,INK)
    xx = sx+target['x']*z
    yy = sy+target['y']*z
    ww,hh = target['width']*z,target['height']*z
    amount = out((t-5)/9)
    ring = 4+11*(1-amount)
    if amount>0:
        xx0, yy0 = max(x+3,xx-ring),max(y+3,yy-ring)
        right, bottom = min(x+w-3,xx+ww+ring),min(y+h-3,yy+hh+ring)
        rect(c,xx0,yy0,right-xx0,bottom-yy0,14,RED, .038*amount)
        rect(c,xx0,yy0,right-xx0,bottom-yy0,14,WHITE,.96*amount,8)
        rect(c,xx0,yy0,right-xx0,bottom-yy0,14,'ED3356',amount,4)
        pointer(c, min(xx+ww*.82,x+w-47), min(yy+hh*.8,y+h-52), t-6)
    c.restore()


def ui(c, s, n, t, elapsed):
    c.drawImage(background('light'),0,0)
    header(c,s['chapter'],False)
    reveal = out(elapsed/15)
    key = s['chapter']['key']
    label = ('REVIEW' if s['screen'].endswith('-review') else 'PRACTICE' if key else 'WALKTHROUGH')
    line(c,80,224,80+48*reveal,224,RED,5)
    text(c,146,232,label,22,RED,'Bold',reveal)
    base = headline(c,s['title'],76,265,532,61,INK,elapsed/16)
    length = len(s['cues'])
    y0 = max(base+73,538)
    gap = 99
    if length>1:
        line(c,108,y0,108,y0+(length-1)*gap,'D6C9CD',3)
        if n:
            line(c,108,y0,108,y0+(n-1+ease(t/14))*gap,RED,4)
    for i, cue in enumerate(s['cues']):
        yy = y0+i*gap
        p = out((elapsed-3-i*2)/10)
        on = i==n
        if on:
            rect(c,74,yy-35,530*out((t+5)/14),70,35,WHITE,.95)
        disk(c,108,yy,25,RED if on else LEAF if i<n else 'E6DCE0',p)
        if i<n:
            tick(c,108,yy,21,WHITE,1,4)
        else:
            text(c,108,yy+9,str(i+1),24,WHITE if on else GREY,'Bold',p,'center')
        text(c,151+18*(1-p), yy+10, cue['label'],26,INK if on else GREY,'SemiBold' if on else 'Medium',
             p,'left',435)
    if key:
        text(c,81,853,'SAMPLE RECORD',17,RED,'Bold')
        text(c,81,889,TARGETS[key],25,INK,'SemiBold',limit=495)
    camera(c,s,n,t,elapsed)


def glyph(c, kind, x, y, scale, col, motion=1):
    """Outlined icons on a 100-unit grid."""
    c.save()
    c.translate(x, y)
    c.scale(scale,scale)
    if kind == 'paper':
        path(c,[(76,79),(76,88),(14,88),(14,24),(22,24)],col,4)
        rect(c,25,11,62,66,7,col,1,4)
        for k in range(3):
            line(c,37,30+12*k,37+(35-7*k)*motion,30+12*k,col,4)
    elif kind == 'file':
        rect(c,9,14,82,58,8,col,1,4)
        line(c,50,73,50,84,col,4)
        line(c,33,85,67,85,col,4)
        tick(c,50,43,33,col,motion,5)
    elif kind == 'scan':
        for sx in (-1,1):
            for sy in (-1,1):
                path(c,[(50+sx*23,50+sy*38),(50+sx*38,50+sy*38),(50+sx*38,50+sy*23)],col,5)
        rect(c,32,22,36,56,4,col,1,3)
        line(c,12,22+33*motion,88,22+33*motion,col,6)
    elif kind == 'globe':
        disk(c,50,50,38,col,1,4)
        c.drawOval(R(33,12,34,76),paint(col,1,3.5))
        for n in (34,50,66):
            line(c,17,n,83,n,col,3)
    elif kind == 'forms':
        rect(c,21,13,58,74,8,col,1,5)
        for n in range(3):
            line(c,34,32+17*n,62,32+17*n,col,5)
    elif kind == 'tasks':
        rect(c,12,12,76,76,18,col,1,5)
        tick(c,50,50,45,col,motion,7)
    else:
        disk(c,50,50,37,col,1,5)
        tick(c,50,50,42,col,motion,7)
    c.restore()


def opening(c, elapsed):
    c.drawImage(background('dark'),0,0)
    rect(c,79,75,170,91,22,WHITE)
    c.drawImageRect(LOGO,R(90,83,148,74),CUBIC)
    text(c,278,132,'PEANUT KISSES',28,WHITE,'SemiBold')
    text(c,1838,129,'SYSTEM TRAINING     /     2026',23,PEACH,'SemiBold',align='right')
    line(c,80,198,1840,198,WHITE,1.6,.21)
    for i, (label,sz,col) in enumerate([('PK Document',110,WHITE),('Control',128,MINT)]):
        p = out((elapsed-2-i*5)/22)
        text(c,75+50*(p-1),400+i*144,label,sz,col,'Bold',p,limit=940)
    p = out((elapsed-13)/21)
    text(c,83,644,'From sign-in to a verified result',41,WHITE,'Medium',p)
    for i,(count,label) in enumerate([('04','document types'),('13','sample requests')]):
        q = out((elapsed-29-i*9)/18)
        x = 84+418*i
        text(c,x,815+20*(1-q),count,72,MINT,'Bold',q)
        text(c,x+118,805+20*(1-q),label,27,WHITE,'Medium',q)
    c.save()
    c.translate(1445,511)
    for n in range(3):
        angle = .33+n*2*pi/3 + elapsed*.008
        x,y = cos(angle)*362,sin(angle)*330
        disk(c,x,y,10,PEACH if n==1 else MINT)
    for i,col in enumerate(['9C214B','FB7686','FAFAF6']):
        q = out((elapsed-i*5)/21)
        c.save()
        c.translate((i-2)*28,(1-q)*480+(2-i)*29+sin(elapsed*.044+i)*6)
        c.rotate((i-2)*10-3*(1-q))
        rect(c,-222,-277,444,553,37,INK,.21*q)
        rect(c,-220,-290,440,550,34,col,q)
        if i==2:
            rect(c,-172,-238,135,18,9,RED,q)
            rect(c,-172,-196,270,24,10,PLUM,q)
            for j in range(3):
                off = -99+j*92
                rect(c,-170,off,43,43,10,'C7EEE4',q)
                check = out((elapsed-33-j*19)/12)
                if check:
                    tick(c,-149,off+20,26,LEAF,check,5)
                rect(c,-102,off+6,246-23*j,12,6,'695671',q)
                rect(c,-102,off+32,183-20*j,9,5,'DFD7DD',q)
        c.restore()
    q = out((elapsed-92)/18)
    if q>0:
        disk(c,197,195,104*q,DARK)
        disk(c,197,195,93*q,MINT)
        tick(c,197,195,92,LEAF,q,14)
    c.restore()


def concepts(c,s,n,t,elapsed):
    ending = s['style']=='end'
    c.drawImage(background('green' if ending else 'dark'),0,0)
    header(c,s['chapter'],True)
    text(c,85,232,{'end':'FINAL CHECK','roles':'COMBINED PERMISSIONS','types':'DOCUMENT MANAGEMENT',
                   'route':'APPROVAL PROCESS'}[s['style']],23,MINT,'Bold',out(elapsed/11))
    headline(c,s['title'],80,260,1744,70,WHITE,elapsed/20)
    count = len(s['cues'])
    gap = 28
    cardw = (1752-(count-1)*gap)/count
    descriptions = {
        'roles':[('View • Upload','Base role'),('Request Update • Request Deletion','Additional role')],
        'types':[('Physical original','Receiving Log'),('Controlled digital file','Receiving Checklist'),
                 ('Captured evidence','Signed Delivery Slip'),('Outside issuer','Supplier Packing Guide')],
        'route':[('Staff leader','Noted By'),('Plant Manager','Lock the proposal'),('Document Control','Upload the final file')],
        'end':[('Check your reference','Status and history'),('Check for pending work','Approvals and handoffs'),
               ('Verify the change','File, holder or status')]}[s['style']]
    for j,cue in enumerate(s['cues']):
        x = 84+j*(cardw+gap)
        q = out((elapsed-j*3)/17)
        active = j==n
        y = 422 + (1-q)*61 - (21*ease(t/13) if active else 21*(1-ease(t/13)) if j==n-1 else 0)
        fg = INK if active else WHITE
        accent = RED if active else MINT
        rect(c,x,y,cardw,385,29,PAPER if active else WHITE,q if active else .085*q)
        rect(c,x,y,cardw,385,29,WHITE,.26*q,1.5)
        if s['style'] in ('roles','route'):
            initial = ['JD','SE'][j] if count==2 else ['AL','DG','NM'][j]
            disk(c,x+87,y+89,52,RED if active else WHITE,1 if active else .12)
            text(c,x+87,y+103,initial,36,WHITE,'Bold',q,'center')
        else:
            glyph(c,cue['mark'],x+27,y+29,1.13,accent,out(t/18) if active else 1)
        if j<n:
            disk(c,x+cardw-55,y+66,25,MINT)
            tick(c,x+cardw-55,y+66,23,LEAF)
        else:
            text(c,x+cardw-41,y+74,f'0{j+1}',28,accent,'Bold',q,'right')
        text(c,x+35,y+211,cue['label'],43,fg,'Bold',q,limit=cardw-66)
        text(c,x+36,y+271,descriptions[j][0],29,fg,'SemiBold',q,limit=cardw-67)
        line(c,x+35,y+299,x+cardw-35,y+299,fg,1.5,.18)
        text(c,x+36,y+350,descriptions[j][1],26,accent,'Medium',q,limit=cardw-66)
        if j>0 and s['style'] in ('roles','route'):
            mid = x-gap/2
            disk(c,mid,610,29,DARK)
            line(c,mid-11,610,mid+11,610,WHITE,4)
            if count==2:
                line(c,mid,599,mid,621,WHITE,4)
            else:
                path(c,[(mid+3,600),(mid+13,610),(mid+3,620)],WHITE,4)
    rect(c,84,865,1752,5,2,WHITE,.12)
    rect(c,84,865,1752*(n+ease((t+1)/(s['cues'][n]['stop']-s['cues'][n]['start'])))/count,5,2,MINT)


def result(c,s,elapsed):
    c.drawImage(background('green'),0,0)
    chapter = s['chapter']
    header(c,chapter,True,'Verified result'.upper())
    key = chapter['key']
    data = TESTS[key]
    stages = data['stages']
    if key=='transfer':
        stages = stages + ['dispatch','accept']
    who = {**ROLES, 'dispatch':('Josephine','Dispatch'), 'accept':('Arnel','Accept')}
    q = out(elapsed/18)
    text(c,83,206,'MY REQUESTS    /    ' + data['reference'],24,MINT,'SemiBold',q)
    text(c,80,307+25*(1-q),s['title'],73,WHITE,'Bold',q,limit=1375)
    rect(c,1480,220,352,85,42,MINT,q)
    tick(c,1533,262,32,LEAF,out((elapsed-8)/9),6)
    text(c,1573,276,data['status'].title(),37,INK,'Bold',q)
    count = len(stages)
    for n,actor in enumerate(stages):
        x = 88+n*(1728/count)
        reveal = out((elapsed-8-n*6)/14)
        if n<count-1:
            reach = 1728/count-88
            line(c,x+78,432,x+78+reach,432,WHITE,3,.23)
            line(c,x+78,432,x+78+reach*ease((elapsed-15-n*6)/9),432,MINT,4)
        disk(c,x+34,432,34,WHITE,.16)
        disk(c,x+34,432,34*reveal,MINT)
        if reveal>0:
            tick(c,x+34,432,32,LEAF,reveal,6)
        text(c,x,530,who[actor][0],33,WHITE,'SemiBold',.48+.52*reveal)
        text(c,x,575,who[actor][1],25,MINT,'Medium',.48+.52*reveal)
    if count==1:
        text(c,665,448,TARGETS[key],49,WHITE,'Bold',q,limit=1032)
        text(c,669,521,'Approved by Document Control',28,MINT,'Medium',q)
    receipt, _ = shot(key+'-receipt')
    y = 663 + (1-out((elapsed-8)/16))*130
    rect(c,81,y,1758,174,24,WHITE)
    h = min(164,receipt.height()*1724/receipt.width())
    c.drawImageRect(receipt,R(98,y+87-h/2,1724,h),CUBIC)


def subtitles(c, cue, t):
    rect(c,0,933,W,147,0,'190F21')
    # Reserve two full lines so even the longest spoken cue is readable on a phone.
    words = cue['speech'].replace('P K Document', 'PK Document')
    sz = 34
    lines = wrap(words,sz,'Medium',1635)
    assert len(lines)<=2, words
    if len(lines)==2 and len(lines[1])<len(lines[0])*.46:
        lines = wrap(words,sz,'Medium',width(words,sz,'Medium')*.59)
    assert len(lines)<=2, words
    first = 1019-(len(lines)-1)*23
    for i,st in enumerate(lines):
        text(c,978,first+i*47,st,sz,WHITE,'Medium',1,'center')
    meter(c,cue,t)


def meter(c,cue,t):
    rect(c,62,982,64,49,0,'190F21')
    for n in range(5):
        k = .5+.5*sin(t*.51+n*1.47)
        length = 8+32*k*sin((n+1)*pi/6)
        rect(c,68+n*10,1006-length/2,6,length,3,MINT)
    fraction = clamp(t/max(1, cue['stop']-cue['start']-1))
    rect(c,0,930,W,4,0,PLUM)
    rect(c,0,930,W*fraction,4,0,ROSE)


def draw(c,s,frame):
    elapsed = frame-s['start']
    n = max(j for j, cue in enumerate(s['cues']) if cue['start']<=frame)
    cue = s['cues'][n]
    t = frame-cue['start']
    if s['style']=='intro':
        opening(c,elapsed)
    elif s['style']=='ui':
        ui(c,s,n,t,elapsed)
    elif s['style']=='result':
        result(c,s,elapsed)
    else:
        concepts(c,s,n,t,elapsed)
    if s['first'] and 0<=elapsed<13 and s['style']!='intro':
        lead = mix(W+210,-220,ease(elapsed/13))
        path(c,[(0,0),(lead,0),(lead-178,936),(0,936)],BERRY)
        path(c,[(lead,0),(lead+32,0),(lead-146,936),(lead-178,936)],ROSE)
    subtitles(c,cue,t)
