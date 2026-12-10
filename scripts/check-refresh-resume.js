'use strict';
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync(__dirname + '/../public/assets/edufight.js', 'utf8');
function fakeElement(){
  const classes = new Set();
  return {
    classList: {add:(x)=>classes.add(x),remove:(x)=>classes.delete(x),toggle:(x,force)=>{if(force===undefined? !classes.has(x):force) classes.add(x);else classes.delete(x);},contains:(x)=>classes.has(x)},
    style: {}, textContent:'',value:'',innerHTML:'',disabled:false,
    querySelectorAll(){return Array.from({length:4},fakeElement);},
    addEventListener(){},focus(){},
  };
}
async function runTest({room,stored,login=true}){
  const elements = new Map();
  const getEl = id=>{if(!elements.has(id))elements.set(id,fakeElement());return elements.get(id);};
  const storage = new Map(stored ? [['edufight_active_room_v1_7','42']] : []);
  const requests=[];
  const context = {
    console,URLSearchParams,Date,Math,JSON,Number,Array,String,
    window:{addEventListener(){}},
    document:{body:{dataset:{}},getElementById:getEl, querySelectorAll(){return[];}},
    localStorage:{getItem:(k)=>storage.get(k)||null,setItem:(k,v)=>storage.set(k,v),removeItem:(k)=>storage.delete(k)},
    location:{search:'',pathname:'/',origin:'https://edufight.awicode.com'},
    history:{replaceState(){}},
    navigator:{},
    setInterval(){return 1;}, clearInterval(){},setTimeout(){return 1;},clearTimeout(){},
    fetch:async (url,opts={})=>{
      const action = new URL(url,'https://edufight.awicode.com').searchParams.get('action');
      requests.push({action,opts});
      const response = action==='me' ? {ok:true,user:login?{id:7,name:'Test Player',level:1,levelXp:0,avatar:'🧙‍♂️',totalQuizzes:0,wins:0,totalAnswers:0,correctAnswers:0}:null,csrf:'test',pusher:{enabled:false}}
      : action==='resume-room' ? {ok:true,room:room?{id:room.id,status:room.status}:null}
      : action==='room-state' ? {ok:true,room} : {ok:false};
      return {ok:true,json:async()=>response};
    },
  };
  vm.createContext(context);
  vm.runInContext(source,context);
  await vm.runInContext('bootstrap()',context);
  return {page:vm.runInContext('state.currentPage',context),id:vm.runInContext('state.roomId',context),storage,requests,elements};
}
const now=new Date().toISOString();
const player = {id:7,name:'Test Player',avatar:'🧙‍♂️',level:1,score:255,lives:2,correct:2,wrong:1,isHost:true};
(async()=>{
  const game = {id:42,status:'playing',code:'ABCDE2',hostId:7,topic:'matematika tingkat sd',players:[player],total:5,
    question:{id:501,index:2,total:5,question:'2 + 2?',options:['2','3','4','5']},answer:null,deadline:new Date(Date.now()+15000).toISOString(),serverTime:now,
    usedPowerups:{'5050':true,hint:true,time:false},resumePowerups:{hint:'Tambah dua dan dua',hiddenOptions:[0,3]}};
  const resumed=await runTest({room:game,stored:true});
  assert.equal(resumed.page,'pageQuiz');
  assert.equal(resumed.id,42);
  assert.equal(resumed.elements.get('quizQuestionText').textContent,'2 + 2?');
  assert.equal(resumed.elements.get('quizHintText').textContent,'Tambah dua dan dua');
  assert.equal(resumed.elements.get('quizLivesContainer').innerHTML.includes('text-rose-500'),true);
  assert.equal(JSON.parse(resumed.requests.find(r=>r.action==='resume-room').opts.body).preferredRoomId,42);
  assert.equal(resumed.storage.get('edufight_active_room_v1_7'),'42');
  const elsewhere=await runTest({room:{...game,id:43,status:'lobby',question:null},stored:false});
  assert.equal(elsewhere.page,'pageLobby');
  assert.equal(elsewhere.storage.get('edufight_active_room_v1_7'),'43');
  const none=await runTest({room:null,stored:true});
  assert.equal(none.page,'pageLanding');
  assert.equal(none.storage.has('edufight_active_room_v1_7'),false);
  const guest=await runTest({room:null,stored:true,login:false});
  assert.equal(guest.page,'pageLanding');
  assert.equal(guest.requests.some(r=>r.action==='resume-room'),false);
  console.log('PASS: refresh restores game, lobby, power-ups, and removes stale room hint; guests are not resumed.');
})().catch(e=>{console.error(e);process.exit(1);});
