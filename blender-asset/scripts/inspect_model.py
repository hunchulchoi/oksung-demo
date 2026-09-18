import bpy, json, bmesh
from pathlib import Path
from mathutils import Vector
ROOT = Path(__file__).resolve().parents[1]
for d in ['docs','renders']:(ROOT/d).mkdir(exist_ok=True)
bpy.ops.wm.read_factory_settings(use_empty=True)
bpy.ops.import_scene.gltf(filepath=str(ROOT/'backpack.glb'))
o=next(o for o in bpy.context.scene.objects if o.type=='MESH')
original_mesh=o.data
o.data=o.data.copy()
bm=bmesh.new();bm.from_mesh(o.data);bmesh.ops.remove_doubles(bm,verts=list(bm.verts),dist=1e-7);bm.to_mesh(o.data);bm.free()
pts=[o.matrix_world@v.co for v in o.data.vertices]
lo=Vector([min(p[i] for p in pts) for i in range(3)])
hi=Vector([max(p[i] for p in pts) for i in range(3)])
report={'bounds':[list(lo),list(hi)],'matrix':[list(r) for r in o.matrix_world], 'vertices':len(o.data.vertices),'polygons':len(o.data.polygons),'materials':[m.name for m in o.data.materials]}
# Connected components reveal which triangles belong to the body and hardware.
adj=[set() for _ in o.data.vertices]
for e in o.data.edges:
 a,b=e.vertices;adj[a].add(b);adj[b].add(a)
seen=set();comps=[]
for v in range(len(adj)):
 if v in seen:continue
 stack=[v];seen.add(v);ids=[]
 while stack:
  a=stack.pop();ids.append(a)
  for b in adj[a]-seen:seen.add(b);stack.append(b)
 vs=[pts[i] for i in ids];faces=[p for p in o.data.polygons if p.vertices[0] in set(ids)]
 comps.append({'vertices':len(ids),'faces':len(faces),'materials':sorted(set(p.material_index for p in faces)), 'bounds':[[min(p[i] for p in vs) for i in range(3)],[max(p[i] for p in vs) for i in range(3)]]})
report['components']=comps
(ROOT/'docs/original-structure.json').write_text(json.dumps(report,indent=2))
print('Welded components:',len(comps))
o.data=original_mesh
scene=bpy.context.scene;scene.render.engine='CYCLES';scene.cycles.samples=24
scene.render.resolution_x=900;scene.render.resolution_y=900;scene.render.resolution_percentage=100
scene.world=bpy.data.worlds.new('Studio');scene.world.use_nodes=True;scene.world.node_tree.nodes['Background'].inputs[0].default_value=(.15,.15,.15,1)
center=(lo+hi)/2;size=max(hi-lo)
def aim(obj):obj.rotation_euler=(center-obj.location).to_track_quat('-Z','Y').to_euler()
bpy.ops.object.camera_add(location=center+Vector((1.5,-2.8,1.0))*size);cam=bpy.context.object;aim(cam);cam.data.type='ORTHO';cam.data.ortho_scale=size*1.4;scene.camera=cam
for loc,power,span in [((-2,-3,4),400,3),((3,-1,2),225,2),((0,3,3),450,2)]:
 bpy.ops.object.light_add(type='AREA',location=center+Vector(loc)*size);l=bpy.context.object;l.data.energy=power*size*size;l.data.shape='DISK';l.data.size=span*size;aim(l)
scene.view_settings.view_transform='AgX'
scene.render.filepath=str(ROOT/'renders/before.png');bpy.ops.render.render(write_still=True)
bpy.ops.wm.save_as_mainfile(filepath='/tmp/backpack-inspect.blend')
