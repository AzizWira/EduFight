'use strict';
// Decorative layers and local, synthesized chiptune audio. No external audio requests.
const fantasyStorage={get(key){try{return localStorage.getItem(key);}catch{return null;}},set(key,value){try{localStorage.setItem(key,value);}catch{}}};
function openBadges(){if(!state.user){navigateTo('pageAuth');toast('Masuk untuk melihat koleksi badge.','ok');return;}showModal('modalProfile');}
function initFantasy(){
    const fill=(id,count,render)=>{const el=document.getElementById(id);if(el)el.innerHTML=Array.from({length:count},(_,i)=>render(i)).join('');};
    // Deterministic placement keeps the scene stable through reloads.
    fill('worldStars',48,i=>`<i style="left:${(i*37+7)%100}%;top:${(i*19+3)%67}%;--duration:${2+i%5}s;--delay:-${i%9}s"></i>`);
    fill('worldFireflies',14,i=>`<i style="left:${(i*23+5)%100}%;top:${72+i%20}%;--duration:${4+i%5}s;--delay:-${i%7}s"></i>`);
    fill('worldGrass',42,i=>`<i style="left:${i*2.5}%;--height:${18+i*7%40}px;--duration:${2+i%3}s;--delay:-${i%5}s"></i>`);
    const engine=soundEngine;
    let settings={};try{settings=JSON.parse(fantasyStorage.get('edufight_audio_v2')||'{}')||{};}catch{}
    state.soundEnabled=settings.sound!==false;state.musicEnabled=false;
    engine.volume=Number.isFinite(settings.volume)?Math.max(0,Math.min(100,settings.volume)):80;
    engine.musicTimer=null;engine.musicStep=0;
    engine.ensureContext=function(){if(!this.ctx)this.ctx=new(window.AudioContext||window.webkitAudioContext)();if(this.ctx.state==='suspended')this.ctx.resume().catch(()=>{});return this.ctx;};
    engine.note=function(freq,duration,level=.035,type='square'){
        if(!this.volume)return;
        try{const ctx=this.ensureContext();const osc=ctx.createOscillator(),gain=ctx.createGain();
            osc.type=type;osc.frequency.value=freq;gain.gain.setValueAtTime(.0001,ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(Math.max(.0001,level*this.volume/100),ctx.currentTime+.015);
            gain.gain.exponentialRampToValueAtTime(.0001,ctx.currentTime+duration);
            osc.connect(gain);gain.connect(ctx.destination);osc.start();osc.stop(ctx.currentTime+duration+.02);
            osc.onended=()=>{osc.disconnect();gain.disconnect();};
        }catch{}
    };
    engine.tone=function(freq,duration){if(state.soundEnabled)this.note(freq,duration);};
    engine.save=function(){fantasyStorage.set('edufight_audio_v2',JSON.stringify({sound:state.soundEnabled,volume:this.volume}));};
    engine.sync=function(){
        document.getElementById('btnSoundToggle')?.setAttribute('aria-pressed',String(state.soundEnabled));
        document.getElementById('btnMusicToggle')?.setAttribute('aria-pressed',String(state.musicEnabled));
        const sound=document.getElementById('iconSound');if(sound)sound.style.opacity=state.soundEnabled?'1':'.4';
        const music=document.getElementById('btnMusicToggle');if(music)music.setAttribute('aria-label',state.musicEnabled?'Matikan musik latar':'Aktifkan musik latar');
        const a=document.getElementById('settingMusicBtn'),b=document.getElementById('settingSoundBtn');if(a)a.textContent=state.musicEnabled?'ON':'OFF';if(b)b.textContent=state.soundEnabled?'ON':'OFF';
        const slider=document.getElementById('masterVolume');if(slider){slider.value=this.volume;slider.style.setProperty('--volume',this.volume+'%');}
        const label=document.getElementById('volumeVal');if(label)label.textContent=this.volume+'%';
    };
    engine.toggleSound=function(){state.soundEnabled=!state.soundEnabled;this.save();this.sync();if(state.soundEnabled)this.click();};
    engine.stopMusic=function(){clearInterval(this.musicTimer);this.musicTimer=null;};
    engine.startMusic=function(){
        if(this.musicTimer||document.hidden||!state.musicEnabled)return;
        const melody=[523.25,659.25,783.99,659.25,587.33,698.46,880,698.46,659.25,783.99,1046.5,783.99,587.33,698.46,783.99,0];
        const tick=()=>{if(document.hidden)return;const i=this.musicStep++%melody.length;if(melody[i])this.note(melody[i],.24,.017,'triangle');if(i%4===0)this.note([130.81,146.83,164.81,146.83][Math.floor(i/4)],.7,.014,'triangle');};
        tick();this.musicTimer=setInterval(tick,310);
    };
    engine.toggleMusic=function(){
        if(!state.musicEnabled){try{this.ensureContext();}catch{toast('Browser ini belum mendukung audio.');return;}}
        state.musicEnabled=!state.musicEnabled;if(state.musicEnabled)this.startMusic();else this.stopMusic();this.sync();
    };
    window.updateVolume=function(value){engine.volume=Math.max(0,Math.min(100,Number(value)||0));engine.save();engine.sync();};
    engine.sync();
    document.addEventListener('visibilitychange',()=>{document.documentElement.dataset.motion=document.hidden?'paused':'running';if(document.hidden)engine.stopMusic();else engine.startMusic();});
    document.addEventListener('click',event=>{if(event.target.closest('button,.pixel-btn')&&!event.target.closest('#btnSoundToggle,#settingSoundBtn'))engine.click();});
    document.addEventListener('keydown',event=>{if(event.key==='Escape')document.querySelectorAll('[id^="modal"]:not(.hidden)').forEach(modal=>closeModal(modal.id));});
    document.querySelectorAll('[id^="modal"]').forEach(modal=>{modal.setAttribute('role','dialog');modal.setAttribute('aria-modal','true');const title=modal.querySelector('h3');if(title){title.id=title.id||modal.id+'Title';modal.setAttribute('aria-labelledby',title.id);}modal.addEventListener('click',event=>{if(event.target===modal)closeModal(modal.id);});});
}
window.addEventListener('DOMContentLoaded',initFantasy);
