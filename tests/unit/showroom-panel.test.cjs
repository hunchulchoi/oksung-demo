const test = require('node:test');
const assert = require('node:assert/strict');
const { selectProducts, productMarkup, inquiryLink } = require('../../wp-content/themes/oksung-child/assets/showroom-panel.js');
const products = [
 {code:'BK-1',name:'버클 25',categorySlug:'buckle-1',category:'버클',material:'POM',size:'25mm'},
 {code:'BK-2',name:'버클 38',categorySlug:'buckle-1',category:'버클',material:'PA',size:'38mm'},
 {code:'RG-1',name:'링',categorySlug:'ring-1',category:'링',material:'POM'}
];
test('selected category only; search includes code/material/size',()=>{
 assert.deepEqual(selectProducts(products,'buckle-1','pom').map(p=>p.code),['BK-1']);
 assert.equal(selectProducts(products,'buckle-1','38mm').length,1);
 assert.equal(selectProducts(products,'missing','').length,0);
 assert.equal(selectProducts(products,'all','').length,3);
});
test('inquiry preserves language, query and fragment with encoded exact product code',()=>{
 const url=new URL(inquiryLink('/en/inquiry/?lang=en#form','BK & 1'),'https://example.test');
 assert.equal(url.pathname,'/en/inquiry/'); assert.equal(url.searchParams.get('lang'),'en');
 assert.equal(url.searchParams.get('part'),'BK & 1'); assert.equal(url.hash,'#form');
});
test('product renders actual specs, detail and inquiry without injecting HTML or unsafe URLs',()=>{
 const html=productMarkup({...products[0],name:'<script>alert(1)</script>',url:'javascript:alert(1)',image:'javascript:alert(2)', specs:[{key:'크기',value:'25 < 38'}]},'/inquiry/',x=>x);
 assert.ok(html.includes('&lt;script&gt;')); assert.ok(!html.includes('<script>'));
 assert.ok(!html.includes('javascript:')); assert.ok(html.includes('25 &lt; 38'));
 assert.ok(html.includes('part=BK-1'));
});
test('panel resets search, paginates, and restores scroll lock and focus when closed',()=>{
 const {create}=require('../../wp-content/themes/oksung-child/assets/showroom-panel.js');
 const nodes={};const eventNode=()=>({value:'',style:{},children:[],hidden:false,addEventListener(k,f){this[k]=f},focus(){this.focused=true}});
 for(const id of ['#partsPanelTitle','#partsPanelCopy','#partsPanelSearch','#partsPanelList','#partsPanelCount','#partsPanelEmpty','#partsPanelMore','#closePartsPanel','.parts-panel-body'])nodes[id]=eventNode();
 const dialog={...eventNode(),querySelector:k=>nodes[k],showModal(){this.open=true},close(){this.open=false;this.closed()},addEventListener(k,f){this[k==='close'?'closed':k]=f}};
 const trigger={isConnected:true,focus(){this.focused=true}};
 global.document={body:{style:{overflow:'scroll'}},activeElement:trigger};
 const many=Array.from({length:30},(_,i)=>({...products[0],code:'BK-'+i,url:'/part/bk-'+i}));
 const t=(k,f,...args)=>args.reduce((s,a,i)=>s.replace('%'+(i+1)+'$d',a),f);
 const panel=create(dialog,{products:many,inquiryUrl:'/inquiry/',t});
 panel.open({category:'buckle-1',title:'버클'},trigger);
 assert.equal(dialog.open,true);assert.equal(document.body.style.overflow,'hidden');assert.equal(nodes['#partsPanelMore'].hidden,false);
 assert.equal((nodes['#partsPanelList'].innerHTML.match(/<li /g)||[]).length,24);
 nodes['#partsPanelMore'].click();assert.equal((nodes['#partsPanelList'].innerHTML.match(/<li /g)||[]).length,30);
 nodes['#partsPanelSearch'].value='no match';nodes['#partsPanelSearch'].input();assert.equal(nodes['#partsPanelEmpty'].hidden,false);
 let prevented=false;dialog.keydown({key:'Escape',preventDefault(){prevented=true}});assert.ok(prevented);assert.equal(dialog.open,false);assert.equal(document.body.style.overflow,'scroll');assert.ok(trigger.focused);
 panel.open({category:'buckle-1'},trigger);assert.equal(nodes['#partsPanelSearch'].value,'');assert.equal(nodes['#partsPanelEmpty'].hidden,true);
 delete global.document;
});
