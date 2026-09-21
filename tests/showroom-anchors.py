"""Blender regression: configured markers remain within 5 mm of shipped GLB surface."""
import bpy,re
from pathlib import Path
from mathutils import Vector
from mathutils.bvhtree import BVHTree
root=Path(__file__).resolve().parents[1]
bpy.ops.wm.read_factory_settings(use_empty=True)
bpy.ops.import_scene.gltf(filepath=str(root/'wp-content/themes/oksung-child/assets/vendor/backpack-web.glb'))
vertices=[];faces=[]
for ob in bpy.context.scene.objects:
 if ob.type != 'MESH':continue
 offset=len(vertices);vertices.extend(ob.matrix_world@v.co for v in ob.data.vertices)
 faces.extend(tuple(offset+i for i in p.vertices) for p in ob.data.polygons)
bvh=BVHTree.FromPolygons(vertices,faces)
source=(root/'wp-content/themes/oksung-child/inc/fields.php').read_text()
rows=re.findall(r"'(handle|zipper|buckle|ring|hook|frame|strap)'\s*=>\s*\[\s*'position'\s*=>\s*'([^']+)'",source)
assert len(rows)==7
failures=[]
for name,position in rows:
 x,y,z=[float(v.rstrip('m')) for v in position.split()]
 distance=bvh.find_nearest(Vector((x,-z,y)))[3]
 print(name,round(distance,5))
 if distance>.005:failures.append(f'{name}: {distance:.3f}m from surface')
 if name=='buckle' and not(abs(x)<.06 and .01<y<.10 and z>.32):failures.append('buckle must target front hardware')
assert not failures, '; '.join(failures)
