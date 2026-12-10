'use strict';
const state = {
    user: null, csrf: '', pusher: null, channel: null, pusherSettings: null,
    roomId: null, room: null, quizId: null, generatedQuiz: [], aiTopic: '',
    difficulty: 'SEDANG', currentPage: 'pageAuth', currentQuestionId: null,
    lastQuestionId: null, answeredQuestionId: null, serverOffset: 0,
    interval: null, timerInterval: null, busyRoom: false, refreshPending: false,
    feedbackOpen: false, roomEndShown: false, lastRewardRoom: null, badges: [],
    currentHint: null, hiddenOptions: [], quizResult: [], apiBusy: false,
    qrStream: null, qrInterval: null, lastTimeoutCheck: 0, soundEnabled: true, musicEnabled: false
};
const $ = id => document.getElementById(id);
const esc = v => String(v ?? '').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const asNum = v => Number.isFinite(Number(v)) ? Number(v) : 0;
let toastTimer;
function toast(message, type='error') {
    const t = $('appToast');
    if (!t) return;
    t.textContent=message;
    t.style.borderColor=type==='ok'?'#10b981':'#f59e0b';
    t.classList.remove('hidden');
    clearTimeout(toastTimer);toastTimer=setTimeout(()=>t.classList.add('hidden'),5500);
}
async function api(action, payload={}) {
    let result, response;
    try {
        response=await fetch('/api.php?action='+encodeURIComponent(action),{
            method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':state.csrf},
            body:JSON.stringify(payload)
        });
        result=await response.json();
    } catch(e) {throw new Error('Tidak dapat terhubung ke server. Periksa koneksi dan instalasi PHP.');}
    if (!response.ok||result.ok===false) throw new Error(result.message||'Operasi gagal.');
    return result;
}
function navigateTo(pageId) {
    if(!state.user&&['pageAiQuiz','pageJoinRoom'].includes(pageId)){state.afterLoginPage=pageId;pageId='pageAuth';}
    document.body.dataset.page=pageId;
    document.querySelectorAll('main > section[id^="page"]').forEach(e=>e.classList.add('hidden'));
    const page=$(pageId);
    if(page){page.classList.remove('hidden');state.currentPage=pageId;}
    if(pageId==='pageLeaderboard')renderLeaderboard();
    if(pageId==='pageResult')renderResultOverview();
    if(pageId==='pageReward')renderRewardPage();
}
function showModal(id) { $(id)?.classList.remove('hidden'); if(id==='modalProfile')renderProfile(); }
function closeModal(id) {$(id)?.classList.add('hidden');if(id==='modalQrScanner')stopQrScanner();}
function setTopic(value){$('aiTopicInput').value=value;}
function clearTopicInput(){$('aiTopicInput').value='';}
function selectDifficulty(value){state.difficulty=value;['MUDAH','SEDANG','SULIT'].forEach(d=>{$('btnDiff'+d).className='diff-btn pixel-btn '+(d===value?'pixel-btn-yellow':'pixel-btn-dark')+' !py-3 flex flex-col items-center gap-1 border-2';});}
function updateVolume(v){$('volumeVal').textContent=v+'%';}
const soundEngine={
    ctx:null,
    click(){this.tone(440,.04);}, correct(){this.tone(660,.12);}, wrong(){this.tone(170,.2);},
    powerup(){this.tone(720,.12);}, win(){this.tone(880,.2);},tick(){},
    tone(freq,duration){if(!state.soundEnabled)return;try{if(!this.ctx)this.ctx=new(window.AudioContext||window.webkitAudioContext)();const o=this.ctx.createOscillator(),g=this.ctx.createGain();o.type='square';o.frequency.value=freq;g.gain.value=.025;o.connect(g);g.connect(this.ctx.destination);o.start();o.stop(this.ctx.currentTime+duration);}catch(e){}},
    toggleSound(){state.soundEnabled=!state.soundEnabled;$('iconSound').className=state.soundEnabled?'fas fa-volume-up text-emerald-400 text-sm':'fas fa-volume-mute text-slate-500 text-sm';$('settingSoundBtn').textContent=state.soundEnabled?'ON':'OFF';},
    toggleMusic(){state.musicEnabled=!state.musicEnabled;toast('Musik latar belum tersedia. Efek suara tetap bisa dipakai.','ok');$('settingMusicBtn').textContent='OFF';}
};
// Room progress is authoritative in MySQL. The browser only remembers which room
// the user last viewed; the backend checks membership before returning a room.
function activeRoomStorageKey(){return state.user?'edufight_active_room_v1_'+state.user.id:null;}
function rememberActiveRoom(roomId){const key=activeRoomStorageKey();if(key)localStorage.setItem(key,String(roomId));}
function forgetActiveRoom(){const key=activeRoomStorageKey();if(key)localStorage.removeItem(key);}
async function restoreActiveRoom(){
    if(!state.user)return;
    const key=activeRoomStorageKey();
    const preferred=Number(localStorage.getItem(key)||0);
    try{
        const result=await api('resume-room',{preferredRoomId:Number.isSafeInteger(preferred)&&preferred>0?preferred:0});
        if(result.room?.id){
            await connectRoom(result.room.id);
            toast('Room terakhir dipulihkan. Permainan berlanjut sesuai waktu server.','ok');
        } else {
            forgetActiveRoom();
        }
    } catch(e){
        // A temporary error must not destroy the last room hint.
        console.warn('Tidak dapat memulihkan room:',e);
        toast('Belum dapat memulihkan room. Periksa koneksi lalu refresh lagi.');
    }
}
async function bootstrap() {
    try {
        const res=await fetch('/api.php?action=me',{credentials:'same-origin',headers:{'Accept':'application/json'}});
        const body=await res.json();if(!res.ok||!body.ok)throw new Error(body.message||'Server belum siap');
        state.csrf=body.csrf;state.user=body.user;state.pusherSettings=body.pusher;
        $('userProfilePill').classList.toggle('hidden',!state.user);
        $('serverStatus').classList.remove('hidden');
        if(state.user){syncProfile();navigateTo('pageLanding');}
        else navigateTo('pageLanding');
        const code=new URLSearchParams(location.search).get('room');
        if(code){localStorage.setItem('edufight_pending_room',code);history.replaceState(null,'',location.pathname);}
        const pending=localStorage.getItem('edufight_pending_room');
        if(!state.user&&pending){state.afterLoginPage='pageJoinRoom';navigateTo('pageAuth');}
        if(state.user&&pending){localStorage.removeItem('edufight_pending_room');await joinWithCode(pending);}
        else if(state.user){await restoreActiveRoom();}
    } catch(e){navigateTo('pageAuth');toast(e.message);}
    const err=new URLSearchParams(location.search).get('auth_error');if(err){toast(err);history.replaceState(null,'',location.pathname);}
    $('authCode')?.addEventListener('keydown',e=>{if(e.key==='Enter')verifyOtp();});
    $('authEmail')?.addEventListener('keydown',e=>{if(e.key==='Enter')sendOtp();});
}
function syncProfile() {
    if(!state.user)return;
    const u=state.user;
    $('userHeaderName').textContent=u.name;
    $('userHeaderLevel').textContent='Lv.'+u.level;
    $('userHeaderAvatar').textContent=u.avatar;
    $('userHeaderXpBar').style.width=(u.levelXp/500*100)+'%';
    $('profileNameInput').value=u.name;
    $('profileLevel').textContent='Lv.'+u.level;
    $('profileTitle').textContent='Gelar: '+(u.level>=10?'Knowledge Hero':u.level>=5?'Quiz Warrior':'Pemula');
    $('profileTotalQuizzes').textContent=u.totalQuizzes;
    $('profileWins').textContent=u.wins;
    $('profileAccuracy').textContent=(u.totalAnswers?Math.round(u.correctAnswers/u.totalAnswers*100):0)+'%';
}
async function refreshUser(){try{const x=await fetch('/api.php?action=me',{credentials:'same-origin',headers:{'Accept':'application/json'}}).then(r=>r.json());if(x.ok){state.user=x.user;state.csrf=x.csrf;syncProfile();}}catch(e){}}
async function sendOtp(){
    const email=$('authEmail').value.trim();if(!email){toast('Masukkan email aktif.');return;}
    const btn=$('authSendBtn');btn.disabled=true;
    try{const r=await api('send-otp',{email});$('authEmailFields').classList.add('hidden');$('authVerifyFields').classList.remove('hidden');toast(r.message,'ok');}
    catch(e){toast(e.message);}finally{btn.disabled=false;}
}
function resetOtp(){$('authEmailFields').classList.remove('hidden');$('authVerifyFields').classList.add('hidden');$('authCode').value='';}
async function verifyOtp(){
    try{const r=await api('verify-otp',{email:$('authEmail').value.trim(),name:$('authName').value.trim(),code:$('authCode').value.trim()});state.user=r.user;state.csrf=r.csrf;$('userProfilePill').classList.remove('hidden');syncProfile();toast('Login berhasil!','ok');navigateTo(state.afterLoginPage||'pageLanding');state.afterLoginPage=null;const pending=localStorage.getItem('edufight_pending_room');if(pending){localStorage.removeItem('edufight_pending_room');await joinWithCode(pending);}else await restoreActiveRoom();}
    catch(e){toast(e.message);}
}
async function logoutEduFight(){
    try{await api('logout');disconnectRoom({forget:true});state.user=null;state.quizId=null;$('userProfilePill').classList.add('hidden');closeModal('modalProfile');navigateTo('pageAuth');resetOtp();const r=await fetch('/api.php?action=me').then(v=>v.json());state.csrf=r.csrf;toast('Berhasil logout.','ok');}
    catch(e){toast(e.message);}
}
async function updatePlayerName(value){
    try{const r=await api('profile',{name:value.trim()});state.user=r.user;syncProfile();toast('Nama diperbarui.','ok');}
    catch(e){toast(e.message);syncProfile();}
}
async function renderProfile(){
    syncProfile();
    try{const r=await api('badges');state.badges=r.badges;renderBadgesInModal();}catch(e){toast(e.message);}
}
function renderBadgesInModal(){
    $('modalBadgesList').innerHTML=(state.badges||[]).map(b=>`<div class="pixel-box-dark p-2.5 flex items-center gap-3 border ${b.unlocked?'border-yellow-400 bg-amber-950/30':'border-slate-800 opacity-50'}"><span class="text-3xl">${b.unlocked?esc(b.icon):'🔒'}</span><div><div class="font-pixel text-[10px] ${b.unlocked?'text-yellow-300':'text-slate-400'}">${esc(b.name)}</div><p class="text-[10px] text-slate-300 mt-1">${esc(b.description)}</p><p class="text-[9px] text-yellow-400 mt-1">+${b.xpReward} XP saat unlock</p></div></div>`).join('')||'<p>Belum ada badge.</p>';
}
let aiInProgress=false;
async function startAiQuizGeneration(){
    if(aiInProgress)return;
    const topic=$('aiTopicInput').value.trim();if(topic.length<3){toast('Topik minimal 3 karakter.');return;}
    aiInProgress=true;
    $('quizPreviewBox').classList.add('hidden');$('aiLoadingBox').classList.remove('hidden');
    $('aiLoadingStatus').textContent='Gemini menyusun dan memeriksa soal. Topik bebas didukung; jumlah soal banyak dapat memerlukan waktu lebih lama...';$('aiProgressBar').style.width='40%';
    try {
        const r=await api('generate',{topic,difficulty:state.difficulty,count:Number($('selectCount').value),type:$('selectType').value});
        state.aiTopic=topic;state.generatedQuiz=r.questions;state.quizId=r.quizId;
        $('aiProgressBar').style.width='100%';$('aiLoadingStatus').textContent='Selesai';
        $('aiLoadingBox').classList.add('hidden');renderQuizPreview();toast('Kuis baru berhasil dibuat.','ok');
    }catch(e){$('aiLoadingBox').classList.add('hidden');if(state.quizId&&state.generatedQuiz.length)$('quizPreviewBox').classList.remove('hidden');toast(e.message);}
    finally{aiInProgress=false;}
}
function renderQuizPreview(){
    $('quizPreviewBox').classList.remove('hidden');
    $('previewTopicTag').textContent=state.aiTopic.toUpperCase()+' ('+state.generatedQuiz.length+' SOAL)';
    $('previewQuestionsList').innerHTML=state.generatedQuiz.map((q,i)=>`<div class="bg-slate-950 p-2.5 rounded border border-slate-800 text-xs"><div class="font-bold text-yellow-300 mb-1">Soal ${i+1}: ${esc(q.question)}</div><div class="text-[11px] text-slate-400">Jawaban Benar: <span class="text-emerald-400 font-bold">${esc(q.options[q.correctIndex])}</span></div></div>`).join('');
}
async function createRoomFromQuiz(){
    if(!state.quizId){toast('Generate kuis terlebih dahulu.');return;}
    try{const r=await api('create-room',{quizId:state.quizId});await connectRoom(r.room.id);toast('Room berhasil dibuat. Bagikan kodenya!','ok');}
    catch(e){toast(e.message);}
}
function handlePinInput(current,next,prev){
    current.value=current.value.toUpperCase().replace(/[^A-Z0-9]/g,'').slice(0,1);
    if(current.value&&next)$(next).focus();
    if(!current.value&&prev&&window.event?.key==='Backspace')$(prev).focus();
}
async function submitJoinRoom(){const code=Array.from({length:6},(_,i)=>$('pin'+(i+1)).value).join('').toUpperCase();await joinWithCode(code);}
async function joinWithCode(code){
    try{const r=await api('join-room',{code});$('joinErrorMsg').classList.add('hidden');await connectRoom(r.room.id);}
    catch(e){$('joinErrorMsg').textContent=e.message;$('joinErrorMsg').classList.remove('hidden');toast(e.message);}
}
function disconnectRoom({forget=false}={}){
    if(forget)forgetActiveRoom();
    if(state.interval)clearInterval(state.interval);if(state.timerInterval)clearInterval(state.timerInterval);
    if(state.channel&&state.pusher){state.pusher.unsubscribe(state.channel.name);state.pusher.disconnect();}
    state.interval=null;state.timerInterval=null;state.channel=null;state.pusher=null;
    state.roomId=null;state.room=null;state.currentQuestionId=null;state.lastQuestionId=null;
    state.answeredQuestionId=null;state.feedbackOpen=false;state.roomEndShown=false;
    $('quizFeedbackOverlay')?.classList.add('hidden');
}
async function connectRoom(roomId){
    disconnectRoom();state.roomId=Number(roomId);
    rememberActiveRoom(state.roomId);
    if(state.pusherSettings?.enabled&&window.Pusher){
        try{
            state.pusher=new Pusher(state.pusherSettings.key,{cluster:state.pusherSettings.cluster,forceTLS:true,channelAuthorization:{endpoint:'/api.php?action=pusher-auth',transport:'ajax',headers:{'X-CSRF-TOKEN':state.csrf,'Accept':'application/json'}}});
            state.channel=state.pusher.subscribe('private-room.'+roomId);
            state.channel.bind('room-updated',()=>{refreshRoom();});
            state.channel.bind('pusher:subscription_error',()=>toast('Koneksi real-time tertunda, menggunakan sinkronisasi cadangan.'));
        }catch(e){console.warn('Pusher unavailable, using polling',e);}
    }
    await refreshRoom();
    state.interval=setInterval(refreshRoom,3000);state.timerInterval=setInterval(updateTimer,200);
}
async function refreshRoom(){
    if(!state.roomId||state.busyRoom){state.refreshPending=true;return;}
    state.busyRoom=true;
    try {
        const r=await api('room-state',{roomId:state.roomId});
        if(state.roomId!==r.room.id)return;
        state.serverOffset=Date.parse(r.room.serverTime)-Date.now();state.room=r.room;
        rememberActiveRoom(r.room.id);
        if(r.room.status==='lobby'){
            if(state.currentPage!=='pageLobby')navigateTo('pageLobby');renderLobbyPlayers();
        }else if(r.room.status==='playing'){
            if(state.currentPage!=='pageQuiz')navigateTo('pageQuiz');renderQuestion();
        }else if(r.room.status==='finished'){
            if(!state.roomEndShown){state.roomEndShown=true;await loadResultData();navigateTo('pageLeaderboard');toast('Permainan selesai!','ok');soundEngine.win();}
        }
    } catch(e){if(state.roomId)toast(e.message);}
    finally {state.busyRoom=false;if(state.refreshPending){state.refreshPending=false;setTimeout(refreshRoom,10);}}
}
function renderLobbyPlayers(){
    const room=state.room;if(!room)return;
    $('lobbyRoomCodeDisplay').textContent=room.code;
    $('lobbyPlayerCount').textContent=room.players.length;
    $('lobbyCountdown').textContent='MENUNGGU';
    $('lobbyHostStatusText').textContent=room.hostId===state.user.id?'Kamu adalah host. Mulai saat semua pemain siap.':'Menunggu host memulai permainan...';
    $('hostStartBtn').classList.toggle('hidden',room.hostId!==state.user.id);
    $('lobbyPlayerGrid').innerHTML=room.players.map(p=>`<div class="pixel-box-dark p-2.5 flex items-center gap-2 border ${p.id===state.user.id?'border-yellow-400 bg-amber-950/30':'border-indigo-800'}"><span class="text-xl">${esc(p.avatar)}</span><div class="min-w-0"><div class="font-bold text-xs truncate">${esc(p.name)} ${p.isHost?'👑':''}</div><div class="text-[9px] text-slate-400">Lv.${p.level}</div></div></div>`).join('');
}
function startLobbyCountdown(){/* Lobby remains open until host starts. */}
function renderQuestion(){
    const room=state.room,q=room?.question;if(!q)return;
    const me=room.players.find(p=>p.id===state.user.id);
    const changed=state.lastQuestionId!==q.id;
    if(changed){
        state.lastQuestionId=q.id;state.feedbackOpen=false;
        $('quizFeedbackOverlay').classList.add('hidden');$('quizHintDisplay').classList.add('hidden');
    }
    // Also recover power-ups for the active question from server-side state.
    state.currentHint=room.resumePowerups?.hint||null;
    state.hiddenOptions=Array.isArray(room.resumePowerups?.hiddenOptions)?room.resumePowerups.hiddenOptions:[];
    if(!state.currentHint)$('quizHintDisplay').classList.add('hidden');
    state.currentQuestionId=q.id;
    $('quizProgressText').textContent='SOAL '+(q.index+1)+' / '+q.total;
    $('quizQuestionText').textContent=q.question;
    $('quizCategoryBadge').textContent=room.topic.toUpperCase();
    $('quizOptionsGrid').querySelectorAll('button').forEach((btn,i)=>{
        const visible=i<q.options.length&&!state.hiddenOptions.includes(i);
        btn.classList.toggle('hidden',!visible);btn.classList.toggle('opacity-20',state.hiddenOptions.includes(i));
        btn.disabled=!visible||!!room.answer||!me||me.lives<=0;
        const text=$('optText'+i);if(text)text.textContent=q.options[i]||'';
    });
    for(let i=0;i<3;i++){};
    $('quizLivesContainer').innerHTML=Array.from({length:3},(_,i)=>`<i class="fas fa-heart ${me&&i<me.lives?'text-rose-500':'text-slate-700'}"></i>`).join('');
    ['5050','Hint','Time'].forEach((p,i)=>{
        const key=['5050','hint','time'][i];
        const btn=$('pwBtn'+p);btn.disabled=!!room.usedPowerups[key]||!!room.answer||me?.lives===0||(key==='time'&&room.hostId!==state.user.id);
    });
    if(state.currentHint){$('quizHintText').textContent=state.currentHint;$('quizHintDisplay').classList.remove('hidden');}
    if(room.answer&&!state.feedbackOpen&&state.answeredQuestionId!==q.id){
        state.answeredQuestionId=q.id;
        showAnswerFeedback(room.answer,q);
    }
    if(changed && me?.lives===0)toast('Nyawa habis. Kamu dapat menonton hingga hasil akhir.');
    updateTimer();
}
function updateTimer(){
    if(!state.room||state.room.status!=='playing'||!state.room.deadline)return;
    const remain=Math.max(0,Math.ceil((Date.parse(state.room.deadline)-Date.now()-state.serverOffset)/1000));
    $('quizTimerText').textContent=remain+'s';
    $('quizTimerProgressBar').style.width=Math.max(0,Math.min(100,(remain/15)*100))+'%';
    if(remain===0){
        $('quizOptionsGrid').querySelectorAll('button').forEach(b=>b.disabled=true);
        // Auto-advance runs in the API after the authoritative server deadline.
        if(!state.busyRoom && Date.now()-state.lastTimeoutCheck>1200){state.lastTimeoutCheck=Date.now();refreshRoom();}
    }
}
async function handleSelectAnswer(index){
    if(!state.room?.question||state.room.answer||state.apiBusy)return;
    state.apiBusy=true;
    try {
        const r=await api('submit-answer',{roomId:state.roomId,questionId:state.room.question.id,selectedIndex:index});
        soundEngine[r.answer.correct?'correct':'wrong']();
        const answer={selectedIndex:index,...r.answer};
        state.room.answer=answer;state.answeredQuestionId=state.room.question.id;
        renderQuestion();showAnswerFeedback(answer,state.room.question);
        refreshRoom();
    }catch(e){toast(e.message);refreshRoom();}
    finally{state.apiBusy=false;}
}
function showAnswerFeedback(answer,question){
    if(state.feedbackOpen)return;
    state.feedbackOpen=true;
    $('feedbackIcon').textContent=answer.correct?'🎉':'❌';
    $('feedbackTitle').textContent=answer.correct?'BENAR!':'SALAH!';
    $('feedbackTitle').className='font-pixel text-xl mb-1 '+(answer.correct?'text-emerald-400':'text-rose-400');
    $('feedbackSub').textContent=answer.correct?'+'+answer.points+' poin. Menunggu soal berikutnya...':'Jawaban salah. Menunggu soal berikutnya...';
    $('feedbackExplanation').textContent=answer.explanation+' Jawaban benar: '+(question.options[answer.correctIndex]??'-');
    $('quizFeedbackOverlay').classList.remove('hidden');
}
function closeFeedbackAndNext(){$('quizFeedbackOverlay').classList.add('hidden');state.feedbackOpen=false;state.answeredQuestionId=state.currentQuestionId;}
function handleTimeOut(){refreshRoom();}
async function usePowerUp(type){
    if(!state.roomId)return;
    try{const r=await api('powerup',{roomId:state.roomId,type});soundEngine.powerup();
        if(type==='5050')state.hiddenOptions=r.hiddenOptions||[];
        if(type==='hint')state.currentHint=r.hint||'Pelajari pertanyaannya.';
        if(type==='time')toast('Waktu semua pemain bertambah 10 detik.','ok');
        await refreshRoom();renderQuestion();
    }catch(e){toast(e.message);}
}
async function forceStartQuizGame(){
    if(!state.roomId)return;
    try{await api('start-room',{roomId:state.roomId});await refreshRoom();}
    catch(e){toast(e.message);}
}
async function copyRoomCode(){
    if(!state.room)return;try{await navigator.clipboard.writeText(state.room.code);toast('Kode room disalin: '+state.room.code,'ok');}
    catch(e){toast('Kode room: '+state.room.code,'ok');}
}
async function shareRoom(){
    if(!state.room)return;
    const url=location.origin+'/?room='+encodeURIComponent(state.room.code);
    try{await navigator.clipboard.writeText(url);toast('Link undangan room sudah disalin.','ok');}catch(e){toast('Bagikan link: '+url,'ok');}
}
async function loadResultData(){
    try{const result=await api('history',{roomId:state.roomId});state.quizResult=result.answers;}catch(e){state.quizResult=[];toast(e.message);}
    await refreshUser();
}
function renderLeaderboard(){
    const room=state.room;if(!room)return;
    const sorted=room.players;
    ['p1','p2','p3'].forEach((id,i)=>{const p=sorted[i];$(id+'Name').textContent=p?.name||'-';$(id+'Score').textContent=p?.score??'0';});
    $('lbListContainer').innerHTML=sorted.map((p,i)=>`<div class="pixel-box-dark p-2.5 flex justify-between items-center border ${p.id===state.user.id?'border-yellow-400':'border-indigo-900'}"><span class="text-xs">${['🥇','🥈','🥉'][i]||'#'+(i+1)} ${esc(p.avatar)} ${esc(p.name)} ${p.isHost?'👑':''}</span><span class="text-emerald-400 font-pixel text-[10px]">${p.score} PTS</span></div>`).join('');
}
function switchLeaderboardTab(tab){
    $('lbTabPeringkat').className='flex-1 py-2 font-pixel text-xs '+(tab==='peringkat'?'text-yellow-400 border-b-2 border-yellow-400':'text-slate-400');
    $('lbTabSkorSaya').className='flex-1 py-2 font-pixel text-xs '+(tab!=='peringkat'?'text-yellow-400 border-b-2 border-yellow-400':'text-slate-400');
    $('lbPodiumView').classList.toggle('hidden',tab!=='peringkat');
    $('lbListContainer').querySelectorAll('div').forEach(d=>d.classList.remove('hidden'));
    if(tab!=='peringkat'){
        $('lbListContainer').innerHTML=state.room.players.filter(p=>p.id===state.user.id).map(p=>`<div class="pixel-box-dark p-3 text-xs">${esc(p.name)} — ${p.score} poin · ${p.correct} benar · ${p.wrong} salah</div>`).join('');
    }else renderLeaderboard();
}
function renderResultOverview(){
    const room=state.room;if(!room)return;
    const rank=room.players.findIndex(p=>p.id===state.user.id);
    const me=room.players[rank];if(!me)return;
    $('resultUserRankBadge').textContent=['🥇 JUARA 1','🥈 JUARA 2','🥉 JUARA 3'][rank]||'RANK #'+(rank+1);
    $('resultUserScore').textContent=me.score;
    $('statCorrectCount').textContent=me.correct+' / '+room.total;
    $('statWrongCount').textContent=room.total-me.correct;
    $('statAccuracy').textContent=Math.round(me.correct/Math.max(1,room.total)*100)+'%';
    const times=state.quizResult.filter(a=>a.timeMs>0).map(a=>a.timeMs);
    const avg=times.reduce((a,b)=>a+b,0)/Math.max(times.length,1)/1000;
    $('statAvgTime').textContent=avg.toFixed(1)+'s';
    $('detailAnswersReviewList').innerHTML=state.quizResult.map((a,i)=>`<div class="p-3 rounded border ${a.correct?'border-emerald-700 bg-emerald-950/40':'border-rose-700 bg-rose-950/40'}"><p class="text-xs font-bold mb-1">${i+1}. ${esc(a.question)}</p><p class="text-xs">Jawabanmu: ${esc(a.userChoice)}</p>${!a.correct?`<p class="text-xs text-emerald-400">Jawaban benar: ${esc(a.correctChoice)}</p>`:''}<p class="text-[11px] text-indigo-300 mt-1">${esc(a.explanation)}</p></div>`).join('');
    triggerConfetti();
}
function renderRewardPage(){
    if(!state.room)return;
    const fresh=state.room.badges.filter(b=>b.new&&b.unlocked);
    const badge=fresh[0];
    $('rewardBadgeIcon').textContent=badge?.icon||'🎮';
    $('rewardBadgeName').textContent=badge?.name?.toUpperCase()||'TERUS BERMAIN!';
    $('rewardBadgeDesc').textContent=badge?.description||'Belum membuka badge baru pada permainan ini.';
    $('rewardBadgeXP').textContent=badge?'REWARD: +'+badge.xpReward+' XP':'MAIN LAGI UNTUK BADGE BARU';
    $('rewardXpText').textContent=state.user?.levelXp+' / 500 XP (Lv.'+state.user?.level+')';
    $('rewardXpBar').style.width=((state.user?.levelXp||0)/500*100)+'%';
}
function restartQuizFlow(){disconnectRoom({forget:true});state.quizId=null;state.generatedQuiz=[];state.lastQuestionId=null;state.answeredQuestionId=null;navigateTo('pageAiQuiz');$('quizPreviewBox').classList.add('hidden');}
function openQrScannerModal(){showModal('modalQrScanner');startQrScanner();}
function stopQrScanner(){if(state.qrInterval)clearInterval(state.qrInterval);state.qrInterval=null;state.qrStream?.getTracks().forEach(t=>t.stop());state.qrStream=null;}
async function startQrScanner(){
    if(!navigator.mediaDevices?.getUserMedia||!window.BarcodeDetector){$('qrStatusText').textContent='Browser ini tidak mendukung pemindai QR. Gunakan link undangan atau kode 6 karakter.';return;}
    try{
        state.qrStream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'},audio:false});
        const video=$('qrVideo');video.srcObject=state.qrStream;await video.play();
        const detector=new BarcodeDetector({formats:['qr_code']});
        $('qrStatusText').textContent='Arahkan kamera ke QR room...';
        state.qrInterval=setInterval(async()=>{
            if(video.readyState<2)return;
            try{const codes=await detector.detect(video);if(!codes.length)return;
                const content=codes[0].rawValue||'';
                let room=content;
                try{const u=new URL(content);if(u.origin!==location.origin)return;room=u.searchParams.get('room')||'';}catch(e){}
                if(!/^[A-Z0-9]{6}$/i.test(room))return;
                stopQrScanner();closeModal('modalQrScanner');await joinWithCode(room.toUpperCase());
            }catch(e){}
        },500);
    }catch(e){$('qrStatusText').textContent='Tidak dapat mengakses kamera. Periksa izin browser.';}
}
function simulateQrScanSuccess(){toast('Gunakan kamera QR sungguhan atau kode room.');}
function triggerConfetti(){
    const cv=$('confettiCanvas');if(!cv)return;const ctx=cv.getContext('2d');cv.width=innerWidth;cv.height=innerHeight;
    const colors=['#fbbf24','#34d399','#60a5fa','#f43f5e','#a855f7'];let list=Array.from({length:70},()=>({x:Math.random()*cv.width,y:-Math.random()*cv.height,v:2+Math.random()*5,c:colors[Math.floor(Math.random()*colors.length)]}));
    let i=0;function frame(){ctx.clearRect(0,0,cv.width,cv.height);list.forEach(p=>{p.y+=p.v;ctx.fillStyle=p.c;ctx.fillRect(p.x,p.y,6,6);});if(i++<200)requestAnimationFrame(frame);else ctx.clearRect(0,0,cv.width,cv.height);}frame();
}
window.addEventListener('DOMContentLoaded',bootstrap);
