const test=require('node:test'), assert=require('node:assert/strict'), vm=require('node:vm'), fs=require('node:fs');
function setup(fallback=false){
 const opened=[],intervals=[];
 function element(dataset={}) {const attrs={};return {dataset,attrs,style:{},textContent:'',classList:{toggle(){}},setAttribute(k,v){attrs[k]=v},removeAttribute(k){delete attrs[k]},addEventListener(k,fn){this[k]=fn}};}
 const a=element({slot:'hotspot-buckle',category:'buckle-1',title:'버클',count:'2'});
 const b=element({slot:'hotspot-ring',category:'buckle-1',title:'버클',count:'2'});
 const els={'#partsPanel':element(),'#hotspotTitle':element(),'#hotspotCopy':element(),'#findProducts':element(),'#browseAll':element(),'#hotspotDetail':element()};
 const fb=element({slot:'hotspot-buckle',category:'buckle-1',title:'버클'});fb.href='/part/buckle/';
 if(fallback){els['#modelMount']=element();els['#bag-model-template']=element();}
 const document={body:{style:{}},hidden:false,addEventListener(k,fn){if(k==='DOMContentLoaded')this.ready=fn},getElementById(){return {textContent:JSON.stringify({categories:[{id:'buckle-1',label:'버클',count:2}],products:[]})}},querySelector(s){return els[s]||null},querySelectorAll(s){return s==='#hotspotList .hotspot-item'?[a,b]:s==='.oksung-bag-map .oksung-hotspot'?[fb]:[]}};
 const window={matchMedia:()=>({matches:false}),location:{search:'',href:'/'},addEventListener(){},OksungPartsPanel:{create:()=>({open:(...args)=>opened.push(args)})}};
 vm.runInNewContext(fs.readFileSync('wp-content/themes/oksung-child/assets/showroom.js','utf8'),{document,window,URL,URLSearchParams,console,setInterval:fn=>intervals.push(fn),setTimeout(){}});
 document.ready();return {a,b,fb,opened,intervals,window,els};
}
test('list selects and opens products even when 3D is unavailable, uniquely by slot',()=>{
 const s=setup();s.a.click();assert.equal(s.opened.length,1);assert.equal(s.opened[0][0].category,'buckle-1');
 assert.equal(s.a.attrs['aria-pressed'],'true');assert.equal(s.b.attrs['aria-pressed'],'false');assert.equal(s.window.location.href,'/');
});
test('automatic selection never interrupts reading; related products opens panel',()=>{
 const s=setup();assert.equal(s.intervals.length,0);s.a.click();s.els['#findProducts'].onclick();assert.equal(s.opened.length,2);
});

test('2D hotspot opens the same category panel without navigating away',()=>{
 const s=setup(true);let prevented=false;s.fb.onclick({preventDefault(){prevented=true}});
 assert.ok(prevented);assert.equal(s.opened[0][0].category,'buckle-1');assert.equal(s.window.location.href,'/');
});
