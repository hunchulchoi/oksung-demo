"""Deliverable contract; run with Python's unittest (no third-party dependencies)."""
import hashlib,json,struct,unittest
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
def glb(path):
 b=path.read_bytes(); magic,version,total=struct.unpack_from('<III',b)
 assert magic==0x46546c67 and version==2 and total==len(b)
 n=struct.unpack_from('<I',b,12)[0]
 return json.loads(b[20:20+n])
class Artifacts(unittest.TestCase):
 def test_original_untouched(self):
  self.assertEqual(hashlib.sha256((ROOT/'backpack.glb').read_bytes()).hexdigest(),'404af15a4bc0a955d9d8133d16de7a4b900663f3a11f5364624ab8e7e9b6f68a')
 def test_deliverables(self):
  for p in ['backpack-enhanced.blend','backpack-enhanced.glb','renders/before.png','renders/after.png','renders/roundtrip.png','renders/comparison.png','scripts/enhance_backpack.py']:
   self.assertTrue((ROOT/p).is_file(),p)
 def test_embedded_pbr(self):
  g=glb(ROOT/'backpack-enhanced.glb')
  self.assertGreaterEqual(len(g['images']),3)
  for im in g['images']:self.assertIn('bufferView',im)
  for m in g['materials']:
   self.assertIn('baseColorTexture',m['pbrMetallicRoughness'])
   self.assertIn('metallicRoughnessTexture',m['pbrMetallicRoughness'])
   self.assertIn('normalTexture',m)
  self.assertFalse(g.get('cameras'))
 def test_geometry_contract(self):
  r=json.loads((ROOT/'docs/validation.json').read_text())
  self.assertLess(r['max_bounds_delta'],0.001)
  self.assertLess(r['protected_geometry_max_delta'],0.00001)
  # Float32 TRS roundtrip: validate physical invariants rather than scale-100 matrix entries.
  self.assertLess(r['origin_delta'],1e-6)
  self.assertLess(r['rotation_delta_radians'],1e-6)
  self.assertLess(r['relative_scale_delta'],1e-6)
  self.assertEqual(r['enhanced_sha256'],hashlib.sha256((ROOT/'backpack-enhanced.glb').read_bytes()).hexdigest())
  self.assertTrue(r['roundtrip_rendered'])
  self.assertTrue(r['blend_reopened'])
  self.assertEqual(r['packed_texture_count'],3)
  self.assertLess(r['roundtrip_render_mean_pixel_delta'],0.01)
  self.assertGreater(r['seam_segments'],20)
if __name__=='__main__':unittest.main()
