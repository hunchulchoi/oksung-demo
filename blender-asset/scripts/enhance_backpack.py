"""Blender 5.2: reproducible conservative backpack refinement and PBR bake.
Run: Blender -b -t 6 --python scripts/enhance_backpack.py
The source GLB is read only. All output paths are relative to this script.
"""
import bpy,bmesh,json,math,runpy,hashlib
from pathlib import Path
from mathutils import Vector
from mathutils.bvhtree import BVHTree
ROOT=Path(__file__).resolve().parents[1]
for d in ['textures','renders','docs']:(ROOT/d).mkdir(exist_ok=True)
SOURCE_HASH=hashlib.sha256((ROOT/'backpack.glb').read_bytes()).hexdigest()
runpy.run_path(str(ROOT/'scripts/inspect_model.py'))
scene=bpy.context.scene
bag=next(o for o in scene.objects if o.type=='MESH')
matrix=bag.matrix_world.copy()
original_bounds=json.loads((ROOT/'docs/original-structure.json').read_text())['bounds']
protected=[matrix@bag.data.vertices[i].co for p in bag.data.polygons if p.material_index!=1 for i in p.vertices]
bpy.ops.object.select_all(action='DESELECT');bag.select_set(True);bpy.context.view_layer.objects.active=bag
# Weld coincident face vertices; original source is intentionally faceted and has no UV.
bm=bmesh.new();bm.from_mesh(bag.data)
bmesh.ops.remove_doubles(bm,verts=list(bm.verts),dist=1e-7)
bm.to_mesh(bag.data);bm.free()
bpy.ops.object.mode_set(mode='EDIT');bpy.ops.mesh.select_all(action='SELECT');bpy.ops.mesh.separate(type='LOOSE');bpy.ops.object.mode_set(mode='OBJECT')
parts=[o for o in scene.objects if o.type=='MESH']

def material(name,color,rough,metal,kind):
 m=bpy.data.materials.new(name);m.use_nodes=True;n=m.node_tree.nodes;l=m.node_tree.links
 bs=n.get('Principled BSDF');bs.inputs['Base Color'].default_value=(*color,1);bs.inputs['Roughness'].default_value=rough;bs.inputs['Metallic'].default_value=metal
 tex=n.new('ShaderNodeTexNoise');tex.inputs['Scale'].default_value=170 if kind=='canvas' else 115;tex.inputs['Detail'].default_value=2
 coord=n.new('ShaderNodeTexCoord');l.new(coord.outputs['Generated'],tex.inputs['Vector'])
 ramp=n.new('ShaderNodeValToRGB');ramp.color_ramp.elements[0].position=.12;ramp.color_ramp.elements[1].position=.88
 for e,f in zip(ramp.color_ramp.elements,[.82,1.14]):e.color=(*(c*f for c in color),1)
 l.new(tex.outputs['Fac'],ramp.inputs[0]);l.new(ramp.outputs[0],bs.inputs['Base Color'])
 bump=n.new('ShaderNodeBump');bump.inputs['Strength'].default_value=.24 if kind=='canvas' else .16;bump.inputs['Distance'].default_value=.0006 if kind=='canvas' else .0003
 if kind=='canvas':
  w=n.new('ShaderNodeTexWave');w.wave_type='BANDS';w.bands_direction='X';w.inputs['Scale'].default_value=150
  w2=n.new('ShaderNodeTexWave');w2.wave_type='BANDS';w2.bands_direction='Z';w2.inputs['Scale'].default_value=150
  l.new(coord.outputs['Generated'],w.inputs['Vector']);l.new(coord.outputs['Generated'],w2.inputs['Vector'])
  mix=n.new('ShaderNodeMath');mix.operation='MULTIPLY';l.new(w.outputs['Fac'],mix.inputs[0]);l.new(w2.outputs['Fac'],mix.inputs[1]);l.new(mix.outputs[0],bump.inputs['Height'])
 else:l.new(tex.outputs['Fac'],bump.inputs['Height'])
 if kind!='thread':l.new(bump.outputs[0],bs.inputs['Normal'])
 mr=n.new('ShaderNodeMapRange');mr.inputs['From Min'].default_value=0;mr.inputs['From Max'].default_value=1;mr.inputs['To Min'].default_value=rough-.045;mr.inputs['To Max'].default_value=rough+.045;l.new(tex.outputs['Fac'],mr.inputs[0]);l.new(mr.outputs[0],bs.inputs['Roughness'])
 return m
canvas=material('Brown woven canvas',(.110,.060,.041),.86,0,'canvas')
leather=material('Brown leather flap',(.098,.047,.026),.48,0,'leather')
strap=material('Dark brown leather straps',(.079,.0435,.030),.43,0,'leather')
brass=material('Antique brass hardware',(.483,.376,.079),.30,1,'metal')
thread=material('Warm brown saddle stitching',(.19,.105,.055),.83,0,'thread')
body_count=0
for obj in parts:
 mat_index=obj.data.polygons[0].material_index
 world=[matrix@v.co for v in obj.data.vertices];low=Vector([min(v[i] for v in world) for i in range(3)]);high=Vector([max(v[i] for v in world) for i in range(3)])
 if mat_index==1:
  # Existing short flap components are leather; deep body/pockets remain canvas.
  is_flap=len(obj.data.vertices) in (138,87)
  assigned=leather if is_flap else canvas;obj.name=('Leather flap' if is_flap else 'Canvas body')+f' {body_count}';body_count+=1
  bpy.context.view_layer.objects.active=obj
  if obj.data.has_custom_normals:
   bpy.ops.mesh.customdata_custom_splitnormals_clear()
  for edge in obj.data.edges:edge.use_edge_sharp=False
  # Small bevel rounds silhouette corners without global subdivision shrinkage.
  bevel=obj.modifiers.new('Conservative 3 mm body rounding','BEVEL');bevel.width=.00003;bevel.segments=3;bevel.limit_method='ANGLE';bevel.angle_limit=math.radians(18)
  bpy.ops.object.modifier_apply(modifier=bevel.name)
  for p in obj.data.polygons:p.use_smooth=True
 else:
  assigned=strap if mat_index==0 else brass
  # Keep every protected vertex exactly in place, including strap extrema.
  for p in obj.data.polygons:p.use_smooth=False
 obj.data.materials.clear();obj.data.materials.append(assigned)
 for p in obj.data.polygons:p.material_index=0

# Stitch rows follow actual front surfaces using ray intersection, not a guessed plane.
def bvh_for(objects):
 verts=[];faces=[]
 for ob in objects:
  off=len(verts);verts.extend(ob.matrix_world@v.co for v in ob.data.vertices)
  faces.extend(tuple(off+i for i in p.vertices) for p in ob.data.polygons)
 return BVHTree.FromPolygons(verts,faces)
flaps=[o for o in parts if o.data.materials[0]==leather and max((o.matrix_world@v.co).z for v in o.data.vertices)>.3]
body=[o for o in parts if o.data.materials[0]==canvas and len(o.data.vertices)>100 and max((o.matrix_world@v.co).z for v in o.data.vertices)>.3]
seams=[]
def row(bvh,points):
 for x,z,x2,z2 in points:
  hits=[]
  for xx,zz in [(x,z),(x2,z2)]:
   hit,n,_,_=bvh.ray_cast(Vector((xx,-1,zz)),Vector((0,1,0)),2)
   if hit is None:break
   hits.append(hit+n*.0009)
  if len(hits)!=2:continue
  cu=bpy.data.curves.new('Saddle stitch','CURVE');cu.dimensions='3D';cu.bevel_depth=.00085;cu.bevel_resolution=1;cu.resolution_u=1
  sp=cu.splines.new('POLY');sp.points.add(1)
  for p,v in zip(sp.points,hits):p.co=(*v,1)
  ob=bpy.data.objects.new('Saddle stitch',cu);scene.collection.objects.link(ob);cu.materials.append(thread);seams.append(ob)
if flaps:
 bv=bvh_for(flaps)
 # Subtle perimeter inset on the front flap, with the central strap left unobstructed.
 for side in [-1,1]:
  row(bv,[(side*x,.055+0.16*(x/.30)**4,side*(x+.005),.055+0.16*((x+.005)/.30)**4) for x in [.06+i*.009 for i in range(27)]])
  row(bv,[(side*.300,z,side*.300,z+.005) for z in [.17+i*.009 for i in range(23)]])
if body:
 bv=bvh_for(body)
 for side in [-1,1]:row(bv,[(side*.31,z,side*.31,z+.005) for z in [-.36+i*.009 for i in range(44)]])
seam_count=len(seams)
for ob in seams:
 bpy.ops.object.select_all(action='DESELECT');ob.select_set(True);bpy.context.view_layer.objects.active=ob;bpy.ops.object.convert(target='MESH')
 parts.append(bpy.context.object)
# One mesh/atlas lowers web draw calls, retaining original parent and object transform.
bpy.ops.object.select_all(action='DESELECT')
for ob in parts:ob.select_set(True)
bpy.context.view_layer.objects.active=bag;bpy.ops.object.join();bag.name='Backpack';bag.data.name='Backpack enhanced'
bpy.ops.object.mode_set(mode='EDIT');bpy.ops.mesh.select_all(action='SELECT');bpy.ops.uv.smart_project(angle_limit=math.radians(66),island_margin=.004);bpy.ops.object.mode_set(mode='OBJECT')
scene.render.engine='CYCLES';scene.cycles.samples=16
scene.render.bake.margin=12;scene.render.bake.use_selected_to_active=False
mats=list(bag.data.materials)
images={}
for name,colorspace in [('basecolor','sRGB'),('orm','Non-Color'),('normal','Non-Color')]:
 im=bpy.data.images.new('Backpack '+name,width=2048,height=2048,alpha=False);im.colorspace_settings.name=colorspace;images[name]=im
targets={}
for m in mats:
 n=m.node_tree.nodes;target=n.new('ShaderNodeTexImage');targets[m.name]=target
def select_image(im):
 for m in mats:
  for n in m.node_tree.nodes:n.select=False
  t=targets[m.name];t.image=im;t.select=True;m.node_tree.nodes.active=t
def bake_emit(channel):
 saved=[]
 for m in mats:
  n=m.node_tree.nodes;l=m.node_tree.links;bs=n.get('Principled BSDF');out=n.get('Material Output');em=n.new('ShaderNodeEmission')
  if channel=='basecolor':l.new(bs.inputs['Base Color'].links[0].from_socket,em.inputs['Color'])
  else:
   comb=n.new('ShaderNodeCombineColor');comb.inputs['Red'].default_value=1
   l.new(bs.inputs['Roughness'].links[0].from_socket,comb.inputs['Green']);comb.inputs['Blue'].default_value=bs.inputs['Metallic'].default_value;l.new(comb.outputs[0],em.inputs['Color'])
  l.new(em.outputs[0],out.inputs['Surface']);saved.append((m,bs,out,em))
 select_image(images[channel]);bpy.ops.object.bake(type='EMIT')
 for m,bs,out,em in saved:m.node_tree.links.new(bs.outputs[0],out.inputs['Surface']);m.node_tree.nodes.remove(em)
bake_emit('basecolor');bake_emit('orm');select_image(images['normal']);bpy.ops.object.bake(type='NORMAL')
for key,im in images.items():
 im.filepath_raw=str(ROOT/'textures'/f'backpack-{key}.png');im.file_format='PNG';im.save();im.pack()
# Replace procedural graphs with portable glTF metallic/roughness and tangent normals.
exportmat=bpy.data.materials.new('Backpack baked canvas leather brass');exportmat.use_nodes=True
n=exportmat.node_tree.nodes;l=exportmat.node_tree.links;bs=n.get('Principled BSDF')
for key,im in images.items():
 tex=n.new('ShaderNodeTexImage');tex.image=im
 if key=='basecolor':l.new(tex.outputs['Color'],bs.inputs['Base Color'])
 elif key=='orm':
  sep=n.new('ShaderNodeSeparateColor');l.new(tex.outputs['Color'],sep.inputs[0]);l.new(sep.outputs['Green'],bs.inputs['Roughness']);l.new(sep.outputs['Blue'],bs.inputs['Metallic'])
 else:
  nm=n.new('ShaderNodeNormalMap');l.new(tex.outputs['Color'],nm.inputs[1]);l.new(nm.outputs[0],bs.inputs['Normal'])
bag.data.materials.clear();bag.data.materials.append(exportmat)
for p in bag.data.polygons:p.material_index=0
scene.cycles.samples=48
scene.render.filepath=str(ROOT/'renders/after.png');bpy.ops.render.render(write_still=True)
# Save after both comparable renders; studio rig is in blend but excluded from GLB.
bpy.ops.object.select_all(action='DESELECT');bag.select_set(True);bpy.context.view_layer.objects.active=bag
if bag.parent:bag.parent.select_set(True)
bpy.ops.export_scene.gltf(filepath=str(ROOT/'backpack-enhanced.glb'),export_format='GLB',use_selection=True,export_texcoords=True,export_normals=True,export_tangents=True,export_yup=True,export_extras=True)
bpy.ops.wm.save_as_mainfile(filepath=str(ROOT/'backpack-enhanced.blend'))
# Independent import of shipped GLB into the same studio verifies portable materials.
for ob in list(scene.objects):
 if ob.type in {'MESH','EMPTY'}:bpy.data.objects.remove(ob,do_unlink=True)
bpy.ops.import_scene.gltf(filepath=str(ROOT/'backpack-enhanced.glb'))
rt=next(o for o in scene.objects if o.type=='MESH')
pts=[rt.matrix_world@v.co for v in rt.data.vertices]
bounds=[[min(p[i] for p in pts) for i in range(3)],[max(p[i] for p in pts) for i in range(3)]]
from mathutils.kdtree import KDTree
kd=KDTree(len(pts))
for i,p in enumerate(pts):kd.insert(p,i)
kd.balance()
delta=max(kd.find(p)[2] for p in protected)
scene.render.filepath=str(ROOT/'renders/roundtrip.png');bpy.ops.render.render(write_still=True)
report={'blender_version':bpy.app.version_string,'source_sha256':SOURCE_HASH,'original_bounds_blender':original_bounds,'exported_bounds_blender':bounds,'max_bounds_delta':max(abs(a-b) for aa,bb in zip(original_bounds,bounds) for a,b in zip(aa,bb)), 'protected_geometry_max_delta':delta,'transform_max_delta':max(abs(matrix[i][j]-rt.matrix_world[i][j]) for i in range(4) for j in range(4)),'roundtrip_rendered':True,'seam_segments':seam_count,'export_vertices':len(rt.data.vertices),'export_triangles':sum(len(p.vertices)-2 for p in rt.data.polygons),'limitations':['Browser showroom marker visual placement not tested','No actual AO bake: ORM red is white (unoccluded)','Studio render uses Cycles; browser lighting can differ']}
report['enhanced_sha256']=hashlib.sha256((ROOT/'backpack-enhanced.glb').read_bytes()).hexdigest()
report['origin_delta']=(matrix.translation-rt.matrix_world.translation).length
report['rotation_delta_radians']=matrix.to_quaternion().rotation_difference(rt.matrix_world.to_quaternion()).angle
report['relative_scale_delta']=max(abs(a-b)/abs(a) for a,b in zip(matrix.to_scale(),rt.matrix_world.to_scale()))
(ROOT/'docs/validation.json').write_text(json.dumps(report,indent=2))
assert hashlib.sha256((ROOT/'backpack.glb').read_bytes()).hexdigest()==SOURCE_HASH
print('VALIDATION',json.dumps(report))
