const fs=require('node:fs'),path=require('node:path'),cp=require('node:child_process');
const migrated=process.env.RB_TEST_URL||'http://127.0.0.1:8086/',original=process.env.RB_BASELINE_URL||'http://127.0.0.1:8087/';
if(!process.env.RB_TEST_DB?.startsWith('ruang_baca_test'))throw Error('Disposable test environment required');
const sql=q=>cp.execFileSync(process.env.RB_MYSQL_BIN,['--host=127.0.0.1','--port='+ (process.env.RB_TEST_PORT||33316),'--user=root','--database='+process.env.RB_TEST_DB,'--batch','--skip-column-names','--execute',q],{encoding:'utf8',windowsHide:true}).trim();
class Client{
 constructor(base){this.base=base;this.cookies=new Map();}
 async req(url,opts={}){const start=performance.now();let r=await fetch(new URL(url,this.base),{...opts,redirect:'manual',headers:{Cookie:[...this.cookies].map(([k,v])=>k+'='+v).join('; '),...opts.headers}});for(let c of r.headers.getSetCookie()){let s=c.split(';')[0],i=s.indexOf('=');this.cookies.set(s.slice(0,i),s.slice(i+1));}const text=await r.text();let m=text.match(/name="csrf"\s+value="([a-f0-9]+)"/);if(m)this.csrf=m[1];return {text,status:r.status,ms:performance.now()-start,bytes:Buffer.byteLength(text)};}
 async login(email,password){await this.req('index.php?page=login');await this.req('index.php?page=login',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({csrf:this.csrf,action:'login',email,password})});if((await this.req('index.php?page=profil')).status!==200)throw Error('Baseline comparison requires authenticated '+email);}
}
function normalize(s){return s.replace(/href="http:\/\/127\.0\.0\.1:8086\/[^"]*#([^"]*)"/g,'href="#$1"').replace(/<base href="[^"]*">/g,'').replace(/(name="csrf"\s+value=")[^"]+/g,'$1TOKEN').replace(/(data-csrf=")[^"]+/g,'$1TOKEN').replace(/\s+/g,' ').trim();}
(async()=>{
 const results=[];
 const email=sql("SELECT email FROM pengguna WHERE email LIKE 'qc%@example.test' AND nama='QA Fixture' AND aktif=1 ORDER BY id DESC LIMIT 1");
 const book=sql("SELECT b.id FROM buku b JOIN buku_digital d ON d.buku_id=b.id WHERE b.judul LIKE 'qc%' ORDER BY b.id DESC LIMIT 1");
 for(const role of ['guest','member','admin']){
  const a=new Client(original),b=new Client(migrated);
  if(role!=='guest')for(const c of [a,b])await c.login(role==='admin'?'admin@perpustakaan.test':email,role==='admin'?'Admin123!':'Changed123!');
  const pages=role==='admin'?['dashboard','buku','kategori','eksemplar','anggota','peminjaman','digital','moderasi','profil']:role==='member'?['katalog','rak','peminjaman','profil','baca&buku='+book,'detail&buku='+book,'komunitas&buku='+book]:['katalog','login','daftar','detail&buku=3','komunitas&buku=3'];
  for(const page of pages){const x=await a.req('index.php?page='+page),y=await b.req('index.php?page='+page);const nx=normalize(x.text),ny=normalize(y.text);let first=-1;if(nx!==ny){for(let i=0;i<Math.max(nx.length,ny.length);i++)if(nx[i]!==ny[i]){first=i;break;}}
   results.push({role,page,originalStatus:x.status,migratedStatus:y.status,status:x.status===y.status&&nx===ny?'PASSED':'FAILED',originalBytes:x.bytes,migratedBytes:y.bytes,...(first<0?{}:{firstDifference:{original:nx.slice(Math.max(0,first-80),first+180),migrated:ny.slice(Math.max(0,first-80),first+180)}})});
  }
 }
 const timing={};for(const [name,base]of [['original',original],['migrated',migrated]]){let c=new Client(base),samples=[];await c.req('index.php?page=detail&buku=3');for(let i=0;i<15;i++)samples.push((await c.req('index.php?page=detail&buku=3')).ms);let ordered=[...samples].sort((a,b)=>a-b);timing[name]={samplesMs:samples.map(x=>+x.toFixed(2)),medianMs:+ordered[7].toFixed(2),p95Ms:+ordered[14].toFixed(2)};}
 const evidence={at:new Date().toISOString(),normalization:'Remove base element, mask CSRF values, collapse whitespace. This compares generated HTML, not browser pixels.',results,timing};
 fs.mkdirSync(path.join(__dirname,'../docs/evidence'),{recursive:true});fs.writeFileSync(path.join(__dirname,'../docs/evidence/baseline-comparison.json'),JSON.stringify(evidence,null,2));
 console.log(JSON.stringify({passed:results.filter(r=>r.status==='PASSED').length,failed:results.filter(r=>r.status==='FAILED'),timing},null,2));
 process.exitCode=results.some(r=>r.status==='FAILED')?1:0;
})();
