"""Build a self-contained offline chapter menu. Only the adjacent MP4 is needed."""
from base64 import b64encode
import json

import skia as sk

from art import opening
from film import read_score
from sound import TMP, BASENAME, FPS

HTML = """<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PK Document Control • Training library</title>
<style>
:root {--ink:#26172d;--berry:#a4083e;--paper:#f7f5f6;--line:#e6dfe5;--subtle:#6f6373}
*{box-sizing:border-box}
body{margin:0;background:var(--paper);color:var(--ink);font:16px/1.45 "Segoe UI",sans-serif}
body>header{background:#26162c;color:white;border-bottom:4px solid var(--berry)}
.top,main{max-width:1850px;margin:auto;padding:0 clamp(18px,3vw,65px)}
.top{height:76px;display:flex;align-items:center;gap:18px}
.mark{background:#fe476d;padding:.26em .55em;color:white;border-radius:10px;font-size:22px;font-weight:800}
.top strong{font-size:21px;letter-spacing:-.5px}
.top small{margin-left:auto;color:#abefd9;font-weight:600;letter-spacing:2px}
main{padding-top:clamp(18px,3.6vh,48px);padding-bottom:2rem;display:grid;grid-template-columns:minmax(0,1fr) clamp(324px,28vw,465px);gap:clamp(19px,2.6vw,50px)}
video{width:100%;max-height:calc(100vh - 308px);min-height:275px;aspect-ratio:16/9;display:block;border-radius:17px;background:#160e1c;box-shadow:0 14px 33px #33153119}
section{min-width:0}
.bar,.controls{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.bar{margin:24px 0 4px;justify-content:space-between}
#section{font-weight:700;color:var(--berry);letter-spacing:1.5px;font-size:13px;text-transform:uppercase}
h1{margin:0 0 9px;font-size:clamp(25px,2.3vw,42px);line-height:1.2;letter-spacing:-1px}
p{margin:8px 0;color:var(--subtle);font-size:15px}
#detail{min-height:44px}
button,input,select{font:inherit;border:1px solid var(--line);color:inherit;background:white;border-radius:10px;padding:.6em .82em}
button,select{cursor:pointer}
button:disabled{opacity:.45;cursor:default}
button:hover:not(:disabled),select:hover{background:#f9e8ed}
:focus-visible{outline:3px solid #c84368;outline-offset:2px}
.controls{margin-top:21px}
.controls button,.controls select{font-size:14px;font-weight:600;min-height:42px}
#speed{margin-left:auto}
#next{background:var(--berry);color:white;border-color:var(--berry)}
#next:hover{background:#750929}
aside{height:calc(100vh - 146px);min-height:460px;background:white;display:flex;flex-direction:column;overflow:hidden;border:1px solid var(--line);border-radius:18px}
.tabs{display:flex;padding:8px;gap:6px}
.tabs button{border:0;flex:1;color:var(--subtle);font-weight:650}
.tabs button[aria-pressed=true]{color:white;background:var(--ink)}
#filter{margin:6px 15px 16px;background:#f8f6f7;min-width:0}
#list{overflow:auto;min-height:0;scrollbar-width:thin;padding:0 9px 12px;scroll-padding:12px}
#list button{position:relative;display:flex;align-items:baseline;gap:13px;text-align:left;line-height:1.38;width:100%;padding:13px 12px;border:0;min-height:44px;font-size:15px}
#list button.current{background:#faeaf0;color:#890835;box-shadow:inset 4px 0 0 var(--berry);font-weight:650}
#list time{font-variant-numeric:tabular-nums;font-size:13px;font-weight:650;color:var(--berry);flex-shrink:0}
#list h2{font-size:12px;text-transform:uppercase;letter-spacing:1.4px;color:var(--subtle);padding:15px 11px 6px;margin:0;border-top:1px solid var(--line)}
#list p{margin:10px}
#position{font-variant-numeric:tabular-nums;color:var(--subtle);font-size:14px}
@media(max-width:940px){
 main{grid-template-columns:1fr}
 aside{height:55vh;min-height:360px}
 video{min-height:0;max-height:none}
 .top{height:62px;gap:11px}.top small{display:none}.top strong{font-size:18px}.mark{font-size:17px}
 .bar{margin-top:15px}.controls{margin-top:13px;gap:7px}.controls button,.controls select{font-size:13px;padding:.55em}
 #detail{min-height:74px;font-size:16px;color:var(--ink)}
}
@media(max-width:480px){#speed{margin-left:0}.bar{gap:4px}#position,#section{font-size:12px}}
</style>
</head>
<body>
<header><div class="top"><span class="mark">PK</span><strong>Document Control</strong><small>TRAINING LIBRARY</small></div></header>
<main>
<section aria-label="Training video">
<video id="film" controls playsinline preload="metadata" poster="data:image/jpeg;base64,POSTER_DATA" src="MOVIE_FILENAME">Open the adjacent MP4 to play the tutorial.</video>
<div class="bar"><span id="section"></span><span id="position"></span></div>
<h1 id="title">Administrator sign-in</h1>
<p id="detail">Follow the administrator, staff and reviewers using sample records.</p>
<div class="controls">
<button id="prev">← Previous</button><button id="replay">Replay chapter</button><button id="next">Next chapter →</button>
<select id="speed" aria-label="Playback speed"><option value=".75">0.75× speed</option><option value="1" selected>1× speed</option><option value="1.25">1.25× speed</option><option value="1.5">1.5× speed</option><option value="2">2× speed</option></select>
</div>
</section>
<aside aria-label="Tutorial navigation">
<div class="tabs"><button id="chapters" aria-pressed="true">Chapters</button><button id="transcript" aria-pressed="false">Transcript</button></div>
<input id="filter" type="search" placeholder="Find a chapter" aria-label="Search chapters or transcript">
<div id="list"></div>
</aside>
</main>
<script>
const chapters=CHAPTER_DATA, transcript=TRANSCRIPT_DATA;
const byId=id=>document.getElementById(id), movie=byId("film"), list=byId("list"), search=byId("filter");
const clock=t=>Math.floor(t/60).toString().padStart(2,"0")+":"+Math.floor(t%60).toString().padStart(2,"0");
let view=chapters, current=0, selected=-1, follow=true;
function go(t){
  movie.currentTime=t;
  movie.play().catch(()=>{});
  follow=true;
  update(true);
}
function update(force=false){
  const time=movie.currentTime+.01;
  current=Math.max(0, chapters.findLastIndex(c=>c.start<=time));
  const line=Math.max(0,transcript.findLastIndex(c=>c.start<=time));
  const index=view===chapters?current:line;
  // Keep the spoken line readable when native video controls cover the captions.
  const copy=movie.currentTime>0 ? transcript[line].name : chapters[current].detail;
  if(!movie.error && byId("detail").textContent!==copy)byId("detail").textContent=copy;
  if(index===selected && !force)return;
  selected=index;
  const chapter=chapters[current];
  byId("section").textContent=chapter.group;
  byId("title").textContent=chapter.name;
  byId("position").textContent="Chapter "+(current+1)+" of "+chapters.length;
  byId("prev").disabled=current===0;
  byId("next").disabled=current===chapters.length-1;
  const old=list.querySelector(".current");
  if(old){old.classList.remove("current");old.removeAttribute("aria-current")}
  const active=byId("item"+index);
  if(active){
    active.classList.add("current");active.setAttribute("aria-current","true");
    if(!search.value && follow){
      const box=active.getBoundingClientRect(), parent=list.getBoundingClientRect();
      if(box.top<parent.top || box.bottom>parent.bottom)list.scrollTop+=box.top-parent.top-75;
    }
  }
}
function display(data, reset){
  view=data; const reading=view===transcript;
  byId("chapters").setAttribute("aria-pressed",!reading);
  byId("transcript").setAttribute("aria-pressed",reading);
  if(reset)search.value="";
  search.placeholder=reading?"Search the narration":"Find a chapter";
  const term=search.value.trim().toLowerCase();
  list.replaceChildren();
  let group="";
  view.forEach((row,i)=>{
    if(!(row.name+" "+row.group).toLowerCase().includes(term))return;
    if(group!==row.group){
      group=row.group;const h=document.createElement("h2");h.textContent=group;list.append(h);
    }
    const b=document.createElement("button"),t=document.createElement("time"),span=document.createElement("span");
    t.textContent=clock(row.start);span.textContent=row.name;b.id="item"+i;
    b.append(t,span);b.onclick=()=>go(row.start);list.append(b);
  });
  if(!list.childElementCount){const info=document.createElement("p");info.textContent="No matches. Try a different term.";list.append(info)}
  list.scrollTop=0;follow=true;update(true);
}
byId("prev").onclick=()=>go(chapters[current-1].start);
byId("next").onclick=()=>go(chapters[current+1].start);
byId("replay").onclick=()=>go(chapters[current].start);
byId("speed").onchange=e=>movie.playbackRate=Number(e.target.value);
byId("chapters").onclick=()=>display(chapters,true);
byId("transcript").onclick=()=>display(transcript,true);
search.oninput=()=>display(view,false);
for(const event of ["wheel","touchstart","keydown"])list.addEventListener(event,()=>{follow=false},{passive:true});
movie.ontimeupdate=()=>update();
movie.onseeked=()=>update(true);
movie.onerror=()=>{byId("detail").textContent="Keep this menu and MOVIE_FILENAME in the same folder."};
display(chapters,true);
</script>
</body>
</html>"""


def build():
    scenes = read_score()
    index, lines = [], []
    for scene in scenes:
        ch = scene['chapter']
        if scene['first']:
            index.append(dict(name=ch['name'], start=round(ch['start']/FPS, 4), group=ch['section'],
                              detail=' • '.join(s['title'] for s in scenes if s['chapter']==ch)))
        for cue in scene['cues']:
            lines.append(dict(name=cue['speech'].replace('P K Document','PK Document'),
                              start=round(cue['start']/FPS, 4), group=ch['name']))
    cover = sk.Surface(1920,1080)
    canvas = cover.getCanvas()
    opening(canvas,142)
    thumb = sk.Surface(1440,810)
    thumb.getCanvas().clear(sk.ColorSetRGB(37,20,41))
    thumb.getCanvas().drawImageRect(cover.makeImageSnapshot(),sk.Rect.MakeWH(1440,810),
                                    sk.SamplingOptions(sk.FilterMode.kLinear))
    poster = b64encode(bytes(thumb.makeImageSnapshot().encodeToData(sk.kJPEG,91))).decode()
    encode = lambda data: json.dumps(data, ensure_ascii=False, separators=(',',':')).replace('<', '\\u003c')
    output = (HTML.replace('MOVIE_FILENAME', BASENAME+'.mp4').replace('POSTER_DATA',poster)
              .replace('CHAPTER_DATA',encode(index)).replace('TRANSCRIPT_DATA',encode(lines)))
    (TMP/(BASENAME+'.html')).write_text(output,encoding='utf-8')
    print('Indexed',len(index),'chapters and',len(lines),'spoken cues')


if __name__=='__main__':
    build()
