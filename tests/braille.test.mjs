import test from 'node:test';import assert from 'node:assert/strict';import {BrailleBuffer,patterns,patternHelp,resolveBrailleAnswer,attachBraille} from '../public/assets/braille.js';

test('Periksa jawaban memasukkan titik terpilih satu kali dan menolak pola kosong atau tidak valid',()=>{
 const previous={document:globalThis.document,window:globalThis.window};
 class Element extends EventTarget {constructor(dot){super();this.dataset={dot};this.value='';}setAttribute(){} }
 const dots=[1,2,3,4,5,6].map(n=>new Element(String(n)));
 const elements=Object.fromEntries(['keyboard','output','status','insert','space','backspace','clear'].map(id=>['#braille-'+id,new Element()]));
 elements['#braille-keyboard'].querySelectorAll=()=>dots;
 globalThis.document={querySelector:id=>elements[id]};globalThis.window=new EventTarget();
 try {
  const keyboard=attachBraille(null);
  assert.equal(keyboard.answer(),'');
  dots[0].dispatchEvent(new Event('click'));
  assert.equal(keyboard.answer(),'a');
  assert.equal(elements['#braille-output'].value,'a');
  assert.equal(keyboard.answer(),'a');
  dots[5].dispatchEvent(new Event('click'));
  assert.equal(keyboard.answer(),null);
  assert.equal(keyboard.buffer.text,'a');
  keyboard.clear();assert.equal(keyboard.answer(),'');
 } finally {globalThis.document=previous.document;globalThis.window=previous.window;}
});

test('Jawaban Braille menerima huruf pilihan dan isi pilihan tanpa mengubah jawaban salah menjadi benar',()=>{
 const options=[{value:'A',label:'A. kursi'},{value:'B',label:'B. bola'}];
 for(const input of ['a',' A ','kursi','KURSI','A. kursi']) assert.equal(resolveBrailleAnswer(input,options),'A');
 assert.equal(resolveBrailleAnswer('bola',options),'B');
 assert.equal(resolveBrailleAnswer('meja',options),'meja');
 assert.equal(resolveBrailleAnswer('12',[]),'12');
 assert.equal(resolveBrailleAnswer('aku belajar',[]),'aku belajar');
 assert.equal(resolveBrailleAnswer('kursi',[...options,{value:'C',label:'C. kursi'}]),'kursi');
});
test('Semua huruf a-z dapat dimasukkan dengan pola standar',()=>{const b=new BrailleBuffer();for(const char of 'abcdefghijklmnopqrstuvwxyz'){b.accept(patterns[char].split('').map(Number));}assert.equal(b.text,'abcdefghijklmnopqrstuvwxyz');});
test('Angka memerlukan tanda angka dan bertahan sepanjang bilangan',()=>{const b=new BrailleBuffer();b.accept([3,4,5,6]);b.accept([1]);b.accept([1,2]);b.accept([2,4,5]);assert.equal(b.text,'120');b.space();b.accept([1]);assert.equal(b.text,'120 a');});
test('Tanda baca, koreksi dan pola tidak dikenal',()=>{const b=new BrailleBuffer();b.accept([1]);b.accept([2,5,6]);assert.equal(b.text,'a.');b.backspace();assert.equal(b.text,'a');assert.ok(b.accept([6]).error);b.clear();assert.equal(b.text,'');});
test('Petunjuk angka menggunakan a-j, termasuk nol',()=>{assert.equal(patternHelp('10'),'tanda angka: 3456; 1: 1; 0: 245');});
