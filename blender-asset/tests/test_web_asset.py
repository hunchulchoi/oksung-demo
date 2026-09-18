import hashlib,json,struct,unittest
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
class WebAsset(unittest.TestCase):
 def test_geometry_payload_unchanged(self):
  def read(name):
   b=(ROOT/name).read_bytes();n=struct.unpack_from('<I',b,12)[0]
   return json.loads(b[20:20+n]),b[28+n:]
  a,ab=read('backpack-enhanced.glb');b,bb=read('backpack-web.glb')
  for key in ['nodes','meshes','accessors','scenes']:self.assertEqual(a[key],b[key])
  image_views={i['bufferView'] for i in a['images']}
  self.assertEqual(len(a['bufferViews']),len(b['bufferViews']))
  for i,(av,bv) in enumerate(zip(a['bufferViews'],b['bufferViews'])):
   if i in image_views:continue
   ax=av.get('byteOffset',0);bx=bv.get('byteOffset',0)
   self.assertEqual(ab[ax:ax+av['byteLength']],bb[bx:bx+bv['byteLength']])
 def test_web_budget_and_embedded_materials(self):
  p=ROOT/'backpack-web.glb';self.assertLess(p.stat().st_size,2_000_000)
  b=p.read_bytes();n=struct.unpack_from('<I',b,12)[0];g=json.loads(b[20:20+n])
  self.assertEqual(len(g['images']),3)
  self.assertTrue(all('bufferView' in i for i in g['images']))
  self.assertFalse(g.get('extensionsRequired'))
  m=g['materials'][0];self.assertIn('normalTexture',m)
  self.assertIn('metallicRoughnessTexture',m['pbrMetallicRoughness'])
 def test_verified_geometry_and_master_preservation(self):
  r=json.loads((ROOT/'docs/web-validation.json').read_text())
  for name in ['backpack-web.glb','backpack-enhanced.glb','backpack-enhanced.blend']:
   self.assertEqual(hashlib.sha256((ROOT/name).read_bytes()).hexdigest(),r['sha256'][name])
  self.assertLess(r['max_geometry_delta'],1e-6)
  self.assertLess(r['max_bounds_delta'],1e-6)
  self.assertTrue(r['roundtrip_rendered'])
  self.assertTrue((ROOT/'renders/web.png').is_file())
if __name__=='__main__':unittest.main()
