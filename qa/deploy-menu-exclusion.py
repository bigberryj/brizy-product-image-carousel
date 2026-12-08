#!/usr/bin/env python3
"""Hash-guarded two-file staging fix; no content/settings writes."""
import importlib.util,pathlib,hashlib,os,shlex,json,time
ROOT=pathlib.Path(__file__).resolve().parents[1]
s=importlib.util.spec_from_file_location('stage',pathlib.Path.home()/'projects/portare-menu-thumbnails/qa/staging.py')
if s is None or s.loader is None:
 raise RuntimeError('Staging transport unavailable')
m=importlib.util.module_from_spec(s);s.loader.exec_module(m)
BASE='/var/www/html/wp-content/plugins/brizy-product-image-carousel/'
FILES=['assets/js/frontend.js','brizy-product-image-carousel.php']
SNAP=r'''global $wpdb; $posts=$wpdb->get_results("SELECT ID,post_title,menu_order,post_status FROM {$wpdb->posts} WHERE post_type='nav_menu_item' ORDER BY ID",ARRAY_A);$meta=$wpdb->get_results("SELECT p.ID,m.meta_id,m.meta_key,m.meta_value FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE p.post_type='nav_menu_item' ORDER BY p.ID,m.meta_id",ARRAY_A);echo json_encode(array('items'=>count($posts),'hash'=>hash('sha256',serialize(array($posts,$meta)))));'''
def snapshot():return json.loads(m.remote(m.WP+' eval '+shlex.quote(SNAP)).decode())
if __name__=='__main__':
 m.guard(); before=snapshot();print('Menu snapshot before:',before)
 backup=pathlib.Path.home()/'.local/share/portare-backups/carousel-menu-exclusion'/str(time.time_ns());backup.mkdir(parents=True,mode=0o700)
 old={f:m.framed('cat '+BASE+f) for f in FILES}
 assert hashlib.sha256(old[FILES[0]]).hexdigest()=='99f398bbf963ac28090b1725731b4a348c9783833d42d8678aeeebb73521df7e','Installed JS changed; abort'
 assert b"Version: 1.0.10" in old[FILES[1]],'Installed version changed; abort'
 for f,data in old.items():
  p=backup/f;p.parent.mkdir(parents=True,exist_ok=True);p.write_bytes(data);os.chmod(p,0o600)
 print('Rollback files:',backup)
 # Recheck every target immediately before writing and verify upload hashes.
 for f in FILES:
  assert m.framed('cat '+BASE+f)==old[f],'Concurrent runtime edit; abort'
  data=(ROOT/f).read_bytes();temp='/tmp/bpic-menu-candidate-'+pathlib.Path(f).name
  m.remote('umask 077; cat > '+temp,data)
  assert hashlib.sha256(data).hexdigest() in m.remote('sha256sum '+temp).decode()
  if f.endswith('.php'):print(m.remote('php -l '+temp).decode().strip())
  m.remote('cp '+temp+' '+BASE+f+'; chown nobody:nogroup '+BASE+f+'; rm -f '+temp)
  assert m.framed('cat '+BASE+f)==data,'Installed mismatch: '+f
 after=snapshot();assert before==after,'Menu data changed; inspect before attributing or restoring'
 print('PASS exact menu posts, metadata and thumbnail selections unchanged:',after)
 print(m.remote(m.WP+' plugin get brizy-product-image-carousel --fields=name,status,version --format=json').decode())
 (backup/'preservation.json').write_text(json.dumps({'before':before,'after':after}))
 print('Verified installed hashes for',len(FILES),'files')
