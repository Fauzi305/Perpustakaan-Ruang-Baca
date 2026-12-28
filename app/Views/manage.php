<?php
$table = ['buku'=>'buku','kategori'=>'kategori','eksemplar'=>'eksemplar','anggota'=>'pengguna'][$page];
$edit = max(0,(int)($_GET['edit'] ?? 0));
$item = $edit ? one('SELECT * FROM '.$table.' WHERE id=?'.($page==='anggota'?" AND peran='anggota'":''),[$edit]) : [];
if ($edit && !$item) { echo '<div class="alert error">Data tidak ditemukan.</div>'; $edit=0; $item=[]; }
$open = $edit || isset($_GET['baru']);
?>
<div class="section-heading"><div><h2><?= e($pages[$page]) ?></h2><p class="muted"><?php
echo ['buku'=>'Informasi judul buku. Daftarkan salinan fisik di menu Eksemplar.','kategori'=>'Kelompokkan buku agar lebih mudah ditemukan.','eksemplar'=>'Setiap salinan fisik memiliki kode inventaris yang berbeda.','anggota'=>'Buat akun anggota dan kelola status aksesnya.'][$page];
?></p></div></div>
<details class="panel form-panel" <?= $open?'open':'' ?>><summary><?= $edit?'Edit data #'.$edit:'+ Tambah '.($page==='anggota'?'anggota':$page) ?></summary>
<?php startForm($page.'_save',$page,$edit?:null); ?><div class="form-grid">
<?php if($page==='kategori'): ?>
<?php input('nama','Nama kategori',$item['nama']??'','text',true,100); input('deskripsi','Deskripsi (opsional)',$item['deskripsi']??'','text',false,2000); ?>
<?php elseif($page==='buku'): ?>
<?php input('judul','Judul buku',$item['judul']??'','text',true,255); input('penulis','Penulis',$item['penulis']??''); ?>
<label>Kategori<select name="kategori_id" required><option value="">Pilih kategori</option><?php foreach(all('SELECT id,nama FROM kategori ORDER BY nama') as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ($item['kategori_id']??0)==$c['id']?'selected':'' ?>><?= e($c['nama']) ?></option><?php endforeach ?></select></label>
<?php input('penerbit','Penerbit (opsional)',$item['penerbit']??'','text',false); input('tahun_terbit','Tahun terbit (opsional)',$item['tahun_terbit']??'','number',false,4); input('isbn','ISBN (opsional)',$item['isbn']??'','text',false,17); ?>
<label class="span-two">Deskripsi<textarea name="deskripsi" maxlength="5000" rows="3"><?= e($item['deskripsi']??'') ?></textarea></label>
<label>Sampul editorial<select name="sampul"><option value="">Otomatis berdasarkan koleksi</option><?php for($n=1;$n<=16;$n++): $filename='cover-'.str_pad((string)$n,2,'0',STR_PAD_LEFT).'.jpg'; ?><option value="<?= $filename ?>" <?= ($item['sampul']??'')===$filename?'selected':'' ?>>Artwork edisi <?= str_pad((string)$n,2,'0',STR_PAD_LEFT) ?></option><?php endfor ?></select></label>
<?php elseif($page==='eksemplar'): ?>
<label>Buku<select name="buku_id" required><option value="">Pilih judul buku</option><?php foreach(all('SELECT id,judul FROM buku ORDER BY judul') as $b): ?><option value="<?= (int)$b['id'] ?>" <?= ($item['buku_id']??0)==$b['id']?'selected':'' ?>><?= e($b['judul']) ?></option><?php endforeach ?></select></label>
<?php input('kode_inventaris','Kode inventaris',$item['kode_inventaris']??'','text',true,40); input('lokasi_rak','Lokasi rak (opsional)',$item['lokasi_rak']??'','text',false,50); ?>
<label>Kondisi<select name="kondisi"><?php foreach(['baik','rusak','hilang'] as $c): ?><option value="<?= $c ?>" <?= ($item['kondisi']??'baik')===$c?'selected':'' ?>><?= ucfirst($c) ?></option><?php endforeach ?></select></label>
<label class="checkbox"><input type="checkbox" name="aktif" value="1" <?= ($item['aktif']??1)?'checked':'' ?>> Eksemplar aktif</label>
<?php elseif($page==='anggota'): ?>
<?php input('nama','Nama lengkap',$item['nama']??'','text',true,100); input('email','Email',$item['email']??'','email',true,191); input('nomor_anggota','Nomor anggota',$item['nomor_anggota']??'','text',true,30); input('telepon','Telepon (opsional)',$item['telepon']??'','tel',false,25); input('alamat','Alamat (opsional)',$item['alamat']??'','text',false,1000); input('password',$edit?'Password baru (kosongkan jika tetap)':'Password (minimal 8 karakter)','','password',!$edit,72); ?>
<label class="checkbox"><input type="checkbox" name="aktif" value="1" <?= ($item['aktif']??1)?'checked':'' ?>> Anggota aktif</label>
<?php endif ?>
</div><div class="form-actions"><button class="primary">Simpan data</button><a class="button" href="index.php?page=<?= e($page) ?>">Batal</a></div></form></details>
<?php
$search = is_string($_GET['q']??null) ? substr(trim($_GET['q']),0,150) : '';
$term='%'.$search.'%';
if($page==='kategori') $rows=all('SELECT k.*, (SELECT COUNT(*) FROM buku b WHERE b.kategori_id=k.id) jumlah FROM kategori k WHERE k.nama LIKE ? ORDER BY k.nama',[$term]);
elseif($page==='buku') $rows=all('SELECT b.*,k.nama kategori FROM buku b JOIN kategori k ON k.id=b.kategori_id WHERE b.judul LIKE ? OR b.penulis LIKE ? ORDER BY b.judul',[$term,$term]);
elseif($page==='eksemplar') $rows=all('SELECT e.*,b.judul,EXISTS(SELECT 1 FROM peminjaman p WHERE p.eksemplar_id=e.id AND p.tanggal_kembali IS NULL) dipinjam FROM eksemplar e JOIN buku b ON b.id=e.buku_id WHERE b.judul LIKE ? OR e.kode_inventaris LIKE ? ORDER BY e.kode_inventaris',[$term,$term]);
else $rows=all("SELECT * FROM pengguna WHERE peran='anggota' AND (nama LIKE ? OR email LIKE ? OR nomor_anggota LIKE ?) ORDER BY nama",[$term,$term,$term]);
?>
<form method="get" class="filters"><input type="hidden" name="page" value="<?= e($page) ?>"><input name="q" aria-label="Cari data" value="<?= e($search) ?>" placeholder="Cari <?= e($page) ?>…"><button class="primary">Cari</button><a class="button" href="index.php?page=<?= e($page) ?>">Reset</a><span class="muted"><?= count($rows) ?> data</span></form>
<div class="panel table-wrap"><table><thead><tr>
<?php $columns=['kategori'=>['Kategori','Deskripsi','Jumlah buku'],'buku'=>['Judul / Penulis','Kategori','Penerbit','Tahun'],'eksemplar'=>['Kode inventaris','Buku','Rak','Kondisi','Status'],'anggota'=>['Nama / Nomor','Email','Telepon','Status']][$page]; foreach($columns as $c): ?><th><?= e($c) ?></th><?php endforeach ?><th>Tindakan</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr>
<?php if($page==='kategori'): ?><td><strong><?= e($r['nama']) ?></strong></td><td><?= e($r['deskripsi']?:'—') ?></td><td><?= (int)$r['jumlah'] ?></td>
<?php elseif($page==='buku'): ?><td><strong><?= e($r['judul']) ?></strong><small><?= e($r['penulis']) ?></small></td><td><?= e($r['kategori']) ?></td><td><?= e($r['penerbit']?:'—') ?></td><td><?= e($r['tahun_terbit']?:'—') ?></td>
<?php elseif($page==='eksemplar'): ?><td><strong><?= e($r['kode_inventaris']) ?></strong></td><td><?= e($r['judul']) ?></td><td><?= e($r['lokasi_rak']?:'—') ?></td><td><?= e(ucfirst($r['kondisi'])) ?></td><td><span class="badge <?= !$r['aktif']||$r['kondisi']!=='baik'?'gray':($r['dipinjam']?'red':'green') ?>"><?= !$r['aktif']?'Nonaktif':($r['dipinjam']?'Dipinjam':($r['kondisi']==='baik'?'Tersedia':'Tidak tersedia')) ?></span></td>
<?php else: ?><td><strong><?= e($r['nama']) ?></strong><small><?= e($r['nomor_anggota']) ?></small></td><td><?= e($r['email']) ?></td><td><?= e($r['telepon']?:'—') ?></td><td><span class="badge <?= $r['aktif']?'green':'gray' ?>"><?= $r['aktif']?'Aktif':'Nonaktif' ?></span></td><?php endif ?>
<td><div class="row-actions"><a class="button small" href="index.php?page=<?= e($page) ?>&amp;edit=<?= (int)$r['id'] ?>">Edit</a><?php if($page!=='anggota'): ?><?php startForm('delete',$page,$r['id']); ?><input type="hidden" name="type" value="<?= e($page) ?>"><button class="button small danger" data-confirm="Hapus data ini? Data yang masih digunakan atau memiliki riwayat tidak bisa dihapus.">Hapus</button></form><?php endif ?></div></td></tr><?php endforeach ?>
<?php if(!$rows): ?><tr><td colspan="<?= count($columns)+1 ?>" class="empty">Belum ada data yang cocok.</td></tr><?php endif ?></tbody></table></div>
<p class="muted helper"><?= $page==='anggota'?'Untuk menonaktifkan anggota, klik Edit lalu hapus centang Anggota aktif. Riwayat tetap tersimpan.':'Data yang masih terhubung tidak dapat dihapus. Eksemplar dengan riwayat dapat dinonaktifkan melalui Edit.' ?></p>
