import 'fake-indexeddb/auto';import test from 'node:test';import assert from 'node:assert/strict';import {enqueue,pending,remove,saveProfile,getProfile,clearDevice} from '../public/assets/offline-store.js';
test('Antrean menyimpan identitas, idempotent berdasarkan ID, dan dapat dihapus',async()=>{await clearDevice();await enqueue({id:'attempt-1',student_id:'student-a',answer:'A'});await enqueue({id:'attempt-1',student_id:'student-a',answer:'A'});await enqueue({id:'attempt-2',student_id:'student-b',answer:'B'});const rows=await pending();assert.equal(rows.length,2);assert.equal(rows.filter(a=>a.student_id==='student-a').length,1);await remove('attempt-1');assert.deepEqual((await pending()).map(a=>a.id),['attempt-2']);});
test('Profil tanpa nama hanya menyimpan konfigurasi dan dapat dibersihkan',async()=>{await saveProfile({student_id:'student-a',level:'SD',lesson_ids:['lesson-1']});assert.equal((await getProfile()).student_id,'student-a');await clearDevice();assert.equal(await getProfile(),undefined);assert.equal((await pending()).length,0);});

import {synchronize} from '../public/assets/attempts.js';
test('Sinkronisasi hanya mengirim jawaban milik akun aktif dan mempertahankan kegagalan',async()=>{
 await clearDevice();await enqueue({id:'a',student_id:'student-a'});await enqueue({id:'b',student_id:'student-b'});
 const originalFetch=globalThis.fetch;const originalNavigator=Object.getOwnPropertyDescriptor(globalThis,'navigator');
 Object.defineProperty(globalThis,'navigator',{value:{onLine:true},configurable:true});let calls=[];
 globalThis.fetch=async(url,options)=>url==='/api/sesi'?{ok:true,headers:{get:()=> 'application/json'},json:async()=>({student_id:'student-b',csrf:'test-csrf'})}:{ok:true,headers:{get:()=> 'application/json'},json:async()=>{calls.push(JSON.parse(options.body));return {saved:true};}};
 try{
  assert.equal(await synchronize('student-a'),0);assert.equal(await synchronize('student-b'),1);assert.deepEqual(calls.map(a=>a.id),['b']);assert.deepEqual((await pending()).map(a=>a.id),['a']);
  globalThis.fetch=async(url)=>url==='/api/sesi'?{ok:true,headers:{get:()=> 'application/json'},json:async()=>({student_id:'student-a',csrf:'test-csrf'})}:{ok:false,status:503};
  assert.equal(await synchronize('student-a'),0);assert.deepEqual((await pending()).map(a=>a.id),['a']);
 }
 finally{globalThis.fetch=originalFetch;if(originalNavigator)Object.defineProperty(globalThis,'navigator',originalNavigator);else delete globalThis.navigator;await clearDevice();}
});
