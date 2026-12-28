const {parseHTML}=require('linkedom');
const vm=require('vm'),fs=require('fs'),assert=require('assert/strict');
const base=require('path').resolve(__dirname,'../..')+'/';
const reader=fs.readFileSync(base+'public/assets/js/book-reader-3d.js','utf8');
const ctx2d={fillRect(){}};
(async()=>{
 // Exercise the actual 2D fallback with deterministic PDF/API substitutes.
 const {window}=parseHTML('<section id="rb-reader" data-book-id="1" data-title="Test Book" data-pdf="file_pdf.php?buku=1" data-api="reader_api.php?buku=1" data-start="1" data-csrf="test"></section>');
 window.HTMLCanvasElement.prototype.getContext=()=>ctx2d;
 const root=window.document.getElementById('rb-reader'),requests=[];
 let destroyed=false;
 const pdf={numPages:9,getPage:async n=>({getViewport:({scale})=>({width:595*scale,height:842*scale}),render:()=>({promise:Promise.resolve(),cancel(){}}),cleanup(){}}),destroy:async()=>{destroyed=true;}};
 window.pdfjsLib={GlobalWorkerOptions:{},getDocument:()=>({promise:Promise.resolve(pdf)})};
 const sandbox={window,document:window.document,console,location:{reload(){}},fetch:async(url,options)=>{requests.push(options);return{ok:true,json:async()=>options.method==='GET'?{ok:true,page:3,bookmarks:[3]}:{ok:true}};}};
 vm.createContext(sandbox);vm.runInContext(reader.slice(reader.indexOf('async function initializeReader')),sandbox);
 await sandbox.initializeFlatReader(root,pdf);
 assert.equal(root.querySelector('[data-page]').value,'3');
 await root.querySelector('[data-next]').onclick();assert.equal(root.querySelector('[data-page]').value,'4');
 assert.equal(JSON.parse(requests.at(-1).body).page,4);
 await root.querySelector('[data-mark]').onclick();assert.equal(JSON.parse(requests.at(-1).body).marked,true);
 root.querySelector('[data-page]').value='10000';await root.querySelector('[data-page]').onchange();assert.equal(root.querySelector('[data-page]').value,'9');
 assert.equal(root.querySelector('[data-next]').disabled,true);
 root._readerCleanup();assert.equal(destroyed,true);
 console.log('PASS: 2D fallback, restored progress, navigation bounds, save, bookmark, cleanup');
 // Stress actual texture cache: 200 pages traversed on desktop and mobile.
 const getTexture=reader.slice(reader.indexOf('  async function getTexture('),reader.indexOf('  // ========================================\n  // PHYSICAL BOOK BODY'));
 const trim=reader.slice(reader.indexOf('  function trimTextures()'),reader.indexOf('  async function showSpread()'));
 for(const width of [390,1440]){
  let disposedCount=0;
  const context={window:{innerWidth:width},THREE:{CanvasTexture:class{constructor(c){this.image=c}dispose(){disposedCount++}},SRGBColorSpace:1},document:{createElement:()=>({width:0,height:0,getContext:()=>ctx2d})},pdf:{numPages:200,getPage:pdf.getPage},renderer:{capabilities:{getMaxAnisotropy:()=>4}},console};
  vm.createContext(context);
  vm.runInContext('const textures=new Map(),pendingTextures=new Map();let disposed=false,turningGroup=null,current=1;function spreadStart(p){return p%2===0?p-1:p;}'+getTexture+trim+'\nasync function stress(){for(current=1;current<=199;current+=2){await getTexture(current);await getTexture(current+1);trimTextures();if(!textures.has(current)||!textures.has(current+1))throw Error("Visible page evicted");if(textures.size>(window.innerWidth<768?4:8))throw Error("Cache exceeded");}return textures.size;}',context);
  const size=await context.stress();assert.ok(size<=(width<768?4:8));assert.ok(disposedCount>=192);
 }
 console.log('PASS: cache bounded over 200 pages at mobile and desktop widths');
 // Actual preview event handler: live synopsis, demo page, then restore cover.
 const preview=parseHTML('<section class="rb-book-detail"><h1>Title</h1><img data-book-main-image src="cover.jpg"><div><img data-book-reflection src="cover.jpg"></div><div data-book-object></div><div data-preview-page="synopsis" hidden></div><div data-preview-page="contents" hidden></div><button data-rb-preview="cover"></button><button data-rb-preview="synopsis"></button><button data-rb-preview="contents" data-image="01-contents.png"></button></section>');
 const previewContext={document:preview.document};vm.createContext(previewContext);vm.runInContext(fs.readFileSync(base+'public/assets/js/book-detail-v2.js','utf8'),previewContext);
 const buttons=preview.document.querySelectorAll('button'),image=preview.document.querySelector('[data-book-main-image]');buttons[1].click();assert.equal(image.hidden,true);assert.equal(preview.document.querySelector('[data-preview-page="synopsis"]').hidden,false);
 buttons[2].click();assert.equal(image.hidden,false);assert.equal(image.src,'01-contents.png');buttons[0].click();assert.equal(image.src,'cover.jpg');
 console.log('PASS: per-book live preview and demo/cover switching');
 // Render scheduling: execute actual reader scheduler functions.
 const scheduling=reader.slice(reader.indexOf('  function invalidate()'),reader.indexOf('  const onVisibility'));
 const animation=reader.slice(reader.indexOf('  function animate()'),reader.indexOf('  animate();',reader.indexOf('  function animate()')));
 const queue=[],state={document:{hidden:false},requestAnimationFrame:fn=>{queue.push(fn);return queue.length;},renderer:{render(){state.draws++;}},scene:{},camera:{},draws:0};vm.createContext(state);vm.runInContext('let disposed=false,dirty=false,animationFrame=null;'+scheduling+animation,state);
 state.invalidate();state.invalidate();assert.equal(queue.length,1);queue.shift()();assert.equal(state.draws,1);assert.equal(queue.length,0);state.document.hidden=true;state.invalidate();assert.equal(queue.length,0);state.document.hidden=false;state.invalidate();queue.shift()();assert.equal(state.draws,2);
 console.log('PASS: idle rendering stops; duplicate/hidden invalidations do not schedule extra frames');
})().catch(e=>{console.error(e);process.exitCode=1;});
